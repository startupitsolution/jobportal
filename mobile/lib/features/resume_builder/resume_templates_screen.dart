import 'package:flutter/material.dart';
import 'package:provider/provider.dart';

import '../../core/auth/auth_state.dart';
import '../../core/theme/app_theme.dart';
import '../../core/widgets/app_widgets.dart';
import '../candidate/candidate_widgets.dart';
import 'resume_builder_models.dart';
import 'resume_editor_screen.dart';

/// Browse resume templates from `GET candidate/resume-templates`.
///
/// Tapping a template opens a preview sheet; "Use template" asks for a title
/// and creates the resume via `POST candidate/resumes`.
class ResumeTemplatesScreen extends StatefulWidget {
  const ResumeTemplatesScreen({super.key});

  @override
  State<ResumeTemplatesScreen> createState() => _ResumeTemplatesScreenState();
}

class _ResumeTemplatesScreenState extends State<ResumeTemplatesScreen> {
  List<Map<String, dynamic>> _templates = [];
  Object? _error;
  bool _loading = true;
  String? _creatingSlug;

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
      final data = await auth.api.get(
        'candidate/resume-templates',
        token: token,
      );
      if (!mounted) return;
      setState(() {
        _templates = _parseTemplates(data);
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

  /// The endpoint returns `data` as a plain array; be tolerant of envelopes.
  List<Map<String, dynamic>> _parseTemplates(dynamic data) {
    if (data is List) return asMapList(data);
    if (data is Map) {
      final inner = data['templates'] ?? data['data'] ?? data['items'];
      if (inner is List) return asMapList(inner);
    }
    return const [];
  }

  Future<void> _useTemplate(Map<String, dynamic> template) async {
    final slug = template['slug']?.toString() ?? '';
    if (slug.isEmpty) return;

    final auth = context.read<AuthState>();
    final user = auth.user ?? const <String, dynamic>{};
    final title = await _promptTitle(
      template['name']?.toString() ?? 'My Resume',
    );
    if (title == null || !mounted) return;

    setState(() => _creatingSlug = slug);
    try {
      final data = asMap(
        await auth.api.post('candidate/resumes', {
          'title': title,
          'template_slug': slug,
          'content': defaultResumeContent(
            name: user['name']?.toString(),
            email: user['email']?.toString(),
            phone: user['phone']?.toString(),
          ),
          'theme': defaultResumeTheme(),
        }, token: auth.token),
      );
      if (!mounted) return;
      final resumeId = data['id'] ?? asMap(data['resume'])['id'];
      if (resumeId == null) {
        showSuccess(context, 'Resume created.');
        Navigator.of(context).pop(true);
        return;
      }
      await Navigator.of(context).push<bool>(
        MaterialPageRoute(
          builder: (_) => ResumeEditorScreen(resumeId: resumeId.toString()),
        ),
      );
      if (!mounted) return;
      Navigator.of(context).pop(true);
    } catch (e) {
      if (mounted) showApiError(context, e);
    } finally {
      if (mounted) setState(() => _creatingSlug = null);
    }
  }

  Future<String?> _promptTitle(String fallback) async {
    final controller = TextEditingController(text: fallback);
    final result = await showDialog<String>(
      context: context,
      builder: (ctx) => AlertDialog(
        title: const Text('Name your resume'),
        content: AppTextField(
          controller: controller,
          label: 'Title',
          hint: 'e.g. Software Engineer Resume',
        ),
        actions: [
          TextButton(
            onPressed: () => Navigator.pop(ctx),
            child: const Text('Cancel'),
          ),
          TextButton(
            onPressed: () {
              final value = controller.text.trim();
              Navigator.pop(ctx, value.isEmpty ? fallback : value);
            },
            child: const Text('Create'),
          ),
        ],
      ),
    );
    controller.dispose();
    return result;
  }

  void _showPreview(Map<String, dynamic> template) {
    showModalBottomSheet<void>(
      context: context,
      isScrollControlled: true,
      showDragHandle: true,
      builder: (ctx) => _TemplatePreviewSheet(
        template: template,
        creating: _creatingSlug == template['slug']?.toString(),
        onUse: () {
          Navigator.pop(ctx);
          _useTemplate(template);
        },
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(title: const Text('Resume templates')),
      body: _loading
          ? const LoadingView(message: 'Loading templates…')
          : _error != null
          ? ErrorView(error: _error!, onRetry: _load)
          : _templates.isEmpty
          ? const EmptyState(
              icon: Icons.description_outlined,
              title: 'No templates available',
              message: 'Resume templates have not been published yet.',
            )
          : RefreshIndicator(
              onRefresh: _load,
              child: ListView.separated(
                padding: const EdgeInsets.all(16),
                itemCount: _templates.length,
                separatorBuilder: (_, _) => const SizedBox(height: 12),
                itemBuilder: (context, i) => _templateCard(_templates[i]),
              ),
            ),
    );
  }

  Widget _templateCard(Map<String, dynamic> template) {
    final name = template['name']?.toString() ?? 'Template';
    final category = template['category']?.toString() ?? '';
    final slug = template['slug']?.toString() ?? '';
    final isPremium =
        template['is_premium'] == true || template['is_premium'] == 1;
    final isAts =
        template['is_ats_friendly'] == true || template['is_ats_friendly'] == 1;
    final previewImage = template['preview_image']?.toString() ?? '';
    final creating = _creatingSlug == slug;

    return AppCard(
      onTap: () => _showPreview(template),
      padding: const EdgeInsets.all(12),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          ClipRRect(
            borderRadius: BorderRadius.circular(10),
            child: SizedBox(
              width: 72,
              height: 92,
              child: previewImage.isNotEmpty
                  ? Image.network(
                      previewImage,
                      fit: BoxFit.cover,
                      errorBuilder: (_, _, _) => _templateThumb(),
                    )
                  : _templateThumb(),
            ),
          ),
          const SizedBox(width: 12),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  name,
                  style: const TextStyle(
                    fontWeight: FontWeight.w700,
                    fontSize: 14,
                  ),
                  maxLines: 2,
                  overflow: TextOverflow.ellipsis,
                ),
                if (category.isNotEmpty) ...[
                  const SizedBox(height: 4),
                  Text(
                    category.replaceAll('_', ' '),
                    style: const TextStyle(
                      fontSize: 12,
                      color: AppColors.textSecondary,
                    ),
                  ),
                ],
                const SizedBox(height: 6),
                Wrap(
                  spacing: 6,
                  runSpacing: 4,
                  children: [
                    if (isPremium)
                      const _FlagChip(
                        label: 'PREMIUM',
                        color: AppColors.warning,
                        icon: Icons.workspace_premium_outlined,
                      ),
                    if (isAts)
                      const _FlagChip(
                        label: 'ATS FRIENDLY',
                        color: AppColors.success,
                        icon: Icons.check_circle_outline,
                      ),
                  ],
                ),
              ],
            ),
          ),
          if (creating)
            const Padding(
              padding: EdgeInsets.only(left: 8, top: 8),
              child: SizedBox(
                width: 20,
                height: 20,
                child: CircularProgressIndicator(strokeWidth: 2),
              ),
            )
          else
            const Padding(
              padding: EdgeInsets.only(left: 4),
              child: Icon(Icons.chevron_right, color: AppColors.textMuted),
            ),
        ],
      ),
    );
  }

  Widget _templateThumb() {
    return Container(
      color: AppColors.primary.withValues(alpha: 0.08),
      child: const Center(
        child: Icon(
          Icons.description_outlined,
          color: AppColors.primary,
          size: 28,
        ),
      ),
    );
  }
}

class _FlagChip extends StatelessWidget {
  const _FlagChip({
    required this.label,
    required this.color,
    required this.icon,
  });

  final String label;
  final Color color;
  final IconData icon;

  @override
  Widget build(BuildContext context) {
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
      decoration: BoxDecoration(
        color: color.withValues(alpha: 0.1),
        borderRadius: BorderRadius.circular(20),
        border: Border.all(color: color.withValues(alpha: 0.3)),
      ),
      child: Row(
        mainAxisSize: MainAxisSize.min,
        children: [
          Icon(icon, size: 11, color: color),
          const SizedBox(width: 4),
          Text(
            label,
            style: TextStyle(
              fontSize: 10,
              fontWeight: FontWeight.w700,
              color: color,
            ),
          ),
        ],
      ),
    );
  }
}

class _TemplatePreviewSheet extends StatelessWidget {
  const _TemplatePreviewSheet({
    required this.template,
    required this.creating,
    required this.onUse,
  });

  final Map<String, dynamic> template;
  final bool creating;
  final VoidCallback onUse;

  @override
  Widget build(BuildContext context) {
    final name = template['name']?.toString() ?? 'Template';
    final category = template['category']?.toString() ?? '';
    final previewImage = template['preview_image']?.toString() ?? '';
    final isPremium =
        template['is_premium'] == true || template['is_premium'] == 1;
    final isAts =
        template['is_ats_friendly'] == true || template['is_ats_friendly'] == 1;

    return SafeArea(
      child: Padding(
        padding: const EdgeInsets.fromLTRB(20, 0, 20, 20),
        child: Column(
          mainAxisSize: MainAxisSize.min,
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            Text(
              name,
              style: const TextStyle(fontSize: 18, fontWeight: FontWeight.w800),
            ),
            const SizedBox(height: 4),
            Text(
              [
                if (category.isNotEmpty) category.replaceAll('_', ' '),
                if (isPremium) 'Premium',
                if (isAts) 'ATS friendly',
              ].join(' • '),
              style: const TextStyle(
                fontSize: 13,
                color: AppColors.textSecondary,
              ),
            ),
            const SizedBox(height: 16),
            ClipRRect(
              borderRadius: BorderRadius.circular(14),
              child: AspectRatio(
                aspectRatio: 210 / 297, // A4-ish portrait
                child: previewImage.isNotEmpty
                    ? Image.network(
                        previewImage,
                        fit: BoxFit.cover,
                        errorBuilder: (_, _, _) => Container(
                          color: AppColors.primary.withValues(alpha: 0.06),
                          child: const Center(
                            child: Icon(
                              Icons.description_outlined,
                              size: 64,
                              color: AppColors.primary,
                            ),
                          ),
                        ),
                      )
                    : Container(
                        color: AppColors.primary.withValues(alpha: 0.06),
                        child: const Center(
                          child: Icon(
                            Icons.description_outlined,
                            size: 64,
                            color: AppColors.primary,
                          ),
                        ),
                      ),
              ),
            ),
            const SizedBox(height: 20),
            AppButton(
              label: 'Use this template',
              icon: Icons.check,
              loading: creating,
              onPressed: creating ? null : onUse,
            ),
          ],
        ),
      ),
    );
  }
}
