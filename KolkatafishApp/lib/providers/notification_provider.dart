import 'dart:convert';
import 'package:flutter/foundation.dart';
import 'package:shared_preferences/shared_preferences.dart';

class AppNotification {
  final String id;
  final String title;
  final String body;
  final String type;
  final String productId;
  final DateTime receivedAt;
  final bool isRead;

  const AppNotification({
    required this.id,
    required this.title,
    required this.body,
    this.type = 'general',
    this.productId = '',
    required this.receivedAt,
    this.isRead = false,
  });

  AppNotification copyWith({
    bool? isRead,
  }) {
    return AppNotification(
      id: id,
      title: title,
      body: body,
      type: type,
      productId: productId,
      receivedAt: receivedAt,
      isRead: isRead ?? this.isRead,
    );
  }

  Map<String, dynamic> toJson() => {
        'id': id,
        'title': title,
        'body': body,
        'type': type,
        'productId': productId,
        'receivedAt': receivedAt.toIso8601String(),
        'isRead': isRead,
      };

  factory AppNotification.fromJson(Map<String, dynamic> json) {
    return AppNotification(
      id: json['id']?.toString() ?? '',
      title: json['title']?.toString() ?? 'KolkataFish',
      body: json['body']?.toString() ?? '',
      type: json['type']?.toString() ?? 'general',
      productId: json['productId']?.toString() ?? '',
      receivedAt: DateTime.tryParse(json['receivedAt']?.toString() ?? '') ??
          DateTime.now(),
      isRead: json['isRead'] == true,
    );
  }
}

class NotificationProvider extends ChangeNotifier {
  static const String storageKey = 'kf_notifications_history';
  static const int maxItems = 100;

  final SharedPreferences _prefs;
  List<AppNotification> _notifications = [];

  NotificationProvider(this._prefs) {
    _load();
  }

  List<AppNotification> get notifications => List.unmodifiable(_notifications);

  int get unreadCount => _notifications.where((n) => !n.isRead).length;

  void _load() {
    final raw = _prefs.getString(storageKey);
    if (raw == null || raw.isEmpty) {
      _notifications = [];
      return;
    }
    try {
      final decoded = jsonDecode(raw);
      if (decoded is List) {
        _notifications = decoded
            .whereType<Map>()
            .map((m) => AppNotification.fromJson(Map<String, dynamic>.from(m)))
            .toList();
      } else {
        _notifications = [];
      }
    } catch (_) {
      _notifications = [];
    }
  }

  Future<void> _save() async {
    final encoded = jsonEncode(_notifications.map((n) => n.toJson()).toList());
    await _prefs.setString(storageKey, encoded);
  }

  /// Reloads notifications saved while the app was backgrounded/terminated.
  Future<void> reloadFromPrefs() async {
    await _prefs.reload();
    _load();
    notifyListeners();
  }

  Future<void> addNotification(AppNotification item) async {
    if (item.id.isNotEmpty && _notifications.any((n) => n.id == item.id)) {
      return;
    }
    _notifications.insert(0, item);
    if (_notifications.length > maxItems) {
      _notifications = _notifications.sublist(0, maxItems);
    }
    await _save();
    notifyListeners();
  }

  Future<void> markRead(String id) async {
    final idx = _notifications.indexWhere((n) => n.id == id);
    if (idx == -1 || _notifications[idx].isRead) return;
    _notifications[idx] = _notifications[idx].copyWith(isRead: true);
    await _save();
    notifyListeners();
  }

  Future<void> markAllRead() async {
    if (_notifications.every((n) => n.isRead)) return;
    _notifications =
        _notifications.map((n) => n.isRead ? n : n.copyWith(isRead: true)).toList();
    await _save();
    notifyListeners();
  }

  Future<void> removeNotification(String id) async {
    _notifications.removeWhere((n) => n.id == id);
    await _save();
    notifyListeners();
  }

  Future<void> clearAll() async {
    if (_notifications.isEmpty) return;
    _notifications.clear();
    await _prefs.remove(storageKey);
    notifyListeners();
  }

  /// Safe static helper used from the FCM background isolate.
  static Future<void> persistToPrefs(AppNotification item) async {
    try {
      final prefs = await SharedPreferences.getInstance();
      await prefs.reload();
      final raw = prefs.getString(storageKey);
      List<AppNotification> items = [];
      if (raw != null && raw.isNotEmpty) {
        final decoded = jsonDecode(raw);
        if (decoded is List) {
          items = decoded
              .whereType<Map>()
              .map((m) => AppNotification.fromJson(Map<String, dynamic>.from(m)))
              .toList();
        }
      }
      if (item.id.isNotEmpty && items.any((n) => n.id == item.id)) {
        return;
      }
      items.insert(0, item);
      if (items.length > maxItems) {
        items = items.sublist(0, maxItems);
      }
      await prefs.setString(
        storageKey,
        jsonEncode(items.map((n) => n.toJson()).toList()),
      );
    } catch (_) {}
  }
}
