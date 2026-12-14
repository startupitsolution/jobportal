import 'package:flutter/material.dart';
import 'package:provider/provider.dart';

import '../../core/auth/auth_state.dart';
import '../../core/config/app_config.dart';
import '../../core/theme/app_theme.dart';
import '../../core/widgets/app_widgets.dart';
import '../public/banner_carousel.dart';
import '../shared/notifications_screen.dart';
import 'analytics_screen.dart';
import 'applicant_detail_screen.dart';
import 'applicants_screen.dart';
import 'candidates_screen.dart';
import 'company_profile_screen.dart';
import 'interviews_screen.dart';
import 'job_form_screen.dart';
import 'jobs_screen.dart';
import 'offers_screen.dart';
import 'payments_screen.dart';
import 'subscription_screen.dart';
import 'team_screen.dart';

/// Employer home: stats, subscription summary, recent applicants, quick actions.
/// `GET employer/dashboard` → { stats, recent_applicants, subscription }.
class DashboardScreen extends StatefulWidget {
  const DashboardScreen({super.key, this.onViewApplicants});

  /// Called when the user taps "View Applicants" (switches shell tab).
  final VoidCallback? onViewApplicants;

  @override
  State<DashboardScreen> createState() => _DashboardScreenState();
}

class _DashboardScreenState extends State<DashboardScreen> {
  final _scaffoldKey = GlobalKey<ScaffoldState>();

  Map<String, dynamic>? _data;
  List<dynamic> _banners = const [];
  String _appName = AppConfig.appName;
  Object? _error;
  bool _loading = true;

  @override
  void initState() {
    super.initState();
    _load();
    _loadAppConfig();
  }

  Future<void> _loadAppConfig() async {
    try {
      final auth = context.read<AuthState>();
      final data = await auth.api.get('app-config', token: auth.token);
      final app = (data is Map ? data['app'] : null) as Map?;
      if (!mounted || app == null) return;
      setState(() {
        _appName = app['name']?.toString() ?? _appName;
      });
    } catch (_) {
      /* fall back to AppConfig defaults */
    }
  }

  void _openDrawer() => _scaffoldKey.currentState?.openDrawer();

  void _closeDrawer() {
    final scaffold = _scaffoldKey.currentState;
    if (scaffold != null && scaffold.isDrawerOpen) scaffold.closeDrawer();
  }

  void _go(Widget screen) {
    _closeDrawer();
    Navigator.of(context).push(MaterialPageRoute(builder: (_) => screen));
  }

  void _openNotifications() {
    Navigator.of(context).push(
      MaterialPageRoute(builder: (_) => const NotificationsScreen()),
    );
  }

  Widget _drawerTile(
    IconData icon,
    String title,
    VoidCallback onTap, {
    Color? color,
    bool divider = false,
  }) {
    final c = color ?? AppColors.primary;
    return Column(
      children: [
        ListTile(
          leading: Icon(icon, color: c, size: 22),
          title: Text(
            title,
            style: TextStyle(
              fontSize: 14,
              fontWeight: FontWeight.w600,
              color: c == AppColors.primary ? null : c,
            ),
          ),
          trailing: const Icon(
            Icons.chevron_right_rounded,
            color: AppColors.textMuted,
            size: 20,
          ),
          onTap: onTap,
        ),
        if (divider) const Divider(height: 1, indent: 56),
      ],
    );
  }

  Widget _buildDrawer() {
    final user = context.read<AuthState>().user;
    return Drawer(
      child: SafeArea(
        child: Column(
          children: [
            AppDrawerHeader(
              title: _appName,
              subtitle: user?['name']?.toString() ?? 'Employer account',
            ),
            Expanded(
              child: ListView(
                children: [
                  _drawerTile(
                    Icons.add_business_outlined,
                    'Post a job',
                    () => _go(const JobFormScreen()),
                  ),
                  _drawerTile(
                    Icons.work_outline,
                    'Jobs',
                    () => _go(const EmployerJobsScreen()),
                  ),
                  _drawerTile(
                    Icons.people_outline,
                    'Applicants',
                    () {
                      _closeDrawer();
                      final cb = widget.onViewApplicants;
                      if (cb != null) {
                        cb();
                      } else {
                        Navigator.of(context).push(
                          MaterialPageRoute(
                            builder: (_) => const EmployerApplicantsScreen(),
                          ),
                        );
                      }
                    },
                  ),
                  _drawerTile(
                    Icons.event_available_outlined,
                    'Interviews',
                    () => _go(const EmployerInterviewsScreen()),
                  ),
                  _drawerTile(
                    Icons.local_offer_outlined,
                    'Offers',
                    () => _go(const EmployerOffersScreen()),
                  ),
                  _drawerTile(
                    Icons.person_search_outlined,
                    'Candidates',
                    () => _go(const EmployerCandidatesScreen()),
                  ),
                  _drawerTile(
                    Icons.insights_outlined,
                    'Analytics',
                    () => _go(const EmployerAnalyticsScreen()),
                  ),
                  _drawerTile(
                    Icons.groups_outlined,
                    'Team',
                    () => _go(const EmployerTeamScreen()),
                  ),
                  _drawerTile(
                    Icons.workspace_premium_outlined,
                    'Subscription',
                    () => _go(const EmployerSubscriptionScreen()),
                  ),
                  _drawerTile(
                    Icons.credit_card_outlined,
                    'Payments',
                    () => _go(const EmployerPaymentsScreen()),
                  ),
                  _drawerTile(
                    Icons.business_outlined,
                    'Company profile',
                    () => _go(const EmployerCompanyProfileScreen()),
                    divider: true,
                  ),
                  _drawerTile(
                    Icons.logout_rounded,
                    'Sign out',
                    () {
                      _closeDrawer();
                      context.read<AuthState>().logout();
                    },
                    color: AppColors.danger,
                  ),
                ],
              ),
            ),
          ],
        ),
      ),
    );
  }

  Future<void> _load() async {
    setState(() {
      _loading = true;
      _error = null;
    });
    try {
      final auth = context.read<AuthState>();
      final results = await Future.wait([
        auth.api.get('employer/dashboard', token: auth.token),
        auth.api.get('banners', token: auth.token),
      ]);
      if (!mounted) return;
      setState(() {
        _data = Map<String, dynamic>.from(results[0] as Map);
        _banners = results[1] is List ? results[1] as List : const [];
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

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      key: _scaffoldKey,
      appBar: AppBar(
        centerTitle: true,
        leading: IconButton(
          icon: const Icon(Icons.menu_rounded),
          tooltip: 'Menu',
          onPressed: _openDrawer,
        ),
        title: Text(
          _appName,
          maxLines: 1,
          overflow: TextOverflow.ellipsis,
          style: const TextStyle(fontSize: 16, fontWeight: FontWeight.w800),
        ),
        actions: [
          IconButton(icon: const Icon(Icons.refresh), onPressed: _load),
          IconButton(
            icon: const Icon(Icons.notifications_outlined),
            tooltip: 'Notifications',
            onPressed: _openNotifications,
          ),
        ],
      ),
      drawer: _buildDrawer(),
      body: _loading
          ? const LoadingView()
          : _error != null
          ? ErrorView(error: _error!, onRetry: _load)
          : RefreshIndicator(
              onRefresh: _load,
              child: ListView(
                padding: const EdgeInsets.all(16),
                children: [
                  if (_banners.isNotEmpty) ...[
                    BannerCarousel(banners: _banners),
                    const SizedBox(height: 16),
                  ],
                  _buildStats(),
                  const SizedBox(height: 20),
                  _buildQuickActions(),
                  const SizedBox(height: 20),
                  if (_subscription != null) ...[
                    _buildSubscriptionCard(),
                    const SizedBox(height: 20),
                  ],
                  const SectionHeader(title: 'Recent Applicants'),
                  _buildRecentApplicants(),
                  const SizedBox(height: 24),
                ],
              ),
            ),
    );
  }

  Map<String, dynamic>? get _stats => _data?['stats'] is Map
      ? Map<String, dynamic>.from(_data!['stats'] as Map)
      : null;

  Map<String, dynamic>? get _subscription => _data?['subscription'] is Map
      ? Map<String, dynamic>.from(_data!['subscription'] as Map)
      : null;

  List<dynamic> get _recent => _data?['recent_applicants'] is List
      ? _data!['recent_applicants'] as List
      : const [];

  Widget _buildStats() {
    final s = _stats ?? const {};
    int v(String k) => (s[k] as num?)?.toInt() ?? 0;

    final items = [
      _Stat(
        icon: Icons.work_outline,
        label: 'Active Jobs',
        value: v('active_jobs'),
      ),
      _Stat(
        icon: Icons.people_outline,
        label: 'Total Applicants',
        value: v('total_applicants'),
      ),
      _Stat(
        icon: Icons.fiber_new_outlined,
        label: 'New Applicants',
        value: v('new_applicants'),
      ),
      _Stat(
        icon: Icons.event_available_outlined,
        label: 'Upcoming Interviews',
        value: v('interviews'),
      ),
      _Stat(
        icon: Icons.emoji_events_outlined,
        label: 'Hired',
        value: v('hired'),
      ),
    ];

    return GridView.count(
      crossAxisCount: 2,
      shrinkWrap: true,
      physics: const NeverScrollableScrollPhysics(),
      mainAxisSpacing: 10,
      crossAxisSpacing: 10,
      childAspectRatio: 1.7,
      children: items.map((e) => _StatCard(stat: e)).toList(),
    );
  }

  Widget _buildQuickActions() {
    return Row(
      children: [
        Expanded(
          child: AppButton(
            label: 'Post Job',
            icon: Icons.add,
            onPressed: _postJob,
          ),
        ),
        const SizedBox(width: 10),
        Expanded(
          child: OutlinedButton.icon(
            onPressed: () {
              if (widget.onViewApplicants != null) {
                widget.onViewApplicants!();
              } else {
                Navigator.of(context).push(
                  MaterialPageRoute(
                    builder: (_) => const EmployerApplicantsScreen(),
                  ),
                );
              }
            },
            icon: const Icon(Icons.people_alt_outlined, size: 18),
            label: const Text('View Applicants'),
          ),
        ),
      ],
    );
  }

  Widget _buildSubscriptionCard() {
    final sub = _subscription!;
    final plan = sub['plan'] is Map ? sub['plan'] as Map : const {};
    final planName = plan['name']?.toString() ?? 'Subscription';
    final price = plan['price'];
    final currency = plan['currency']?.toString() ?? '';
    final duration = plan['duration']?.toString() ?? '';
    final status = sub['status']?.toString() ?? '';
    final endsAt = sub['ends_at']?.toString();

    return AppCard(
      child: Row(
        children: [
          Container(
            width: 44,
            height: 44,
            decoration: BoxDecoration(
              color: AppColors.primary.withValues(alpha: 0.1),
              borderRadius: BorderRadius.circular(12),
            ),
            child: const Icon(
              Icons.workspace_premium_outlined,
              color: AppColors.primary,
            ),
          ),
          const SizedBox(width: 12),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  planName,
                  style: const TextStyle(fontWeight: FontWeight.w700),
                ),
                Text(
                  [
                    if (price != null)
                      '$currency ${price.toString()} / $duration'.trim(),
                    if (endsAt != null && endsAt.isNotEmpty)
                      'Renews/ends ${_fmtDate(endsAt)}',
                  ].join('  •  '),
                  style: const TextStyle(
                    fontSize: 12,
                    color: AppColors.textSecondary,
                  ),
                ),
              ],
            ),
          ),
          StatusBadge(status: status.isEmpty ? 'unknown' : status),
        ],
      ),
    );
  }

  Widget _buildRecentApplicants() {
    if (_recent.isEmpty) {
      return const AppCard(
        child: EmptyState(
          icon: Icons.inbox_outlined,
          title: 'No applicants yet',
          message:
              'Applicants will appear here once candidates apply to your jobs.',
        ),
      );
    }
    return Column(
      children: _recent.map((raw) {
        final a = Map<String, dynamic>.from(raw as Map);
        final candidate = a['candidate'] is Map
            ? Map<String, dynamic>.from(a['candidate'] as Map)
            : const {};
        final job = a['job'] is Map
            ? Map<String, dynamic>.from(a['job'] as Map)
            : const {};
        final name = candidate['name']?.toString() ?? 'Candidate';
        return Padding(
          padding: const EdgeInsets.only(bottom: 8),
          child: AppCard(
            padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 10),
            onTap: () => Navigator.of(context).push(
              MaterialPageRoute(
                builder: (_) => ApplicantDetailScreen(applicationId: a['id']),
              ),
            ),
            child: Row(
              children: [
                AppAvatar(
                  name: name,
                  imageUrl: candidate['avatar']?.toString(),
                  radius: 20,
                ),
                const SizedBox(width: 12),
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(
                        name,
                        style: const TextStyle(fontWeight: FontWeight.w600),
                      ),
                      Text(
                        job['title']?.toString() ?? '',
                        style: const TextStyle(
                          fontSize: 12,
                          color: AppColors.textSecondary,
                        ),
                      ),
                    ],
                  ),
                ),
                Column(
                  crossAxisAlignment: CrossAxisAlignment.end,
                  children: [
                    StatusBadge(status: a['status']?.toString() ?? 'applied'),
                    Text(
                      _fmtDate(a['applied_at']?.toString()),
                      style: const TextStyle(
                        fontSize: 11,
                        color: AppColors.textMuted,
                      ),
                    ),
                  ],
                ),
              ],
            ),
          ),
        );
      }).toList(),
    );
  }

  static String _fmtDate(String? iso) {
    if (iso == null || iso.isEmpty) return '';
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
    return '${dt.day} ${months[dt.month - 1]} ${dt.year}';
  }
}

class _Stat {
  const _Stat({required this.icon, required this.label, required this.value});
  final IconData icon;
  final String label;
  final int value;
}

class _StatCard extends StatelessWidget {
  const _StatCard({required this.stat});
  final _Stat stat;

  @override
  Widget build(BuildContext context) {
    return AppCard(
      padding: const EdgeInsets.all(12),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        mainAxisAlignment: MainAxisAlignment.center,
        children: [
          Icon(stat.icon, size: 20, color: AppColors.primary),
          const SizedBox(height: 6),
          Text(
            '${stat.value}',
            style: const TextStyle(fontSize: 20, fontWeight: FontWeight.w800),
          ),
          Text(
            stat.label,
            style: const TextStyle(
              fontSize: 11,
              color: AppColors.textSecondary,
            ),
            maxLines: 1,
            overflow: TextOverflow.ellipsis,
          ),
        ],
      ),
    );
  }
}
