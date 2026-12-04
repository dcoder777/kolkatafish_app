import 'dart:convert';
import 'package:firebase_core/firebase_core.dart';
import 'package:firebase_messaging/firebase_messaging.dart';
import 'package:flutter/foundation.dart';
import 'package:http/http.dart' as http;
import '../main.dart';
import '../widgets/modern_toast.dart';

@pragma('vm:entry-point')
Future<void> _firebaseMessagingBackgroundHandler(RemoteMessage message) async {
  try {
    await Firebase.initializeApp();
  } catch (_) {}
}

class PushNotificationService {
  PushNotificationService._();
  static final PushNotificationService instance = PushNotificationService._();

  static const String _saveTokenUrl =
      'https://kolkatafish.com/wp-json/kolkatafish/v1/save-fcm-token';

  bool _initialized = false;
  String? _token;

  String? get token => _token;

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

      messaging.onTokenRefresh.listen((newToken) {
        _token = newToken;
        syncTokenWithServer();
      });

      FirebaseMessaging.onMessage.listen(_showForegroundNotification);
      _initialized = true;
    } catch (_) {
      // Safe fallback when google-services.json is not yet present or in tests.
    }
  }

  void _showForegroundNotification(RemoteMessage message) {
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

  Future<void> syncTokenWithServer({String? email, int? userId}) async {
    final tok = _token;
    if (tok == null || tok.isEmpty) return;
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
              if (email != null && email.isNotEmpty) 'email': email,
              if (userId != null) 'user_id': userId,
              'platform': 'android',
            }),
          )
          .timeout(const Duration(seconds: 10));
    } catch (_) {}
  }
}
