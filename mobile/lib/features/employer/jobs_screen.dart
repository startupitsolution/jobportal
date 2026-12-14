import 'package:flutter/material.dart';
import 'package:provider/provider.dart';

import '../../core/auth/auth_state.dart';
import '../../core/theme/app_theme.dart';
import '../../core/widgets/app_widgets.dart';
import 'applicants_screen.dart';
import 'job_form_screen.dart';

/// Employer job list: `GET employer/jobs?status=&page=` → {items, pagination}.
/// Supports status filter chips and per-job actions (applicants/edit/status/delete).
class EmployerJobsScreen extends StatefulWidget {
  const EmployerJobsScreen({super.key});

  @override
  State<EmployerJobsScreen> createState() => _EmployerJobsScreenState();
}

class _EmployerJobsScreenState extends State<EmployerJobsScreen> {
  static const _statuses = ['all', 'active', 'pending', 'paused', 'closed'];

  String _status = 'all';
  List<dynamic> _items = [];
  Map<String, dynamic>? _pagination;
  bool _loading = true;
  Object? _error;

  @override
  void initState() {
    super.initState();
    _load();
  }

  int get _page => (_pagination?['current_page'] as num?)?.toInt() ?? 1;
  int get _lastPage => (_pagination?['last_page'] as num?)?.toInt() ?? 1;

  Future<void> _load({int page = 1}) async {
    setState(() {
      _loading = true;
      _error = null;
    });
    try {
      final auth = context.read<AuthState>();
      final data = await auth.api.get(
        'employer/jobs',
        token: auth.token,
        query: {'page': page, if (_status != 'all') 'status': _status},
      );
      if (!mounted) return;
      setState(() {
        final map = Map<String, dynamic>.from(data as Map);
        _items = map['items'] is List ? map['items'] as List : const [];
        _pagination = map['pagination'] is Map
            ? Map<String, dynamic>.from(map['pagination'] as Map)
            : null;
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

  Future<void> _postJob() async {
    final created = await Navigator.of(context)
        .push<bool>(MaterialPageRoute(builder: (_) => const JobFormScreen()));
    if (created == true) _load();
  }

  Future<void> _editJob(Map<String, dynamic> job) async {
    // jobShow returns the full job model needed to prefill the form.
    Map<String, dynamic>? full = job;
    try {
      final auth = context.read<AuthState>();
      final data = await auth.api.get(
        'employer/jobs/${job['id']}',
        token: auth.token,
      );
      if (data is Map && data['job'] is Map) {
        full = Map<String, dynamic>.from(data['job'] as Map);
      }
    } catch (_) {
      /* fall back to list payload */
    }
    if (!mounted) return;
    final saved = await Navigator.of(
      context,
    ).push<bool>(MaterialPageRoute(builder: (_) => JobFormScreen(job: full)));
    if (saved == true) _load();
  }

  /// `POST employer/jobs/{id}/duplicate` copies the job (and its skills /
  /// screening questions) server-side, then we refresh and open the copy
  /// in the edit form so the employer can review it.
  Future<void> _duplicateJob(Map<String, dynamic> job) async {
    try {
      final auth = context.read<AuthState>();
      final data = await auth.api.post(
        'employer/jobs/${job['id']}/duplicate',
        const {},
        token: auth.token,
      );
      if (!mounted) return;
      showSuccess(context, 'Job duplicated.');
      _load();
      final newJob = data is Map && data['job'] is Map
          ? Map<String, dynamic>.from(data['job'] as Map)
          : null;
      if (newJob != null) {
        await Navigator.of(context).push<bool>(
          MaterialPageRoute(builder: (_) => JobFormScreen(job: newJob)),
        );
        if (mounted) _load();
      }
    } catch (e) {
      if (mounted) showApiError(context, e);
    }
  }

  Future<void> _changeStatus(Map<String, dynamic> job, String status) async {
    try {
      final auth = context.read<AuthState>();
      await auth.api.post('employer/jobs/${job['id']}/status', {
        'status': status,
      }, token: auth.token);
      if (!mounted) return;
      showSuccess(context, 'Job marked as $status.');
      _load();
    } catch (e) {
      if (mounted) showApiError(context, e);
    }
  }

  Future<void> _deleteJob(Map<String, dynamic> job) async {
    final confirm = await showDialog<bool>(
      context: context,
      builder: (ctx) => AlertDialog(
        title: const Text('Delete job?'),
        content: Text(
          '"${job['title']}" will be permanently deleted along with its applications.',
        ),
        actions: [
          TextButton(
            onPressed: () => Navigator.pop(ctx, false),
            child: const Text('Cancel'),
          ),
          FilledButton(
            style: FilledButton.styleFrom(backgroundColor: AppColors.danger),
            onPressed: () => Navigator.pop(ctx, true),
            child: const Text('Delete'),
          ),
        ],
      ),
    );
    if (confirm != true || !mounted) return;
    try {
      final auth = context.read<AuthState>();
      await auth.api.delete('employer/jobs/${job['id']}', token: auth.token);
      if (!mounted) return;
      showSuccess(context, 'Job deleted.');
      _load();
    } catch (e) {
      if (mounted) showApiError(context, e);
    }
  }

  void _openMenu(Map<String, dynamic> job) {
    showModalBottomSheet(
      context: context,
      builder: (ctx) => SafeArea(
        child: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            ListTile(
              leading: const Icon(Icons.people_outline),
              title: const Text('View applicants'),
              onTap: () {
                Navigator.pop(ctx);
                Navigator.of(context).push(
                  MaterialPageRoute(
                    builder: (_) =>
                        EmployerApplicantsScreen(initialJobId: job['id']),
                  ),
                );
              },
            ),
            ListTile(
              leading: const Icon(Icons.edit_outlined),
              title: const Text('Edit job'),
              onTap: () {
                Navigator.pop(ctx);
                _editJob(job);
              },
            ),
            ListTile(
              leading: const Icon(Icons.copy_outlined),
              title: const Text('Duplicate job'),
              onTap: () {
                Navigator.pop(ctx);
                _duplicateJob(job);
              },
            ),
            const Divider(height: 1),
            for (final s in ['active', 'paused', 'closed'])
              ListTile(
                leading: Icon(
                  job['status'] == s
                      ? Icons.radio_button_checked
                      : Icons.radio_button_off,
                  color: job['status'] == s ? AppColors.primary : null,
                ),
                title: Text('Mark as ${s[0].toUpperCase()}${s.substring(1)}'),
                onTap: () {
                  Navigator.pop(ctx);
                  if (job['status'] != s) _changeStatus(job, s);
                },
              ),
            const Divider(height: 1),
            ListTile(
              leading: const Icon(
                Icons.delete_outline,
                color: AppColors.danger,
              ),
              title: const Text(
                'Delete job',
                style: TextStyle(color: AppColors.danger),
              ),
              onTap: () {
                Navigator.pop(ctx);
                _deleteJob(job);
              },
            ),
            const SizedBox(height: 8),
          ],
        ),
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(title: const Text('Jobs')),
      floatingActionButton: FloatingActionButton.extended(
        onPressed: _postJob,
        icon: const Icon(Icons.add),
        label: const Text('Post Job'),
      ),
      body: Column(
        children: [
          SizedBox(
            height: 52,
            child: ListView(
              scrollDirection: Axis.horizontal,
              padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 8),
              children: _statuses.map((s) {
                final selected = _status == s;
                return Padding(
                  padding: const EdgeInsets.only(right: 8),
                  child: ChoiceChip(
                    label: Text(s == 'all' ? 'All' : _cap(s)),
                    selected: selected,
                    onSelected: (_) {
                      if (_status == s) return;
                      setState(() => _status = s);
                      _load();
                    },
                  ),
                );
              }).toList(),
            ),
          ),
          Expanded(child: _buildBody()),
        ],
      ),
    );
  }

  Widget _buildBody() {
    if (_loading) return const LoadingView();
    if (_error != null) return ErrorView(error: _error!, onRetry: _load);
    if (_items.isEmpty) {
      return EmptyState(
        icon: Icons.work_outline,
        title: 'No jobs found',
        message: _status == 'all'
            ? 'Post your first job to start receiving applicants.'
            : 'No jobs with status "${_cap(_status)}".',
        actionLabel: _status == 'all' ? 'Post Job' : null,
        onAction: _status == 'all' ? _postJob : null,
      );
    }
    return RefreshIndicator(
      onRefresh: _load,
      child: ListView.separated(
        padding: const EdgeInsets.fromLTRB(16, 4, 16, 90),
        itemCount: _items.length + (_page < _lastPage ? 1 : 0),
        separatorBuilder: (_, _) => const SizedBox(height: 10),
        itemBuilder: (context, i) {
          if (i >= _items.length) {
            return Center(
              child: TextButton(
                onPressed: () => _load(page: _page + 1),
                child: const Text('Load more'),
              ),
            );
          }
          final job = Map<String, dynamic>.from(_items[i] as Map);
          return _JobCard(job: job, onTap: () => _openMenu(job));
        },
      ),
    );
  }

  static String _cap(String s) =>
      s.isEmpty ? s : '${s[0].toUpperCase()}${s.substring(1)}';
}

class _JobCard extends StatelessWidget {
  const _JobCard({required this.job, required this.onTap});

  final Map<String, dynamic> job;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) {
    final applicants = (job['applications_count'] as num?)?.toInt();
    final location = job['location']?.toString();
    final salary = job['salary']?.toString();
    final deadline = job['deadline']?.toString();
    final skills = job['skills'] is List ? job['skills'] as List : const [];

    return AppCard(
      onTap: onTap,
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              Expanded(
                child: Text(
                  job['title']?.toString() ?? 'Untitled',
                  style: const TextStyle(
                    fontWeight: FontWeight.w700,
                    fontSize: 15,
                  ),
                  maxLines: 1,
                  overflow: TextOverflow.ellipsis,
                ),
              ),
              StatusBadge(status: job['status']?.toString() ?? 'draft'),
            ],
          ),
          const SizedBox(height: 6),
          Wrap(
            spacing: 12,
            runSpacing: 4,
            children: [
              if (job['job_type'] != null)
                _meta(Icons.schedule_outlined, job['job_type'].toString()),
              if (location != null &&
                  location.isNotEmpty &&
                  location != 'Not specified')
                _meta(Icons.place_outlined, location),
              if (job['is_remote'] == true)
                _meta(Icons.home_work_outlined, 'Remote'),
              if (salary != null && salary.isNotEmpty)
                _meta(Icons.currency_rupee, salary),
            ],
          ),
          if (skills.isNotEmpty) ...[
            const SizedBox(height: 8),
            Wrap(
              spacing: 6,
              runSpacing: 4,
              children: skills
                  .take(4)
                  .map(
                    (s) => Container(
                      padding: const EdgeInsets.symmetric(
                        horizontal: 8,
                        vertical: 2,
                      ),
                      decoration: BoxDecoration(
                        color: AppColors.primary.withValues(alpha: 0.08),
                        borderRadius: BorderRadius.circular(12),
                      ),
                      child: Text(
                        s.toString(),
                        style: const TextStyle(
                          fontSize: 11,
                          color: AppColors.primary,
                        ),
                      ),
                    ),
                  )
                  .toList(),
            ),
          ],
          const SizedBox(height: 10),
          Row(
            children: [
              Icon(
                Icons.people_outline,
                size: 15,
                color: AppColors.textSecondary,
              ),
              const SizedBox(width: 4),
              Text(
                applicants == null
                    ? '— applicants'
                    : '$applicants applicant${applicants == 1 ? '' : 's'}',
                style: const TextStyle(
                  fontSize: 12,
                  color: AppColors.textSecondary,
                ),
              ),
              const Spacer(),
              if (deadline != null && deadline.isNotEmpty)
                Text(
                  'Deadline $deadline',
                  style: const TextStyle(
                    fontSize: 11,
                    color: AppColors.textMuted,
                  ),
                ),
              const SizedBox(width: 8),
              const Icon(Icons.more_vert, size: 18, color: AppColors.textMuted),
            ],
          ),
        ],
      ),
    );
  }

  Widget _meta(IconData icon, String text) {
    return Row(
      mainAxisSize: MainAxisSize.min,
      children: [
        Icon(icon, size: 13, color: AppColors.textMuted),
        const SizedBox(width: 3),
        Text(
          text,
          style: const TextStyle(fontSize: 12, color: AppColors.textSecondary),
        ),
      ],
    );
  }
}
