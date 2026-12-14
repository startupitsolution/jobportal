import 'package:flutter/material.dart';
import 'package:intl/intl.dart';
import 'package:provider/provider.dart';

import '../../core/auth/auth_state.dart';
import '../../core/theme/app_theme.dart';
import '../../core/widgets/app_widgets.dart';
import 'candidate_widgets.dart';

/// Candidate profile sub-resources: experience, education, projects,
/// certifications, languages, career preferences and privacy settings.
///
/// Endpoints (all under `candidate/`):
///  - GET    profile
///  - POST/PUT/DELETE profile/experience[/{id}]
///  - POST/PUT/DELETE profile/education[/{id}]
///  - POST/PUT/DELETE profile/projects|certifications|languages[/{id}]
///  - PUT    profile/preferences
///  - PUT    profile/privacy
class ProfileSectionsScreen extends StatefulWidget {
  const ProfileSectionsScreen({super.key});

  @override
  State<ProfileSectionsScreen> createState() => _ProfileSectionsScreenState();
}

class _ProfileSectionsScreenState extends State<ProfileSectionsScreen> {
  Map<String, dynamic>? _profile;
  Object? _error;
  bool _loading = true;

  // Master data for the preferences picker.
  List<Map<String, dynamic>> _jobTypes = [];
  List<Map<String, dynamic>> _workModes = [];
  List<Map<String, dynamic>> _industries = [];
  List<Map<String, dynamic>> _categories = [];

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
      final data = asMap(await auth.api.get('candidate/profile', token: token));
      if (!mounted) return;
      setState(() => _profile = asMap(data['profile']));
    } catch (e) {
      if (!mounted) return;
      setState(() {
        _error = e;
        _loading = false;
      });
      return;
    }

    // Master data is best-effort; the sections still work without it.
    try {
      final md = asMap(await auth.api.get('master-data'));
      final cats = await auth.api.get('categories');
      if (!mounted) return;
      setState(() {
        _jobTypes = asMapList(md['job_types']);
        _workModes = asMapList(md['work_modes']);
        _industries = asMapList(md['industries']);
        _categories = asMapList(cats);
      });
    } catch (_) {
      /* preferences pickers will just be empty */
    }
    if (mounted) setState(() => _loading = false);
  }

  Future<void> _reload() async {
    await _load();
  }

  // ── Shared helpers ──────────────────────────────────────────────

  int? _idOf(Map<String, dynamic> item) {
    final id = item['id'];
    if (id is num) return id.toInt();
    return int.tryParse('$id');
  }

  String _dateRange(
    Map<String, dynamic> item, {
    String start = 'start_date',
    String end = 'end_date',
    String current = 'is_current',
  }) {
    final s = fmtDate(item[start]);
    final e = item[current] == true || item[current] == 1
        ? 'Present'
        : fmtDate(item[end]);
    if (s.isEmpty && e.isEmpty) return '';
    if (e == 'Present') return '$s – Present';
    if (s.isEmpty) return e;
    return e.isEmpty ? s : '$s – $e';
  }

  Future<bool> _confirmDelete(String what) async {
    final confirmed = await showDialog<bool>(
      context: context,
      builder: (ctx) => AlertDialog(
        title: const Text('Delete?'),
        content: Text('$what will be permanently removed.'),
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
    return confirmed == true;
  }

  Future<void> _deleteEntry(
    String path,
    String label,
    Map<String, dynamic> item,
  ) async {
    final id = _idOf(item);
    if (id == null) return;
    if (!await _confirmDelete(label)) return;
    if (!mounted) return;
    try {
      await context.read<AuthState>().api.delete(
        '$path/$id',
        token: context.read<AuthState>().token,
      );
      if (!mounted) return;
      showSuccess(context, '$label removed.');
      _reload();
    } catch (e) {
      if (mounted) showApiError(context, e);
    }
  }

  /// Opens a modal bottom-sheet form. Returns true when the item was saved.
  Future<bool?> _openSheet(Widget form) {
    return showModalBottomSheet<bool>(
      context: context,
      isScrollControlled: true,
      builder: (_) => form,
    );
  }

  Widget _itemCard({
    required String title,
    String? subtitle,
    String? badge,
    required VoidCallback onEdit,
    required VoidCallback onDelete,
  }) {
    return Padding(
      padding: const EdgeInsets.only(bottom: 10),
      child: AppCard(
        padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 6),
        child: Row(
          children: [
            Expanded(
              child: InkWell(
                onTap: onEdit,
                child: Padding(
                  padding: const EdgeInsets.symmetric(vertical: 8),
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
                              maxLines: 1,
                              overflow: TextOverflow.ellipsis,
                            ),
                          ),
                          if (badge != null && badge.isNotEmpty) ...[
                            const SizedBox(width: 8),
                            StatusBadge(status: badge),
                          ],
                        ],
                      ),
                      if (subtitle != null && subtitle.isNotEmpty) ...[
                        const SizedBox(height: 3),
                        Text(
                          subtitle,
                          style: const TextStyle(
                            fontSize: 12,
                            color: AppColors.textSecondary,
                          ),
                          maxLines: 2,
                          overflow: TextOverflow.ellipsis,
                        ),
                      ],
                    ],
                  ),
                ),
              ),
            ),
            IconButton(
              icon: const Icon(Icons.edit_outlined, size: 20),
              color: AppColors.primary,
              tooltip: 'Edit',
              onPressed: onEdit,
            ),
            IconButton(
              icon: const Icon(Icons.delete_outline, size: 20),
              color: AppColors.danger,
              tooltip: 'Delete',
              onPressed: onDelete,
            ),
          ],
        ),
      ),
    );
  }

  Widget _section({
    required String title,
    required VoidCallback onAdd,
    required List<Widget> items,
  }) {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        SectionHeader(title: title, action: 'Add', onAction: onAdd),
        if (items.isEmpty)
          const AppCard(
            child: Text(
              'Nothing added yet.',
              style: TextStyle(color: AppColors.textSecondary, fontSize: 13),
            ),
          )
        else
          ...items,
        const SizedBox(height: 16),
      ],
    );
  }

  // ── Build ───────────────────────────────────────────────────────

  @override
  Widget build(BuildContext context) {
    final profile = _profile ?? const <String, dynamic>{};

    return Scaffold(
      appBar: AppBar(title: const Text('Profile details')),
      body: _loading
          ? const LoadingView(message: 'Loading profile…')
          : _error != null && _profile == null
          ? ErrorView(error: _error!, onRetry: _load)
          : RefreshIndicator(
              onRefresh: _load,
              child: ListView(
                padding: const EdgeInsets.all(16),
                children: [
                  _experienceSection(profile),
                  _educationSection(profile),
                  _relationSection(
                    profile,
                    title: 'Projects',
                    relation: 'projects',
                    singular: 'project',
                  ),
                  _relationSection(
                    profile,
                    title: 'Certifications',
                    relation: 'certifications',
                    singular: 'certification',
                  ),
                  _relationSection(
                    profile,
                    title: 'Languages',
                    relation: 'languages',
                    singular: 'language',
                  ),
                  _preferencesSection(profile),
                  _privacySection(profile),
                  const SizedBox(height: 24),
                ],
              ),
            ),
    );
  }

  // ── Experience ──────────────────────────────────────────────────

  Widget _experienceSection(Map<String, dynamic> profile) {
    final items = asMapList(profile['experiences']);
    return _section(
      title: 'Experience',
      onAdd: () => _openExperience(null),
      items: items
          .map(
            (e) => _itemCard(
              title: e['job_title']?.toString() ?? 'Experience',
              subtitle: [
                e['company_name'],
                if ((e['location']?.toString() ?? '').isNotEmpty) e['location'],
                _dateRange(e),
              ].where((p) => p != null && '$p'.isNotEmpty).join(' • '),
              badge: e['employment_type']?.toString(),
              onEdit: () => _openExperience(e),
              onDelete: () => _deleteEntry(
                'candidate/profile/experience',
                'This experience',
                e,
              ),
            ),
          )
          .toList(),
    );
  }

  Future<void> _openExperience(Map<String, dynamic>? item) async {
    final saved = await _openSheet(_ExperienceForm(item: item));
    if (saved == true) _reload();
  }

  // ── Education ───────────────────────────────────────────────────

  Widget _educationSection(Map<String, dynamic> profile) {
    final items = asMapList(profile['educations']);
    return _section(
      title: 'Education',
      onAdd: () => _openEducation(null),
      items: items
          .map(
            (e) => _itemCard(
              title: e['degree']?.toString() ?? 'Education',
              subtitle: [
                e['institution'],
                e['field_of_study'],
                if (e['start_year'] != null || e['end_year'] != null)
                  '${e['start_year'] ?? ''} – ${e['end_year'] ?? 'Present'}',
              ].where((p) => p != null && '$p'.isNotEmpty).join(' • '),
              badge: e['grade']?.toString(),
              onEdit: () => _openEducation(e),
              onDelete: () => _deleteEntry(
                'candidate/profile/education',
                'This education',
                e,
              ),
            ),
          )
          .toList(),
    );
  }

  Future<void> _openEducation(Map<String, dynamic>? item) async {
    final saved = await _openSheet(_EducationForm(item: item));
    if (saved == true) _reload();
  }

  // ── Projects / Certifications / Languages ───────────────────────

  Widget _relationSection(
    Map<String, dynamic> profile, {
    required String title,
    required String relation,
    required String singular,
  }) {
    final items = asMapList(profile[relation]);
    return _section(
      title: title,
      onAdd: () => _openRelationForm(relation, null),
      items: items
          .map(
            (e) => _itemCard(
              title: _relationTitle(relation, e),
              subtitle: _relationSubtitle(relation, e),
              badge: _relationBadge(relation, e),
              onEdit: () => _openRelationForm(relation, e),
              onDelete: () => _deleteEntry(
                'candidate/profile/$relation',
                'This $singular',
                e,
              ),
            ),
          )
          .toList(),
    );
  }

  String _relationTitle(String relation, Map<String, dynamic> e) {
    switch (relation) {
      case 'projects':
        return e['title']?.toString() ?? 'Project';
      case 'certifications':
        return e['name']?.toString() ?? 'Certification';
      case 'languages':
        return e['language']?.toString() ?? 'Language';
      default:
        return 'Item';
    }
  }

  String _relationSubtitle(String relation, Map<String, dynamic> e) {
    switch (relation) {
      case 'projects':
        return [
          e['technologies'],
          if ((e['project_url']?.toString() ?? '').isNotEmpty) e['project_url'],
          _dateRange(e),
        ].where((p) => p != null && '$p'.isNotEmpty).join(' • ');
      case 'certifications':
        return [
          e['issuing_organization'],
          if (e['issue_date'] != null || e['expiry_date'] != null)
            '${fmtDate(e['issue_date'])} – ${fmtDate(e['expiry_date'])}',
        ].where((p) => p != null && '$p'.isNotEmpty).join(' • ');
      case 'languages':
        return '';
      default:
        return '';
    }
  }

  String? _relationBadge(String relation, Map<String, dynamic> e) {
    if (relation == 'languages') {
      final p = e['proficiency']?.toString();
      return (p == null || p.isEmpty) ? null : p;
    }
    return null;
  }

  Future<void> _openRelationForm(
    String relation,
    Map<String, dynamic>? item,
  ) async {
    final Widget form;
    switch (relation) {
      case 'projects':
        form = _ProjectForm(item: item);
        break;
      case 'certifications':
        form = _CertificationForm(item: item);
        break;
      case 'languages':
        form = _LanguageForm(item: item);
        break;
      default:
        return;
    }
    final saved = await _openSheet(form);
    if (saved == true) _reload();
  }

  // ── Career preferences ──────────────────────────────────────────

  Widget _preferencesSection(Map<String, dynamic> profile) {
    final prefs = asMap(profile['preferences']);
    final summary = [
      if (_idSet(prefs['job_types']).isNotEmpty)
        '${_idSet(prefs['job_types']).length} job types',
      if (_idSet(prefs['work_modes']).isNotEmpty)
        '${_idSet(prefs['work_modes']).length} work modes',
      if (_idSet(prefs['preferred_categories']).isNotEmpty)
        '${_idSet(prefs['preferred_categories']).length} categories',
      if (_idSet(prefs['preferred_industries']).isNotEmpty)
        '${_idSet(prefs['preferred_industries']).length} industries',
      prefs['alert_frequency']?.toString(),
    ].where((s) => s != null && s.isNotEmpty).join(' • ');

    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        SectionHeader(
          title: 'Career preferences',
          action: 'Edit',
          onAction: () => _openPreferences(profile),
        ),
        AppCard(
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              const Text(
                'Job types, work modes, industries and alert frequency.',
                style: TextStyle(fontSize: 13, color: AppColors.textSecondary),
              ),
              if (summary.isNotEmpty) ...[
                const SizedBox(height: 8),
                Text(summary, style: const TextStyle(fontSize: 12)),
              ],
            ],
          ),
        ),
        const SizedBox(height: 16),
      ],
    );
  }

  Future<void> _openPreferences(Map<String, dynamic> profile) async {
    final saved = await _openSheet(
      _PreferencesSheet(
        initial: asMap(profile['preferences']),
        jobTypes: _jobTypes,
        workModes: _workModes,
        industries: _industries,
        categories: _categories,
      ),
    );
    if (saved == true) _reload();
  }

  // ── Privacy & visibility ────────────────────────────────────────

  Widget _privacySection(Map<String, dynamic> profile) {
    String label(String v) => v.isEmpty
        ? 'Default'
        : v
              .replaceAll('_', ' ')
              .split(' ')
              .map((w) => w.isEmpty ? '' : w[0].toUpperCase() + w.substring(1))
              .join(' ');

    final visibility = profile['profile_visibility']?.toString() ?? '';
    final showContact = _boolVal(profile['show_contact']);
    final showResume = _boolVal(profile['show_resume']);
    final searchable = _boolVal(profile['searchable']);

    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        SectionHeader(
          title: 'Privacy & visibility',
          action: 'Edit',
          onAction: () => _openPrivacy(profile),
        ),
        AppCard(
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              InfoRow(label: 'Visibility', value: label(visibility)),
              InfoRow(label: 'Show contact', value: showContact ? 'Yes' : 'No'),
              InfoRow(label: 'Show resume', value: showResume ? 'Yes' : 'No'),
              InfoRow(label: 'Searchable', value: searchable ? 'Yes' : 'No'),
            ],
          ),
        ),
        const SizedBox(height: 16),
      ],
    );
  }

  Future<void> _openPrivacy(Map<String, dynamic> profile) async {
    final saved = await _openSheet(_PrivacySheet(profile: profile));
    if (saved == true) _reload();
  }
}

// ════════════════════════════════════════════════════════════════════
// Shared form helpers
// ════════════════════════════════════════════════════════════════════

bool _boolVal(dynamic v) => v == true || v == 1 || v == '1' || v == 'true';

Set<int> _idSet(dynamic v) {
  if (v is! List) return {};
  return v
      .map((e) => e is num ? e.toInt() : int.tryParse('$e') ?? -1)
      .where((e) => e >= 0)
      .toSet();
}

String? _required(String? v) =>
    (v == null || v.trim().isEmpty) ? 'Required' : null;

String? _urlOrEmpty(String? v) {
  if (v == null || v.trim().isEmpty) return null;
  final uri = Uri.tryParse(v.trim());
  if (uri == null || !uri.hasScheme) return 'Enter a valid URL';
  return null;
}

String _iso(DateTime? d) => d == null ? '' : DateFormat('yyyy-MM-dd').format(d);

DateTime? _parseDate(dynamic v) {
  if (v == null) return null;
  return DateTime.tryParse(v.toString());
}

/// Read-only date field that opens a date picker.
class _DateField extends StatelessWidget {
  const _DateField({
    required this.label,
    required this.value,
    required this.onChanged,
  });

  final String label;
  final DateTime? value;
  final ValueChanged<DateTime?> onChanged;

  Future<void> _pick(BuildContext context) async {
    final now = DateTime.now();
    final picked = await showDatePicker(
      context: context,
      initialDate: value ?? now,
      firstDate: DateTime(1950),
      lastDate: DateTime(now.year + 20),
    );
    if (picked != null) onChanged(picked);
  }

  @override
  Widget build(BuildContext context) {
    return InkWell(
      onTap: () => _pick(context),
      borderRadius: BorderRadius.circular(8),
      child: InputDecorator(
        decoration: InputDecoration(
          labelText: label,
          suffixIcon: const Icon(
            Icons.calendar_today_outlined,
            size: 18,
            color: AppColors.textMuted,
          ),
        ),
        child: Text(
          value == null ? 'Select date' : DateFormat('d MMM y').format(value!),
          style: TextStyle(
            fontSize: 14,
            color: value == null ? AppColors.textMuted : null,
          ),
        ),
      ),
    );
  }
}

/// Bottom-sheet scaffold shared by all sub-resource forms.
class _SheetForm extends StatelessWidget {
  const _SheetForm({
    required this.title,
    required this.child,
    required this.submitLabel,
    required this.saving,
    required this.onSubmit,
    this.formKey,
  });

  final String title;
  final Widget child;
  final String submitLabel;
  final bool saving;
  final VoidCallback onSubmit;
  final GlobalKey<FormState>? formKey;

  @override
  Widget build(BuildContext context) {
    return Padding(
      padding: EdgeInsets.only(
        left: 16,
        right: 16,
        top: 16,
        bottom: MediaQuery.of(context).viewInsets.bottom + 16,
      ),
      child: SingleChildScrollView(
        child: Form(
          key: formKey,
          child: Column(
            mainAxisSize: MainAxisSize.min,
            crossAxisAlignment: CrossAxisAlignment.stretch,
            children: [
              Text(
                title,
                style: const TextStyle(
                  fontSize: 18,
                  fontWeight: FontWeight.w800,
                ),
              ),
              const SizedBox(height: 16),
              child,
              const SizedBox(height: 8),
              AppButton(
                label: submitLabel,
                loading: saving,
                onPressed: onSubmit,
              ),
              const SizedBox(height: 8),
            ],
          ),
        ),
      ),
    );
  }
}

// ════════════════════════════════════════════════════════════════════
// Experience form
// ════════════════════════════════════════════════════════════════════

class _ExperienceForm extends StatefulWidget {
  const _ExperienceForm({this.item});

  final Map<String, dynamic>? item;

  @override
  State<_ExperienceForm> createState() => _ExperienceFormState();
}

class _ExperienceFormState extends State<_ExperienceForm> {
  final _formKey = GlobalKey<FormState>();
  late final TextEditingController _title;
  late final TextEditingController _company;
  late final TextEditingController _location;
  late final TextEditingController _description;
  String? _employmentType;
  DateTime? _start;
  DateTime? _end;
  bool _isCurrent = false;
  bool _saving = false;

  static const _types = [
    'full-time',
    'part-time',
    'contract',
    'internship',
    'freelance',
    'temporary',
  ];

  bool get _editing => widget.item != null;

  @override
  void initState() {
    super.initState();
    final e = widget.item ?? const {};
    _title = TextEditingController(text: e['job_title']?.toString() ?? '');
    _company = TextEditingController(text: e['company_name']?.toString() ?? '');
    _location = TextEditingController(text: e['location']?.toString() ?? '');
    _description = TextEditingController(
      text: e['description']?.toString() ?? '',
    );
    final et = e['employment_type']?.toString();
    _employmentType = _types.contains(et) ? et : null;
    _start = _parseDate(e['start_date']);
    _end = _parseDate(e['end_date']);
    _isCurrent = _boolVal(e['is_current']);
  }

  @override
  void dispose() {
    _title.dispose();
    _company.dispose();
    _location.dispose();
    _description.dispose();
    super.dispose();
  }

  Future<void> _submit() async {
    if (!(_formKey.currentState?.validate() ?? false)) return;
    if (_start == null) {
      showApiError(context, Exception('Start date is required.'));
      return;
    }
    setState(() => _saving = true);
    final auth = context.read<AuthState>();
    final token = auth.token;
    if (token == null) return;
    final id = widget.item?['id'];
    final path = id == null
        ? 'candidate/profile/experience'
        : 'candidate/profile/experience/$id';
    try {
      final body = {
        'job_title': _title.text.trim(),
        'company_name': _company.text.trim(),
        'location': _location.text.trim(),
        if (_employmentType != null) 'employment_type': _employmentType,
        'start_date': _iso(_start),
        'is_current': _isCurrent,
        'description': _description.text.trim(),
        // null clears the end date; backend forces null when is_current.
        'end_date': (!_isCurrent && _end != null) ? _iso(_end) : null,
      };
      if (_editing) {
        await auth.api.put(path, body, token: token);
      } else {
        await auth.api.post(path, body, token: token);
      }
      if (!mounted) return;
      Navigator.pop(context, true);
    } catch (e) {
      if (mounted) {
        setState(() => _saving = false);
        showApiError(context, e);
      }
    }
  }

  @override
  Widget build(BuildContext context) {
    return _SheetForm(
      formKey: _formKey,
      title: _editing ? 'Edit experience' : 'Add experience',
      submitLabel: _editing ? 'Save changes' : 'Add experience',
      saving: _saving,
      onSubmit: _submit,
      child: Column(
        children: [
          AppTextField(
            controller: _title,
            label: 'Job title',
            validator: _required,
          ),
          const SizedBox(height: 12),
          AppTextField(
            controller: _company,
            label: 'Company',
            validator: _required,
          ),
          const SizedBox(height: 12),
          AppTextField(controller: _location, label: 'Location'),
          const SizedBox(height: 12),
          DropdownButtonFormField<String>(
            initialValue: _employmentType,
            decoration: const InputDecoration(labelText: 'Employment type'),
            items: _types
                .map(
                  (t) => DropdownMenuItem(
                    value: t,
                    child: Text(
                      t
                          .replaceAll('-', ' ')
                          .split(' ')
                          .map(
                            (w) => w.isEmpty
                                ? ''
                                : w[0].toUpperCase() + w.substring(1),
                          )
                          .join(' '),
                    ),
                  ),
                )
                .toList(),
            onChanged: (v) => setState(() => _employmentType = v),
          ),
          const SizedBox(height: 12),
          _DateField(
            label: 'Start date',
            value: _start,
            onChanged: (d) => setState(() => _start = d),
          ),
          const SizedBox(height: 12),
          SwitchListTile(
            contentPadding: EdgeInsets.zero,
            title: const Text(
              'I currently work here',
              style: TextStyle(fontSize: 14),
            ),
            value: _isCurrent,
            onChanged: (v) => setState(() {
              _isCurrent = v;
              if (v) _end = null;
            }),
          ),
          if (!_isCurrent) ...[
            _DateField(
              label: 'End date',
              value: _end,
              onChanged: (d) => setState(() => _end = d),
            ),
            const SizedBox(height: 12),
          ],
          AppTextField(
            controller: _description,
            label: 'Description',
            hint: 'What did you do in this role?',
            maxLines: 4,
          ),
        ],
      ),
    );
  }
}

// ════════════════════════════════════════════════════════════════════
// Education form
// ════════════════════════════════════════════════════════════════════

class _EducationForm extends StatefulWidget {
  const _EducationForm({this.item});

  final Map<String, dynamic>? item;

  @override
  State<_EducationForm> createState() => _EducationFormState();
}

class _EducationFormState extends State<_EducationForm> {
  final _formKey = GlobalKey<FormState>();
  late final TextEditingController _degree;
  late final TextEditingController _institution;
  late final TextEditingController _field;
  late final TextEditingController _grade;
  late final TextEditingController _startYear;
  late final TextEditingController _endYear;
  late final TextEditingController _description;
  bool _saving = false;

  bool get _editing => widget.item != null;

  @override
  void initState() {
    super.initState();
    final e = widget.item ?? const {};
    _degree = TextEditingController(text: e['degree']?.toString() ?? '');
    _institution = TextEditingController(
      text: e['institution']?.toString() ?? '',
    );
    _field = TextEditingController(text: e['field_of_study']?.toString() ?? '');
    _grade = TextEditingController(text: e['grade']?.toString() ?? '');
    _startYear = TextEditingController(text: e['start_year']?.toString() ?? '');
    _endYear = TextEditingController(text: e['end_year']?.toString() ?? '');
    _description = TextEditingController(
      text: e['description']?.toString() ?? '',
    );
  }

  @override
  void dispose() {
    _degree.dispose();
    _institution.dispose();
    _field.dispose();
    _grade.dispose();
    _startYear.dispose();
    _endYear.dispose();
    _description.dispose();
    super.dispose();
  }

  String? _year(String? v) {
    if (v == null || v.trim().isEmpty) return null;
    final y = int.tryParse(v.trim());
    if (y == null || y < 1950 || y > DateTime.now().year + 10) {
      return 'Enter a valid year';
    }
    return null;
  }

  Future<void> _submit() async {
    if (!(_formKey.currentState?.validate() ?? false)) return;
    setState(() => _saving = true);
    final auth = context.read<AuthState>();
    final token = auth.token;
    if (token == null) return;
    final id = widget.item?['id'];
    final path = id == null
        ? 'candidate/profile/education'
        : 'candidate/profile/education/$id';
    try {
      final body = {
        'degree': _degree.text.trim(),
        'institution': _institution.text.trim(),
        if (_field.text.trim().isNotEmpty) 'field_of_study': _field.text.trim(),
        if (_grade.text.trim().isNotEmpty) 'grade': _grade.text.trim(),
        if (_startYear.text.trim().isNotEmpty)
          'start_year': int.parse(_startYear.text.trim()),
        if (_endYear.text.trim().isNotEmpty)
          'end_year': int.parse(_endYear.text.trim()),
        if (_description.text.trim().isNotEmpty)
          'description': _description.text.trim(),
      };
      if (_editing) {
        await auth.api.put(path, body, token: token);
      } else {
        await auth.api.post(path, body, token: token);
      }
      if (!mounted) return;
      Navigator.pop(context, true);
    } catch (e) {
      if (mounted) {
        setState(() => _saving = false);
        showApiError(context, e);
      }
    }
  }

  @override
  Widget build(BuildContext context) {
    return _SheetForm(
      formKey: _formKey,
      title: _editing ? 'Edit education' : 'Add education',
      submitLabel: _editing ? 'Save changes' : 'Add education',
      saving: _saving,
      onSubmit: _submit,
      child: Column(
        children: [
          AppTextField(
            controller: _degree,
            label: 'Degree',
            hint: 'e.g. B.Tech Computer Science',
            validator: _required,
          ),
          const SizedBox(height: 12),
          AppTextField(
            controller: _institution,
            label: 'Institution',
            validator: _required,
          ),
          const SizedBox(height: 12),
          AppTextField(
            controller: _field,
            label: 'Field of study',
            hint: 'e.g. Computer Science',
          ),
          const SizedBox(height: 12),
          Row(
            children: [
              Expanded(
                child: AppTextField(
                  controller: _startYear,
                  label: 'Start year',
                  keyboardType: TextInputType.number,
                  validator: _year,
                ),
              ),
              const SizedBox(width: 12),
              Expanded(
                child: AppTextField(
                  controller: _endYear,
                  label: 'End year',
                  keyboardType: TextInputType.number,
                  validator: _year,
                ),
              ),
            ],
          ),
          const SizedBox(height: 12),
          AppTextField(controller: _grade, label: 'Grade / CGPA'),
          const SizedBox(height: 12),
          AppTextField(
            controller: _description,
            label: 'Description',
            maxLines: 3,
          ),
        ],
      ),
    );
  }
}

// ════════════════════════════════════════════════════════════════════
// Projects / Certifications / Languages forms
// ════════════════════════════════════════════════════════════════════

class _ProjectForm extends StatefulWidget {
  const _ProjectForm({this.item});

  final Map<String, dynamic>? item;

  @override
  State<_ProjectForm> createState() => _ProjectFormState();
}

class _ProjectFormState extends State<_ProjectForm> {
  final _formKey = GlobalKey<FormState>();
  late final TextEditingController _title;
  late final TextEditingController _description;
  late final TextEditingController _url;
  late final TextEditingController _tech;
  DateTime? _start;
  DateTime? _end;
  bool _saving = false;

  bool get _editing => widget.item != null;

  @override
  void initState() {
    super.initState();
    final e = widget.item ?? const {};
    _title = TextEditingController(text: e['title']?.toString() ?? '');
    _description = TextEditingController(
      text: e['description']?.toString() ?? '',
    );
    _url = TextEditingController(text: e['project_url']?.toString() ?? '');
    _tech = TextEditingController(text: e['technologies']?.toString() ?? '');
    _start = _parseDate(e['start_date']);
    _end = _parseDate(e['end_date']);
  }

  @override
  void dispose() {
    _title.dispose();
    _description.dispose();
    _url.dispose();
    _tech.dispose();
    super.dispose();
  }

  Future<void> _submit() async {
    if (!(_formKey.currentState?.validate() ?? false)) return;
    setState(() => _saving = true);
    final auth = context.read<AuthState>();
    final token = auth.token;
    if (token == null) return;
    final id = widget.item?['id'];
    final path = id == null
        ? 'candidate/profile/projects'
        : 'candidate/profile/projects/$id';
    try {
      final body = {
        'title': _title.text.trim(),
        if (_description.text.trim().isNotEmpty)
          'description': _description.text.trim(),
        if (_url.text.trim().isNotEmpty) 'project_url': _url.text.trim(),
        if (_tech.text.trim().isNotEmpty) 'technologies': _tech.text.trim(),
        if (_start != null) 'start_date': _iso(_start),
        if (_end != null) 'end_date': _iso(_end),
      };
      if (_editing) {
        await auth.api.put(path, body, token: token);
      } else {
        await auth.api.post(path, body, token: token);
      }
      if (!mounted) return;
      Navigator.pop(context, true);
    } catch (e) {
      if (mounted) {
        setState(() => _saving = false);
        showApiError(context, e);
      }
    }
  }

  @override
  Widget build(BuildContext context) {
    return _SheetForm(
      formKey: _formKey,
      title: _editing ? 'Edit project' : 'Add project',
      submitLabel: _editing ? 'Save changes' : 'Add project',
      saving: _saving,
      onSubmit: _submit,
      child: Column(
        children: [
          AppTextField(
            controller: _title,
            label: 'Project title',
            validator: _required,
          ),
          const SizedBox(height: 12),
          AppTextField(
            controller: _description,
            label: 'Description',
            maxLines: 4,
          ),
          const SizedBox(height: 12),
          AppTextField(
            controller: _url,
            label: 'Project URL',
            keyboardType: TextInputType.url,
            validator: _urlOrEmpty,
          ),
          const SizedBox(height: 12),
          AppTextField(
            controller: _tech,
            label: 'Technologies',
            hint: 'e.g. Flutter, Firebase, REST',
          ),
          const SizedBox(height: 12),
          Row(
            children: [
              Expanded(
                child: _DateField(
                  label: 'Start date',
                  value: _start,
                  onChanged: (d) => setState(() => _start = d),
                ),
              ),
              const SizedBox(width: 12),
              Expanded(
                child: _DateField(
                  label: 'End date',
                  value: _end,
                  onChanged: (d) => setState(() => _end = d),
                ),
              ),
            ],
          ),
        ],
      ),
    );
  }
}

class _CertificationForm extends StatefulWidget {
  const _CertificationForm({this.item});

  final Map<String, dynamic>? item;

  @override
  State<_CertificationForm> createState() => _CertificationFormState();
}

class _CertificationFormState extends State<_CertificationForm> {
  final _formKey = GlobalKey<FormState>();
  late final TextEditingController _name;
  late final TextEditingController _org;
  late final TextEditingController _credentialId;
  late final TextEditingController _credentialUrl;
  DateTime? _issueDate;
  DateTime? _expiryDate;
  bool _saving = false;

  bool get _editing => widget.item != null;

  @override
  void initState() {
    super.initState();
    final e = widget.item ?? const {};
    _name = TextEditingController(text: e['name']?.toString() ?? '');
    _org = TextEditingController(
      text: e['issuing_organization']?.toString() ?? '',
    );
    _credentialId = TextEditingController(
      text: e['credential_id']?.toString() ?? '',
    );
    _credentialUrl = TextEditingController(
      text: e['credential_url']?.toString() ?? '',
    );
    _issueDate = _parseDate(e['issue_date']);
    _expiryDate = _parseDate(e['expiry_date']);
  }

  @override
  void dispose() {
    _name.dispose();
    _org.dispose();
    _credentialId.dispose();
    _credentialUrl.dispose();
    super.dispose();
  }

  Future<void> _submit() async {
    if (!(_formKey.currentState?.validate() ?? false)) return;
    setState(() => _saving = true);
    final auth = context.read<AuthState>();
    final token = auth.token;
    if (token == null) return;
    final id = widget.item?['id'];
    final path = id == null
        ? 'candidate/profile/certifications'
        : 'candidate/profile/certifications/$id';
    try {
      final body = {
        'name': _name.text.trim(),
        if (_org.text.trim().isNotEmpty)
          'issuing_organization': _org.text.trim(),
        if (_credentialId.text.trim().isNotEmpty)
          'credential_id': _credentialId.text.trim(),
        if (_credentialUrl.text.trim().isNotEmpty)
          'credential_url': _credentialUrl.text.trim(),
        if (_issueDate != null) 'issue_date': _iso(_issueDate),
        if (_expiryDate != null) 'expiry_date': _iso(_expiryDate),
      };
      if (_editing) {
        await auth.api.put(path, body, token: token);
      } else {
        await auth.api.post(path, body, token: token);
      }
      if (!mounted) return;
      Navigator.pop(context, true);
    } catch (e) {
      if (mounted) {
        setState(() => _saving = false);
        showApiError(context, e);
      }
    }
  }

  @override
  Widget build(BuildContext context) {
    return _SheetForm(
      formKey: _formKey,
      title: _editing ? 'Edit certification' : 'Add certification',
      submitLabel: _editing ? 'Save changes' : 'Add certification',
      saving: _saving,
      onSubmit: _submit,
      child: Column(
        children: [
          AppTextField(
            controller: _name,
            label: 'Certification name',
            hint: 'e.g. AWS Certified Developer',
            validator: _required,
          ),
          const SizedBox(height: 12),
          AppTextField(
            controller: _org,
            label: 'Issuing organization',
            hint: 'e.g. Amazon Web Services',
          ),
          const SizedBox(height: 12),
          AppTextField(controller: _credentialId, label: 'Credential ID'),
          const SizedBox(height: 12),
          AppTextField(
            controller: _credentialUrl,
            label: 'Credential URL',
            keyboardType: TextInputType.url,
            validator: _urlOrEmpty,
          ),
          const SizedBox(height: 12),
          Row(
            children: [
              Expanded(
                child: _DateField(
                  label: 'Issue date',
                  value: _issueDate,
                  onChanged: (d) => setState(() => _issueDate = d),
                ),
              ),
              const SizedBox(width: 12),
              Expanded(
                child: _DateField(
                  label: 'Expiry date',
                  value: _expiryDate,
                  onChanged: (d) => setState(() => _expiryDate = d),
                ),
              ),
            ],
          ),
        ],
      ),
    );
  }
}

class _LanguageForm extends StatefulWidget {
  const _LanguageForm({this.item});

  final Map<String, dynamic>? item;

  @override
  State<_LanguageForm> createState() => _LanguageFormState();
}

class _LanguageFormState extends State<_LanguageForm> {
  final _formKey = GlobalKey<FormState>();
  late final TextEditingController _language;
  String _proficiency = 'intermediate';
  bool _saving = false;

  static const _proficiencies = [
    'beginner',
    'intermediate',
    'advanced',
    'expert',
  ];

  bool get _editing => widget.item != null;

  @override
  void initState() {
    super.initState();
    final e = widget.item ?? const {};
    _language = TextEditingController(text: e['language']?.toString() ?? '');
    final p = e['proficiency']?.toString();
    if (_proficiencies.contains(p)) _proficiency = p!;
  }

  @override
  void dispose() {
    _language.dispose();
    super.dispose();
  }

  Future<void> _submit() async {
    if (!(_formKey.currentState?.validate() ?? false)) return;
    setState(() => _saving = true);
    final auth = context.read<AuthState>();
    final token = auth.token;
    if (token == null) return;
    final id = widget.item?['id'];
    final path = id == null
        ? 'candidate/profile/languages'
        : 'candidate/profile/languages/$id';
    try {
      final body = {
        'language': _language.text.trim(),
        'proficiency': _proficiency,
      };
      if (_editing) {
        await auth.api.put(path, body, token: token);
      } else {
        await auth.api.post(path, body, token: token);
      }
      if (!mounted) return;
      Navigator.pop(context, true);
    } catch (e) {
      if (mounted) {
        setState(() => _saving = false);
        showApiError(context, e);
      }
    }
  }

  @override
  Widget build(BuildContext context) {
    return _SheetForm(
      formKey: _formKey,
      title: _editing ? 'Edit language' : 'Add language',
      submitLabel: _editing ? 'Save changes' : 'Add language',
      saving: _saving,
      onSubmit: _submit,
      child: Column(
        children: [
          AppTextField(
            controller: _language,
            label: 'Language',
            hint: 'e.g. English, Hindi, Spanish',
            validator: _required,
          ),
          const SizedBox(height: 12),
          DropdownButtonFormField<String>(
            initialValue: _proficiency,
            decoration: const InputDecoration(labelText: 'Proficiency'),
            items: _proficiencies
                .map(
                  (p) => DropdownMenuItem(
                    value: p,
                    child: Text(p[0].toUpperCase() + p.substring(1)),
                  ),
                )
                .toList(),
            onChanged: (v) =>
                setState(() => _proficiency = v ?? 'intermediate'),
          ),
        ],
      ),
    );
  }
}

// ════════════════════════════════════════════════════════════════════
// Career preferences sheet
// ════════════════════════════════════════════════════════════════════

class _PreferencesSheet extends StatefulWidget {
  const _PreferencesSheet({
    required this.initial,
    required this.jobTypes,
    required this.workModes,
    required this.industries,
    required this.categories,
  });

  final Map<String, dynamic> initial;
  final List<Map<String, dynamic>> jobTypes;
  final List<Map<String, dynamic>> workModes;
  final List<Map<String, dynamic>> industries;
  final List<Map<String, dynamic>> categories;

  @override
  State<_PreferencesSheet> createState() => _PreferencesSheetState();
}

class _PreferencesSheetState extends State<_PreferencesSheet> {
  final _formKey = GlobalKey<FormState>();
  late final Set<int> _jobTypes;
  late final Set<int> _workModes;
  late final Set<int> _categories;
  late final Set<int> _industries;
  bool _emailAlerts = true;
  bool _pushNotifications = true;
  String? _frequency;
  bool _saving = false;

  static const _frequencies = ['instant', 'daily', 'weekly'];

  @override
  void initState() {
    super.initState();
    final p = widget.initial;
    _jobTypes = _idSet(p['job_types']);
    _workModes = _idSet(p['work_modes']);
    _categories = _idSet(p['preferred_categories']);
    _industries = _idSet(p['preferred_industries']);
    _emailAlerts = p['email_job_alerts'] == null
        ? true
        : _boolVal(p['email_job_alerts']);
    _pushNotifications = p['push_notifications'] == null
        ? true
        : _boolVal(p['push_notifications']);
    final f = p['alert_frequency']?.toString();
    _frequency = _frequencies.contains(f) ? f : null;
  }

  Future<void> _submit() async {
    if (!(_formKey.currentState?.validate() ?? false)) return;
    setState(() => _saving = true);
    final auth = context.read<AuthState>();
    final token = auth.token;
    if (token == null) return;
    try {
      await auth.api.put('candidate/profile/preferences', {
        'job_types': _jobTypes.toList(),
        'work_modes': _workModes.toList(),
        'preferred_categories': _categories.toList(),
        'preferred_industries': _industries.toList(),
        'email_job_alerts': _emailAlerts,
        'push_notifications': _pushNotifications,
        if (_frequency != null) 'alert_frequency': _frequency,
      }, token: token);
      if (!mounted) return;
      Navigator.pop(context, true);
    } catch (e) {
      if (mounted) {
        setState(() => _saving = false);
        showApiError(context, e);
      }
    }
  }

  Widget _chipGroup(
    String label,
    List<Map<String, dynamic>> options,
    Set<int> selected,
    void Function(int id, bool selected) onToggle,
  ) {
    if (options.isEmpty) return const SizedBox.shrink();
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Text(
          label,
          style: const TextStyle(fontSize: 13, fontWeight: FontWeight.w600),
        ),
        const SizedBox(height: 6),
        Wrap(
          spacing: 8,
          runSpacing: 4,
          children: options.map((o) {
            final id = o['id'] is num
                ? (o['id'] as num).toInt()
                : int.tryParse('${o['id']}') ?? -1;
            final name = o['name']?.toString() ?? '';
            final sel = selected.contains(id);
            return FilterChip(
              label: Text(name),
              selected: sel,
              onSelected: (v) => onToggle(id, v),
            );
          }).toList(),
        ),
        const SizedBox(height: 12),
      ],
    );
  }

  @override
  Widget build(BuildContext context) {
    return _SheetForm(
      formKey: _formKey,
      title: 'Career preferences',
      submitLabel: 'Save preferences',
      saving: _saving,
      onSubmit: _submit,
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          _chipGroup(
            'Job types',
            widget.jobTypes,
            _jobTypes,
            (id, v) =>
                setState(() => v ? _jobTypes.add(id) : _jobTypes.remove(id)),
          ),
          _chipGroup(
            'Work modes',
            widget.workModes,
            _workModes,
            (id, v) =>
                setState(() => v ? _workModes.add(id) : _workModes.remove(id)),
          ),
          _chipGroup(
            'Categories',
            widget.categories,
            _categories,
            (id, v) => setState(
              () => v ? _categories.add(id) : _categories.remove(id),
            ),
          ),
          _chipGroup(
            'Industries',
            widget.industries,
            _industries,
            (id, v) => setState(
              () => v ? _industries.add(id) : _industries.remove(id),
            ),
          ),
          DropdownButtonFormField<String>(
            initialValue: _frequency,
            decoration: const InputDecoration(labelText: 'Alert frequency'),
            items: _frequencies
                .map(
                  (f) => DropdownMenuItem(
                    value: f,
                    child: Text(f[0].toUpperCase() + f.substring(1)),
                  ),
                )
                .toList(),
            onChanged: (v) => setState(() => _frequency = v),
          ),
          const SizedBox(height: 8),
          SwitchListTile(
            contentPadding: EdgeInsets.zero,
            title: const Text(
              'Email job alerts',
              style: TextStyle(fontSize: 14),
            ),
            value: _emailAlerts,
            onChanged: (v) => setState(() => _emailAlerts = v),
          ),
          SwitchListTile(
            contentPadding: EdgeInsets.zero,
            title: const Text(
              'Push notifications',
              style: TextStyle(fontSize: 14),
            ),
            value: _pushNotifications,
            onChanged: (v) => setState(() => _pushNotifications = v),
          ),
        ],
      ),
    );
  }
}

// ════════════════════════════════════════════════════════════════════
// Privacy & visibility sheet
// ════════════════════════════════════════════════════════════════════

class _PrivacySheet extends StatefulWidget {
  const _PrivacySheet({required this.profile});

  final Map<String, dynamic> profile;

  @override
  State<_PrivacySheet> createState() => _PrivacySheetState();
}

class _PrivacySheetState extends State<_PrivacySheet> {
  final _formKey = GlobalKey<FormState>();
  static const _visibilities = [
    'public',
    'registered',
    'recruiters',
    'private',
  ];
  late String _visibility;
  late bool _showContact;
  late bool _showResume;
  late bool _searchable;
  bool _saving = false;

  @override
  void initState() {
    super.initState();
    final p = widget.profile;
    final v = p['profile_visibility']?.toString() ?? '';
    _visibility = _visibilities.contains(v) ? v : 'registered';
    _showContact = _boolVal(p['show_contact']);
    _showResume = _boolVal(p['show_resume']);
    _searchable = p['searchable'] == null ? true : _boolVal(p['searchable']);
  }

  Future<void> _submit() async {
    if (!(_formKey.currentState?.validate() ?? false)) return;
    setState(() => _saving = true);
    final auth = context.read<AuthState>();
    final token = auth.token;
    if (token == null) return;
    try {
      await auth.api.put('candidate/profile/privacy', {
        'profile_visibility': _visibility,
        'show_contact': _showContact,
        'show_resume': _showResume,
        'searchable': _searchable,
      }, token: token);
      if (!mounted) return;
      Navigator.pop(context, true);
    } catch (e) {
      if (mounted) {
        setState(() => _saving = false);
        showApiError(context, e);
      }
    }
  }

  String _label(String v) => v
      .replaceAll('_', ' ')
      .split(' ')
      .map((w) => w.isEmpty ? '' : w[0].toUpperCase() + w.substring(1))
      .join(' ');

  @override
  Widget build(BuildContext context) {
    return _SheetForm(
      formKey: _formKey,
      title: 'Privacy & visibility',
      submitLabel: 'Save privacy settings',
      saving: _saving,
      onSubmit: _submit,
      child: Column(
        children: [
          DropdownButtonFormField<String>(
            initialValue: _visibility,
            decoration: const InputDecoration(labelText: 'Profile visibility'),
            items: _visibilities
                .map((v) => DropdownMenuItem(value: v, child: Text(_label(v))))
                .toList(),
            onChanged: (v) => setState(() => _visibility = v ?? 'registered'),
          ),
          const SizedBox(height: 8),
          SwitchListTile(
            contentPadding: EdgeInsets.zero,
            title: const Text(
              'Show contact info',
              style: TextStyle(fontSize: 14),
            ),
            subtitle: const Text(
              'Let employers see your email & phone',
              style: TextStyle(fontSize: 12),
            ),
            value: _showContact,
            onChanged: (v) => setState(() => _showContact = v),
          ),
          SwitchListTile(
            contentPadding: EdgeInsets.zero,
            title: const Text('Show resume', style: TextStyle(fontSize: 14)),
            subtitle: const Text(
              'Allow recruiters to download your resume',
              style: TextStyle(fontSize: 12),
            ),
            value: _showResume,
            onChanged: (v) => setState(() => _showResume = v),
          ),
          SwitchListTile(
            contentPadding: EdgeInsets.zero,
            title: const Text('Searchable', style: TextStyle(fontSize: 14)),
            subtitle: const Text(
              'Appear in candidate searches',
              style: TextStyle(fontSize: 12),
            ),
            value: _searchable,
            onChanged: (v) => setState(() => _searchable = v),
          ),
        ],
      ),
    );
  }
}
