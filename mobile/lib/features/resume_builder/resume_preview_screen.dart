import 'dart:io';

import 'package:flutter/material.dart';
import 'package:provider/provider.dart';

import '../../core/auth/auth_state.dart';
import '../../core/theme/app_theme.dart';
import '../../core/widgets/app_widgets.dart';
import '../candidate/candidate_widgets.dart';
import 'resume_builder_models.dart';

/// Read-only rendered preview of a resume built from `content` + `theme`,
/// with download/share actions that fetch the server-generated PDF/HTML via
/// `GET candidate/resumes/{id}/download`.
class ResumePreviewScreen extends StatefulWidget {
  const ResumePreviewScreen({
    super.key,
    required this.title,
    required this.content,
    required this.theme,
    this.resumeId,
  });

  final String title;
  final Map<String, dynamic> content;
  final Map<String, dynamic> theme;
  final String? resumeId;

  @override
  State<ResumePreviewScreen> createState() => _ResumePreviewScreenState();
}

class _ResumePreviewScreenState extends State<ResumePreviewScreen> {
  bool _downloading = false;

  Color get _primary =>
      colorFromHex(widget.theme['primary']) ?? AppColors.primary;
  Color get _accent =>
      colorFromHex(widget.theme['accent']) ?? AppColors.secondary;

  Future<void> _download({required bool share}) async {
    final resumeId = widget.resumeId;
    final token = context.read<AuthState>().token;
    if (resumeId == null || token == null) {
      showApiError(context, Exception('Sign in to download resumes.'));
      return;
    }
    setState(() => _downloading = true);
    File? file;
    try {
      file = await ResumeDownloader.download(
        token: token,
        resumeId: resumeId,
        title: widget.title,
      );
    } catch (e) {
      if (mounted) showApiError(context, e);
    } finally {
      if (mounted) setState(() => _downloading = false);
    }
    if (file == null || !mounted) return;
    try {
      if (share) {
        await ResumeDownloader.share(file, title: widget.title);
      } else {
        await ResumeDownloader.openOrShare(file, title: widget.title);
      }
    } catch (e) {
      if (mounted) showApiError(context, e);
    }
  }

  @override
  Widget build(BuildContext context) {
    final canDownload = widget.resumeId != null;
    return Scaffold(
      appBar: AppBar(
        title: const Text('Resume preview'),
        actions: [
          if (canDownload)
            IconButton(
              tooltip: 'Share',
              icon: const Icon(Icons.share_outlined),
              onPressed: _downloading ? null : () => _download(share: true),
            ),
        ],
      ),
      bottomNavigationBar: canDownload
          ? SafeArea(
              child: Padding(
                padding: const EdgeInsets.all(16),
                child: Row(
                  children: [
                    Expanded(
                      child: AppButton(
                        label: 'Download PDF',
                        icon: Icons.download_outlined,
                        loading: _downloading,
                        outline: true,
                        onPressed: _downloading
                            ? null
                            : () => _download(share: false),
                      ),
                    ),
                    const SizedBox(width: 12),
                    Expanded(
                      child: AppButton(
                        label: 'Share',
                        icon: Icons.share_outlined,
                        loading: _downloading,
                        onPressed: _downloading
                            ? null
                            : () => _download(share: true),
                      ),
                    ),
                  ],
                ),
              ),
            )
          : null,
      body: _downloading
          ? const LoadingView(message: 'Preparing your resume…')
          : ListView(
              padding: const EdgeInsets.all(16),
              children: [
                Center(
                  child: ConstrainedBox(
                    constraints: const BoxConstraints(maxWidth: 640),
                    child: _ResumePaper(
                      title: widget.title,
                      content: widget.content,
                      primary: _primary,
                      accent: _accent,
                    ),
                  ),
                ),
                const SizedBox(height: 24),
              ],
            ),
    );
  }
}

/// The "paper" rendering of the resume.
class _ResumePaper extends StatelessWidget {
  const _ResumePaper({
    required this.title,
    required this.content,
    required this.primary,
    required this.accent,
  });

  final String title;
  final Map<String, dynamic> content;
  final Color primary;
  final Color accent;

  Map<String, dynamic> get _personal => asMap(content['personal']);
  String get _summary => content['summary']?.toString() ?? '';
  List<Map<String, dynamic>> get _experience =>
      asMapList(content['experience']);
  List<Map<String, dynamic>> get _education => asMapList(content['education']);
  List<String> get _skills => (content['skills'] is List)
      ? (content['skills'] as List).map((e) => e.toString()).toList()
      : const [];
  List<Map<String, dynamic>> get _projects => asMapList(content['projects']);
  List<Map<String, dynamic>> get _certifications =>
      asMapList(content['certifications']);

  @override
  Widget build(BuildContext context) {
    return Container(
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(14),
        border: Border.all(color: AppColors.border),
        boxShadow: const [
          BoxShadow(
            color: Color(0x14000000),
            blurRadius: 12,
            offset: Offset(0, 4),
          ),
        ],
      ),
      padding: const EdgeInsets.all(24),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          _header(),
          if (_summary.trim().isNotEmpty) ...[
            const SizedBox(height: 18),
            _sectionTitle('Summary'),
            const SizedBox(height: 6),
            Text(
              _summary,
              style: const TextStyle(
                fontSize: 13,
                height: 1.5,
                color: AppColors.textPrimary,
              ),
            ),
          ],
          if (_experience.isNotEmpty) ...[
            const SizedBox(height: 18),
            _sectionTitle('Experience'),
            const SizedBox(height: 8),
            for (final e in _experience) _experienceItem(e),
          ],
          if (_education.isNotEmpty) ...[
            const SizedBox(height: 18),
            _sectionTitle('Education'),
            const SizedBox(height: 8),
            for (final e in _education) _educationItem(e),
          ],
          if (_skills.isNotEmpty) ...[
            const SizedBox(height: 18),
            _sectionTitle('Skills'),
            const SizedBox(height: 8),
            Wrap(
              spacing: 8,
              runSpacing: 8,
              children: [
                for (final s in _skills)
                  Container(
                    padding: const EdgeInsets.symmetric(
                      horizontal: 10,
                      vertical: 4,
                    ),
                    decoration: BoxDecoration(
                      color: primary.withValues(alpha: 0.08),
                      borderRadius: BorderRadius.circular(20),
                    ),
                    child: Text(
                      s,
                      style: TextStyle(
                        fontSize: 12,
                        color: primary,
                        fontWeight: FontWeight.w600,
                      ),
                    ),
                  ),
              ],
            ),
          ],
          if (_projects.isNotEmpty) ...[
            const SizedBox(height: 18),
            _sectionTitle('Projects'),
            const SizedBox(height: 8),
            for (final p in _projects) _projectItem(p),
          ],
          if (_certifications.isNotEmpty) ...[
            const SizedBox(height: 18),
            _sectionTitle('Certifications'),
            const SizedBox(height: 8),
            for (final c in _certifications) _certItem(c),
          ],
        ],
      ),
    );
  }

  Widget _header() {
    final name = _personal['name']?.toString() ?? '';
    final headline = _personal['headline']?.toString() ?? '';
    final contact = [
      _personal['email'],
      _personal['phone'],
      _personal['location'],
      _personal['linkedin'],
      _personal['portfolio'],
    ].map((e) => e?.toString() ?? '').where((e) => e.isNotEmpty).join('  •  ');

    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Text(
          name.isEmpty ? title : name,
          style: TextStyle(
            fontSize: 24,
            fontWeight: FontWeight.w800,
            color: primary,
          ),
        ),
        if (headline.isNotEmpty) ...[
          const SizedBox(height: 4),
          Text(
            headline,
            style: const TextStyle(
              fontSize: 15,
              fontWeight: FontWeight.w600,
              color: AppColors.textSecondary,
            ),
          ),
        ],
        if (contact.isNotEmpty) ...[
          const SizedBox(height: 6),
          Text(
            contact,
            style: const TextStyle(fontSize: 12, color: AppColors.textMuted),
          ),
        ],
        const SizedBox(height: 10),
        Container(height: 2, color: accent),
      ],
    );
  }

  Widget _sectionTitle(String text) {
    return Row(
      children: [
        Container(width: 4, height: 16, color: primary),
        const SizedBox(width: 8),
        Text(
          text.toUpperCase(),
          style: TextStyle(
            fontSize: 12,
            fontWeight: FontWeight.w800,
            letterSpacing: 0.8,
            color: primary,
          ),
        ),
      ],
    );
  }

  Widget _experienceItem(Map<String, dynamic> e) {
    final dates = [
      e['start']?.toString() ?? '',
      e['end']?.toString() ?? '',
    ].where((s) => s.isNotEmpty).join(' – ');
    return Padding(
      padding: const EdgeInsets.only(bottom: 10),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              Expanded(
                child: Text(
                  e['title']?.toString() ?? '',
                  style: const TextStyle(
                    fontSize: 14,
                    fontWeight: FontWeight.w700,
                  ),
                ),
              ),
              if (dates.isNotEmpty)
                Text(
                  dates,
                  style: const TextStyle(
                    fontSize: 11,
                    color: AppColors.textSecondary,
                  ),
                ),
            ],
          ),
          Text(
            e['company']?.toString() ?? '',
            style: TextStyle(fontSize: 12, color: accent),
          ),
          if ((e['description']?.toString() ?? '').isNotEmpty)
            Padding(
              padding: const EdgeInsets.only(top: 4),
              child: Text(
                e['description'].toString(),
                style: const TextStyle(
                  fontSize: 12,
                  height: 1.45,
                  color: AppColors.textSecondary,
                ),
              ),
            ),
        ],
      ),
    );
  }

  Widget _educationItem(Map<String, dynamic> e) {
    final meta = [
      e['degree']?.toString() ?? '',
      e['field']?.toString() ?? '',
    ].where((s) => s.isNotEmpty).join(', ');
    final tail = [
      e['institution']?.toString() ?? '',
      [
        e['year']?.toString() ?? '',
        e['grade']?.toString() ?? '',
      ].where((s) => s.isNotEmpty).join(' • '),
    ].where((s) => s.isNotEmpty).join('  •  ');
    return Padding(
      padding: const EdgeInsets.only(bottom: 8),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(
            meta.isEmpty ? 'Education' : meta,
            style: const TextStyle(fontSize: 13, fontWeight: FontWeight.w700),
          ),
          if (tail.isNotEmpty)
            Text(
              tail,
              style: const TextStyle(
                fontSize: 12,
                color: AppColors.textSecondary,
              ),
            ),
        ],
      ),
    );
  }

  Widget _projectItem(Map<String, dynamic> p) {
    return Padding(
      padding: const EdgeInsets.only(bottom: 8),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(
            p['title']?.toString() ?? '',
            style: const TextStyle(fontSize: 13, fontWeight: FontWeight.w700),
          ),
          if ((p['description']?.toString() ?? '').isNotEmpty)
            Text(
              p['description'].toString(),
              style: const TextStyle(
                fontSize: 12,
                height: 1.4,
                color: AppColors.textSecondary,
              ),
            ),
          if ((p['url']?.toString() ?? '').isNotEmpty)
            Text(
              p['url'].toString(),
              style: TextStyle(fontSize: 11, color: accent),
            ),
        ],
      ),
    );
  }

  Widget _certItem(Map<String, dynamic> c) {
    final meta = [
      c['organization']?.toString() ?? '',
      c['year']?.toString() ?? '',
    ].where((s) => s.isNotEmpty).join(' • ');
    return Padding(
      padding: const EdgeInsets.only(bottom: 6),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(
            c['name']?.toString() ?? '',
            style: const TextStyle(fontSize: 13, fontWeight: FontWeight.w600),
          ),
          if (meta.isNotEmpty)
            Text(
              meta,
              style: const TextStyle(
                fontSize: 12,
                color: AppColors.textSecondary,
              ),
            ),
        ],
      ),
    );
  }
}
