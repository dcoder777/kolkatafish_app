import 'dart:convert';
import 'package:firebase_core/firebase_core.dart';
import 'package:firebase_messaging/firebase_messaging.dart';
import 'package:flutter/foundation.dart';
import 'package:flutter/material.dart';
import 'package:http/http.dart' as http;
import '../main.dart';
import '../providers/notification_provider.dart';
import '../screens/product_detail_screen.dart';
import '../widgets/modern_toast.dart';
import 'store_api_service.dart';

AppNotification? _toAppNotification(RemoteMessage message) {
  final notification = message.notification;
  final title = notification?.title ?? message.data['title']?.toString() ?? '';
  final body = notification?.body ?? message.data['body']?.toString() ?? '';
  if (title.isEmpty && body.isEmpty) return null;

  final id = (message.messageId != null && message.messageId!.isNotEmpty)
      ? message.messageId!
      : '${message.sentTime?.millisecondsSinceEpoch ?? DateTime.now().millisecondsSinceEpoch}_${title.hashCode}';

  return AppNotification(
    id: id,
    title: title.isNotEmpty ? title : 'KolkataFish',
    body: body,
    type: message.data['type']?.toString() ?? 'general',
    productId: message.data['product_id']?.toString() ?? '',
    receivedAt: message.sentTime ?? DateTime.now(),
  );
}

@pragma('vm:entry-point')
Future<void> _firebaseMessagingBackgroundHandler(RemoteMessage message) async {
  try {
    await Firebase.initializeApp();
    final item = _toAppNotification(message);
    if (item != null) {
      await NotificationProvider.persistToPrefs(item);
    }
  } catch (_) {}
}

class PushNotificationService {
  PushNotificationService._();
  static final PushNotificationService instance = PushNotificationService._();

  static const String _saveTokenUrl =
      'https://kolkatafish.com/wp-json/kolkatafish/v1/save-fcm-token';

  bool _initialized = false;
  String? _token;
  String? _lastEmail;
  int? _lastUserId;
  final StoreApiService _storeApi = StoreApiService();
  NotificationProvider? _notificationProvider;

  String? get token => _token;

  void attachNotificationProvider(NotificationProvider provider) {
    _notificationProvider = provider;
  }

  Future<void> _recordNotification(RemoteMessage message) async {
    final item = _toAppNotification(message);
    if (item == null) return;
    final provider = _notificationProvider;
    if (provider != null) {
      await provider.addNotification(item);
    } else {
      await NotificationProvider.persistToPrefs(item);
    }
  }

  Future<void> init() async {
    if (_initialized || kIsWeb) return;
    try {
      await Firebase.initializeApp();
      FirebaseMessaging.onBackgroundMessage(_firebaseMessagingBackgroundHandler);

      final messaging = FirebaseMessaging.instance;
      await messaging.requestPermission(
        alert: true,
        badge: true,
        sound: true,
      );

      await messaging.setForegroundNotificationPresentationOptions(
        alert: true,
        badge: true,
        sound: true,
      );

      await messaging.subscribeToTopic('all');
      _token = await messaging.getToken();
      if (_token != null && _token!.isNotEmpty) {
        syncTokenWithServer();
      }

      messaging.onTokenRefresh.listen((newToken) {
        _token = newToken;
        syncTokenWithServer();
      });

      FirebaseMessaging.onMessage.listen(_showForegroundNotification);
      FirebaseMessaging.onMessageOpenedApp.listen(_handleMessageTap);

      final initialMessage = await messaging.getInitialMessage();
      if (initialMessage != null) {
        Future<void>.delayed(
          const Duration(milliseconds: 1200),
          () => _handleMessageTap(initialMessage),
        );
      }

      _initialized = true;
    } catch (_) {
      // Safe fallback when google-services.json is not yet present or in tests.
    }
  }

  void _showForegroundNotification(RemoteMessage message) {
    _recordNotification(message);
    final notification = message.notification;
    final ctx = KolkataFishApp.navigatorKey.currentContext;
    if (notification == null || ctx == null) return;

    ModernToast.show(
      ctx,
      title: notification.title ?? 'KolkataFish',
      message: notification.body ?? '',
      style: ToastStyle.info,
      duration: const Duration(seconds: 4),
    );
  }

  Future<void> _handleMessageTap(RemoteMessage message) async {
    await _recordNotification(message);
    final type = message.data['type']?.toString() ?? '';
    final productId = message.data['product_id']?.toString() ?? '';
    if (type != 'stock_available' || productId.isEmpty) return;

    final navigator = KolkataFishApp.navigatorKey.currentState;
    if (navigator == null) return;

    try {
      final product = await _storeApi.fetchProductById(productId);
      if (product == null) return;
      navigator.push(
        MaterialPageRoute(
          builder: (_) => ProductDetailScreen(product: product),
        ),
      );
    } catch (_) {}
  }

  Future<void> syncTokenWithServer({String? email, int? userId}) async {
    if (email != null && email.isNotEmpty) _lastEmail = email;
    if (userId != null) _lastUserId = userId;

    final tok = _token;
    if (tok == null || tok.isEmpty) return;
    final resolvedEmail = _lastEmail;
    final resolvedUserId = _lastUserId;
    try {
      await http
          .post(
            Uri.parse(_saveTokenUrl),
            headers: {
              'Content-Type': 'application/json',
              'User-Agent': 'KolkataFish/1.0',
            },
            body: jsonEncode({
              'token': tok,
              if (resolvedEmail != null && resolvedEmail.isNotEmpty)
                'email': resolvedEmail,
              if (resolvedUserId != null) 'user_id': resolvedUserId,
              'platform': 'android',
            }),
          )
          .timeout(const Duration(seconds: 10));
    } catch (_) {}
  }
}
