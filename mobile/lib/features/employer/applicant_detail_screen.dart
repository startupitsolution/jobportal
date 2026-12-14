import 'package:flutter/material.dart';
import 'package:provider/provider.dart';

import '../../core/auth/auth_state.dart';
import '../../core/theme/app_theme.dart';
import '../../core/widgets/app_widgets.dart';
import '../shared/conversations_screen.dart';

/// Full application detail for an employer.
/// `GET employer/applicants/{id}` → { application } with candidate profile,
/// answers, notes, interviews and offers eager-loaded.
class ApplicantDetailScreen extends StatefulWidget {
  const ApplicantDetailScreen({super.key, required this.applicationId});

  final dynamic applicationId;

  @override
  State<ApplicantDetailScreen> createState() => _ApplicantDetailScreenState();
}

class _ApplicantDetailScreenState extends State<ApplicantDetailScreen> {
  static const _statuses = [
    'applied',
    'in_review',
    'shortlisted',
    'interview_scheduled',
    'assessment',
    'offered',
    'hired',
    'rejected',
    'withdrawn',
  ];

  Map<String, dynamic>? _app;
  bool _loading = true;
  Object? _error;

  final _noteController = TextEditingController();
  bool _sendingNote = false;
  bool _changingStatus = false;

  @override
  void initState() {
    super.initState();
    _load();
  }

  @override
  void dispose() {
    _noteController.dispose();
    super.dispose();
  }

  Future<void> _load() async {
    setState(() {
      _loading = true;
      _error = null;
    });
    try {
      final auth = context.read<AuthState>();
      final data = await auth.api.get(
        'employer/applicants/${widget.applicationId}',
        token: auth.token,
      );
      if (!mounted) return;
      setState(() {
        _app = data is Map && data['application'] is Map
            ? Map<String, dynamic>.from(data['application'] as Map)
            : Map<String, dynamic>.from(data as Map);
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

  Future<void> _changeStatus(String status) async {
    if (_changingStatus) return;
    setState(() => _changingStatus = true);
    try {
      final auth = context.read<AuthState>();
      await auth.api.patch(
        'employer/applications/${widget.applicationId}/status',
        {'status': status},
        token: auth.token,
      );
      if (!mounted) return;
      showSuccess(context, 'Status updated to ${_cap(status)}.');
      _load();
    } catch (e) {
      if (mounted) showApiError(context, e);
    } finally {
      if (mounted) setState(() => _changingStatus = false);
    }
  }

  Future<void> _addNote() async {
    final note = _noteController.text.trim();
    if (note.isEmpty) return;
    setState(() => _sendingNote = true);
    try {
      final auth = context.read<AuthState>();
      await auth.api.post(
        'employer/applications/${widget.applicationId}/notes',
        {'note': note},
        token: auth.token,
      );
      if (!mounted) return;
      _noteController.clear();
      showSuccess(context, 'Note added.');
      _load();
    } catch (e) {
      if (mounted) showApiError(context, e);
    } finally {
      if (mounted) setState(() => _sendingNote = false);
    }
  }

  Future<void> _scheduleInterview() async {
    final created = await showModalBottomSheet<bool>(
      context: context,
      isScrollControlled: true,
      builder: (_) => _InterviewFormSheet(applicationId: widget.applicationId),
    );
    if (created == true) _load();
  }

  Future<void> _sendOffer() async {
    final created = await showModalBottomSheet<bool>(
      context: context,
      isScrollControlled: true,
      builder: (_) => _OfferFormSheet(applicationId: widget.applicationId),
    );
    if (created == true) _load();
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(title: const Text('Application')),
      body: _loading
          ? const LoadingView()
          : _error != null
          ? ErrorView(error: _error!, onRetry: _load)
          : _app == null
          ? const EmptyState(icon: Icons.help_outline, title: 'Not found')
          : RefreshIndicator(
              onRefresh: _load,
              child: ListView(
                padding: const EdgeInsets.all(16),
                children: [
                  _buildHeader(),
                  const SizedBox(height: 12),
                  _buildMessageButton(),
                  const SizedBox(height: 16),
                  _buildStatusCard(),
                  const SizedBox(height: 16),
                  _buildCandidateCard(),
                  if (_text(_app!['cover_letter']).isNotEmpty) ...[
                    const SizedBox(height: 16),
                    _buildCoverLetter(),
                  ],
                  if (_answers.isNotEmpty) ...[
                    const SizedBox(height: 16),
                    _buildSection('Screening Answers', _buildAnswers()),
                  ],
                  const SizedBox(height: 16),
                  _buildSection('Interviews', _buildInterviews()),
                  const SizedBox(height: 16),
                  _buildSection('Offers', _buildOffers()),
                  const SizedBox(height: 16),
                  _buildSection('Notes', _buildNotes()),
                  const SizedBox(height: 24),
                ],
              ),
            ),
    );
  }

  // ── Data helpers ────────────────────────────────────────────────
  Map<String, dynamic> get _candidate => _app?['candidate'] is Map
      ? Map<String, dynamic>.from(_app!['candidate'] as Map)
      : const {};

  Map<String, dynamic> get _profile => _candidate['candidate_profile'] is Map
      ? Map<String, dynamic>.from(_candidate['candidate_profile'] as Map)
      : _candidate['candidateProfile'] is Map
      ? Map<String, dynamic>.from(_candidate['candidateProfile'] as Map)
      : const {};

  Map<String, dynamic> get _job => _app?['job'] is Map
      ? Map<String, dynamic>.from(_app!['job'] as Map)
      : const {};

  List<dynamic> _list(String key) =>
      _app?[key] is List ? _app![key] as List : const [];

  List<dynamic> get _answers => _list('answers');
  List<dynamic> get _interviews => _list('interviews');
  List<dynamic> get _offers => _list('offers');
  List<dynamic> get _notes => _list('notes');

  static String _text(dynamic v) => v?.toString() ?? '';

  static String _cap(String s) =>
      s.isEmpty ? s : '${s[0].toUpperCase()}${s.substring(1)}';

  static String _fmtDate(String? iso, {bool time = false}) {
    if (iso == null || iso.isEmpty) return '—';
    final dt = DateTime.tryParse(iso);
    if (dt == null) return iso;
    const months = [
      'Jan',
      'Feb',
      'Mar',
      'Apr',
      'May',
      'Jun',
      'Jul',
      'Aug',
      'Sep',
      'Oct',
      'Nov',
      'Dec',
    ];
    var out = '${dt.day} ${months[dt.month - 1]} ${dt.year}';
    if (time) {
      final h = dt.hour % 12 == 0 ? 12 : dt.hour % 12;
      final m = dt.minute.toString().padLeft(2, '0');
      out +=
          ' ${h.toString().padLeft(2, '0')}:$m ${dt.hour >= 12 ? 'PM' : 'AM'}';
    }
    return out;
  }

  // ── Sections ────────────────────────────────────────────────────
  Widget _buildHeader() {
    final name = _text(_candidate['name']).isEmpty
        ? 'Candidate'
        : _text(_candidate['name']);
    final headline = _text(_profile['headline']);
    return Row(
      children: [
        AppAvatar(
          name: name,
          imageUrl: _candidate['avatar']?.toString(),
          radius: 30,
        ),
        const SizedBox(width: 14),
        Expanded(
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Text(
                name,
                style: const TextStyle(
                  fontSize: 18,
                  fontWeight: FontWeight.w800,
                ),
              ),
              if (headline.isNotEmpty)
                Text(
                  headline,
                  style: const TextStyle(
                    fontSize: 13,
                    color: AppColors.textSecondary,
                  ),
                ),
              Text(
                'Applied for ${_text(_job['title'])}',
                style: const TextStyle(fontSize: 12, color: AppColors.primary),
              ),
              Text(
                'Applied ${_fmtDate(_app?['applied_at']?.toString())}',
                style: const TextStyle(
                  fontSize: 11,
                  color: AppColors.textMuted,
                ),
              ),
            ],
          ),
        ),
        StatusBadge(status: _app?['status']?.toString() ?? 'applied'),
      ],
    );
  }

  /// "Message candidate" — the applicant payload exposes the candidate's
  /// user id under `candidate.id`, which `POST conversations` accepts.
  Widget _buildMessageButton() {
    final raw = _candidate['id'];
    final userId = raw is int ? raw : int.tryParse('$raw');
    if (userId == null) return const SizedBox.shrink();
    return AppButton(
      label:
          'Message ${_text(_candidate['name']).isEmpty ? 'candidate' : _text(_candidate['name'])}',
      icon: Icons.chat_bubble_outline,
      outline: true,
      onPressed: () => startConversationWithUser(
        context,
        userId: userId,
        title: _text(_candidate['name']).isEmpty
            ? null
            : _text(_candidate['name']),
      ),
    );
  }

  Widget _buildStatusCard() {
    return AppCard(
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          const Text(
            'Application status',
            style: TextStyle(fontWeight: FontWeight.w700),
          ),
          const SizedBox(height: 10),
          Wrap(
            spacing: 8,
            runSpacing: 8,
            children: [
              for (final s in _statuses)
                ChoiceChip(
                  label: Text(_cap(s)),
                  selected: _app?['status'] == s,
                  onSelected: _changingStatus
                      ? null
                      : (v) {
                          if (v && _app?['status'] != s) {
                            _confirmStatusChange(s);
                          }
                        },
                ),
            ],
          ),
        ],
      ),
    );
  }

  Future<void> _confirmStatusChange(String status) async {
    final ok = await showDialog<bool>(
      context: context,
      builder: (ctx) => AlertDialog(
        title: const Text('Change status?'),
        content: Text(
          'Move this application to "${_cap(status)}"? The candidate will be notified.',
        ),
        actions: [
          TextButton(
            onPressed: () => Navigator.pop(ctx, false),
            child: const Text('Cancel'),
          ),
          FilledButton(
            onPressed: () => Navigator.pop(ctx, true),
            child: const Text('Change'),
          ),
        ],
      ),
    );
    if (ok == true) _changeStatus(status);
  }

  Widget _buildCandidateCard() {
    final skills = _profile['skills'];
    final experiences = _profile['experiences'];
    return AppCard(
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          const Text(
            'Candidate profile',
            style: TextStyle(fontWeight: FontWeight.w700),
          ),
          const SizedBox(height: 8),
          InfoRow(label: 'Email', value: _text(_candidate['email'])),
          InfoRow(
            label: 'Location',
            value: _text(_profile['current_location']),
          ),
          InfoRow(
            label: 'Experience',
            value: _profile['total_experience_years'] != null
                ? '${_profile['total_experience_years']} yrs'
                : '',
          ),
          InfoRow(
            label: 'Expected salary',
            value: _profile['expected_salary'] != null
                ? '${_profile['expected_salary']}'
                : '',
          ),
          InfoRow(
            label: 'Notice period',
            value: _text(_profile['notice_period']),
          ),
          InfoRow(label: 'LinkedIn', value: _text(_profile['linkedin_url'])),
          InfoRow(label: 'Portfolio', value: _text(_profile['portfolio_url'])),
          if (_app?['expected_salary'] != null)
            InfoRow(
              label: 'App. expected',
              value: '${_app!['expected_salary']}',
            ),
          if (_text(_app?['resume']?['title']).isNotEmpty ||
              _text(_app?['resume']?['file_path']).isNotEmpty ||
              _text(_app?['resume']?['document_path']).isNotEmpty)
            InfoRow(
              label: 'Resume',
              value: _text(_app?['resume']?['title']).isNotEmpty
                  ? _text(_app?['resume']?['title'])
                  : _text(_app?['resume']?['file_path']).isNotEmpty
                  ? _text(_app?['resume']?['file_path'])
                  : _text(_app?['resume']?['document_path']),
            ),
          if (skills is List && skills.isNotEmpty) ...[
            const SizedBox(height: 6),
            const Text(
              'Skills',
              style: TextStyle(fontSize: 13, color: AppColors.textSecondary),
            ),
            const SizedBox(height: 6),
            Wrap(
              spacing: 6,
              runSpacing: 4,
              children: skills.map((raw) {
                final name = raw is Map ? _text(raw['name']) : raw.toString();
                return Chip(
                  label: Text(name, style: const TextStyle(fontSize: 11)),
                  visualDensity: VisualDensity.compact,
                  padding: EdgeInsets.zero,
                );
              }).toList(),
            ),
          ],
          if (experiences is List && experiences.isNotEmpty) ...[
            const SizedBox(height: 12),
            const Text(
              'Experience',
              style: TextStyle(fontSize: 13, color: AppColors.textSecondary),
            ),
            const SizedBox(height: 4),
            ...experiences.take(5).map((raw) {
              if (raw is! Map) return const SizedBox.shrink();
              final title = _text(raw['title']);
              final company = _text(raw['company_name'] ?? raw['company']);
              final period = [
                _text(raw['start_date']),
                _text(raw['end_date']),
              ].where((e) => e.isNotEmpty).join(' - ');
              return Padding(
                padding: const EdgeInsets.symmetric(vertical: 3),
                child: Text(
                  [
                    title,
                    company,
                    period,
                  ].where((e) => e.isNotEmpty).join(' • '),
                  style: const TextStyle(fontSize: 13),
                ),
              );
            }),
          ],
        ],
      ),
    );
  }

  Widget _buildCoverLetter() {
    return AppCard(
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          const Text(
            'Cover letter',
            style: TextStyle(fontWeight: FontWeight.w700),
          ),
          const SizedBox(height: 8),
          Text(
            _text(_app?['cover_letter']),
            style: const TextStyle(
              fontSize: 13,
              height: 1.5,
              color: AppColors.textPrimary,
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildAnswers() {
    return Column(
      children: _answers.map((raw) {
        if (raw is! Map) return const SizedBox.shrink();
        final a = Map<String, dynamic>.from(raw);
        final q = a['question'] is Map
            ? Map<String, dynamic>.from(a['question'] as Map)
            : const <String, dynamic>{};
        return Padding(
          padding: const EdgeInsets.only(bottom: 10),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Text(
                _text(q['question']).isNotEmpty
                    ? _text(q['question'])
                    : _text(q['text']).isNotEmpty
                    ? _text(q['text'])
                    : 'Question',
                style: const TextStyle(
                  fontSize: 13,
                  fontWeight: FontWeight.w600,
                ),
              ),
              const SizedBox(height: 2),
              Text(
                _text(a['answer']),
                style: const TextStyle(
                  fontSize: 13,
                  color: AppColors.textSecondary,
                ),
              ),
            ],
          ),
        );
      }).toList(),
    );
  }

  Widget _buildInterviews() {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        ..._interviews.map((raw) {
          if (raw is! Map) return const SizedBox.shrink();
          final i = Map<String, dynamic>.from(raw);
          return Padding(
            padding: const EdgeInsets.only(bottom: 8),
            child: Row(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                const Icon(
                  Icons.event_available_outlined,
                  size: 18,
                  color: AppColors.primary,
                ),
                const SizedBox(width: 8),
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(
                        '${_text(i['type']).isEmpty ? 'Interview' : _cap(_text(i['type']))} — ${_fmtDate(i['scheduled_at']?.toString(), time: true)}',
                        style: const TextStyle(
                          fontSize: 13,
                          fontWeight: FontWeight.w600,
                        ),
                      ),
                      if (_text(i['location']).isNotEmpty ||
                          _text(i['meeting_link']).isNotEmpty)
                        Text(
                          _text(i['meeting_link']).isNotEmpty
                              ? _text(i['meeting_link'])
                              : _text(i['location']),
                          style: const TextStyle(
                            fontSize: 12,
                            color: AppColors.textSecondary,
                          ),
                        ),
                    ],
                  ),
                ),
                StatusBadge(
                  status: _text(i['status']).isEmpty
                      ? 'scheduled'
                      : _text(i['status']),
                ),
              ],
            ),
          );
        }),
        if (_interviews.isEmpty)
          const Padding(
            padding: EdgeInsets.symmetric(vertical: 4),
            child: Text(
              'No interviews scheduled.',
              style: TextStyle(fontSize: 13, color: AppColors.textSecondary),
            ),
          ),
        const SizedBox(height: 8),
        OutlinedButton.icon(
          onPressed: _scheduleInterview,
          icon: const Icon(Icons.add, size: 18),
          label: const Text('Schedule interview'),
        ),
      ],
    );
  }

  Widget _buildOffers() {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        ..._offers.map((raw) {
          if (raw is! Map) return const SizedBox.shrink();
          final o = Map<String, dynamic>.from(raw);
          return Padding(
            padding: const EdgeInsets.only(bottom: 8),
            child: Row(
              children: [
                const Icon(
                  Icons.workspace_premium_outlined,
                  size: 18,
                  color: AppColors.accent,
                ),
                const SizedBox(width: 8),
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(
                        '${_text(o['designation']).isEmpty ? 'Offer' : _text(o['designation'])} — ${o['salary'] ?? ''}',
                        style: const TextStyle(
                          fontSize: 13,
                          fontWeight: FontWeight.w600,
                        ),
                      ),
                      if (_text(o['joining_date']).isNotEmpty)
                        Text(
                          'Joining ${_fmtDate(o['joining_date']?.toString())}',
                          style: const TextStyle(
                            fontSize: 12,
                            color: AppColors.textSecondary,
                          ),
                        ),
                    ],
                  ),
                ),
                StatusBadge(
                  status: _text(o['status']).isEmpty
                      ? 'sent'
                      : _text(o['status']),
                ),
              ],
            ),
          );
        }),
        if (_offers.isEmpty)
          const Padding(
            padding: EdgeInsets.symmetric(vertical: 4),
            child: Text(
              'No offers sent.',
              style: TextStyle(fontSize: 13, color: AppColors.textSecondary),
            ),
          ),
        const SizedBox(height: 8),
        OutlinedButton.icon(
          onPressed: _sendOffer,
          icon: const Icon(Icons.send_outlined, size: 18),
          label: const Text('Send offer'),
        ),
      ],
    );
  }

  Widget _buildNotes() {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        ..._notes.map((raw) {
          if (raw is! Map) return const SizedBox.shrink();
          final n = Map<String, dynamic>.from(raw);
          final author = n['author'] is Map
              ? Map<String, dynamic>.from(n['author'] as Map)
              : const <String, dynamic>{};
          return Padding(
            padding: const EdgeInsets.only(bottom: 10),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  '${_text(author['name']).isEmpty ? 'Team' : _text(author['name'])} • ${_fmtDate(n['created_at']?.toString())}',
                  style: const TextStyle(
                    fontSize: 11,
                    color: AppColors.textMuted,
                  ),
                ),
                const SizedBox(height: 2),
                Text(
                  _text(n['note']),
                  style: const TextStyle(fontSize: 13, height: 1.4),
                ),
              ],
            ),
          );
        }),
        if (_notes.isEmpty)
          const Padding(
            padding: EdgeInsets.only(bottom: 8),
            child: Text(
              'No notes yet.',
              style: TextStyle(fontSize: 13, color: AppColors.textSecondary),
            ),
          ),
        Row(
          children: [
            Expanded(
              child: AppTextField(
                controller: _noteController,
                hint: 'Add an internal note…',
                maxLines: 2,
              ),
            ),
            const SizedBox(width: 8),
            IconButton.filled(
              onPressed: _sendingNote ? null : _addNote,
              icon: _sendingNote
                  ? const SizedBox(
                      width: 18,
                      height: 18,
                      child: CircularProgressIndicator(strokeWidth: 2),
                    )
                  : const Icon(Icons.send, size: 18),
            ),
          ],
        ),
      ],
    );
  }

  Widget _buildSection(String title, Widget child) {
    return AppCard(
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(title, style: const TextStyle(fontWeight: FontWeight.w700)),
          const SizedBox(height: 10),
          child,
        ],
      ),
    );
  }
}

// ── Interview form sheet ──────────────────────────────────────────
class _InterviewFormSheet extends StatefulWidget {
  const _InterviewFormSheet({required this.applicationId});

  final dynamic applicationId;

  @override
  State<_InterviewFormSheet> createState() => _InterviewFormSheetState();
}

class _InterviewFormSheetState extends State<_InterviewFormSheet> {
  final _formKey = GlobalKey<FormState>();
  String _type = 'video';
  DateTime? _date;
  TimeOfDay? _time;
  final _duration = TextEditingController(text: '30');
  final _location = TextEditingController();
  final _meetingLink = TextEditingController();
  final _instructions = TextEditingController();
  bool _saving = false;

  @override
  void dispose() {
    for (final c in [_duration, _location, _meetingLink, _instructions]) {
      c.dispose();
    }
    super.dispose();
  }

  Future<void> _pickDateTime() async {
    final now = DateTime.now();
    final date = await showDatePicker(
      context: context,
      initialDate: now.add(const Duration(days: 1)),
      firstDate: now,
      lastDate: DateTime(now.year + 2),
    );
    if (date == null || !mounted) return;
    final time = await showTimePicker(
      context: context,
      initialTime: TimeOfDay.now(),
    );
    setState(() {
      _date = date;
      _time = time ?? const TimeOfDay(hour: 10, minute: 0);
    });
  }

  Future<void> _submit() async {
    if (!(_formKey.currentState?.validate() ?? false)) return;
    if (_date == null) {
      showApiError(context, 'Please pick a date and time.');
      return;
    }
    final t = _time ?? const TimeOfDay(hour: 10, minute: 0);
    final scheduled = DateTime(
      _date!.year,
      _date!.month,
      _date!.day,
      t.hour,
      t.minute,
    );

    setState(() => _saving = true);
    try {
      final auth = context.read<AuthState>();
      await auth.api.post('employer/interviews', {
        'application_id': widget.applicationId,
        'type': _type,
        'scheduled_at': scheduled.toIso8601String(),
        'duration_minutes': int.tryParse(_duration.text.trim()) ?? 30,
        if (_location.text.trim().isNotEmpty) 'location': _location.text.trim(),
        if (_meetingLink.text.trim().isNotEmpty)
          'meeting_link': _meetingLink.text.trim(),
        if (_instructions.text.trim().isNotEmpty)
          'instructions': _instructions.text.trim(),
      }, token: auth.token);
      if (!mounted) return;
      showSuccess(context, 'Interview scheduled.');
      Navigator.of(context).pop(true);
    } catch (e) {
      if (mounted) showApiError(context, e);
    } finally {
      if (mounted) setState(() => _saving = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    return Padding(
      padding: EdgeInsets.only(
        left: 20,
        right: 20,
        top: 20,
        bottom: MediaQuery.of(context).viewInsets.bottom + 24,
      ),
      child: Form(
        key: _formKey,
        child: SingleChildScrollView(
          child: Column(
            mainAxisSize: MainAxisSize.min,
            crossAxisAlignment: CrossAxisAlignment.stretch,
            children: [
              const Text(
                'Schedule interview',
                style: TextStyle(fontSize: 18, fontWeight: FontWeight.w800),
              ),
              const SizedBox(height: 16),
              DropdownButtonFormField<String>(
                initialValue: _type,
                decoration: const InputDecoration(labelText: 'Type'),
                items: const [
                  DropdownMenuItem(value: 'phone', child: Text('Phone')),
                  DropdownMenuItem(value: 'video', child: Text('Video call')),
                  DropdownMenuItem(
                    value: 'in_person',
                    child: Text('In person'),
                  ),
                ],
                onChanged: (v) => setState(() => _type = v ?? 'video'),
              ),
              const SizedBox(height: 12),
              InkWell(
                onTap: _pickDateTime,
                borderRadius: BorderRadius.circular(10),
                child: InputDecorator(
                  decoration: const InputDecoration(
                    labelText: 'Date & time *',
                    suffixIcon: Icon(Icons.schedule, size: 18),
                  ),
                  child: Text(
                    _date == null
                        ? 'Select'
                        : '${_date!.day}/${_date!.month}/${_date!.year} ${_time?.format(context) ?? ''}',
                  ),
                ),
              ),
              const SizedBox(height: 12),
              AppTextField(
                controller: _duration,
                label: 'Duration (minutes)',
                keyboardType: TextInputType.number,
                validator: (v) {
                  final n = int.tryParse(v ?? '');
                  if (n == null || n < 15 || n > 480) {
                    return '15–480 minutes';
                  }
                  return null;
                },
              ),
              const SizedBox(height: 12),
              AppTextField(
                controller: _location,
                label: 'Location',
                hint: 'Office address (for in-person)',
              ),
              const SizedBox(height: 12),
              AppTextField(
                controller: _meetingLink,
                label: 'Meeting link',
                hint: 'https://meet.example.com/...',
                keyboardType: TextInputType.url,
              ),
              const SizedBox(height: 12),
              AppTextField(
                controller: _instructions,
                label: 'Instructions for candidate',
                maxLines: 2,
              ),
              const SizedBox(height: 20),
              AppButton(
                label: 'Schedule',
                icon: Icons.send_outlined,
                loading: _saving,
                onPressed: _submit,
              ),
            ],
          ),
        ),
      ),
    );
  }
}

// ── Offer form sheet ──────────────────────────────────────────────
class _OfferFormSheet extends StatefulWidget {
  const _OfferFormSheet({required this.applicationId});

  final dynamic applicationId;

  @override
  State<_OfferFormSheet> createState() => _OfferFormSheetState();
}

class _OfferFormSheetState extends State<_OfferFormSheet> {
  final _formKey = GlobalKey<FormState>();
  final _designation = TextEditingController();
  final _salary = TextEditingController();
  final _workLocation = TextEditingController();
  DateTime? _joiningDate;
  bool _saving = false;

  @override
  void dispose() {
    for (final c in [_designation, _salary, _workLocation]) {
      c.dispose();
    }
    super.dispose();
  }

  Future<void> _pickJoining() async {
    final picked = await showDatePicker(
      context: context,
      initialDate: DateTime.now().add(const Duration(days: 30)),
      firstDate: DateTime.now(),
      lastDate: DateTime.now().add(const Duration(days: 365)),
    );
    if (picked != null) setState(() => _joiningDate = picked);
  }

  Future<void> _submit() async {
    if (!(_formKey.currentState?.validate() ?? false)) return;
    setState(() => _saving = true);
    try {
      final auth = context.read<AuthState>();
      await auth.api.post('employer/offers', {
        'application_id': widget.applicationId,
        'designation': _designation.text.trim(),
        'salary': double.tryParse(_salary.text.trim()) ?? 0,
        if (_joiningDate != null)
          'joining_date':
              '${_joiningDate!.year.toString().padLeft(4, '0')}-${_joiningDate!.month.toString().padLeft(2, '0')}-${_joiningDate!.day.toString().padLeft(2, '0')}',
        if (_workLocation.text.trim().isNotEmpty)
          'work_location': _workLocation.text.trim(),
      }, token: auth.token);
      if (!mounted) return;
      showSuccess(context, 'Offer sent.');
      Navigator.of(context).pop(true);
    } catch (e) {
      if (mounted) showApiError(context, e);
    } finally {
      if (mounted) setState(() => _saving = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    return Padding(
      padding: EdgeInsets.only(
        left: 20,
        right: 20,
        top: 20,
        bottom: MediaQuery.of(context).viewInsets.bottom + 24,
      ),
      child: Form(
        key: _formKey,
        child: SingleChildScrollView(
          child: Column(
            mainAxisSize: MainAxisSize.min,
            crossAxisAlignment: CrossAxisAlignment.stretch,
            children: [
              const Text(
                'Send offer',
                style: TextStyle(fontSize: 18, fontWeight: FontWeight.w800),
              ),
              const SizedBox(height: 16),
              AppTextField(
                controller: _designation,
                label: 'Designation *',
                hint: 'e.g. Senior Developer',
                validator: (v) =>
                    (v == null || v.trim().isEmpty) ? 'Required' : null,
              ),
              const SizedBox(height: 12),
              AppTextField(
                controller: _salary,
                label: 'Salary *',
                hint: 'Annual CTC',
                keyboardType: TextInputType.number,
                validator: (v) {
                  final n = double.tryParse(v ?? '');
                  if (n == null || n < 0) return 'Enter a valid amount';
                  return null;
                },
              ),
              const SizedBox(height: 12),
              AppTextField(
                controller: _workLocation,
                label: 'Work location',
                hint: 'e.g. Pune / Remote',
              ),
              const SizedBox(height: 12),
              InkWell(
                onTap: _pickJoining,
                borderRadius: BorderRadius.circular(10),
                child: InputDecorator(
                  decoration: const InputDecoration(
                    labelText: 'Joining date',
                    suffixIcon: Icon(Icons.calendar_today_outlined, size: 18),
                  ),
                  child: Text(
                    _joiningDate == null
                        ? 'Select date'
                        : '${_joiningDate!.day}/${_joiningDate!.month}/${_joiningDate!.year}',
                  ),
                ),
              ),
              const SizedBox(height: 20),
              AppButton(
                label: 'Send offer',
                icon: Icons.send_outlined,
                loading: _saving,
                onPressed: _submit,
              ),
            ],
          ),
        ),
      ),
    );
  }
}
