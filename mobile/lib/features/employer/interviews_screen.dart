import 'package:flutter/material.dart';
import 'package:provider/provider.dart';

import '../../core/auth/auth_state.dart';
import '../../core/theme/app_theme.dart';
import '../../core/widgets/app_widgets.dart';
import 'applicant_detail_screen.dart';

/// Employer interview list: `GET employer/interviews` (paginated).
/// Items are Interview models with `application.job` and `application.candidate`.
class EmployerInterviewsScreen extends StatefulWidget {
  const EmployerInterviewsScreen({super.key});

  @override
  State<EmployerInterviewsScreen> createState() =>
      _EmployerInterviewsScreenState();
}

class _EmployerInterviewsScreenState extends State<EmployerInterviewsScreen> {
  List<dynamic> _items = [];
  List<dynamic> _applications = [];
  Map<String, dynamic>? _pagination;
  bool _loading = true;
  bool _loadingMore = false;
  Object? _error;

  @override
  void initState() {
    super.initState();
    _load();
    _loadApplications();
  }

  int get _page => (_pagination?['current_page'] as num?)?.toInt() ?? 1;
  int get _lastPage => (_pagination?['last_page'] as num?)?.toInt() ?? 1;

  Future<void> _load({int page = 1}) async {
    if (page == 1) {
      setState(() {
        _loading = true;
        _error = null;
      });
    } else {
      setState(() => _loadingMore = true);
    }
    try {
      final auth = context.read<AuthState>();
      final data = await auth.api.get(
        'employer/interviews',
        token: auth.token,
        query: {'page': page},
      );
      if (!mounted) return;
      final map = Map<String, dynamic>.from(data as Map);
      final items = map['items'] is List ? map['items'] as List : const [];
      setState(() {
        _items = page == 1 ? items : [..._items, ...items];
        _pagination = map['pagination'] is Map
            ? Map<String, dynamic>.from(map['pagination'] as Map)
            : null;
        _loading = false;
        _loadingMore = false;
      });
    } catch (e) {
      if (!mounted) return;
      setState(() {
        _error = e;
        _loading = false;
        _loadingMore = false;
      });
    }
  }

  /// Recent applicants used to pick which application to schedule for.
  Future<void> _loadApplications() async {
    try {
      final auth = context.read<AuthState>();
      final data = await auth.api.get(
        'employer/applicants',
        token: auth.token,
        query: {'per_page': 50},
      );
      if (!mounted) return;
      final map = Map<String, dynamic>.from(data as Map);
      setState(() {
        _applications = map['items'] is List ? map['items'] as List : const [];
      });
    } catch (_) {
      /* schedule sheet will just lack the picker */
    }
  }

  Future<void> _schedule() async {
    final created = await showModalBottomSheet<bool>(
      context: context,
      isScrollControlled: true,
      builder: (_) => _ScheduleSheet(applications: _applications),
    );
    if (created == true) _load();
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(title: const Text('Interviews')),
      floatingActionButton: FloatingActionButton.extended(
        onPressed: _schedule,
        icon: const Icon(Icons.add),
        label: const Text('Schedule'),
      ),
      body: _loading
          ? const LoadingView()
          : _error != null
          ? ErrorView(error: _error!, onRetry: _load)
          : _items.isEmpty
          ? const EmptyState(
              icon: Icons.event_available_outlined,
              title: 'No interviews',
              message: 'Scheduled interviews will appear here.',
            )
          : RefreshIndicator(
              onRefresh: _load,
              child: ListView.separated(
                padding: const EdgeInsets.fromLTRB(16, 8, 16, 90),
                itemCount: _items.length + (_page < _lastPage ? 1 : 0),
                separatorBuilder: (_, _) => const SizedBox(height: 10),
                itemBuilder: (context, i) {
                  if (i >= _items.length) {
                    return Center(
                      child: _loadingMore
                          ? const Padding(
                              padding: EdgeInsets.all(12),
                              child: CircularProgressIndicator(strokeWidth: 2),
                            )
                          : TextButton(
                              onPressed: () => _load(page: _page + 1),
                              child: const Text('Load more'),
                            ),
                    );
                  }
                  final it = Map<String, dynamic>.from(_items[i] as Map);
                  return _InterviewCard(interview: it);
                },
              ),
            ),
    );
  }
}

class _InterviewCard extends StatelessWidget {
  const _InterviewCard({required this.interview});

  final Map<String, dynamic> interview;

  @override
  Widget build(BuildContext context) {
    final app = interview['application'] is Map
        ? Map<String, dynamic>.from(interview['application'] as Map)
        : const <String, dynamic>{};
    final candidate = app['candidate'] is Map
        ? Map<String, dynamic>.from(app['candidate'] as Map)
        : const <String, dynamic>{};
    final job = app['job'] is Map
        ? Map<String, dynamic>.from(app['job'] as Map)
        : const <String, dynamic>{};

    final name = candidate['name']?.toString() ?? 'Candidate';
    final scheduledAt = interview['scheduled_at']?.toString();
    final dt = DateTime.tryParse(scheduledAt ?? '');
    final type = interview['type']?.toString() ?? '';

    String when = scheduledAt ?? '';
    if (dt != null) {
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
      final h = dt.hour % 12 == 0 ? 12 : dt.hour % 12;
      when =
          '${dt.day} ${months[dt.month - 1]} ${dt.year}, ${h.toString().padLeft(2, '0')}:${dt.minute.toString().padLeft(2, '0')} ${dt.hour >= 12 ? 'PM' : 'AM'}';
    }

    return AppCard(
      padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 12),
      onTap: app['id'] != null
          ? () => Navigator.of(context).push(
              MaterialPageRoute(
                builder: (_) => ApplicantDetailScreen(applicationId: app['id']),
              ),
            )
          : null,
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Container(
            width: 42,
            height: 42,
            decoration: BoxDecoration(
              color: AppColors.primary.withValues(alpha: 0.1),
              borderRadius: BorderRadius.circular(12),
            ),
            child: const Icon(
              Icons.videocam_outlined,
              color: AppColors.primary,
              size: 20,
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
                ),
                Text(
                  job['title']?.toString() ?? '',
                  style: const TextStyle(
                    fontSize: 12,
                    color: AppColors.textSecondary,
                  ),
                ),
                const SizedBox(height: 4),
                Row(
                  children: [
                    const Icon(
                      Icons.schedule,
                      size: 14,
                      color: AppColors.textMuted,
                    ),
                    const SizedBox(width: 4),
                    Expanded(
                      child: Text(
                        when,
                        style: const TextStyle(
                          fontSize: 12,
                          color: AppColors.textSecondary,
                        ),
                      ),
                    ),
                  ],
                ),
                if ((interview['meeting_link']?.toString() ?? '').isNotEmpty ||
                    (interview['location']?.toString() ?? '').isNotEmpty)
                  Padding(
                    padding: const EdgeInsets.only(top: 2),
                    child: Text(
                      (interview['meeting_link']?.toString() ?? '').isNotEmpty
                          ? interview['meeting_link'].toString()
                          : interview['location'].toString(),
                      style: const TextStyle(
                        fontSize: 11,
                        color: AppColors.primary,
                        decoration: TextDecoration.underline,
                      ),
                      maxLines: 1,
                      overflow: TextOverflow.ellipsis,
                    ),
                  ),
              ],
            ),
          ),
          Column(
            crossAxisAlignment: CrossAxisAlignment.end,
            children: [
              if (type.isNotEmpty) StatusBadge(status: type),
              const SizedBox(height: 6),
              StatusBadge(
                status: interview['status']?.toString() ?? 'scheduled',
              ),
            ],
          ),
        ],
      ),
    );
  }
}

/// Bottom sheet to schedule an interview for a chosen application.
class _ScheduleSheet extends StatefulWidget {
  const _ScheduleSheet({required this.applications});

  final List<dynamic> applications;

  @override
  State<_ScheduleSheet> createState() => _ScheduleSheetState();
}

class _ScheduleSheetState extends State<_ScheduleSheet> {
  final _formKey = GlobalKey<FormState>();
  dynamic _applicationId;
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
    if (_applicationId == null) {
      showApiError(context, 'Please select an applicant.');
      return;
    }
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
        'application_id': _applicationId,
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
              DropdownButtonFormField<dynamic>(
                initialValue: _applicationId,
                isExpanded: true,
                decoration: const InputDecoration(labelText: 'Applicant *'),
                items: widget.applications.whereType<Map>().map((raw) {
                  final a = Map<String, dynamic>.from(raw);
                  final c = a['candidate'] is Map
                      ? Map<String, dynamic>.from(a['candidate'] as Map)
                      : const <String, dynamic>{};
                  return DropdownMenuItem<dynamic>(
                    value: a['id'],
                    child: Text(
                      '${c['name'] ?? 'Candidate'} — ${a['job_title'] ?? ''}',
                      overflow: TextOverflow.ellipsis,
                    ),
                  );
                }).toList(),
                onChanged: (v) => setState(() => _applicationId = v),
              ),
              const SizedBox(height: 12),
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
              AppTextField(controller: _location, label: 'Location'),
              const SizedBox(height: 12),
              AppTextField(
                controller: _meetingLink,
                label: 'Meeting link',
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
