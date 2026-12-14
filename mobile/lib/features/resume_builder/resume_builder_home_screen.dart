import 'package:flutter/material.dart';
import 'package:provider/provider.dart';

import '../../core/auth/auth_state.dart';
import '../../core/theme/app_theme.dart';
import '../../core/widgets/app_widgets.dart';
import '../candidate/candidate_widgets.dart';
import 'resume_editor_screen.dart';
import 'resume_templates_screen.dart';

/// Resume Builder home: lists the candidate's resumes + uploaded documents
/// and offers entry points to create a new resume from a template.
class ResumeBuilderHomeScreen extends StatefulWidget {
  const ResumeBuilderHomeScreen({super.key});

  @override
  State<ResumeBuilderHomeScreen> createState() =>
      _ResumeBuilderHomeScreenState();
}

class _ResumeBuilderHomeScreenState extends State<ResumeBuilderHomeScreen> {
  List<Map<String, dynamic>> _resumes = [];
  List<Map<String, dynamic>> _documents = [];
  Object? _error;
  bool _loading = true;

  @override
  void initState() {
    super.initState();
    _load();
  }

  Future<void> _load() async {
    final auth = context.read<AuthState>();
    final token = auth.token;
    if (token == null) {
      setState(() {
        _loading = false;
        _error = Exception('Not signed in.');
      });
      return;
    }
    setState(() {
      _loading = true;
      _error = null;
    });
    try {
      final data = asMap(await auth.api.get('candidate/resumes', token: token));
      if (!mounted) return;
      setState(() {
        _resumes = asMapList(data['resumes']);
        _documents = asMapList(data['documents']);
        _loading = false;
      });
    } catch (e) {
      if (!mounted) return;
      setState(() {
        _error = e;
        _loading = false;
      });
    }
  }

  Future<void> _openTemplates() async {
    final created = await Navigator.of(context).push<bool>(
      MaterialPageRoute(builder: (_) => const ResumeTemplatesScreen()),
    );
    if (created == true) _load();
  }

  Future<void> _openEditor(Map<String, dynamic> resume) async {
    final id = resume['id'];
    if (id == null) return;
    final changed = await Navigator.of(context).push<bool>(
      MaterialPageRoute(
        builder: (_) => ResumeEditorScreen(resumeId: id.toString()),
      ),
    );
    if (changed == true) _load();
  }

  Future<void> _deleteResume(Map<String, dynamic> resume) async {
    final id = resume['id'];
    if (id == null) return;
    final confirmed = await showDialog<bool>(
      context: context,
      builder: (ctx) => AlertDialog(
        title: const Text('Delete resume?'),
        content: Text(
          '"${resume['title']?.toString() ?? 'This resume'}" will be permanently deleted.',
        ),
        actions: [
          TextButton(
            onPressed: () => Navigator.pop(ctx, false),
            child: const Text('Cancel'),
          ),
          TextButton(
            onPressed: () => Navigator.pop(ctx, true),
            child: const Text(
              'Delete',
              style: TextStyle(color: AppColors.danger),
            ),
          ),
        ],
      ),
    );
    if (confirmed != true || !mounted) return;
    try {
      await context.read<AuthState>().api.delete(
        'candidate/resumes/$id',
        token: context.read<AuthState>().token,
      );
      if (!mounted) return;
      showSuccess(context, 'Resume deleted.');
      _load();
    } catch (e) {
      if (mounted) showApiError(context, e);
    }
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(
        title: const Text('Resume Builder'),
        actions: [
          IconButton(
            tooltip: 'Refresh',
            icon: const Icon(Icons.refresh),
            onPressed: _load,
          ),
        ],
      ),
      floatingActionButton: FloatingActionButton.extended(
        onPressed: _openTemplates,
        icon: const Icon(Icons.add),
        label: const Text('New resume'),
      ),
      body: _loading
          ? const LoadingView(message: 'Loading resumes…')
          : _error != null
          ? ErrorView(error: _error!, onRetry: _load)
          : RefreshIndicator(
              onRefresh: _load,
              child: ListView(
                padding: const EdgeInsets.all(16),
                children: [
                  AppCard(
                    onTap: _openTemplates,
                    child: Row(
                      children: [
                        Container(
                          width: 44,
                          height: 44,
                          decoration: BoxDecoration(
                            color: AppColors.primary.withValues(alpha: 0.1),
                            borderRadius: BorderRadius.circular(12),
                          ),
                          child: const Icon(
                            Icons.auto_awesome_outlined,
                            color: AppColors.primary,
                          ),
                        ),
                        const SizedBox(width: 12),
                        const Expanded(
                          child: Column(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                              Text(
                                'Create a resume from a template',
                                style: TextStyle(
                                  fontWeight: FontWeight.w700,
                                  fontSize: 14,
                                ),
                              ),
                              SizedBox(height: 2),
                              Text(
                                'Pick a professional template, fill in your details and download a PDF.',
                                style: TextStyle(
                                  fontSize: 12,
                                  color: AppColors.textSecondary,
                                ),
                              ),
                            ],
                          ),
                        ),
                        const Icon(
                          Icons.chevron_right,
                          color: AppColors.textMuted,
                        ),
                      ],
                    ),
                  ),
                  const SizedBox(height: 16),
                  const SectionHeader(title: 'My resumes'),
                  if (_resumes.isEmpty)
                    const AppCard(
                      child: Text(
                        'No resumes yet. Tap "New resume" to build one.',
                        style: TextStyle(color: AppColors.textSecondary),
                      ),
                    )
                  else
                    ..._resumes.map(
                      (r) => Padding(
                        padding: const EdgeInsets.only(bottom: 10),
                        child: _resumeCard(r),
                      ),
                    ),
                  if (_documents.isNotEmpty) ...[
                    const SizedBox(height: 12),
                    const SectionHeader(title: 'Documents'),
                    ..._documents.map(
                      (d) => Padding(
                        padding: const EdgeInsets.only(bottom: 10),
                        child: _documentCard(d),
                      ),
                    ),
                  ],
                  const SizedBox(height: 90),
                ],
              ),
            ),
    );
  }

  Widget _resumeCard(Map<String, dynamic> resume) {
    final template = asMap(resume['template']);
    final title = resume['title']?.toString() ?? 'Resume';
    final isDraft = resume['is_draft'] == true || resume['is_draft'] == 1;
    final completeness = (resume['completeness'] as num?)?.toInt();
    final isPrimary = resume['is_primary'] == true || resume['is_primary'] == 1;

    return AppCard(
      onTap: () => _openEditor(resume),
      child: Row(
        children: [
          Container(
            width: 40,
            height: 40,
            decoration: BoxDecoration(
              color: AppColors.primary.withValues(alpha: 0.1),
              borderRadius: BorderRadius.circular(10),
            ),
            child: const Icon(
              Icons.description_outlined,
              color: AppColors.primary,
              size: 20,
            ),
          ),
          const SizedBox(width: 12),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Row(
                  children: [
                    Flexible(
                      child: Text(
                        title,
                        style: const TextStyle(
                          fontWeight: FontWeight.w700,
                          fontSize: 14,
                        ),
                        overflow: TextOverflow.ellipsis,
                      ),
                    ),
                    if (isPrimary) ...[
                      const SizedBox(width: 6),
                      const StatusBadge(status: 'active'),
                    ],
                    if (isDraft) ...[
                      const SizedBox(width: 6),
                      const StatusBadge(status: 'draft'),
                    ],
                  ],
                ),
                const SizedBox(height: 2),
                Text(
                  [
                    if (template['name'] != null) template['name'].toString(),
                    if (completeness != null) '$completeness% complete',
                    'Updated ${fmtDate(resume['updated_at'])}',
                  ].where((e) => e.isNotEmpty).join(' • '),
                  style: const TextStyle(
                    fontSize: 12,
                    color: AppColors.textSecondary,
                  ),
                ),
              ],
            ),
          ),
          IconButton(
            tooltip: 'Delete',
            icon: const Icon(
              Icons.delete_outline,
              color: AppColors.danger,
              size: 20,
            ),
            onPressed: () => _deleteResume(resume),
          ),
        ],
      ),
    );
  }

  Widget _documentCard(Map<String, dynamic> doc) {
    final name =
        doc['original_name']?.toString() ??
        doc['name']?.toString() ??
        doc['file_name']?.toString() ??
        'Document';
    final type = doc['type']?.toString() ?? '';
    return AppCard(
      child: Row(
        children: [
          const Icon(Icons.upload_file, color: AppColors.secondary, size: 22),
          const SizedBox(width: 12),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  name,
                  style: const TextStyle(
                    fontWeight: FontWeight.w600,
                    fontSize: 14,
                  ),
                  overflow: TextOverflow.ellipsis,
                ),
                Text(
                  [
                    type.replaceAll('_', ' '),
                    fmtDate(doc['created_at']),
                  ].where((e) => e.isNotEmpty).join(' • '),
                  style: const TextStyle(
                    fontSize: 12,
                    color: AppColors.textSecondary,
                  ),
                ),
              ],
            ),
          ),
        ],
      ),
    );
  }
}
