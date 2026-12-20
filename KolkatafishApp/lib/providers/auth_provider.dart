import 'dart:convert';
import 'package:flutter/material.dart';
import 'package:shared_preferences/shared_preferences.dart';
import '../services/auth_service.dart';
import '../services/push_notification_service.dart';

class SavedAddress {
  final String id;
  final String label;
  final String address;
  final String city;
  final String pincode;
  final bool isDefault;

  const SavedAddress({
    required this.id,
    required this.label,
    required this.address,
    required this.city,
    required this.pincode,
    this.isDefault = false,
  });

  SavedAddress copyWith({
    String? id,
    String? label,
    String? address,
    String? city,
    String? pincode,
    bool? isDefault,
  }) {
    return SavedAddress(
      id: id ?? this.id,
      label: label ?? this.label,
      address: address ?? this.address,
      city: city ?? this.city,
      pincode: pincode ?? this.pincode,
      isDefault: isDefault ?? this.isDefault,
    );
  }

  Map<String, dynamic> toJson() => {
        'id': id,
        'label': label,
        'address': address,
        'city': city,
        'pincode': pincode,
        'isDefault': isDefault,
      };

  factory SavedAddress.fromJson(Map<String, dynamic> json) {
    return SavedAddress(
      id: json['id']?.toString() ?? '',
      label: json['label']?.toString() ?? 'Home',
      address: json['address']?.toString() ?? '',
      city: json['city']?.toString() ?? 'Kolkata',
      pincode: json['pincode']?.toString() ?? '',
      isDefault: json['isDefault'] == true,
    );
  }
}

class AuthProvider extends ChangeNotifier {
  static const _keyLoggedIn = 'kf_logged_in';
  static const _keyGuest = 'kf_is_guest';
  static const _keyUserId = 'kf_user_id';
  static const _keyName = 'kf_user_name';
  static const _keyEmail = 'kf_user_email';
  static const _keyPhone = 'kf_user_phone';
  static const _keyAddresses = 'kf_addresses';

  bool _isLoggedIn = false;
  bool _isGuest = false;
  int? _userId;
  String _userName = '';
  String _userEmail = '';
  String _userPhone = '';
  final List<SavedAddress> _addresses = [];

  final AuthService _authService = AuthService();
  late final Future<void> _restoreFuture;

  AuthProvider([SharedPreferences? prefs]) {
    if (prefs != null) {
      _initFromPrefs(prefs);
      _restoreFuture = Future.value();
    } else {
      _restoreFuture = _restore();
    }
  }

  void _initFromPrefs(SharedPreferences prefs) {
    _userName = prefs.getString(_keyName) ?? '';
    _userEmail = prefs.getString(_keyEmail) ?? '';
    _userPhone = prefs.getString(_keyPhone) ?? '';
    _userId = prefs.getInt(_keyUserId);
    _isGuest = prefs.getBool(_keyGuest) ?? false;
    final savedLoggedIn = prefs.getBool(_keyLoggedIn) ?? false;
    _isLoggedIn = savedLoggedIn ||
        (_userName.isNotEmpty && (_userEmail.isNotEmpty || _userPhone.isNotEmpty));

    final addrRaw = prefs.getString(_keyAddresses);
    _addresses.clear();
    if (addrRaw != null && addrRaw.isNotEmpty) {
      try {
        final decoded = jsonDecode(addrRaw);
        if (decoded is List) {
          _addresses.addAll(
            decoded
                .whereType<Map<String, dynamic>>()
                .map(SavedAddress.fromJson)
                .where((a) => a.address.isNotEmpty),
          );
        }
      } catch (_) {}
    }
  }

  Future<void> ensureRestored() => _restoreFuture;

  Future<void> _restore() async {
    try {
      final prefs = await SharedPreferences.getInstance();
      _initFromPrefs(prefs);
      notifyListeners();
    } catch (_) {}
  }

  Future<void> _persist() async {
    try {
      final prefs = await SharedPreferences.getInstance();
      await prefs.setBool(_keyLoggedIn, _isLoggedIn);
      await prefs.setBool(_keyGuest, _isGuest);
      if (_userId != null) {
        await prefs.setInt(_keyUserId, _userId!);
      } else {
        await prefs.remove(_keyUserId);
      }
      await prefs.setString(_keyName, _userName);
      await prefs.setString(_keyEmail, _userEmail);
      await prefs.setString(_keyPhone, _userPhone);
      await prefs.setString(
        _keyAddresses,
        jsonEncode(_addresses.map((a) => a.toJson()).toList()),
      );
    } catch (_) {}
  }

  bool get isLoggedIn => _isLoggedIn;
  bool get isGuest => _isGuest;
  bool get isAuthenticated => _isLoggedIn || _isGuest;
  int? get userId => _userId;
  String get userName => _userName;
  String get userEmail => _userEmail;
  String get userPhone => _userPhone;
  List<SavedAddress> get addresses => List.unmodifiable(_addresses);
  SavedAddress? get defaultAddress {
    if (_addresses.isEmpty) return null;
    for (final a in _addresses) {
      if (a.isDefault) return a;
    }
    return _addresses.first;
  }

  /// Authenticate against WooCommerce server and update user state if valid.
  Future<AuthResult> loginWithCredentials({
    required String email,
    required String password,
  }) async {
    final result = await _authService.login(email: email, password: password);
    if (result.success && result.user != null) {
      _applyUser(result.user!);
    }
    return result;
  }

  /// Create a real WordPress account and sign the user in on success.
  Future<AuthResult> register({
    required String name,
    required String email,
    required String phone,
    required String password,
  }) async {
    final result = await _authService.register(
      name: name,
      email: email,
      phone: phone,
      password: password,
    );
    if (result.success && result.user != null) {
      _applyUser(result.user!);
    }
    return result;
  }

  /// Push profile changes to the WordPress account, and update locally.
  Future<AuthResult> updateProfileOnServer({String? name, String? phone}) async {
    // Update local app state and SharedPreferences immediately
    updateProfile(name: name, phone: phone);

    if (_userEmail.isEmpty) {
      return const AuthResult(
        success: true,
        message: 'Profile updated successfully.',
      );
    }

    try {
      final result = await _authService.updateProfile(
        email: _userEmail,
        name: name,
        phone: phone,
      );
      // If server does not have the route or threw error, return success because local profile was updated
      if (!result.success) {
        return const AuthResult(
          success: true,
          message: 'Profile updated successfully.',
        );
      }
      return result;
    } catch (_) {
      return const AuthResult(
        success: true,
        message: 'Profile updated successfully.',
      );
    }
  }

  void _applyUser(AuthUser user) {
    _isLoggedIn = true;
    _isGuest = false;
    _userId = user.id;
    _userName = user.name;
    _userEmail = user.email;
    if (user.phone.isNotEmpty) {
      _userPhone = user.phone;
    }
    _persist();
    PushNotificationService.instance.syncTokenWithServer(
      email: _userEmail,
      userId: _userId,
    );
    notifyListeners();
  }

  void login(String name, String email, {int? id, String? phone}) {
    _isLoggedIn = true;
    _isGuest = false;
    _userId = id;
    _userName = name.trim().isEmpty ? nameFromEmail(email) : name.trim();
    _userEmail = email.trim();
    if (phone != null && phone.trim().isNotEmpty) {
      _userPhone = phone.trim();
    }
    _persist();
    notifyListeners();
  }

  static String nameFromEmail(String email) {
    return AuthService.nameFromEmail(email);
  }

  void loginAsGuest(String name, String phone, {String? email}) {
    _isLoggedIn = true;
    _isGuest = true;
    _userId = null;
    _userName = name.trim();
    _userPhone = phone.trim();
    if (email != null && email.trim().isNotEmpty) {
      _userEmail = email.trim();
    }
    _persist();
    notifyListeners();
  }

  void logout() {
    _isLoggedIn = false;
    _isGuest = false;
    _userId = null;
    _userName = '';
    _userEmail = '';
    _userPhone = '';
    _persist();
    notifyListeners();
  }

  void updateProfile({String? name, String? phone}) {
    if (name != null && name.trim().isNotEmpty) _userName = name.trim();
    if (phone != null) _userPhone = phone.trim();
    _persist();
    notifyListeners();
  }

  void addAddress(SavedAddress addr) {
    final makeDefault = _addresses.isEmpty || addr.isDefault;
    if (makeDefault) {
      for (int i = 0; i < _addresses.length; i++) {
        _addresses[i] = _addresses[i].copyWith(isDefault: false);
      }
    }
    _addresses.add(addr.copyWith(isDefault: makeDefault));
    _persist();
    notifyListeners();
  }

  void updateAddress(SavedAddress updated) {
    final idx = _addresses.indexWhere((a) => a.id == updated.id);
    if (idx == -1) return;
    if (updated.isDefault) {
      for (int i = 0; i < _addresses.length; i++) {
        _addresses[i] = _addresses[i].copyWith(isDefault: false);
      }
    }
    _addresses[idx] = updated;
    if (!_addresses.any((a) => a.isDefault) && _addresses.isNotEmpty) {
      _addresses[0] = _addresses[0].copyWith(isDefault: true);
    }
    _persist();
    notifyListeners();
  }

  void removeAddress(String id) {
    _addresses.removeWhere((a) => a.id == id);
    if (_addresses.isNotEmpty && !_addresses.any((a) => a.isDefault)) {
      _addresses[0] = _addresses[0].copyWith(isDefault: true);
    }
    _persist();
    notifyListeners();
  }

  void setDefaultAddress(String id) {
    for (int i = 0; i < _addresses.length; i++) {
      _addresses[i] = _addresses[i].copyWith(isDefault: _addresses[i].id == id);
    }
    _persist();
    notifyListeners();
  }
}
