import 'package:flutter/material.dart';
import 'package:provider/provider.dart';

import '../../core/auth/auth_state.dart';
import '../../core/theme/app_theme.dart';
import '../../core/widgets/app_widgets.dart';
import '../candidate/candidate_widgets.dart';
import 'admin_utils.dart';

/// Company verification moderation.
///
/// Endpoints:
/// - `GET admin/companies?status&q&verification_status&per_page&page`
/// - `POST admin/companies/{id}/verify`
/// - `POST admin/companies/{id}/reject-verification` `{reason}`
class AdminCompaniesScreen extends StatefulWidget {
  const AdminCompaniesScreen({super.key});

  @override
  State<AdminCompaniesScreen> createState() => _AdminCompaniesScreenState();
}

class _AdminCompaniesScreenState extends State<AdminCompaniesScreen> {
  static const _verifications = [
    'all',
    'pending',
    'verified',
    'rejected',
    'unverified',
  ];

  final _search = TextEditingController();
  List<Map<String, dynamic>> _items = const [];
  Map<String, dynamic> _pagination = const {};
  String _verification = 'all';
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
        'admin/companies',
        query: {
          'per_page': 20,
          'page': _page,
          if (_verification != 'all') 'verification_status': _verification,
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

  void _applyFilter(String v) {
    if (v == _verification) return;
    setState(() {
      _verification = v;
      _page = 1;
    });
    _load();
  }

  Future<void> _verify(Map<String, dynamic> company) async {
    final id = (company['id'] as num?)?.toInt();
    if (id == null) return;
    final ok = await confirmAdminAction(
      context,
      title: 'Verify company?',
      message:
          '"${company['name'] ?? 'This company'}" will be marked as verified.',
      confirmLabel: 'Verify',
    );
    if (!ok || !mounted) return;
    await _act(
      id,
      () => context.read<AuthState>().api.post(
        'admin/companies/$id/verify',
        const {},
        token: context.read<AuthState>().token,
      ),
      'Company verified.',
    );
  }

  Future<void> _reject(Map<String, dynamic> company) async {
    final id = (company['id'] as num?)?.toInt();
    if (id == null) return;
    final reason = await promptAdminReason(
      context,
      title: 'Reject verification',
      hint: 'Reason shown to the company…',
    );
    if (reason == null || !mounted) return;
    await _act(
      id,
      () => context.read<AuthState>().api.post(
        'admin/companies/$id/reject-verification',
        {'reason': reason},
        token: context.read<AuthState>().token,
      ),
      'Verification rejected.',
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
                ? const LoadingView(message: 'Loading companies…')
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
                                icon: Icons.business_outlined,
                                title: 'No companies found',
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
                              return _companyCard(_items[i]);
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
            onSubmitted: (_) {
              setState(() => _page = 1);
              _load();
            },
            decoration: InputDecoration(
              hintText: 'Search companies…',
              prefixIcon: const Icon(Icons.search, size: 20),
              suffixIcon: IconButton(
                icon: const Icon(Icons.tune, size: 20),
                onPressed: () {
                  setState(() => _page = 1);
                  _load();
                },
              ),
              isDense: true,
            ),
          ),
          const SizedBox(height: 8),
          SizedBox(
            height: 36,
            child: ListView.separated(
              scrollDirection: Axis.horizontal,
              itemCount: _verifications.length,
              separatorBuilder: (_, _) => const SizedBox(width: 8),
              itemBuilder: (context, i) {
                final v = _verifications[i];
                return ChoiceChip(
                  label: Text(v == 'all' ? 'All' : v.replaceAll('_', ' ')),
                  selected: v == _verification,
                  onSelected: (_) => _applyFilter(v),
                );
              },
            ),
          ),
        ],
      ),
    );
  }

  Widget _companyCard(Map<String, dynamic> company) {
    final id = (company['id'] as num?)?.toInt();
    final verification =
        company['verification_status']?.toString() ?? 'unverified';
    final isPending = verification == 'pending';
    final busy = id != null && _busy.contains(id);

    return AppCard(
      padding: const EdgeInsets.all(14),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              AppAvatar(
                name: company['name']?.toString(),
                imageUrl: company['logo']?.toString(),
                radius: 22,
              ),
              const SizedBox(width: 12),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      company['name']?.toString() ?? 'Unnamed company',
                      style: const TextStyle(
                        fontSize: 15,
                        fontWeight: FontWeight.w700,
                      ),
                      maxLines: 2,
                      overflow: TextOverflow.ellipsis,
                    ),
                    const SizedBox(height: 2),
                    Text(
                      [
                        if (company['industry'] != null)
                          company['industry'].toString(),
                        if (company['location'] != null)
                          company['location'].toString(),
                        if (company['status'] != null)
                          'status: ${company['status']}',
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
            ],
          ),
          const SizedBox(height: 8),
          Row(
            children: [
              StatusBadge(status: verification),
              const SizedBox(width: 8),
              if (company['status'] != null)
                StatusBadge(status: company['status'].toString()),
              const Spacer(),
              Text(
                'Since ${fmtDate(company['created_at'])}',
                style: const TextStyle(
                  fontSize: 11,
                  color: AppColors.textMuted,
                ),
              ),
            ],
          ),
          if (isPending) ...[
            const SizedBox(height: 10),
            Row(
              children: [
                Expanded(
                  child: FilledButton.icon(
                    onPressed: busy ? null : () => _verify(company),
                    icon: busy
                        ? const SizedBox(
                            width: 16,
                            height: 16,
                            child: CircularProgressIndicator(
                              strokeWidth: 2,
                              color: Colors.white,
                            ),
                          )
                        : const Icon(Icons.verified, size: 18),
                    label: const Text('Verify'),
                    style: FilledButton.styleFrom(
                      backgroundColor: AppColors.success,
                      padding: const EdgeInsets.symmetric(vertical: 10),
                    ),
                  ),
                ),
                const SizedBox(width: 10),
                Expanded(
                  child: OutlinedButton.icon(
                    onPressed: busy ? null : () => _reject(company),
                    icon: const Icon(Icons.block, size: 18),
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
