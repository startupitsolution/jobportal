import 'package:flutter/material.dart';
import 'package:provider/provider.dart';

import '../../core/auth/auth_state.dart';
import '../../core/config/app_config.dart';
import '../../core/theme/app_theme.dart';
import '../../core/widgets/app_widgets.dart';
import '../public/banner_carousel.dart';
import '../public/jobs_screen.dart';
import '../shared/notifications_screen.dart';
import 'applications_screen.dart';
import 'candidate_widgets.dart';
import 'interviews_screen.dart';
import 'job_alerts_screen.dart';
import 'offers_screen.dart';
import 'payments_screen.dart';
import 'resumes_screen.dart';
import 'saved_jobs_screen.dart';
import 'settings_screen.dart';

/// Candidate home tab: stats, recent applications, interviews, recommendations.
class DashboardScreen extends StatefulWidget {
  const DashboardScreen({super.key});

  @override
  State<DashboardScreen> createState() => _DashboardScreenState();
}

class _DashboardScreenState extends State<DashboardScreen> {
  final _scaffoldKey = GlobalKey<ScaffoldState>();

  Map<String, dynamic>? _data;
  List<Map<String, dynamic>> _interviews = [];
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

  void _go(Widget screen) {
    final scaffold = _scaffoldKey.currentState;
    if (scaffold != null && scaffold.isDrawerOpen) scaffold.closeDrawer();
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
            style: TextStyle(fontSize: 14, fontWeight: FontWeight.w600, color: c == AppColors.primary ? null : c),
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
              subtitle: user?['name']?.toString() ?? 'Candidate account',
            ),
            Expanded(
              child: ListView(
                children: [
                  _drawerTile(
                    Icons.search_rounded,
                    'Browse jobs',
                    () => _go(const JobsScreen()),
                  ),
                  _drawerTile(
                    Icons.bookmark_border_rounded,
                    'Saved jobs',
                    () => _go(const SavedJobsScreen()),
                  ),
                  _drawerTile(
                    Icons.notifications_active_outlined,
                    'Job alerts',
                    () => _go(const JobAlertsScreen()),
                  ),
                  _drawerTile(
                    Icons.event_available_outlined,
                    'Interviews',
                    () => _go(const CandidateInterviewsScreen()),
                  ),
                  _drawerTile(
                    Icons.local_offer_outlined,
                    'Offers',
                    () => _go(const CandidateOffersScreen()),
                  ),
                  _drawerTile(
                    Icons.description_outlined,
                    'Resumes',
                    () => _go(const ResumesScreen()),
                  ),
                  _drawerTile(
                    Icons.credit_card_outlined,
                    'Payments & plans',
                    () => _go(const CandidatePaymentsScreen()),
                  ),
                  _drawerTile(
                    Icons.settings_outlined,
                    'Settings',
                    () => _go(const CandidateSettingsScreen()),
                    divider: true,
                  ),
                  _drawerTile(
                    Icons.logout_rounded,
                    'Sign out',
                    () {
                      final scaffold = _scaffoldKey.currentState;
                      if (scaffold != null && scaffold.isDrawerOpen) {
                        scaffold.closeDrawer();
                      }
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
    final auth = context.read<AuthState>();
    final token = auth.token;
    if (token == null) {
      setState(() {
        _loading = false;
        _error = Exception('Not signed in.');
      });
      return;
    }
    try {
      final results = await Future.wait([
        auth.api.get('candidate/dashboard', token: token),
        auth.api.get(
          'candidate/interviews',
          query: {'page': 1, 'per_page': 5},
          token: token,
        ),
        auth.api.get('banners', token: token),
      ]);
      if (!mounted) return;
      final dash = asMap(results[0]);
      final interviewsRes = asMap(results[1]);
      final items = asMapList(interviewsRes['items']);
      setState(() {
        _data = dash;
        _interviews = items;
        _banners = results[2] is List ? results[2] as List : const [];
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

  @override
  Widget build(BuildContext context) {
    final auth = context.watch<AuthState>();
    final user = auth.user;
    final firstName = (user?['name']?.toString() ?? 'there').split(' ').first;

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
          IconButton(
            icon: const Icon(Icons.notifications_outlined),
            tooltip: 'Notifications',
            onPressed: _openNotifications,
          ),
        ],
      ),
      drawer: _buildDrawer(),
      body: SafeArea(
        child: _loading
            ? const LoadingView(message: 'Loading dashboard…')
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
                    _header(firstName),
                    const SizedBox(height: 16),
                    _statsGrid(),
                    const SizedBox(height: 20),
                    _profileCompletionCard(),
                    const SizedBox(height: 20),
                    _recentApplications(),
                    const SizedBox(height: 20),
                    _upcomingInterviews(),
                    const SizedBox(height: 20),
                    _recommendedJobs(),
                    const SizedBox(height: 24),
                  ],
                ),
              ),
      ),
    );
  }

  Widget _header(String firstName) {
    return Row(
      children: [
        Expanded(
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Text(
                'Hi, $firstName',
                style: const TextStyle(
                  fontSize: 22,
                  fontWeight: FontWeight.w800,
                ),
              ),
              const SizedBox(height: 2),
              const Text(
                'Here is your job search at a glance.',
                style: TextStyle(fontSize: 13, color: AppColors.textSecondary),
              ),
            ],
          ),
        ),
        IconButton(
          onPressed: _load,
          icon: const Icon(Icons.refresh),
          tooltip: 'Refresh',
        ),
      ],
    );
  }

  Widget _statsGrid() {
    final stats = asMap(_data?['stats']);
    int n(String k) => (stats[k] as num?)?.toInt() ?? 0;
    final completion = (stats['profile_completion'] as num?)?.toInt() ?? 0;

    final items = [
      StatCard(
        label: 'Applications',
        value: '${n('applications')}',
        icon: Icons.assignment,
      ),
      StatCard(
        label: 'In progress',
        value: '${n('in_progress')}',
        icon: Icons.timelapse,
        color: AppColors.info,
      ),
      StatCard(
        label: 'Interviews',
        value: '${n('interviews')}',
        icon: Icons.event_available,
        color: AppColors.warning,
      ),
      StatCard(
        label: 'Offers',
        value: '${n('offers')}',
        icon: Icons.local_offer_outlined,
        color: AppColors.success,
      ),
      StatCard(
        label: 'Saved jobs',
        value: '${n('saved_jobs')}',
        icon: Icons.bookmark_border,
        color: AppColors.secondary,
      ),
      StatCard(
        label: 'Profile',
        value: '$completion%',
        icon: Icons.person_outline,
        color: AppColors.accent,
      ),
    ];

    return GridView.count(
      crossAxisCount: 2,
      shrinkWrap: true,
      physics: const NeverScrollableScrollPhysics(),
      mainAxisSpacing: 10,
      crossAxisSpacing: 10,
      childAspectRatio: 2.1,
      children: items,
    );
  }

  Widget _profileCompletionCard() {
    final stats = asMap(_data?['stats']);
    final completion = (stats['profile_completion'] as num?)?.toInt() ?? 0;
    final views = (stats['profile_views'] as num?)?.toInt() ?? 0;

    return AppCard(
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            mainAxisAlignment: MainAxisAlignment.spaceBetween,
            children: [
              const Text(
                'Profile strength',
                style: TextStyle(fontWeight: FontWeight.w700),
              ),
              Text(
                '$completion%',
                style: TextStyle(
                  fontWeight: FontWeight.w800,
                  color: completion >= 80
                      ? AppColors.success
                      : AppColors.primary,
                ),
              ),
            ],
          ),
          const SizedBox(height: 10),
          ClipRRect(
            borderRadius: BorderRadius.circular(6),
            child: LinearProgressIndicator(
              value: completion / 100,
              minHeight: 8,
              backgroundColor: AppColors.border,
              valueColor: AlwaysStoppedAnimation(
                completion >= 80 ? AppColors.success : AppColors.primary,
              ),
            ),
          ),
          const SizedBox(height: 8),
          Text(
            '$views profile views',
            style: const TextStyle(
              fontSize: 12,
              color: AppColors.textSecondary,
            ),
          ),
        ],
      ),
    );
  }

  Widget _recentApplications() {
    final apps = asMapList(_data?['recent_applications']);
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        SectionHeader(
          title: 'Recent applications',
          action: 'View all',
          onAction: () => Navigator.of(
            context,
          ).push(MaterialPageRoute(builder: (_) => const ApplicationsScreen())),
        ),
        if (apps.isEmpty)
          const AppCard(
            child: Text(
              'No applications yet. Start browsing jobs!',
              style: TextStyle(color: AppColors.textSecondary),
            ),
          )
        else
          ...apps
              .take(5)
              .map(
                (a) => Padding(
                  padding: const EdgeInsets.only(bottom: 10),
                  child: _ApplicationTile(application: a),
                ),
              ),
      ],
    );
  }

  Widget _upcomingInterviews() {
    final upcoming = _interviews
        .where((i) => (i['status'] ?? '').toString() == 'scheduled')
        .take(3)
        .toList();
    if (upcoming.isEmpty) return const SizedBox.shrink();

    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        const SectionHeader(title: 'Upcoming interviews'),
        ...upcoming.map((i) {
          final app = asMap(i['application']);
          final job = asMap(app['job']);
          final company = asMap(job['company']);
          return Padding(
            padding: const EdgeInsets.only(bottom: 10),
            child: AppCard(
              child: Row(
                children: [
                  const Icon(Icons.event, color: AppColors.primary),
                  const SizedBox(width: 12),
                  Expanded(
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Text(
                          i['title']?.toString() ?? 'Interview',
                          style: const TextStyle(
                            fontWeight: FontWeight.w700,
                            fontSize: 14,
                          ),
                        ),
                        Text(
                          '${job['title'] ?? ''} • ${company['name'] ?? ''}',
                          style: const TextStyle(
                            fontSize: 12,
                            color: AppColors.textSecondary,
                          ),
                          maxLines: 1,
                          overflow: TextOverflow.ellipsis,
                        ),
                        Text(
                          fmtDate(i['scheduled_at'], withTime: true),
                          style: const TextStyle(
                            fontSize: 12,
                            color: AppColors.info,
                          ),
                        ),
                      ],
                    ),
                  ),
                  StatusBadge(status: (i['status'] ?? 'scheduled').toString()),
                ],
              ),
            ),
          );
        }),
      ],
    );
  }

  Widget _recommendedJobs() {
    final jobs = asMapList(_data?['recommended_jobs']);
    if (jobs.isEmpty) return const SizedBox.shrink();
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        const SectionHeader(title: 'Recommended for you'),
        ...jobs
            .take(5)
            .map(
              (j) => Padding(
                padding: const EdgeInsets.only(bottom: 10),
                child: CandidateJobCard(job: j),
              ),
            ),
      ],
    );
  }
}

/// Shared application tile used by dashboard + applications list.
class ApplicationTile extends StatelessWidget {
  const ApplicationTile({super.key, required this.application});

  final Map<String, dynamic> application;

  @override
  Widget build(BuildContext context) {
    final job = asMap(application['job']);
    final company = asMap(job['company']);
    final companyName = company['name']?.toString() ?? '';
    return AppCard(
      onTap: () => Navigator.of(context).push(
        MaterialPageRoute(
          builder: (_) =>
              ApplicationDetailScreen(id: application['id']?.toString() ?? ''),
        ),
      ),
      child: Row(
        children: [
          AppAvatar(
            name: companyName.isNotEmpty
                ? companyName
                : job['title']?.toString(),
            imageUrl: company['logo']?.toString(),
          ),
          const SizedBox(width: 12),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  job['title']?.toString() ?? 'Application',
                  style: const TextStyle(
                    fontWeight: FontWeight.w700,
                    fontSize: 14,
                  ),
                  maxLines: 1,
                  overflow: TextOverflow.ellipsis,
                ),
                if (companyName.isNotEmpty)
                  Text(
                    companyName,
                    style: const TextStyle(
                      fontSize: 12,
                      color: AppColors.textSecondary,
                    ),
                    maxLines: 1,
                    overflow: TextOverflow.ellipsis,
                  ),
                Text(
                  'Applied ${fmtDate(application['applied_at'])}',
                  style: const TextStyle(
                    fontSize: 11,
                    color: AppColors.textMuted,
                  ),
                ),
              ],
            ),
          ),
          StatusBadge(status: (application['status'] ?? '').toString()),
        ],
      ),
    );
  }
}

// Alias kept for readability inside this file.
class _ApplicationTile extends ApplicationTile {
  const _ApplicationTile({required super.application});
}
