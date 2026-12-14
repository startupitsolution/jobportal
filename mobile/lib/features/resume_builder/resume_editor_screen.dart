import 'dart:async';

import 'package:flutter/material.dart';
import 'package:provider/provider.dart';

import '../../core/auth/auth_state.dart';
import '../../core/theme/app_theme.dart';
import '../../core/widgets/app_widgets.dart';
import '../candidate/candidate_widgets.dart';
import 'resume_builder_models.dart';
import 'resume_preview_screen.dart';

/// Sectioned form editor for a single resume.
///
/// Loads `GET candidate/resumes/{id}`, edits the `content` JSON + theme, and
/// persists via `PUT candidate/resumes/{id}` with debounced autosave plus an
/// explicit Save button.
class ResumeEditorScreen extends StatefulWidget {
  const ResumeEditorScreen({super.key, required this.resumeId});

  final String resumeId;

  @override
  State<ResumeEditorScreen> createState() => _ResumeEditorScreenState();
}

enum _SaveState { idle, dirty, saving, saved, error }

class _ResumeEditorScreenState extends State<ResumeEditorScreen> {
  static const _personalFields = [
    ('name', 'Full name', TextInputType.text),
    ('email', 'Email', TextInputType.emailAddress),
    ('phone', 'Phone', TextInputType.phone),
    ('headline', 'Headline / job title', TextInputType.text),
    ('location', 'Location', TextInputType.text),
    ('linkedin', 'LinkedIn URL', TextInputType.url),
    ('portfolio', 'Portfolio URL', TextInputType.url),
  ];

  final _titleController = TextEditingController();
  final _summaryController = TextEditingController();
  final _skillInputController = TextEditingController();
  final Map<String, TextEditingController> _personalControllers = {};

  Map<String, dynamic> _content = defaultResumeContent();
  Map<String, dynamic> _theme = defaultResumeTheme();
  Timer? _saveTimer;
  bool _loading = true;
  Object? _error;
  bool _saving = false;
  _SaveState _saveState = _SaveState.idle;
  String? _templateName;

  @override
  void initState() {
    super.initState();
    _load();
  }

  @override
  void dispose() {
    _saveTimer?.cancel();
    _titleController.dispose();
    _summaryController.dispose();
    _skillInputController.dispose();
    for (final c in _personalControllers.values) {
      c.dispose();
    }
    super.dispose();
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
      final data = asMap(
        await auth.api.get(
          'candidate/resumes/${widget.resumeId}',
          token: token,
        ),
      );
      if (!mounted) return;
      final resume = asMap(data['resume']);
      final source = resume.isNotEmpty ? resume : data;
      setState(() {
        _content = normalizeResumeContent(source['content']);
        _theme = resumeThemeFrom(source);
        _titleController.text = source['title']?.toString() ?? 'My Resume';
        _summaryController.text = _content['summary']?.toString() ?? '';
        _templateName = asMap(source['template'])['name']?.toString();
        _initControllers();
        _loading = false;
        _saveState = _SaveState.idle;
      });
    } catch (e) {
      if (!mounted) return;
      setState(() {
        _error = e;
        _loading = false;
      });
    }
  }

  void _initControllers() {
    for (final c in _personalControllers.values) {
      c.dispose();
    }
    _personalControllers.clear();
    final personal = asMap(_content['personal']);
    for (final (key, _, _) in _personalFields) {
      final controller = TextEditingController(
        text: personal[key]?.toString() ?? '',
      );
      controller.addListener(() => _onPersonalChanged(key, controller.text));
      _personalControllers[key] = controller;
    }
  }

  void _onPersonalChanged(String key, String value) {
    asMap(_content['personal'])[key] = value;
    _markDirty();
  }

  void _onSummaryChanged(String value) {
    _content['summary'] = value;
    _markDirty();
  }

  void _onTitleChanged(String value) {
    _markDirty();
  }

  void _markDirty() {
    if (_loading || _saving) return;
    setState(() => _saveState = _SaveState.dirty);
    _saveTimer?.cancel();
    _saveTimer = Timer(const Duration(milliseconds: 1200), _save);
  }

  Future<void> _save() async {
    if (_loading || _saving) return;
    final auth = context.read<AuthState>();
    final token = auth.token;
    if (token == null) return;
    _saveTimer?.cancel();
    setState(() {
      _saving = true;
      _saveState = _SaveState.saving;
    });
    try {
      await auth.api.put('candidate/resumes/${widget.resumeId}', {
        'content': _content,
        'title': _titleController.text.trim().isEmpty
            ? 'My Resume'
            : _titleController.text.trim(),
        'theme': _theme,
      }, token: token);
      if (!mounted) return;
      setState(() {
        _saving = false;
        _saveState = _SaveState.saved;
      });
    } catch (e) {
      if (!mounted) return;
      setState(() {
        _saving = false;
        _saveState = _SaveState.error;
      });
      showApiError(context, e);
    }
  }

  Future<void> _openPreview() async {
    _saveTimer?.cancel();
    if (_saveState == _SaveState.dirty || _saveState == _SaveState.error) {
      await _save();
    }
    if (!mounted) return;
    await Navigator.of(context).push<bool>(
      MaterialPageRoute(
        builder: (_) => ResumePreviewScreen(
          resumeId: widget.resumeId,
          title: _titleController.text.trim().isEmpty
              ? 'My Resume'
              : _titleController.text.trim(),
          content: _content,
          theme: _theme,
        ),
      ),
    );
  }

  // ---------- list section helpers ----------

  List<Map<String, dynamic>> _list(String key) =>
      (_content[key] as List?)?.whereType<Map<String, dynamic>>().toList() ??
      [];

  void _setList(String key, List<Map<String, dynamic>> items) {
    _content[key] = items;
    _markDirty();
  }

  List<String> _skills() =>
      (_content['skills'] as List?)?.map((e) => e.toString()).toList() ?? [];

  void _addSkill() {
    final value = _skillInputController.text.trim();
    if (value.isEmpty) return;
    final skills = _skills()..add(value);
    _content['skills'] = skills;
    _skillInputController.clear();
    _markDirty();
    setState(() {});
  }

  void _removeSkill(int index) {
    final skills = _skills();
    if (index < 0 || index >= skills.length) return;
    skills.removeAt(index);
    _content['skills'] = skills;
    _markDirty();
    setState(() {});
  }

  Future<void> _editListItem({
    required String sectionKey,
    required String dialogTitle,
    required List<({String key, String label, bool multiline})> fields,
    Map<String, dynamic>? existing,
    int? index,
  }) async {
    final result = await showDialog<Map<String, dynamic>>(
      context: context,
      builder: (ctx) => _ItemEditDialog(
        title: dialogTitle,
        fields: fields,
        initial: existing ?? {},
      ),
    );
    if (result == null || !mounted) return;
    final items = _list(sectionKey);
    if (index == null) {
      items.add(result);
    } else if (index < items.length) {
      items[index] = result;
    }
    _setList(sectionKey, items);
    setState(() {});
  }

  Future<void> _deleteListItem(String sectionKey, int index) async {
    final items = _list(sectionKey);
    if (index < 0 || index >= items.length) return;
    final confirmed = await showDialog<bool>(
      context: context,
      builder: (ctx) => AlertDialog(
        title: const Text('Remove item?'),
        content: const Text('This item will be removed from the resume.'),
        actions: [
          TextButton(
            onPressed: () => Navigator.pop(ctx, false),
            child: const Text('Cancel'),
          ),
          TextButton(
            onPressed: () => Navigator.pop(ctx, true),
            child: const Text(
              'Remove',
              style: TextStyle(color: AppColors.danger),
            ),
          ),
        ],
      ),
    );
    if (confirmed != true || !mounted) return;
    items.removeAt(index);
    _setList(sectionKey, items);
    setState(() {});
  }

  void _setThemeColor(String key, Color color) {
    _theme[key] = hexFromColor(color);
    _markDirty();
    setState(() {});
  }

  // ---------- build ----------

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(
        title: const Text('Edit resume'),
        actions: [
          IconButton(
            tooltip: 'Preview',
            icon: const Icon(Icons.visibility_outlined),
            onPressed: _openPreview,
          ),
          IconButton(
            tooltip: 'Save',
            icon: _saving
                ? const SizedBox(
                    width: 20,
                    height: 20,
                    child: CircularProgressIndicator(strokeWidth: 2),
                  )
                : const Icon(Icons.save_outlined),
            onPressed: _saving ? null : _save,
          ),
        ],
      ),
      body: _loading
          ? const LoadingView(message: 'Loading resume…')
          : _error != null
          ? ErrorView(error: _error!, onRetry: _load)
          : Column(
              children: [
                _saveStatusBar(),
                Expanded(
                  child: ListView(
                    padding: const EdgeInsets.all(16),
                    children: [
                      _titleSection(),
                      _personalSection(),
                      _summarySection(),
                      _experienceSection(),
                      _educationSection(),
                      _skillsSection(),
                      _projectsSection(),
                      _certificationsSection(),
                      _themeSection(),
                      const SizedBox(height: 24),
                      AppButton(
                        label: 'Save resume',
                        icon: Icons.save_outlined,
                        loading: _saving,
                        onPressed: _save,
                      ),
                      const SizedBox(height: 24),
                    ],
                  ),
                ),
              ],
            ),
    );
  }

  Widget _saveStatusBar() {
    final (label, color) = switch (_saveState) {
      _SaveState.saving => ('Saving…', AppColors.info),
      _SaveState.saved => ('All changes saved', AppColors.success),
      _SaveState.dirty => ('Unsaved changes', AppColors.warning),
      _SaveState.error => ('Save failed — tap save to retry', AppColors.danger),
      _SaveState.idle => ('', AppColors.textMuted),
    };
    if (label.isEmpty) return const SizedBox.shrink();
    return Container(
      width: double.infinity,
      color: color.withValues(alpha: 0.08),
      padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 6),
      child: Text(
        label,
        style: TextStyle(fontSize: 12, color: color),
        textAlign: TextAlign.center,
      ),
    );
  }

  Widget _titleSection() {
    return AppCard(
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          const Text(
            'Resume title',
            style: TextStyle(fontWeight: FontWeight.w700, fontSize: 14),
          ),
          if (_templateName != null) ...[
            const SizedBox(height: 2),
            Text(
              'Template: $_templateName',
              style: const TextStyle(
                fontSize: 12,
                color: AppColors.textSecondary,
              ),
            ),
          ],
          const SizedBox(height: 10),
          AppTextField(
            controller: _titleController,
            label: 'Title',
            hint: 'e.g. Software Engineer Resume',
            onChanged: _onTitleChanged,
          ),
        ],
      ),
    );
  }

  Widget _personalSection() {
    return _SectionCard(
      icon: Icons.person_outline,
      title: 'Personal details',
      children: [
        for (final (key, label, keyboard) in _personalFields)
          Padding(
            padding: const EdgeInsets.only(bottom: 10),
            child: AppTextField(
              controller: _personalControllers[key]!,
              label: label,
              keyboardType: keyboard,
            ),
          ),
      ],
    );
  }

  Widget _summarySection() {
    return _SectionCard(
      icon: Icons.notes_outlined,
      title: 'Summary',
      children: [
        AppTextField(
          controller: _summaryController,
          label: 'Professional summary',
          hint: 'A short paragraph about your experience and goals…',
          maxLines: 5,
          onChanged: _onSummaryChanged,
        ),
      ],
    );
  }

  Widget _experienceSection() {
    return _SectionCard(
      icon: Icons.work_outline,
      title: 'Experience',
      count: _list('experience').length,
      onAdd: () => _editListItem(
        sectionKey: 'experience',
        dialogTitle: 'Add experience',
        fields: const [
          (key: 'title', label: 'Job title', multiline: false),
          (key: 'company', label: 'Company', multiline: false),
          (key: 'start', label: 'Start (e.g. Jan 2020)', multiline: false),
          (key: 'end', label: 'End (e.g. Present)', multiline: false),
          (key: 'description', label: 'Description', multiline: true),
        ],
      ),
      children: [
        for (var i = 0; i < _list('experience').length; i++)
          _listTile(
            title:
                _list('experience')[i]['title']?.toString().isNotEmpty == true
                ? _list('experience')[i]['title'].toString()
                : 'Experience ${i + 1}',
            subtitle:
                '${_list('experience')[i]['company'] ?? ''} • ${_list('experience')[i]['start'] ?? ''} – ${_list('experience')[i]['end'] ?? ''}',
            onEdit: () => _editListItem(
              sectionKey: 'experience',
              dialogTitle: 'Edit experience',
              fields: const [
                (key: 'title', label: 'Job title', multiline: false),
                (key: 'company', label: 'Company', multiline: false),
                (
                  key: 'start',
                  label: 'Start (e.g. Jan 2020)',
                  multiline: false,
                ),
                (key: 'end', label: 'End (e.g. Present)', multiline: false),
                (key: 'description', label: 'Description', multiline: true),
              ],
              existing: _list('experience')[i],
              index: i,
            ),
            onDelete: () => _deleteListItem('experience', i),
          ),
      ],
    );
  }

  Widget _educationSection() {
    return _SectionCard(
      icon: Icons.school_outlined,
      title: 'Education',
      count: _list('education').length,
      onAdd: () => _editListItem(
        sectionKey: 'education',
        dialogTitle: 'Add education',
        fields: const [
          (key: 'degree', label: 'Degree', multiline: false),
          (key: 'institution', label: 'Institution', multiline: false),
          (key: 'field', label: 'Field of study', multiline: false),
          (key: 'year', label: 'Year', multiline: false),
          (key: 'grade', label: 'Grade / CGPA', multiline: false),
        ],
      ),
      children: [
        for (var i = 0; i < _list('education').length; i++)
          _listTile(
            title:
                _list('education')[i]['degree']?.toString().isNotEmpty == true
                ? _list('education')[i]['degree'].toString()
                : 'Education ${i + 1}',
            subtitle:
                '${_list('education')[i]['institution'] ?? ''} • ${_list('education')[i]['year'] ?? ''}',
            onEdit: () => _editListItem(
              sectionKey: 'education',
              dialogTitle: 'Edit education',
              fields: const [
                (key: 'degree', label: 'Degree', multiline: false),
                (key: 'institution', label: 'Institution', multiline: false),
                (key: 'field', label: 'Field of study', multiline: false),
                (key: 'year', label: 'Year', multiline: false),
                (key: 'grade', label: 'Grade / CGPA', multiline: false),
              ],
              existing: _list('education')[i],
              index: i,
            ),
            onDelete: () => _deleteListItem('education', i),
          ),
      ],
    );
  }

  Widget _skillsSection() {
    final skills = _skills();
    return _SectionCard(
      icon: Icons.tune,
      title: 'Skills',
      count: skills.length,
      children: [
        Wrap(
          spacing: 8,
          runSpacing: 8,
          children: [
            for (var i = 0; i < skills.length; i++)
              InputChip(
                label: Text(skills[i]),
                onDeleted: () => _removeSkill(i),
                deleteIconColor: AppColors.danger,
              ),
          ],
        ),
        const SizedBox(height: 12),
        Row(
          children: [
            Expanded(
              child: AppTextField(
                controller: _skillInputController,
                hint: 'Add a skill and press +',
                onSubmitted: (_) => _addSkill(),
              ),
            ),
            const SizedBox(width: 8),
            IconButton.filled(
              icon: const Icon(Icons.add),
              onPressed: _addSkill,
            ),
          ],
        ),
      ],
    );
  }

  Widget _projectsSection() {
    return _SectionCard(
      icon: Icons.folder_outlined,
      title: 'Projects',
      count: _list('projects').length,
      onAdd: () => _editListItem(
        sectionKey: 'projects',
        dialogTitle: 'Add project',
        fields: const [
          (key: 'title', label: 'Project title', multiline: false),
          (key: 'description', label: 'Description', multiline: true),
          (key: 'url', label: 'URL', multiline: false),
        ],
      ),
      children: [
        for (var i = 0; i < _list('projects').length; i++)
          _listTile(
            title: _list('projects')[i]['title']?.toString().isNotEmpty == true
                ? _list('projects')[i]['title'].toString()
                : 'Project ${i + 1}',
            subtitle: _list('projects')[i]['url']?.toString() ?? '',
            onEdit: () => _editListItem(
              sectionKey: 'projects',
              dialogTitle: 'Edit project',
              fields: const [
                (key: 'title', label: 'Project title', multiline: false),
                (key: 'description', label: 'Description', multiline: true),
                (key: 'url', label: 'URL', multiline: false),
              ],
              existing: _list('projects')[i],
              index: i,
            ),
            onDelete: () => _deleteListItem('projects', i),
          ),
      ],
    );
  }

  Widget _certificationsSection() {
    return _SectionCard(
      icon: Icons.verified_outlined,
      title: 'Certifications',
      count: _list('certifications').length,
      onAdd: () => _editListItem(
        sectionKey: 'certifications',
        dialogTitle: 'Add certification',
        fields: const [
          (key: 'name', label: 'Certification name', multiline: false),
          (key: 'organization', label: 'Organization', multiline: false),
          (key: 'year', label: 'Year', multiline: false),
        ],
      ),
      children: [
        for (var i = 0; i < _list('certifications').length; i++)
          _listTile(
            title:
                _list('certifications')[i]['name']?.toString().isNotEmpty ==
                    true
                ? _list('certifications')[i]['name'].toString()
                : 'Certification ${i + 1}',
            subtitle:
                '${_list('certifications')[i]['organization'] ?? ''} • ${_list('certifications')[i]['year'] ?? ''}',
            onEdit: () => _editListItem(
              sectionKey: 'certifications',
              dialogTitle: 'Edit certification',
              fields: const [
                (key: 'name', label: 'Certification name', multiline: false),
                (key: 'organization', label: 'Organization', multiline: false),
                (key: 'year', label: 'Year', multiline: false),
              ],
              existing: _list('certifications')[i],
              index: i,
            ),
            onDelete: () => _deleteListItem('certifications', i),
          ),
      ],
    );
  }

  Widget _themeSection() {
    return _SectionCard(
      icon: Icons.palette_outlined,
      title: 'Theme colors',
      children: [
        _ThemeColorRow(
          label: 'Primary',
          value: _theme['primary']?.toString() ?? '',
          onSelected: (c) => _setThemeColor('primary', c),
        ),
        const SizedBox(height: 14),
        _ThemeColorRow(
          label: 'Accent',
          value: _theme['accent']?.toString() ?? '',
          onSelected: (c) => _setThemeColor('accent', c),
        ),
      ],
    );
  }

  Widget _listTile({
    required String title,
    required String subtitle,
    required VoidCallback onEdit,
    required VoidCallback onDelete,
  }) {
    return Padding(
      padding: const EdgeInsets.only(bottom: 8),
      child: AppCard(
        padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 6),
        onTap: onEdit,
        child: Row(
          children: [
            Expanded(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(
                    title,
                    style: const TextStyle(
                      fontWeight: FontWeight.w600,
                      fontSize: 13,
                    ),
                    maxLines: 1,
                    overflow: TextOverflow.ellipsis,
                  ),
                  if (subtitle.trim().isNotEmpty)
                    Text(
                      subtitle,
                      style: const TextStyle(
                        fontSize: 12,
                        color: AppColors.textSecondary,
                      ),
                      maxLines: 1,
                      overflow: TextOverflow.ellipsis,
                    ),
                ],
              ),
            ),
            IconButton(
              icon: const Icon(Icons.edit_outlined, size: 18),
              onPressed: onEdit,
            ),
            IconButton(
              icon: const Icon(
                Icons.delete_outline,
                size: 18,
                color: AppColors.danger,
              ),
              onPressed: onDelete,
            ),
          ],
        ),
      ),
    );
  }
}

/// Card wrapper for an editor section with optional add button + count.
class _SectionCard extends StatelessWidget {
  const _SectionCard({
    required this.icon,
    required this.title,
    required this.children,
    this.count,
    this.onAdd,
  });

  final IconData icon;
  final String title;
  final List<Widget> children;
  final int? count;
  final VoidCallback? onAdd;

  @override
  Widget build(BuildContext context) {
    return AppCard(
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              Icon(icon, size: 18, color: AppColors.primary),
              const SizedBox(width: 8),
              Expanded(
                child: Text(
                  count != null ? '$title ($count)' : title,
                  style: const TextStyle(
                    fontWeight: FontWeight.w700,
                    fontSize: 14,
                  ),
                ),
              ),
              if (onAdd != null)
                IconButton.filledTonal(
                  tooltip: 'Add',
                  icon: const Icon(Icons.add, size: 18),
                  onPressed: onAdd,
                ),
            ],
          ),
          const SizedBox(height: 12),
          ...children,
        ],
      ),
    );
  }
}

/// Dialog for editing/adding a list item (experience, education, …).
class _ItemEditDialog extends StatefulWidget {
  const _ItemEditDialog({
    required this.title,
    required this.fields,
    required this.initial,
  });

  final String title;
  final List<({String key, String label, bool multiline})> fields;
  final Map<String, dynamic> initial;

  @override
  State<_ItemEditDialog> createState() => _ItemEditDialogState();
}

class _ItemEditDialogState extends State<_ItemEditDialog> {
  late final Map<String, TextEditingController> _controllers;

  @override
  void initState() {
    super.initState();
    _controllers = {
      for (final f in widget.fields)
        f.key: TextEditingController(
          text: widget.initial[f.key]?.toString() ?? '',
        ),
    };
  }

  @override
  void dispose() {
    for (final c in _controllers.values) {
      c.dispose();
    }
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    return AlertDialog(
      title: Text(widget.title),
      content: SingleChildScrollView(
        child: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            for (final f in widget.fields)
              Padding(
                padding: const EdgeInsets.only(bottom: 10),
                child: AppTextField(
                  controller: _controllers[f.key]!,
                  label: f.label,
                  maxLines: f.multiline ? 4 : 1,
                ),
              ),
          ],
        ),
      ),
      actions: [
        TextButton(
          onPressed: () => Navigator.pop(context),
          child: const Text('Cancel'),
        ),
        TextButton(
          onPressed: () {
            Navigator.pop(context, {
              for (final f in widget.fields)
                f.key: _controllers[f.key]!.text.trim(),
            });
          },
          child: const Text('Save'),
        ),
      ],
    );
  }
}

/// Theme color picker row: label + preset swatches + hex preview.
class _ThemeColorRow extends StatelessWidget {
  const _ThemeColorRow({
    required this.label,
    required this.value,
    required this.onSelected,
  });

  final String label;
  final String value;
  final ValueChanged<Color> onSelected;

  static const _presets = [
    '#7138E8', // brand purple
    '#3155EF', // brand blue
    '#13B8A6', // teal
    '#0F766E',
    '#1D4ED8',
    '#7C3AED',
    '#BE185D',
    '#DC2626',
    '#EA580C',
    '#CA8A04',
    '#16A34A',
    '#334155',
    '#0F172A',
  ];

  @override
  Widget build(BuildContext context) {
    final current = colorFromHex(value);
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Row(
          children: [
            Text(
              label,
              style: const TextStyle(fontSize: 13, fontWeight: FontWeight.w600),
            ),
            const SizedBox(width: 8),
            Container(
              width: 18,
              height: 18,
              decoration: BoxDecoration(
                color: current ?? AppColors.textMuted,
                shape: BoxShape.circle,
                border: Border.all(color: AppColors.border),
              ),
            ),
            const SizedBox(width: 6),
            Text(
              value.isEmpty ? '—' : value,
              style: const TextStyle(
                fontSize: 12,
                color: AppColors.textSecondary,
              ),
            ),
          ],
        ),
        const SizedBox(height: 8),
        Wrap(
          spacing: 8,
          runSpacing: 8,
          children: [
            for (final hex in _presets)
              _ColorSwatch(
                hex: hex,
                selected: value.toUpperCase() == hex.toUpperCase(),
                onTap: () {
                  final c = colorFromHex(hex);
                  if (c != null) onSelected(c);
                },
              ),
          ],
        ),
      ],
    );
  }
}

class _ColorSwatch extends StatelessWidget {
  const _ColorSwatch({
    required this.hex,
    required this.selected,
    required this.onTap,
  });

  final String hex;
  final bool selected;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) {
    final color = colorFromHex(hex) ?? AppColors.textMuted;
    return GestureDetector(
      onTap: onTap,
      child: Container(
        width: 32,
        height: 32,
        decoration: BoxDecoration(
          color: color,
          shape: BoxShape.circle,
          border: Border.all(
            color: selected ? AppColors.textPrimary : AppColors.border,
            width: selected ? 3 : 1,
          ),
        ),
        child: selected
            ? const Icon(Icons.check, size: 16, color: Colors.white)
            : null,
      ),
    );
  }
}
