import 'dart:convert';

import 'package:flutter/material.dart';
import 'package:provider/provider.dart';

import '../../core/auth/auth_state.dart';
import '../../core/theme/app_theme.dart';
import '../../core/widgets/app_widgets.dart';

/// Create/edit an employer job.
/// Create → `POST employer/jobs`; edit → `PATCH employer/jobs/{id}`.
/// [job] is the full job model returned by `GET employer/jobs/{id}` when editing.
class JobFormScreen extends StatefulWidget {
  const JobFormScreen({super.key, this.job});

  final Map<String, dynamic>? job;

  bool get isEdit => job != null;

  @override
  State<JobFormScreen> createState() => _JobFormScreenState();
}

class _JobFormScreenState extends State<JobFormScreen> {
  final _formKey = GlobalKey<FormState>();

  late final TextEditingController _title;
  late final TextEditingController _description;
  late final TextEditingController _responsibilities;
  late final TextEditingController _locationText;
  late final TextEditingController _salaryMin;
  late final TextEditingController _salaryMax;
  late final TextEditingController _vacancies;

  // Dropdown selections (ids).
  int? _categoryId;
  int? _jobTypeId;
  int? _workModeId;
  int? _qualificationId;
  int? _experienceLevelId;
  int? _countryId;
  int? _stateId;
  int? _cityId;

  bool _salaryVisible = true;
  bool _isRemote = false;
  bool _isFresherFriendly = false;
  DateTime? _deadline;
  final Set<int> _skillIds = {};
  final List<_ScreeningQuestion> _screeningQuestions = [];

  // Option lists loaded from public endpoints.
  List<dynamic> _categories = [];
  Map<String, List<dynamic>> _master = {};
  List<dynamic> _skills = [];

  bool _loadingOptions = true;
  bool _saving = false;
  Object? _optionsError;

  @override
  void initState() {
    super.initState();
    final j = widget.job;
    _title = TextEditingController(text: j?['title']?.toString() ?? '');
    _description = TextEditingController(
      text: j?['description']?.toString() ?? '',
    );
    _responsibilities = TextEditingController(
      text: j?['responsibilities']?.toString() ?? '',
    );
    _locationText = TextEditingController(
      text: j?['location_text']?.toString() ?? '',
    );
    _salaryMin = TextEditingController(text: _numToText(j?['salary_min']));
    _salaryMax = TextEditingController(text: _numToText(j?['salary_max']));
    _vacancies = TextEditingController(
      text: (j?['vacancies'] as num?)?.toInt().toString() ?? '1',
    );

    _categoryId = _asInt(j?['job_category_id']);
    _jobTypeId = _asInt(j?['job_type_id']);
    _workModeId = _asInt(j?['work_mode_id']);
    _qualificationId = _asInt(j?['qualification_id']);
    _experienceLevelId = _asInt(j?['experience_level_id']);
    _cityId = _asInt(j?['city_id']);
    _salaryVisible = j?['salary_visible'] != false;
    _isRemote = j?['is_remote'] == true;
    _isFresherFriendly = j?['is_fresher_friendly'] == true;
    final dl = j?['application_deadline']?.toString();
    if (dl != null && dl.isNotEmpty) {
      _deadline = DateTime.tryParse(dl);
    }
    if (j?['skills'] is List) {
      for (final s in j!['skills'] as List) {
        if (s is Map) {
          final id = _asInt(s['id']);
          if (id != null) _skillIds.add(id);
        }
      }
    }
    // Screening questions: `GET employer/jobs/{id}` eager-loads the
    // `screeningQuestions` relation (serialized as `screening_questions`).
    final rawQuestions = j?['screening_questions'] ?? j?['screeningQuestions'];
    if (rawQuestions is List) {
      for (final q in rawQuestions) {
        if (q is! Map) continue;
        _screeningQuestions.add(
          _ScreeningQuestion(
            question: q['question']?.toString() ?? '',
            type: _validQuestionType(q['type']?.toString()),
            options: _parseOptions(q['options']),
            isRequired: q['is_required'] == true || q['is_required'] == 1,
          ),
        );
      }
    }

    _loadOptions();
  }

  static const _questionTypes = [
    'text',
    'textarea',
    'yes_no',
    'multiple_choice',
    'number',
  ];
  static const _maxQuestions = 20;

  static String _validQuestionType(String? t) =>
      _questionTypes.contains(t) ? t! : 'text';

  /// Backend stores `options` as a JSON array string (e.g. `["a","b"]`)
  /// or occasionally a plain comma-separated string.
  static String _parseOptions(dynamic raw) {
    if (raw == null) return '';
    if (raw is List) return raw.map((e) => e.toString()).join(', ');
    final s = raw.toString().trim();
    if (s.startsWith('[') && s.endsWith(']')) {
      try {
        final decoded = (jsonDecode(s) as List).map((e) => e.toString());
        return decoded.join(', ');
      } catch (_) {
        return s;
      }
    }
    return s;
  }

  void _addQuestion() {
    if (_screeningQuestions.length >= _maxQuestions) return;
    setState(() => _screeningQuestions.add(_ScreeningQuestion(question: '')));
  }

  void _removeQuestion(int index) {
    setState(() {
      _screeningQuestions.removeAt(index).dispose();
    });
  }

  List<Map<String, dynamic>> _questionsPayload() {
    final out = <Map<String, dynamic>>[];
    for (var i = 0; i < _screeningQuestions.length; i++) {
      final q = _screeningQuestions[i];
      final text = q.question.text.trim();
      if (text.isEmpty) continue;
      out.add({
        'question': text,
        'type': q.type,
        if (q.type == 'multiple_choice')
          'options': q.optionsController.text
              .split(',')
              .map((s) => s.trim())
              .where((s) => s.isNotEmpty)
              .toList(),
        'is_required': q.isRequired,
        'sort_order': out.length,
      });
    }
    return out;
  }

  static int? _asInt(dynamic v) =>
      v is int ? v : (v is num ? v.toInt() : int.tryParse('$v'));

  static String _numToText(dynamic v) {
    if (v == null) return '';
    final n = v is num ? v : num.tryParse('$v');
    if (n == null) return '';
    // Strip trailing .00 from decimals like "50000.00".
    return n == n.roundToDouble() ? n.toInt().toString() : n.toString();
  }

  @override
  void dispose() {
    for (final c in [
      _title,
      _description,
      _responsibilities,
      _locationText,
      _salaryMin,
      _salaryMax,
      _vacancies,
    ]) {
      c.dispose();
    }
    for (final q in _screeningQuestions) {
      q.dispose();
    }
    super.dispose();
  }

  Future<void> _loadOptions() async {
    try {
      final auth = context.read<AuthState>();
      final api = auth.api;
      final results = await Future.wait([
        api.get('master-data'),
        api.get('categories'),
        api.get('skills'),
      ]);
      if (!mounted) return;
      final master = Map<String, dynamic>.from(results[0] as Map);
      setState(() {
        _master = master.map(
          (k, v) => MapEntry(k, v is List ? v : const <dynamic>[]),
        );
        _categories = results[1] is List ? results[1] as List : const [];
        _skills = results[2] is List ? results[2] as List : const [];
        _loadingOptions = false;
        _resolveLocationIds();
      });
    } catch (e) {
      if (!mounted) return;
      setState(() {
        _optionsError = e;
        _loadingOptions = false;
      });
    }
  }

  /// When editing, derive country/state from the stored city_id.
  void _resolveLocationIds() {
    if (_cityId == null) return;
    final cities = _master['cities'] ?? const [];
    for (final c in cities) {
      if (c is Map && _asInt(c['id']) == _cityId) {
        final stateId = _asInt(c['state_id']);
        if (stateId != null) {
          _stateId ??= stateId;
          for (final s in _master['states'] ?? const []) {
            if (s is Map && _asInt(s['id']) == stateId) {
              final countryId = _asInt(s['country_id']);
              if (countryId != null) _countryId ??= countryId;
            }
          }
        }
        break;
      }
    }
  }

  List<dynamic> get _states => (_master['states'] ?? const [])
      .where(
        (s) =>
            s is Map &&
            (_countryId == null || _asInt(s['country_id']) == _countryId),
      )
      .toList();

  List<dynamic> get _cities => (_master['cities'] ?? const [])
      .where(
        (c) =>
            c is Map && (_stateId == null || _asInt(c['state_id']) == _stateId),
      )
      .toList();

  Future<void> _pickDeadline() async {
    final now = DateTime.now();
    final first = widget.isEdit
        ? DateTime(2000)
        : now.add(const Duration(days: 1));
    final picked = await showDatePicker(
      context: context,
      initialDate: _deadline ?? now.add(const Duration(days: 30)),
      firstDate: first,
      lastDate: DateTime(now.year + 5),
    );
    if (picked != null) setState(() => _deadline = picked);
  }

  Future<void> _submit() async {
    if (!(_formKey.currentState?.validate() ?? false)) return;
    if (_categoryId == null || _jobTypeId == null || _workModeId == null) {
      showApiError(
        context,
        'Please select a category, job type and work mode.',
      );
      return;
    }

    final body = <String, dynamic>{
      'title': _title.text.trim(),
      'description': _description.text.trim(),
      if (_responsibilities.text.trim().isNotEmpty)
        'responsibilities': _responsibilities.text.trim(),
      'job_category_id': _categoryId,
      'job_type_id': _jobTypeId,
      'work_mode_id': _workModeId,
      if (_qualificationId != null) 'qualification_id': _qualificationId,
      if (_experienceLevelId != null) 'experience_level_id': _experienceLevelId,
      if (_cityId != null) 'city_id': _cityId,
      if (_locationText.text.trim().isNotEmpty)
        'location_text': _locationText.text.trim(),
      if (_salaryMin.text.trim().isNotEmpty)
        'salary_min': double.tryParse(_salaryMin.text.trim()),
      if (_salaryMax.text.trim().isNotEmpty)
        'salary_max': double.tryParse(_salaryMax.text.trim()),
      'salary_visible': _salaryVisible,
      'vacancies': int.tryParse(_vacancies.text.trim()) ?? 1,
      if (_deadline != null)
        'application_deadline':
            '${_deadline!.year.toString().padLeft(4, '0')}-${_deadline!.month.toString().padLeft(2, '0')}-${_deadline!.day.toString().padLeft(2, '0')}',
      'is_remote': _isRemote,
      'is_fresher_friendly': _isFresherFriendly,
      'skills': _skillIds.toList(),
      'screening_questions': _questionsPayload(),
    };

    setState(() => _saving = true);
    try {
      final auth = context.read<AuthState>();
      if (widget.isEdit) {
        await auth.api.patch(
          'employer/jobs/${widget.job!['id']}',
          body,
          token: auth.token,
        );
      } else {
        await auth.api.post('employer/jobs', body, token: auth.token);
      }
      if (!mounted) return;
      showSuccess(context, widget.isEdit ? 'Job updated.' : 'Job submitted.');
      Navigator.of(context).pop(true);
    } catch (e) {
      if (mounted) showApiError(context, e);
    } finally {
      if (mounted) setState(() => _saving = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(title: Text(widget.isEdit ? 'Edit Job' : 'Post a Job')),
      body: _loadingOptions
          ? const LoadingView(message: 'Loading form…')
          : _optionsError != null
          ? ErrorView(error: _optionsError!, onRetry: _loadOptions)
          : Form(
              key: _formKey,
              child: ListView(
                padding: const EdgeInsets.all(16),
                children: [
                  AppTextField(
                    controller: _title,
                    label: 'Job title *',
                    hint: 'e.g. Senior Flutter Developer',
                    validator: (v) => (v == null || v.trim().isEmpty)
                        ? 'Title is required'
                        : null,
                  ),
                  const SizedBox(height: 14),
                  AppTextField(
                    controller: _description,
                    label: 'Description *',
                    hint: 'Job description, requirements, etc.',
                    maxLines: 6,
                    validator: (v) => (v == null || v.trim().isEmpty)
                        ? 'Description is required'
                        : null,
                  ),
                  const SizedBox(height: 14),
                  AppTextField(
                    controller: _responsibilities,
                    label: 'Responsibilities',
                    hint: 'Key responsibilities (optional)',
                    maxLines: 3,
                  ),
                  const SizedBox(height: 20),
                  const SectionHeader(title: 'Classification'),
                  _dropdown(
                    label: 'Category *',
                    value: _categoryId,
                    items: _categories,
                    onChanged: (v) => setState(() => _categoryId = v),
                  ),
                  const SizedBox(height: 12),
                  _dropdown(
                    label: 'Job type *',
                    value: _jobTypeId,
                    items: _master['job_types'] ?? const [],
                    onChanged: (v) => setState(() => _jobTypeId = v),
                  ),
                  const SizedBox(height: 12),
                  _dropdown(
                    label: 'Work mode *',
                    value: _workModeId,
                    items: _master['work_modes'] ?? const [],
                    onChanged: (v) => setState(() => _workModeId = v),
                  ),
                  const SizedBox(height: 12),
                  _dropdown(
                    label: 'Qualification',
                    value: _qualificationId,
                    items: _master['qualifications'] ?? const [],
                    onChanged: (v) => setState(() => _qualificationId = v),
                  ),
                  const SizedBox(height: 12),
                  _dropdown(
                    label: 'Experience level',
                    value: _experienceLevelId,
                    items: _master['experience_levels'] ?? const [],
                    onChanged: (v) => setState(() => _experienceLevelId = v),
                  ),
                  const SizedBox(height: 20),
                  const SectionHeader(title: 'Location'),
                  _dropdown(
                    label: 'Country',
                    value: _countryId,
                    items: _master['countries'] ?? const [],
                    hint: 'Select country',
                    onChanged: (v) => setState(() {
                      _countryId = v;
                      _stateId = null;
                      _cityId = null;
                    }),
                  ),
                  const SizedBox(height: 12),
                  _dropdown(
                    label: 'State',
                    value: _stateId,
                    items: _states,
                    hint: 'Select state',
                    onChanged: (v) => setState(() {
                      _stateId = v;
                      _cityId = null;
                    }),
                  ),
                  const SizedBox(height: 12),
                  _dropdown(
                    label: 'City',
                    value: _cityId,
                    items: _cities,
                    hint: 'Select city',
                    onChanged: (v) => setState(() => _cityId = v),
                  ),
                  const SizedBox(height: 12),
                  AppTextField(
                    controller: _locationText,
                    label: 'Location (text)',
                    hint: 'e.g. Baner, Pune — used if no city selected',
                  ),
                  const SizedBox(height: 20),
                  const SectionHeader(title: 'Compensation & details'),
                  Row(
                    children: [
                      Expanded(
                        child: AppTextField(
                          controller: _salaryMin,
                          label: 'Salary min',
                          hint: 'e.g. 30000',
                          keyboardType: TextInputType.number,
                        ),
                      ),
                      const SizedBox(width: 12),
                      Expanded(
                        child: AppTextField(
                          controller: _salaryMax,
                          label: 'Salary max',
                          hint: 'e.g. 60000',
                          keyboardType: TextInputType.number,
                        ),
                      ),
                    ],
                  ),
                  const SizedBox(height: 6),
                  const Text(
                    'Salary period/currency are managed by the platform defaults.',
                    style: TextStyle(fontSize: 11, color: AppColors.textMuted),
                  ),
                  const SizedBox(height: 12),
                  AppTextField(
                    controller: _vacancies,
                    label: 'Vacancies *',
                    hint: 'Number of openings',
                    keyboardType: TextInputType.number,
                    validator: (v) {
                      final n = int.tryParse(v ?? '');
                      if (n == null || n < 1) {
                        return 'Enter at least 1';
                      }
                      return null;
                    },
                  ),
                  const SizedBox(height: 12),
                  InkWell(
                    onTap: _pickDeadline,
                    borderRadius: BorderRadius.circular(10),
                    child: InputDecorator(
                      decoration: const InputDecoration(
                        labelText: 'Application deadline',
                        suffixIcon: Icon(
                          Icons.calendar_today_outlined,
                          size: 18,
                        ),
                      ),
                      child: Text(
                        _deadline == null
                            ? 'Select date'
                            : '${_deadline!.day}/${_deadline!.month}/${_deadline!.year}',
                        style: TextStyle(
                          color: _deadline == null
                              ? AppColors.textMuted
                              : AppColors.textPrimary,
                        ),
                      ),
                    ),
                  ),
                  const SizedBox(height: 8),
                  SwitchListTile(
                    contentPadding: EdgeInsets.zero,
                    title: const Text('Show salary to candidates'),
                    value: _salaryVisible,
                    onChanged: (v) => setState(() => _salaryVisible = v),
                  ),
                  SwitchListTile(
                    contentPadding: EdgeInsets.zero,
                    title: const Text('Remote job'),
                    value: _isRemote,
                    onChanged: (v) => setState(() => _isRemote = v),
                  ),
                  SwitchListTile(
                    contentPadding: EdgeInsets.zero,
                    title: const Text('Fresher friendly'),
                    value: _isFresherFriendly,
                    onChanged: (v) => setState(() => _isFresherFriendly = v),
                  ),
                  const SizedBox(height: 20),
                  SectionHeader(
                    title: 'Screening questions',
                    action: _screeningQuestions.length < _maxQuestions
                        ? 'Add'
                        : null,
                    onAction: _addQuestion,
                  ),
                  const Text(
                    'Optional extra questions shown to applicants '
                    '(up to $_maxQuestions).',
                    style: TextStyle(
                      fontSize: 12,
                      color: AppColors.textSecondary,
                    ),
                  ),
                  const SizedBox(height: 8),
                  for (var i = 0; i < _screeningQuestions.length; i++)
                    _questionCard(i, _screeningQuestions[i]),
                  if (_screeningQuestions.length < _maxQuestions)
                    Padding(
                      padding: const EdgeInsets.only(bottom: 8),
                      child: OutlinedButton.icon(
                        onPressed: _addQuestion,
                        icon: const Icon(Icons.add, size: 18),
                        label: const Text('Add screening question'),
                      ),
                    ),
                  const SizedBox(height: 20),
                  const SectionHeader(title: 'Skills'),
                  if (_skills.isEmpty)
                    const Text(
                      'No skills available.',
                      style: TextStyle(color: AppColors.textSecondary),
                    )
                  else
                    Wrap(
                      spacing: 8,
                      runSpacing: 4,
                      children: _skills.map((raw) {
                        final s = Map<String, dynamic>.from(raw as Map);
                        final id = _asInt(s['id']);
                        if (id == null) return const SizedBox.shrink();
                        final selected = _skillIds.contains(id);
                        return FilterChip(
                          label: Text(s['name']?.toString() ?? ''),
                          selected: selected,
                          onSelected: (v) => setState(() {
                            if (v) {
                              _skillIds.add(id);
                            } else {
                              _skillIds.remove(id);
                            }
                          }),
                        );
                      }).toList(),
                    ),
                  const SizedBox(height: 28),
                  AppButton(
                    label: widget.isEdit ? 'Save changes' : 'Submit job',
                    icon: Icons.send_outlined,
                    loading: _saving,
                    onPressed: _submit,
                  ),
                  const SizedBox(height: 32),
                ],
              ),
            ),
    );
  }

  Widget _questionCard(int index, _ScreeningQuestion q) {
    return AppCard(
      padding: const EdgeInsets.fromLTRB(14, 10, 8, 10),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              Text(
                'Question ${index + 1}',
                style: const TextStyle(
                  fontSize: 12,
                  fontWeight: FontWeight.w700,
                  color: AppColors.textSecondary,
                ),
              ),
              const Spacer(),
              IconButton(
                tooltip: 'Remove question',
                visualDensity: VisualDensity.compact,
                icon: const Icon(
                  Icons.delete_outline,
                  size: 20,
                  color: AppColors.danger,
                ),
                onPressed: () => _removeQuestion(index),
              ),
            ],
          ),
          AppTextField(
            controller: q.question,
            label: 'Question',
            hint: 'e.g. How many years of Flutter experience do you have?',
            maxLines: 2,
          ),
          const SizedBox(height: 10),
          Row(
            children: [
              Expanded(
                child: DropdownButtonFormField<String>(
                  key: ValueKey('qtype-$index-${q.type}'),
                  initialValue: _validQuestionType(q.type),
                  decoration: const InputDecoration(
                    labelText: 'Answer type',
                    isDense: true,
                  ),
                  items: const [
                    DropdownMenuItem(value: 'text', child: Text('Short text')),
                    DropdownMenuItem(
                      value: 'textarea',
                      child: Text('Paragraph'),
                    ),
                    DropdownMenuItem(value: 'yes_no', child: Text('Yes / No')),
                    DropdownMenuItem(
                      value: 'multiple_choice',
                      child: Text('Multiple choice'),
                    ),
                    DropdownMenuItem(value: 'number', child: Text('Number')),
                  ],
                  onChanged: (v) =>
                      setState(() => q.type = _validQuestionType(v)),
                ),
              ),
              const SizedBox(width: 12),
              Flexible(
                child: SwitchListTile(
                  contentPadding: EdgeInsets.zero,
                  dense: true,
                  title: const Text('Required', style: TextStyle(fontSize: 13)),
                  value: q.isRequired,
                  onChanged: (v) => setState(() => q.isRequired = v),
                ),
              ),
            ],
          ),
          if (q.type == 'multiple_choice') ...[
            const SizedBox(height: 8),
            AppTextField(
              controller: q.optionsController,
              label: 'Options',
              hint: 'Comma separated, e.g. Fresher, 1-3 years, 3+ years',
            ),
          ],
        ],
      ),
    );
  }

  Widget _dropdown({
    required String label,
    required int? value,
    required List<dynamic> items,
    required ValueChanged<int?> onChanged,
    String? hint,
  }) {
    // Keep value valid even if the option list hasn't loaded the id yet.
    final valid = items.any((it) => it is Map && _asInt(it['id']) == value);
    return DropdownButtonFormField<int>(
      // Keyed by value so chained dropdowns reset visually when the parent
      // clears a dependent selection (initialValue only applies on init).
      key: ValueKey('$label|${value ?? 'none'}'),
      initialValue: valid ? value : null,
      decoration: InputDecoration(labelText: label, hintText: hint),
      items: items
          .whereType<Map>()
          .map(
            (it) => DropdownMenuItem<int>(
              value: _asInt(it['id']),
              child: Text(
                it['name']?.toString() ?? '',
                overflow: TextOverflow.ellipsis,
              ),
            ),
          )
          .toList(),
      onChanged: onChanged,
    );
  }
}

/// Editable state for one screening question in [JobFormScreen].
class _ScreeningQuestion {
  _ScreeningQuestion({
    required String question,
    this.type = 'text',
    String options = '',
    this.isRequired = false,
  }) : questionController = TextEditingController(text: question),
       optionsController = TextEditingController(text: options);

  final TextEditingController questionController;
  final TextEditingController optionsController;
  String type;
  bool isRequired;

  TextEditingController get question => questionController;

  void dispose() {
    questionController.dispose();
    optionsController.dispose();
  }
}
