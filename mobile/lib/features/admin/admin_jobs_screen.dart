import 'package:flutter/material.dart';
import 'package:provider/provider.dart';

import '../../core/auth/auth_state.dart';
import '../../core/theme/app_theme.dart';
import '../../core/widgets/app_widgets.dart';
import '../candidate/candidate_widgets.dart';
import 'admin_utils.dart';

/// Jobs moderation: list/filter job postings and approve or reject them.
///
/// Endpoints:
/// - `GET admin/jobs?status&q&per_page&page`
/// - `POST admin/jobs/{id}/approve`
/// - `POST admin/jobs/{id}/reject` `{reason}`
class AdminJobsScreen extends StatefulWidget {
  const AdminJobsScreen({super.key});

  @override
  State<AdminJobsScreen> createState() => _AdminJobsScreenState();
}

class _AdminJobsScreenState extends State<AdminJobsScreen> {
  static const _statuses = [
    'all',
    'pending',
    'active',
    'draft',
    'closed',
    'rejected',
  ];

  final _search = TextEditingController();
  List<Map<String, dynamic>> _items = const [];
  Map<String, dynamic> _pagination = const {};
  String _status = 'all';
  int _page = 1;
  bool _loading = true;
  Object? _error;
  final Set<int> _busy = {};

  @override
  void initState() {
    super.initState();
    _load();
  }

  @override
  void dispose() {
    _search.dispose();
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
        'admin/jobs',
        query: {
          'per_page': 20,
          'page': _page,
          if (_status != 'all') 'status': _status,
          if (_search.text.trim().isNotEmpty) 'q': _search.text.trim(),
        },
        token: auth.token,
      );
      if (!mounted) return;
      final split = splitPaginated(data);
      setState(() {
        _items = split.items;
        _pagination = split.pagination;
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

  void _applyFilter(String status) {
    if (status == _status) return;
    setState(() {
      _status = status;
      _page = 1;
    });
    _load();
  }

  Future<void> _searchNow() async {
    setState(() => _page = 1);
    await _load();
  }

  Future<void> _approve(Map<String, dynamic> job) async {
    final id = (job['id'] as num?)?.toInt();
    if (id == null) return;
    final ok = await confirmAdminAction(
      context,
      title: 'Approve job?',
      message:
          '"${job['title'] ?? 'This job'}" will be published and visible to candidates.',
      confirmLabel: 'Approve',
    );
    if (!ok || !mounted) return;
    await _act(
      id,
      () => context.read<AuthState>().api.post(
        'admin/jobs/$id/approve',
        const {},
        token: context.read<AuthState>().token,
      ),
      'Job approved.',
    );
  }

  Future<void> _reject(Map<String, dynamic> job) async {
    final id = (job['id'] as num?)?.toInt();
    if (id == null) return;
    final reason = await promptAdminReason(
      context,
      title: 'Reject job',
      hint: 'Reason shown to the employer…',
    );
    if (reason == null || !mounted) return;
    await _act(
      id,
      () => context.read<AuthState>().api.post('admin/jobs/$id/reject', {
        'reason': reason,
      }, token: context.read<AuthState>().token),
      'Job rejected.',
    );
  }

  Future<void> _act(
    int id,
    Future<dynamic> Function() call,
    String done,
  ) async {
    setState(() => _busy.add(id));
    try {
      await call();
      if (!mounted) return;
      showSuccess(context, done);
      await _load();
    } catch (e) {
      if (mounted) showApiError(context, e);
    } finally {
      if (mounted) setState(() => _busy.remove(id));
    }
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      body: Column(
        children: [
          _toolbar(),
          Expanded(
            child: _loading
                ? const LoadingView(message: 'Loading jobs…')
                : _error != null
                ? isForbidden(_error!)
                      ? AdminForbiddenView(onRetry: _load)
                      : ErrorView(error: _error!, onRetry: _load)
                : RefreshIndicator(
                    onRefresh: _load,
                    child: _items.isEmpty
                        ? ListView(
                            children: const [
                              SizedBox(height: 120),
                              EmptyState(
                                icon: Icons.work_off_outlined,
                                title: 'No jobs found',
                                message: 'Try a different filter or search.',
                              ),
                            ],
                          )
                        : ListView.separated(
                            padding: const EdgeInsets.fromLTRB(16, 4, 16, 16),
                            itemCount: _items.length + 1,
                            separatorBuilder: (_, _) =>
                                const SizedBox(height: 10),
                            itemBuilder: (context, i) {
                              if (i == _items.length) {
                                return AdminPager(
                                  pagination: _pagination,
                                  onPage: (p) {
                                    setState(() => _page = p);
                                    _load();
                                  },
                                );
                              }
                              return _jobCard(_items[i]);
                            },
                          ),
                  ),
          ),
        ],
      ),
    );
  }

  Widget _toolbar() {
    return Container(
      color: AppColors.surface,
      padding: const EdgeInsets.fromLTRB(16, 12, 16, 8),
      child: Column(
        children: [
          TextField(
            controller: _search,
            textInputAction: TextInputAction.search,
            onSubmitted: (_) => _searchNow(),
            decoration: InputDecoration(
              hintText: 'Search jobs or companies…',
              prefixIcon: const Icon(Icons.search, size: 20),
              isDense: true,
            ),
          ),
          const SizedBox(height: 8),
          SizedBox(
            height: 36,
            child: ListView.separated(
              scrollDirection: Axis.horizontal,
              itemCount: _statuses.length,
              separatorBuilder: (_, _) => const SizedBox(width: 8),
              itemBuilder: (context, i) {
                final s = _statuses[i];
                final selected = s == _status;
                return ChoiceChip(
                  label: Text(s == 'all' ? 'All' : s),
                  selected: selected,
                  onSelected: (_) => _applyFilter(s),
                );
              },
            ),
          ),
        ],
      ),
    );
  }

  Widget _jobCard(Map<String, dynamic> job) {
    final id = (job['id'] as num?)?.toInt();
    final company = asMap(job['company']);
    final companyName =
        company['name']?.toString() ??
        asMap(job['employer'])['name']?.toString() ??
        '';
    final status = job['status']?.toString() ?? '';
    final isPending = status == 'pending';
    final busy = id != null && _busy.contains(id);

    return AppCard(
      padding: const EdgeInsets.all(14),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      job['title']?.toString() ?? 'Untitled job',
                      style: const TextStyle(
                        fontSize: 15,
                        fontWeight: FontWeight.w700,
                      ),
                      maxLines: 2,
                      overflow: TextOverflow.ellipsis,
                    ),
                    const SizedBox(height: 4),
                    Text(
                      [
                        if (companyName.isNotEmpty) companyName,
                        if (job['location'] != null) job['location'].toString(),
                        if (job['job_type'] != null)
                          asMap(job['job_type'])['name']?.toString() ??
                              job['job_type'].toString(),
                      ].join('  ·  '),
                      style: const TextStyle(
                        fontSize: 12,
                        color: AppColors.textSecondary,
                      ),
                      maxLines: 2,
                      overflow: TextOverflow.ellipsis,
                    ),
                  ],
                ),
              ),
              const SizedBox(width: 8),
              StatusBadge(status: status.isEmpty ? 'unknown' : status),
            ],
          ),
          const SizedBox(height: 6),
          Text(
            'Posted ${fmtDate(job['created_at'])}',
            style: const TextStyle(fontSize: 11, color: AppColors.textMuted),
          ),
          if (isPending) ...[
            const SizedBox(height: 10),
            Row(
              children: [
                Expanded(
                  child: FilledButton.icon(
                    onPressed: busy ? null : () => _approve(job),
                    icon: busy
                        ? const SizedBox(
                            width: 16,
                            height: 16,
                            child: CircularProgressIndicator(
                              strokeWidth: 2,
                              color: Colors.white,
                            ),
                          )
                        : const Icon(Icons.check, size: 18),
                    label: const Text('Approve'),
                    style: FilledButton.styleFrom(
                      backgroundColor: AppColors.success,
                      padding: const EdgeInsets.symmetric(vertical: 10),
                    ),
                  ),
                ),
                const SizedBox(width: 10),
                Expanded(
                  child: OutlinedButton.icon(
                    onPressed: busy ? null : () => _reject(job),
                    icon: const Icon(Icons.close, size: 18),
                    label: const Text('Reject'),
                    style: OutlinedButton.styleFrom(
                      foregroundColor: AppColors.danger,
                      side: const BorderSide(color: AppColors.danger),
                      padding: const EdgeInsets.symmetric(vertical: 10),
                    ),
                  ),
                ),
              ],
            ),
          ],
        ],
      ),
    );
  }
}
