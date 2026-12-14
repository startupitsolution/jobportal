import 'dart:convert';

import 'package:flutter/foundation.dart';
import 'package:flutter_secure_storage/flutter_secure_storage.dart';
import 'package:shared_preferences/shared_preferences.dart';

import '../network/api_client.dart';

/// Holds the Sanctum token + current user and exposes auth actions.
class AuthState extends ChangeNotifier {
  AuthState(this._api);

  final ApiClient _api;

  /// Exposed so feature screens can call endpoints with [token].
  ApiClient get api => _api;

  static const _tokenKey = 'auth_token';
  static const _secureTokenKey = 'auth_token_secure';
  static const _userKey = 'auth_user';
  static const _onboardingKey = 'onboarding_seen';

  final FlutterSecureStorage _secureStorage = const FlutterSecureStorage();

  String? _token;
  Map<String, dynamic>? _user;
  bool _loading = false;
  bool _initialized = false;
  bool _onboardingSeen = false;

  String? get token => _token;
  Map<String, dynamic>? get user => _user;
  bool get isLoggedIn => _token != null;
  bool get isLoading => _loading;
  bool get isInitialized => _initialized;

  /// Whether the first-run onboarding carousel has been completed.
  bool get onboardingSeen => _onboardingSeen;

  String get userType => _user?['user_type']?.toString() ?? '';
  bool get isAdmin => userType == 'admin';
  bool get isEmployer => userType == 'employer';
  bool get isCandidate => userType == 'candidate';

  /// Restore a persisted session. Call once at startup.
  Future<void> restore() async {
    final prefs = await SharedPreferences.getInstance();
    _token = await _secureStorage.read(key: _secureTokenKey);
    if (_token == null) {
      // Migrate legacy SharedPreferences tokens into secure storage.
      _token = prefs.getString(_tokenKey);
      if (_token != null) {
        await _secureStorage.write(key: _secureTokenKey, value: _token);
        await prefs.remove(_tokenKey);
      }
    }
    final raw = prefs.getString(_userKey);
    if (raw != null) {
      try {
        _user = Map<String, dynamic>.from(jsonDecode(raw) as Map);
      } catch (_) {
        _user = null;
      }
    }
    _onboardingSeen = prefs.getBool(_onboardingKey) ?? false;
    _initialized = true;
    notifyListeners();
  }

  /// Persist that the user has completed first-run onboarding.
  Future<void> markOnboardingSeen() async {
    if (_onboardingSeen) return;
    _onboardingSeen = true;
    final prefs = await SharedPreferences.getInstance();
    await prefs.setBool(_onboardingKey, true);
    notifyListeners();
  }

  Future<void> login(String email, String password) async {
    _loading = true;
    notifyListeners();
    try {
      final data = await _api.post('auth/login', {
        'email': email,
        'password': password,
        'device_name': 'flutter',
      });
      await _persist(data['token']?.toString(), data['user']);
    } finally {
      _loading = false;
      notifyListeners();
    }
  }

  Future<void> register({
    required String name,
    required String email,
    required String password,
    required String passwordConfirmation,
    required String role, // 'candidate' | 'employer'
    String? phone,
    String? companyName,
  }) async {
    _loading = true;
    notifyListeners();
    try {
      final data = await _api.post('auth/register', {
        'name': name,
        'email': email,
        'password': password,
        'password_confirmation': passwordConfirmation,
        'role': role,
        if (phone != null && phone.isNotEmpty) 'phone': phone,
        if (companyName != null && companyName.isNotEmpty)
          'company_name': companyName,
        'device_name': 'flutter',
      });
      await _persist(data['token']?.toString(), data['user']);
    } finally {
      _loading = false;
      notifyListeners();
    }
  }

  Future<void> refreshUser() async {
    if (_token == null) return;
    try {
      final data = await _api.get('auth/me', token: _token);
      _user = Map<String, dynamic>.from(data['user'] as Map);
      final prefs = await SharedPreferences.getInstance();
      await prefs.setString(_userKey, jsonEncode(_user));
      notifyListeners();
    } catch (_) {
      /* keep stale user */
    }
  }

  Future<void> logout() async {
    try {
      if (_token != null) {
        await _api.post('auth/logout', const {}, token: _token);
      }
    } catch (_) {
      /* best effort */
    }
    final prefs = await SharedPreferences.getInstance();
    await _secureStorage.delete(key: _secureTokenKey);
    await prefs.remove(_tokenKey);
    await prefs.remove(_userKey);
    _token = null;
    _user = null;
    notifyListeners();
  }

  Future<void> _persist(String? token, dynamic user) async {
    _token = token;
    _user = user is Map ? Map<String, dynamic>.from(user) : null;
    final prefs = await SharedPreferences.getInstance();
    if (token != null) {
      await _secureStorage.write(key: _secureTokenKey, value: token);
      await prefs.remove(_tokenKey);
    } else {
      await _secureStorage.delete(key: _secureTokenKey);
    }
    if (_user != null) {
      await prefs.setString(_userKey, jsonEncode(_user));
    }
  }
}
