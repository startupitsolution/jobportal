import 'dart:async';
import 'dart:convert';
import 'dart:io';

import 'package:http/http.dart' as http;

import '../config/app_config.dart';

/// Thrown when the API returns a non-2xx response or an unreachable host.
class ApiException implements Exception {
  ApiException(this.message, {this.statusCode, this.errors});

  final String message;
  final int? statusCode;
  final Map<String, dynamic>? errors;

  @override
  String toString() => message;
}

/// Thin wrapper around the JobPortal REST API (`/api/v1`).
///
/// All endpoints return the envelope `{ success, message, data }`.
/// Pass [token] (Sanctum bearer) for authenticated calls.
class ApiClient {
  ApiClient({String? baseUrl, http.Client? client})
    : _baseUrlOverride = baseUrl,
      _client = client ?? http.Client();

  final String? _baseUrlOverride;
  final http.Client _client;

  String get baseUrl => _baseUrlOverride ?? AppConfig.apiBaseUrl;

  Map<String, String> _headers(String? token) => {
    'Accept': 'application/json',
    'Content-Type': 'application/json',
    if (token != null) 'Authorization': 'Bearer $token',
  };

  Future<dynamic> get(
    String path, {
    Map<String, dynamic>? query,
    String? token,
  }) => _request(
    (base) => _client.get(_uri(base, path, query), headers: _headers(token)),
  );

  Future<dynamic> post(
    String path,
    Map<String, dynamic> body, {
    String? token,
  }) => _request(
    (base) => _client.post(
      _uri(base, path),
      headers: _headers(token),
      body: jsonEncode(body),
    ),
  );

  Future<dynamic> patch(
    String path,
    Map<String, dynamic> body, {
    String? token,
  }) => _request(
    (base) => _client.patch(
      _uri(base, path),
      headers: _headers(token),
      body: jsonEncode(body),
    ),
  );

  Future<dynamic> put(
    String path,
    Map<String, dynamic> body, {
    String? token,
  }) => _request(
    (base) => _client.put(
      _uri(base, path),
      headers: _headers(token),
      body: jsonEncode(body),
    ),
  );

  Future<dynamic> delete(
    String path, {
    String? token,
    Map<String, dynamic>? body,
  }) => _request(
    (base) => _client.delete(
      _uri(base, path),
      headers: _headers(token),
      body: body == null ? null : jsonEncode(body),
    ),
  );

  /// POSTs a `multipart/form-data` request with a single file attachment.
  /// Used for endpoints like `conversations/{id}/messages` which accept an
  /// `attachment` file plus optional text fields such as `body`.
  Future<dynamic> postFile(
    String path, {
    required String filePath,
    String fileField = 'attachment',
    Map<String, String> fields = const {},
    String? token,
  }) async {
    Object? lastError;

    for (final base in _baseUrlCandidates()) {
      try {
        final req = http.MultipartRequest('POST', _uri(base, path));
        req.headers.addAll({
          'Accept': 'application/json',
          if (token != null) 'Authorization': 'Bearer $token',
        });
        req.fields.addAll(fields);
        req.files.add(await http.MultipartFile.fromPath(fileField, filePath));
        final streamed = await req.send().timeout(const Duration(seconds: 30));
        final res = await http.Response.fromStream(streamed);
        return _decode(res);
      } on FormatException {
        throw ApiException('Invalid API base URL: $base');
      } on http.ClientException catch (e) {
        lastError = e;
      } on SocketException catch (e) {
        lastError = e;
      } on HandshakeException catch (e) {
        lastError = e;
      } on TimeoutException catch (e) {
        lastError = e;
      }
    }

    throw ApiException(_networkMessage(lastError));
  }

  Future<dynamic> _request(
    Future<http.Response> Function(String baseUrl) send,
  ) async {
    Object? lastError;

    for (final base in _baseUrlCandidates()) {
      try {
        final res = await send(base).timeout(const Duration(seconds: 10));
        return _decode(res);
      } on FormatException {
        throw ApiException('Invalid API base URL: $base');
      } on http.ClientException catch (e) {
        lastError = e;
      } on SocketException catch (e) {
        lastError = e;
      } on HandshakeException catch (e) {
        lastError = e;
      } on TimeoutException catch (e) {
        lastError = e;
      }
    }

    throw ApiException(_networkMessage(lastError));
  }

  List<String> _baseUrlCandidates() {
    final primary = baseUrl;
    if (_baseUrlOverride != null || !_isDevBase(primary)) {
      return [primary];
    }

    const fallbacks = [
      'http://192.168.1.17:8000/api/v1', // dev machine LAN IP (physical devices)
      'http://10.0.2.2:8000/api/v1', // Android emulator → host machine
      'http://127.0.0.1:8000/api/v1', // USB adb reverse
      'http://localhost:8000/api/v1',
    ];
    return [primary, ...fallbacks.where((url) => url != primary)];
  }

  bool _isDevBase(String url) =>
      url.contains('10.0.2.2') ||
      url.contains('127.0.0.1') ||
      url.contains('localhost') ||
      RegExp(r'https?://(192\.168\.|10\.|172\.(1[6-9]|2\d|3[01])\.)')
          .hasMatch(url);

  String _networkMessage(Object? error) {
    var detail = error?.toString() ?? 'No response from server.';
    detail = detail.split('\n').first;
    if (detail.length > 140) {
      detail = '${detail.substring(0, 140)}...';
    }
    return 'Cannot reach API at $baseUrl. Check that the Laravel server is '
        'running and the API base URL is correct. ($detail)';
  }

  Uri _uri(String base, String path, [Map<String, dynamic>? query]) {
    final clean = path.startsWith('/') ? path.substring(1) : path;
    return Uri.parse('$base/$clean')
        .replace(queryParameters: query?.map((k, v) => MapEntry(k, '$v')));
  }

  dynamic _decode(http.Response res) {
    Map<String, dynamic> json;
    try {
      json = jsonDecode(res.body) as Map<String, dynamic>;
    } catch (_) {
      throw ApiException(
        'Unexpected server response.',
        statusCode: res.statusCode,
      );
    }

    if (res.statusCode >= 200 && res.statusCode < 300) {
      return json['data'] ?? json;
    }

    final errors = json['errors'] is Map
        ? Map<String, dynamic>.from(json['errors'] as Map)
        : null;
    throw ApiException(
      json['message']?.toString() ?? 'Request failed.',
      statusCode: res.statusCode,
      errors: errors,
    );
  }
}
