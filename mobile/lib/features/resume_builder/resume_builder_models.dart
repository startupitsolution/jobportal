import 'dart:async';
import 'dart:convert';
import 'dart:io';

import 'package:flutter/material.dart';
import 'package:http/http.dart' as http;
import 'package:open_file/open_file.dart';
import 'package:path_provider/path_provider.dart';
import 'package:share_plus/share_plus.dart';

import '../../core/config/app_config.dart';
import '../../core/network/api_client.dart';
import '../candidate/candidate_widgets.dart';

/// Shared helpers + download/share service for the resume builder feature.

/// Default theme stored as `layout_config.theme` / top-level `theme`.
Map<String, dynamic> defaultResumeTheme() => {
  'primary': '#7138E8',
  'accent': '#3155EF',
};

/// Default empty resume content matching the backend `createFromTemplate`
/// shape.
Map<String, dynamic> defaultResumeContent({
  String? name,
  String? email,
  String? phone,
}) => {
  'personal': {
    'name': name ?? '',
    'email': email ?? '',
    'phone': phone ?? '',
    'headline': '',
    'location': '',
    'linkedin': '',
    'portfolio': '',
  },
  'summary': '',
  'experience': <Map<String, dynamic>>[],
  'education': <Map<String, dynamic>>[],
  'skills': <String>[],
  'projects': <Map<String, dynamic>>[],
  'certifications': <Map<String, dynamic>>[],
};

/// Normalizes a resume `content` payload (Map or JSON string) into the
/// canonical shape used by the editor.
Map<String, dynamic> normalizeResumeContent(dynamic raw) {
  final c = raw is String
      ? (jsonDecode(raw) is Map
            ? Map<String, dynamic>.from(jsonDecode(raw) as Map)
            : <String, dynamic>{})
      : asMap(raw);

  Map<String, dynamic> section(String key) => asMap(c[key]);
  List<Map<String, dynamic>> listOf(String key) => asMapList(c[key]);
  List<String> skillsOf() {
    final rawSkills = c['skills'];
    if (rawSkills is! List) return <String>[];
    return rawSkills
        .map(
          (e) => e is Map
              ? (e['name'] ?? e['skill'] ?? '').toString()
              : e.toString(),
        )
        .where((e) => e.trim().isNotEmpty)
        .toList();
  }

  final personal = section('personal');
  return {
    'personal': {
      'name': personal['name']?.toString() ?? '',
      'email': personal['email']?.toString() ?? '',
      'phone': personal['phone']?.toString() ?? '',
      'headline': personal['headline']?.toString() ?? '',
      'location': personal['location']?.toString() ?? '',
      'linkedin': personal['linkedin']?.toString() ?? '',
      'portfolio': personal['portfolio']?.toString() ?? '',
    },
    'summary': c['summary']?.toString() ?? '',
    'experience': listOf('experience'),
    'education': listOf('education'),
    'skills': skillsOf(),
    'projects': listOf('projects'),
    'certifications': listOf('certifications'),
  };
}

/// Extracts the theme ({primary, accent}) from a resume payload. Checks
/// `layout_config.theme` first, then top-level `theme`.
Map<String, dynamic> resumeThemeFrom(Map<String, dynamic> resume) {
  final fromLayout = asMap(asMap(resume['layout_config'])['theme']);
  final source = fromLayout.isNotEmpty ? fromLayout : asMap(resume['theme']);
  final fallback = defaultResumeTheme();
  return {
    'primary': source['primary']?.toString() ?? fallback['primary'],
    'accent': source['accent']?.toString() ?? fallback['accent'],
  };
}

/// Parses '#RRGGBB' / 'RRGGBB' / '#AARRGGBB' style strings defensively.
Color? colorFromHex(dynamic value) {
  if (value == null) return null;
  var hex = value.toString().trim();
  if (hex.isEmpty) return null;
  if (hex.startsWith('#')) hex = hex.substring(1);
  if (hex.length == 6) hex = 'FF$hex';
  if (hex.length != 8) return null;
  final parsed = int.tryParse(hex, radix: 16);
  return parsed == null ? null : Color(parsed);
}

String hexFromColor(Color color) {
  final argb = color.toARGB32();
  final hex = argb.toRadixString(16).padLeft(8, '0').toUpperCase();
  // Drop alpha, keep RRGGBB.
  return '#${hex.substring(2)}';
}

/// Downloads `GET candidate/resumes/{id}/download` (PDF bytes or HTML
/// fallback) with the Sanctum bearer token and saves it to local storage.
class ResumeDownloader {
  ResumeDownloader._();

  /// Downloads the resume file and returns the saved [File].
  ///
  /// Throws [ApiException] on API errors or when the server is unreachable.
  static Future<File> download({
    required String token,
    required String resumeId,
    required String title,
  }) async {
    Object? lastError;

    for (final base in _baseCandidates()) {
      try {
        final uri = Uri.parse('$base/candidate/resumes/$resumeId/download');
        final res = await http
            .get(
              uri,
              headers: {
                'Authorization': 'Bearer $token',
                'Accept': 'application/pdf, text/html, */*',
              },
            )
            .timeout(const Duration(seconds: 60));

        if (res.statusCode == 200 && res.bodyBytes.isNotEmpty) {
          return await _save(res, title);
        }

        var message = 'Download failed.';
        try {
          final json = jsonDecode(res.body);
          if (json is Map && json['message'] != null) {
            message = json['message'].toString();
          }
        } catch (_) {
          /* non-JSON error body */
        }
        throw ApiException(message, statusCode: res.statusCode);
      } on ApiException {
        rethrow;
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

    var detail = lastError?.toString() ?? 'No response from server.';
    detail = detail.split('\n').first;
    if (detail.length > 140) detail = '${detail.substring(0, 140)}...';
    throw ApiException(
      'Cannot reach API at ${AppConfig.apiBaseUrl}. ($detail)',
    );
  }

  /// Opens the file with the platform viewer, falling back to the share
  /// sheet when no viewer is available.
  static Future<void> openOrShare(File file, {String? title}) async {
    final ext = file.path.split('.').last.toLowerCase();
    final mime = ext == 'pdf' ? 'application/pdf' : 'text/html';
    try {
      final result = await OpenFile.open(file.path, type: mime);
      if (result.type == ResultType.done) return;
    } catch (_) {
      /* fall through to share */
    }
    await share(file, title: title);
  }

  /// Summons the platform share sheet for the downloaded file.
  static Future<void> share(File file, {String? title}) async {
    await SharePlus.instance.share(
      ShareParams(files: [XFile(file.path)], subject: title, text: title),
    );
  }

  static List<String> _baseCandidates() {
    final primary = AppConfig.apiBaseUrl;
    const fallbacks = [
      'http://10.0.2.2:8000/api/v1',
      'http://127.0.0.1:8000/api/v1',
      'http://localhost:8000/api/v1',
    ];
    final isDev =
        primary.contains('10.0.2.2') ||
        primary.contains('127.0.0.1') ||
        primary.contains('localhost');
    return isDev
        ? [primary, ...fallbacks.where((u) => u != primary)]
        : [primary];
  }

  static Future<File> _save(http.Response res, String title) async {
    final bytes = res.bodyBytes;
    final isPdf =
        bytes.length > 4 &&
        bytes[0] == 0x25 && // %
        bytes[1] == 0x50 && // P
        bytes[2] == 0x44 && // D
        bytes[3] == 0x46; // F
    final contentType = res.headers['content-type'] ?? '';
    final ext = isPdf || contentType.contains('pdf') ? 'pdf' : 'html';

    Directory? dir;
    try {
      dir = await getApplicationDocumentsDirectory();
    } catch (_) {
      dir = null;
    }
    dir ??= await getTemporaryDirectory();

    final safeName = title
        .trim()
        .replaceAll(RegExp(r'[^A-Za-z0-9 _-]'), '')
        .replaceAll(RegExp(r'\s+'), '_');
    final fileName = '${safeName.isEmpty ? 'resume' : safeName}.$ext';
    final file = File('${dir.path}${Platform.pathSeparator}$fileName');
    return file.writeAsBytes(bytes, flush: true);
  }
}
