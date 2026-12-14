import 'package:flutter/material.dart';
import 'package:provider/provider.dart';

import '../../core/auth/auth_state.dart';
import '../../core/theme/app_theme.dart';
import '../../core/widgets/app_widgets.dart';
import '../candidate/applications_screen.dart';
import '../candidate/candidate_widgets.dart';
import '../candidate/followed_companies_screen.dart';
import '../candidate/interviews_screen.dart';
import '../candidate/job_alerts_screen.dart';
import '../candidate/offers_screen.dart';
import '../candidate/profile_screen.dart';
import '../candidate/resumes_screen.dart';
import '../candidate/saved_jobs_screen.dart';
import '../candidate/settings_screen.dart';
import '../employer/analytics_screen.dart';
import '../employer/applicant_detail_screen.dart';
import '../employer/applicants_screen.dart';
import '../employer/candidates_screen.dart';
import '../employer/company_profile_screen.dart';
import '../employer/interviews_screen.dart';
import '../employer/jobs_screen.dart';
import '../employer/offers_screen.dart';
import '../employer/subscription_screen.dart';
import '../employer/team_screen.dart';
import '../public/company_detail_screen.dart';
import '../public/job_detail_screen.dart';
import 'conversation_screen.dart';
import 'notification_preferences_screen.dart';

/// Paginated notifications: `GET notifications`.
/// Tap marks a notification read (`POST notifications/{id}/read`).
class NotificationsScreen extends StatefulWidget {
  const NotificationsScreen({super.key});

  @override
  State<NotificationsScreen> createState() => _NotificationsScreenState();
}

class _NotificationsScreenState extends State<NotificationsScreen> {
  List<dynamic> _items = [];
  Map<String, dynamic>? _pagination;
  bool _loading = true;
  bool _loadingMore = false;
  Object? _error;
  bool _markingAll = false;

  /// Locally flipped read flags so the UI updates immediately.
  final Set<int> _readIds = {};

  @override
  void initState() {
    super.initState();
    _load();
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
        'notifications',
        token: auth.token,
        query: {'page': page},
      );
      if (!mounted) return;
      final map = asMap(data);
      final items = map['items'] is List
          ? map['items'] as List
          : map['data'] is List
          ? map['data'] as List
          : data is List
          ? data
          : const [];
      setState(() {
        if (page == 1) {
          _items = items;
          _readIds.clear();
        } else {
          _items = [..._items, ...items];
        }
        _pagination = map['pagination'] is Map
            ? Map<String, dynamic>.from(map['pagination'] as Map)
            : map['current_page'] != null
            ? Map<String, dynamic>.from(map)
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

  bool _isRead(Map<String, dynamic> n, int? id) =>
      n['read'] == true ||
      n['is_read'] == true ||
      (id != null && _readIds.contains(id));

  Future<void> _open(Map<String, dynamic> n) async {
    final auth = context.read<AuthState>();
    final id = n['id'] is int ? n['id'] as int : int.tryParse('${n['id']}');
    if (id != null && !_isRead(n, id)) {
      setState(() => _readIds.add(id));
      try {
        await auth.api.post('notifications/$id/read', {}, token: auth.token);
      } catch (_) {
        /* keep optimistic state */
      }
    }
    final actionUrl = n['action_url']?.toString();
    if (actionUrl != null && actionUrl.isNotEmpty) {
      _followActionUrl(actionUrl);
    }
  }

  /// Maps backend `action_url` values (web routes such as
  /// `/candidate/applications/5`, `/messages/12`, `/jobs/some-slug`) onto
  /// the matching mobile screen. Unknown/generic links are ignored — the
  /// notification is still marked read.
  void _followActionUrl(String url) {
    final auth = context.read<AuthState>();
    final uri = Uri.tryParse(url);
    final path = uri != null && uri.hasScheme ? uri.path : url;
    final segs = path
        .split('/')
        .where((s) => s.isNotEmpty)
        .map((s) => Uri.decodeComponent(s))
        .toList();
    if (segs.isEmpty) return;

    Widget? screen;
    switch (segs.first) {
      case 'candidate':
        if (!auth.isCandidate) return;
        screen = _candidateRoute(segs);
      case 'employer':
        if (!auth.isEmployer) return;
        screen = _employerRoute(segs);
      case 'messages':
        if (segs.length >= 2) {
          final id = int.tryParse(segs[1]);
          if (id != null) {
            screen = ConversationScreen(conversationId: id);
          }
        }
      case 'jobs':
        if (segs.length >= 2) {
          screen = JobDetailScreen(slug: segs[1]);
        }
      case 'companies':
        if (segs.length >= 2) {
          screen = CompanyDetailScreen(slug: segs[1]);
        }
      default:
        screen = null;
    }

    if (screen == null || !mounted) return;
    Navigator.of(context).push(MaterialPageRoute(builder: (_) => screen!));
  }

  Widget? _candidateRoute(List<String> segs) {
    if (segs.length < 2) return null;
    final sub = segs[1];
    switch (sub) {
      case 'dashboard':
        return null; // already inside the candidate shell
      case 'profile':
        return const ProfileScreen();
      case 'applications':
        if (segs.length >= 3) {
          return ApplicationDetailScreen(id: segs[2]);
        }
        return const ApplicationsScreen();
      case 'saved-jobs':
        return const SavedJobsScreen();
      case 'followed-companies':
        return const FollowedCompaniesScreen();
      case 'interviews':
        return const CandidateInterviewsScreen();
      case 'offers':
        return const CandidateOffersScreen();
      case 'job-alerts':
        return const JobAlertsScreen();
      case 'resumes':
      case 'resume-builder':
        return const ResumesScreen();
      case 'settings':
        return const CandidateSettingsScreen();
      default:
        return null;
    }
  }

  Widget? _employerRoute(List<String> segs) {
    if (segs.length < 2) return null;
    final sub = segs[1];
    switch (sub) {
      case 'dashboard':
        return null; // already inside the employer shell
      case 'company':
        return const EmployerCompanyProfileScreen();
      case 'jobs':
        return const EmployerJobsScreen();
      case 'applicants':
        if (segs.length >= 3) {
          final id = int.tryParse(segs[2]);
          if (id != null) return ApplicantDetailScreen(applicationId: id);
        }
        return const EmployerApplicantsScreen();
      case 'interviews':
        return const EmployerInterviewsScreen();
      case 'offers':
        return const EmployerOffersScreen();
      case 'candidates':
        return const EmployerCandidatesScreen();
      case 'analytics':
        return const EmployerAnalyticsScreen();
      case 'team':
        return const EmployerTeamScreen();
      case 'subscription':
        return const EmployerSubscriptionScreen();
      default:
        return null;
    }
  }

  Future<void> _markAll() async {
    setState(() => _markingAll = true);
    try {
      final auth = context.read<AuthState>();
      await auth.api.post('notifications/read-all', {}, token: auth.token);
      if (!mounted) return;
      setState(() {
        for (final raw in _items) {
          final id = raw is Map
              ? (raw['id'] is int
                    ? raw['id'] as int
                    : int.tryParse('${raw['id']}'))
              : null;
          if (id != null) _readIds.add(id);
        }
        _markingAll = false;
      });
      showSuccess(context, 'All notifications marked as read.');
    } catch (e) {
      if (!mounted) return;
      setState(() => _markingAll = false);
      showApiError(context, e);
    }
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(
        title: const Text('Notifications'),
        actions: [
          IconButton(
            tooltip: 'Notification preferences',
            icon: const Icon(Icons.tune_outlined),
            onPressed: () => Navigator.of(context).push(
              MaterialPageRoute(
                builder: (_) => const NotificationPreferencesScreen(),
              ),
            ),
          ),
          if (_items.isNotEmpty)
            _markingAll
                ? const Padding(
                    padding: EdgeInsets.all(16),
                    child: SizedBox(
                      width: 18,
                      height: 18,
                      child: CircularProgressIndicator(strokeWidth: 2),
                    ),
                  )
                : TextButton(
                    onPressed: _markAll,
                    child: const Text('Mark all'),
                  ),
        ],
      ),
      body: _buildBody(),
    );
  }

  Widget _buildBody() {
    if (_loading) return const LoadingView();
    if (_error != null) return ErrorView(error: _error!, onRetry: _load);
    if (_items.isEmpty) {
      return const EmptyState(
        icon: Icons.notifications_none,
        title: 'No notifications',
        message: 'You are all caught up.',
      );
    }
    return RefreshIndicator(
      onRefresh: _load,
      child: ListView.separated(
        padding: const EdgeInsets.fromLTRB(16, 8, 16, 24),
        itemCount: _items.length + (_page < _lastPage ? 1 : 0),
        separatorBuilder: (_, _) => const SizedBox(height: 8),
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
          final n = asMap(_items[i]);
          final id = n['id'] is int
              ? n['id'] as int
              : int.tryParse('${n['id']}');
          final read = _isRead(n, id);
          return AppCard(
            padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 12),
            onTap: () => _open(n),
            child: Row(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Icon(
                  read ? Icons.notifications_none : Icons.notifications_active,
                  size: 22,
                  color: read ? AppColors.textMuted : AppColors.primary,
                ),
                const SizedBox(width: 12),
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(
                        n['title']?.toString() ?? 'Notification',
                        style: TextStyle(
                          fontWeight: read ? FontWeight.w500 : FontWeight.w700,
                          fontSize: 14,
                        ),
                      ),
                      if ((n['message']?.toString() ?? '').isNotEmpty)
                        Padding(
                          padding: const EdgeInsets.only(top: 2),
                          child: Text(
                            n['message'].toString(),
                            style: const TextStyle(
                              fontSize: 13,
                              color: AppColors.textSecondary,
                            ),
                          ),
                        ),
                      const SizedBox(height: 4),
                      Text(
                        fmtDate(n['created_at'], withTime: true),
                        style: const TextStyle(
                          fontSize: 11,
                          color: AppColors.textMuted,
                        ),
                      ),
                    ],
                  ),
                ),
                if (!read)
                  Container(
                    width: 9,
                    height: 9,
                    margin: const EdgeInsets.only(top: 4),
                    decoration: const BoxDecoration(
                      color: AppColors.primary,
                      shape: BoxShape.circle,
                    ),
                  ),
              ],
            ),
          );
        },
      ),
    );
  }
}
