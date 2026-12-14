import 'package:shared_preferences/shared_preferences.dart';

/// Central app configuration.
///
/// Default dev URL is the dev machine's LAN IP so physical devices on the
/// same Wi-Fi can reach `php artisan serve --host=0.0.0.0`. The API client
/// also falls back to `127.0.0.1`/`localhost` (USB `adb reverse`) and the
/// Android emulator host alias `10.0.2.2`. For production, override with
/// `--dart-define=API_BASE_URL=https://api.example.com/api/v1` or change it
/// at runtime from the app menu (stored in SharedPreferences).
class AppConfig {
  AppConfig._();

  static const String _defaultApiBaseUrl = String.fromEnvironment(
    'API_BASE_URL',
    defaultValue: 'http://192.168.1.17:8000/api/v1',
  );
  static const String _apiBaseUrlKey = 'api_base_url';

  static String apiBaseUrl = _defaultApiBaseUrl;
  static const String appName = 'JobPortal';

  static Future<void> loadApiBaseUrl() async {
    final prefs = await SharedPreferences.getInstance();
    final saved = prefs.getString(_apiBaseUrlKey)?.trim();
    if (saved != null && saved.isNotEmpty) {
      apiBaseUrl = normalizeApiBaseUrl(saved);
    }
  }

  static Future<void> saveApiBaseUrl(String value) async {
    apiBaseUrl = normalizeApiBaseUrl(value);
    final prefs = await SharedPreferences.getInstance();
    await prefs.setString(_apiBaseUrlKey, apiBaseUrl);
  }

  static Future<void> resetApiBaseUrl() async {
    apiBaseUrl = _defaultApiBaseUrl;
    final prefs = await SharedPreferences.getInstance();
    await prefs.remove(_apiBaseUrlKey);
  }

  static String normalizeApiBaseUrl(String value) {
    var url = value.trim();
    if (url.isEmpty) return _defaultApiBaseUrl;
    if (!url.startsWith('http://') && !url.startsWith('https://')) {
      url = 'http://$url';
    }
    url = url.replaceAll(RegExp(r'/+$'), '');
    if (url.endsWith('/api')) {
      url = '$url/v1';
    } else if (!url.endsWith('/api/v1')) {
      url = '$url/api/v1';
    }
    return url;
  }
}
