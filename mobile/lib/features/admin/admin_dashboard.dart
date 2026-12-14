import 'package:flutter/material.dart';
import 'package:provider/provider.dart';

import '../../core/auth/auth_state.dart';
import '../../core/theme/app_theme.dart';
import '../../core/widgets/app_widgets.dart';
import '../candidate/candidate_widgets.dart';
import 'admin_utils.dart';

/// Admin dashboard: platform stats + pending jobs/companies quick actions.
///
/// Endpoint: `GET admin/dashboard` →
/// `{stats: {...}, pending_jobs: [...], pending_companies: [...]}`
class AdminDashboardScreen extends StatefulWidget {
  const AdminDashboardScreen({
    super.key,
    this.onReviewJobs,
    this.onReviewCompanies,
  });

  final VoidCallback? onReviewJobs;
  final VoidCallback? onReviewCompanies;

  @override
  State<AdminDashboardScreen> createState() => _AdminDashboardScreenState();
}

class _AdminDashboardScreenState extends State<AdminDashboardScreen> {
  Map<String, dynamic> _stats = const {};
  List<Map<String, dynamic>> _pendingJobs = const [];
  List<Map<String, dynamic>> _pendingCompanies = const [];
  bool _loading = true;
  Object? _error;

  @override
  void initState() {
    super.initState();
    _load();
  }

  Future<void> _load() async {
    setState(() {
      _loading = true;
      _error = null;
    });
    try {
      final auth = context.read<AuthState>();
      final data = asMap(
        await auth.api.get('admin/dashboard', token: auth.token),
      );
      if (!mounted) return;
      setState(() {
        _stats = asMap(data['stats']);
        _pendingJobs = asMapList(data['pending_jobs']);
        _pendingCompanies = asMapList(data['pending_companies']);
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

  static String _num(dynamic v) {
    if (v is num) {
      if (v == v.roundToDouble()) return v.toInt().toString();
      return v.toStringAsFixed(2);
    }
    return v?.toString() ?? '0';
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      body: _loading
          ? const LoadingView(message: 'Loading dashboard…')
          : _error != null
          ? isForbidden(_error!)
                ? AdminForbiddenView(onRetry: _load)
                : ErrorView(error: _error!, onRetry: _load)
          : RefreshIndicator(
              onRefresh: _load,
              child: ListView(
                padding: const EdgeInsets.all(16),
                children: [
                  const SectionHeader(title: 'Platform overview'),
                  _statsGrid(),
                  const SizedBox(height: 8),
                  Row(
                    children: [
                      Expanded(
                        child: _quickAction(
                          icon: Icons.work_outline,
                          label: 'Moderate jobs',
                          badge: _stats['pending_jobs'],
                          onTap: widget.onReviewJobs,
                        ),
                      ),
                      const SizedBox(width: 10),
                      Expanded(
                        child: _quickAction(
                          icon: Icons.business_outlined,
                          label: 'Verify companies',
                          badge: _stats['pending_companies'],
                          onTap: widget.onReviewCompanies,
                        ),
                      ),
                    ],
                  ),
                  const SizedBox(height: 24),
                  SectionHeader(
                    title: 'Pending job approvals',
                    action: 'View all',
                    onAction: widget.onReviewJobs,
                  ),
                  if (_pendingJobs.isEmpty)
                    const AppCard(
                      child: Text(
                        'No jobs waiting for approval.',
                        style: TextStyle(color: AppColors.textSecondary),
                      ),
                    )
                  else
                    ..._pendingJobs.take(5).map(_pendingJobTile),
                  const SizedBox(height: 24),
                  SectionHeader(
                    title: 'Pending company verifications',
                    action: 'View all',
                    onAction: widget.onReviewCompanies,
                  ),
                  if (_pendingCompanies.isEmpty)
                    const AppCard(
                      child: Text(
                        'No companies waiting for verification.',
                        style: TextStyle(color: AppColors.textSecondary),
                      ),
                    )
                  else
                    ..._pendingCompanies.take(5).map(_pendingCompanyTile),
                  const SizedBox(height: 24),
                ],
              ),
            ),
    );
  }

  Widget _statsGrid() {
    final entries = <(String, String, IconData, Color)>[
      ('Users', _num(_stats['users']), Icons.people_outline, AppColors.info),
      (
        'New today',
        _num(_stats['new_users_today']),
        Icons.trending_up,
        AppColors.accent,
      ),
      (
        'Candidates',
        _num(_stats['candidates']),
        Icons.person_outline,
        AppColors.primary,
      ),
      (
        'Employers',
        _num(_stats['employers']),
        Icons.business_outlined,
        AppColors.secondary,
      ),
      ('Jobs', _num(_stats['jobs']), Icons.work_outline, AppColors.primary),
      (
        'Active jobs',
        _num(_stats['active_jobs']),
        Icons.check_circle_outline,
        AppColors.success,
      ),
      (
        'Pending jobs',
        _num(_stats['pending_jobs']),
        Icons.hourglass_top,
        AppColors.warning,
      ),
      (
        'Companies',
        _num(_stats['companies']),
        Icons.apartment_outlined,
        AppColors.secondary,
      ),
      (
        'Pending companies',
        _num(_stats['pending_companies']),
        Icons.pending_actions,
        AppColors.warning,
      ),
      (
        'Applications',
        _num(_stats['applications']),
        Icons.assignment_outlined,
        AppColors.info,
      ),
      (
        'Applications today',
        _num(_stats['applications_today']),
        Icons.today_outlined,
        AppColors.accent,
      ),
      (
        'Revenue',
        _num(_stats['revenue']),
        Icons.payments_outlined,
        AppColors.success,
      ),
      (
        'Open tickets',
        _num(_stats['open_tickets']),
        Icons.support_agent_outlined,
        AppColors.info,
      ),
      (
        'Pending reviews',
        _num(_stats['pending_reviews']),
        Icons.rate_review_outlined,
        AppColors.warning,
      ),
    ];

    return GridView.count(
      crossAxisCount: 2,
      shrinkWrap: true,
      physics: const NeverScrollableScrollPhysics(),
      mainAxisSpacing: 10,
      crossAxisSpacing: 10,
      childAspectRatio: 2.4,
      children: entries.map((e) {
        return StatCard(label: e.$1, value: e.$2, icon: e.$3, color: e.$4);
      }).toList(),
    );
  }

  Widget _quickAction({
    required IconData icon,
    required String label,
    required dynamic badge,
    VoidCallback? onTap,
  }) {
    final count = (badge as num?)?.toInt() ?? 0;
    return AppCard(
      onTap: onTap,
      padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 14),
      child: Row(
        children: [
          Icon(icon, color: AppColors.primary, size: 22),
          const SizedBox(width: 10),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  label,
                  style: const TextStyle(
                    fontSize: 13,
                    fontWeight: FontWeight.w600,
                  ),
                ),
                if (count > 0)
                  Text(
                    '$count pending',
                    style: const TextStyle(
                      fontSize: 11,
                      color: AppColors.warning,
                    ),
                  ),
              ],
            ),
          ),
          const Icon(Icons.chevron_right, color: AppColors.textMuted, size: 20),
        ],
      ),
    );
  }

  Widget _pendingJobTile(Map<String, dynamic> job) {
    final company = asMap(job['company']);
    final companyName =
        company['name']?.toString() ??
        asMap(job['employer'])['name']?.toString() ??
        '';
    return Padding(
      padding: const EdgeInsets.only(bottom: 8),
      child: AppCard(
        padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 10),
        child: Row(
          children: [
            Expanded(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(
                    job['title']?.toString() ?? 'Untitled job',
                    style: const TextStyle(
                      fontSize: 14,
                      fontWeight: FontWeight.w600,
                    ),
                    maxLines: 1,
                    overflow: TextOverflow.ellipsis,
                  ),
                  const SizedBox(height: 2),
                  Text(
                    [
                      if (companyName.isNotEmpty) companyName,
                      if (job['location'] != null) job['location'].toString(),
                      fmtDate(job['created_at']),
                    ].join('  ·  '),
                    style: const TextStyle(
                      fontSize: 11,
                      color: AppColors.textSecondary,
                    ),
                    maxLines: 1,
                    overflow: TextOverflow.ellipsis,
                  ),
                ],
              ),
            ),
            const SizedBox(width: 8),
            StatusBadge(status: job['status']?.toString() ?? 'pending'),
          ],
        ),
      ),
    );
  }

  Widget _pendingCompanyTile(Map<String, dynamic> company) {
    return Padding(
      padding: const EdgeInsets.only(bottom: 8),
      child: AppCard(
        padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 10),
        child: Row(
          children: [
            Expanded(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(
                    company['name']?.toString() ?? 'Unnamed company',
                    style: const TextStyle(
                      fontSize: 14,
                      fontWeight: FontWeight.w600,
                    ),
                    maxLines: 1,
                    overflow: TextOverflow.ellipsis,
                  ),
                  const SizedBox(height: 2),
                  Text(
                    fmtDate(company['created_at']),
                    style: const TextStyle(
                      fontSize: 11,
                      color: AppColors.textSecondary,
                    ),
                  ),
                ],
              ),
            ),
            const SizedBox(width: 8),
            StatusBadge(
              status: company['verification_status']?.toString() ?? 'pending',
            ),
          ],
        ),
      ),
    );
  }
}
