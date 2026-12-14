import 'package:flutter/material.dart';
import 'package:provider/provider.dart';

import '../../core/auth/auth_state.dart';
import '../../core/theme/app_theme.dart';
import '../../core/widgets/app_widgets.dart';
import 'candidate_widgets.dart';
import 'edit_profile_screen.dart';
import 'followed_companies_screen.dart';
import 'interviews_screen.dart';
import 'job_alerts_screen.dart';
import 'offers_screen.dart';
import 'payments_screen.dart';
import 'profile_sections_screen.dart';
import 'resumes_screen.dart';
import 'saved_jobs_screen.dart';
import 'settings_screen.dart';
import '../shared/content_page_screen.dart';
import '../shared/conversations_screen.dart';
import '../shared/notifications_screen.dart';
import '../support/support_center_screen.dart';

/// Profile tab: user info, profile summary, account shortcuts, sign out.
class ProfileScreen extends StatefulWidget {
  const ProfileScreen({super.key});

  @override
  State<ProfileScreen> createState() => _ProfileScreenState();
}

class _ProfileScreenState extends State<ProfileScreen> {
  Map<String, dynamic>? _profile;
  Map<String, dynamic>? _user;
  Object? _error;
  bool _loading = true;

  @override
  void initState() {
    super.initState();
    _load();
  }

  Future<void> _load() async {
    final auth = context.read<AuthState>();
    final token = auth.token;
    if (token == null) {
      setState(() {
        _loading = false;
        _error = Exception('Not signed in.');
      });
      return;
    }
    setState(() {
      _loading = true;
      _error = null;
    });
    try {
      final data = asMap(await auth.api.get('candidate/profile', token: token));
      if (!mounted) return;
      setState(() {
        _profile = asMap(data['profile']);
        _user = asMap(data['user']);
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

  Future<void> _signOut() async {
    final confirmed = await showDialog<bool>(
      context: context,
      builder: (ctx) => AlertDialog(
        title: const Text('Sign out?'),
        content: const Text('You will need to sign in again.'),
        actions: [
          TextButton(
            onPressed: () => Navigator.pop(ctx, false),
            child: const Text('Cancel'),
          ),
          TextButton(
            onPressed: () => Navigator.pop(ctx, true),
            child: const Text(
              'Sign out',
              style: TextStyle(color: AppColors.danger),
            ),
          ),
        ],
      ),
    );
    if (confirmed == true && mounted) {
      await context.read<AuthState>().logout();
    }
  }

  @override
  Widget build(BuildContext context) {
    final auth = context.watch<AuthState>();
    // Fall back to the auth-state user while the profile endpoint loads.
    final user = _user ?? auth.user ?? const <String, dynamic>{};
    final profile = _profile ?? const <String, dynamic>{};

    return Scaffold(
      appBar: AppBar(title: const Text('Profile')),
      body: _loading
          ? const LoadingView(message: 'Loading profile…')
          : _error != null && _profile == null
          ? ErrorView(error: _error!, onRetry: _load)
          : RefreshIndicator(
              onRefresh: _load,
              child: ListView(
                padding: const EdgeInsets.all(16),
                children: [
                  _header(user, profile),
                  const SizedBox(height: 16),
                  _profileSummary(profile),
                  const SizedBox(height: 20),
                  _menu(context),
                  const SizedBox(height: 20),
                  AppButton(
                    label: 'Sign out',
                    outline: true,
                    icon: Icons.logout,
                    onPressed: _signOut,
                  ),
                  const SizedBox(height: 24),
                ],
              ),
            ),
    );
  }

  Widget _header(Map<String, dynamic> user, Map<String, dynamic> profile) {
    final name = user['name']?.toString() ?? 'Candidate';
    final email = user['email']?.toString() ?? '';
    final avatar = user['avatar']?.toString();
    final headline = profile['headline']?.toString() ?? '';
    final completion = (profile['profile_completion'] as num?)?.toInt() ?? 0;

    return AppCard(
      child: Column(
        children: [
          AppAvatar(name: name, imageUrl: avatar, radius: 36),
          const SizedBox(height: 12),
          Text(
            name,
            style: const TextStyle(fontSize: 18, fontWeight: FontWeight.w800),
          ),
          if (email.isNotEmpty)
            Text(
              email,
              style: const TextStyle(
                fontSize: 13,
                color: AppColors.textSecondary,
              ),
            ),
          if (headline.isNotEmpty) ...[
            const SizedBox(height: 4),
            Text(
              headline,
              textAlign: TextAlign.center,
              style: const TextStyle(
                fontSize: 13,
                color: AppColors.textSecondary,
              ),
            ),
          ],
          const SizedBox(height: 12),
          Row(
            mainAxisAlignment: MainAxisAlignment.center,
            children: [
              const Icon(
                Icons.verified_outlined,
                size: 16,
                color: AppColors.success,
              ),
              const SizedBox(width: 6),
              Text(
                'Profile $completion% complete',
                style: const TextStyle(
                  fontSize: 13,
                  color: AppColors.textSecondary,
                ),
              ),
            ],
          ),
          const SizedBox(height: 12),
          AppButton(
            label: 'Edit profile',
            icon: Icons.edit_outlined,
            expand: false,
            onPressed: () => Navigator.of(context).push(
              MaterialPageRoute(builder: (_) => const EditProfileScreen()),
            ),
          ),
        ],
      ),
    );
  }

  Widget _profileSummary(Map<String, dynamic> profile) {
    final skills = asMapList(profile['skills']);
    final experiences = asMapList(profile['experiences']);
    final about = profile['about']?.toString() ?? '';
    final location = profile['current_location']?.toString() ?? '';

    return AppCard(
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          if (location.isNotEmpty) InfoRow(label: 'Location', value: location),
          if (profile['total_experience_years'] != null)
            InfoRow(
              label: 'Experience',
              value: '${profile['total_experience_years']} years',
            ),
          if (profile['expected_salary'] != null)
            InfoRow(
              label: 'Expected salary',
              value: profile['expected_salary'].toString(),
            ),
          if (profile['notice_period'] != null)
            InfoRow(
              label: 'Notice period',
              value: profile['notice_period'].toString(),
            ),
          if (profile['preferred_work_mode'] != null)
            InfoRow(
              label: 'Work mode',
              value: profile['preferred_work_mode'].toString().replaceAll(
                '_',
                ' ',
              ),
            ),
          if (about.isNotEmpty) ...[
            const SizedBox(height: 8),
            const Text(
              'About',
              style: TextStyle(fontWeight: FontWeight.w700, fontSize: 14),
            ),
            const SizedBox(height: 4),
            Text(
              about.length > 300 ? '${about.substring(0, 300)}…' : about,
              style: const TextStyle(
                fontSize: 13,
                color: AppColors.textSecondary,
                height: 1.4,
              ),
            ),
          ],
          if (skills.isNotEmpty) ...[
            const SizedBox(height: 12),
            const Text(
              'Skills',
              style: TextStyle(fontWeight: FontWeight.w700, fontSize: 14),
            ),
            const SizedBox(height: 8),
            Wrap(
              spacing: 8,
              runSpacing: 8,
              children: skills.take(12).map((s) {
                final name = (s['name'] ?? s['skill']?['name'] ?? '')
                    .toString();
                final proficiency = asMap(
                  s['pivot'],
                )['proficiency']?.toString();
                return Chip(
                  label: Text(
                    proficiency != null && proficiency.isNotEmpty
                        ? '$name • $proficiency'
                        : name,
                  ),
                  visualDensity: VisualDensity.compact,
                );
              }).toList(),
            ),
          ],
          if (experiences.isNotEmpty) ...[
            const SizedBox(height: 12),
            Text(
              '${experiences.length} experience entr${experiences.length == 1 ? 'y' : 'ies'}',
              style: const TextStyle(
                fontSize: 13,
                color: AppColors.textSecondary,
              ),
            ),
          ],
        ],
      ),
    );
  }

  Widget _menu(BuildContext context) {
    Widget tile(
      IconData icon,
      String title,
      String subtitle,
      VoidCallback onTap,
    ) => AppCard(
      padding: EdgeInsets.zero,
      onTap: onTap,
      child: ListTile(
        leading: Icon(icon, color: AppColors.primary),
        title: Text(title, style: const TextStyle(fontWeight: FontWeight.w600)),
        subtitle: Text(subtitle, style: const TextStyle(fontSize: 12)),
        trailing: const Icon(Icons.chevron_right, color: AppColors.textMuted),
      ),
    );

    return Column(
      children: [
        tile(
          Icons.edit_note,
          'Edit profile',
          'Headline, about, links',
          () => Navigator.of(
            context,
          ).push(MaterialPageRoute(builder: (_) => const EditProfileScreen())),
        ),
        const SizedBox(height: 10),
        tile(
          Icons.account_tree_outlined,
          'Profile details',
          'Experience, education, projects & more',
          () => Navigator.of(context).push(
            MaterialPageRoute(builder: (_) => const ProfileSectionsScreen()),
          ),
        ),
        const SizedBox(height: 10),
        tile(
          Icons.description_outlined,
          'My resumes',
          'Manage your resumes & documents',
          () => Navigator.of(context)
              .push(MaterialPageRoute(builder: (_) => const ResumesScreen())),
        ),
        const SizedBox(height: 10),
        tile(
          Icons.bookmark_border,
          'Saved jobs',
          'Jobs you bookmarked',
          () => Navigator.of(context)
              .push(MaterialPageRoute(builder: (_) => const SavedJobsScreen())),
        ),
        const SizedBox(height: 10),
        tile(
          Icons.notifications_active_outlined,
          'Job alerts',
          'Email alerts for new jobs',
          () => Navigator.of(context)
              .push(MaterialPageRoute(builder: (_) => const JobAlertsScreen())),
        ),
        const SizedBox(height: 10),
        tile(
          Icons.event_available_outlined,
          'Interviews',
          'Your scheduled interviews',
          () => Navigator.of(context).push(
            MaterialPageRoute(
              builder: (_) => const CandidateInterviewsScreen(),
            ),
          ),
        ),
        const SizedBox(height: 10),
        tile(
          Icons.local_offer_outlined,
          'Offers',
          'Job offers & responses',
          () => Navigator.of(context).push(
            MaterialPageRoute(builder: (_) => const CandidateOffersScreen()),
          ),
        ),
        const SizedBox(height: 10),
        tile(
          Icons.business_outlined,
          'Followed companies',
          'Companies you follow',
          () => Navigator.of(context).push(
            MaterialPageRoute(builder: (_) => const FollowedCompaniesScreen()),
          ),
        ),
        const SizedBox(height: 10),
        tile(
          Icons.receipt_long_outlined,
          'Payments & invoices',
          'Subscriptions, payments & invoices',
          () => Navigator.of(context).push(
            MaterialPageRoute(builder: (_) => const CandidatePaymentsScreen()),
          ),
        ),
        const SizedBox(height: 10),
        tile(
          Icons.workspace_premium_outlined,
          'Subscription',
          'View plans & benefits',
          () => Navigator.of(
            context,
          ).push(MaterialPageRoute(builder: (_) => const SubscriptionScreen())),
        ),
        const SizedBox(height: 10),
        tile(
          Icons.chat_bubble_outline,
          'Messages',
          'Chats with employers',
          () => Navigator.of(context).push(
            MaterialPageRoute(builder: (_) => const ConversationsScreen()),
          ),
        ),
        const SizedBox(height: 10),
        tile(
          Icons.notifications_outlined,
          'Notifications',
          'Alerts & updates',
          () => Navigator.of(context).push(
            MaterialPageRoute(builder: (_) => const NotificationsScreen()),
          ),
        ),
        const SizedBox(height: 10),
        tile(
          Icons.settings_outlined,
          'Settings',
          'Password & preferences',
          () => Navigator.of(context).push(
            MaterialPageRoute(builder: (_) => const CandidateSettingsScreen()),
          ),
        ),
        const SizedBox(height: 10),
        tile(
          Icons.support_agent,
          'Support center',
          'Help & support tickets',
          () => Navigator.of(context).push(
            MaterialPageRoute(builder: (_) => const SupportCenterScreen()),
          ),
        ),
        const SizedBox(height: 10),
        tile(
          Icons.gavel_outlined,
          'Legal & policies',
          'Privacy, terms, refunds & more',
          () => Navigator.of(
            context,
          ).push(MaterialPageRoute(builder: (_) => const LegalPagesScreen())),
        ),
      ],
    );
  }
}

/// Candidate subscription plans (public `plans?target=candidate`).
class SubscriptionScreen extends StatefulWidget {
  const SubscriptionScreen({super.key});

  @override
  State<SubscriptionScreen> createState() => _SubscriptionScreenState();
}

class _SubscriptionScreenState extends State<SubscriptionScreen> {
  List<Map<String, dynamic>> _plans = [];
  Object? _error;
  bool _loading = true;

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
      final data = await context.read<AuthState>().api.get(
        'plans',
        query: {'target': 'candidate'},
      );
      if (!mounted) return;
      setState(() {
        _plans = asMapList(data);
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
    return Scaffold(
      appBar: AppBar(title: const Text('Subscription')),
      body: _loading
          ? const LoadingView(message: 'Loading plans…')
          : _error != null
          ? ErrorView(error: _error!, onRetry: _load)
          : _plans.isEmpty
          ? const EmptyState(
              icon: Icons.workspace_premium_outlined,
              title: 'No plans available',
            )
          : RefreshIndicator(
              onRefresh: _load,
              child: ListView.separated(
                padding: const EdgeInsets.all(16),
                itemCount: _plans.length,
                separatorBuilder: (_, _) => const SizedBox(height: 12),
                itemBuilder: (_, i) => _planCard(_plans[i]),
              ),
            ),
    );
  }

  Widget _planCard(Map<String, dynamic> plan) {
    final features = asMapList(plan['features']);
    final price = plan['price'];
    final currency = plan['currency']?.toString() ?? '';
    final duration = plan['duration']?.toString() ?? '';
    final isFeatured = plan['is_featured'] == true;

    return AppCard(
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              Expanded(
                child: Text(
                  plan['name']?.toString() ?? 'Plan',
                  style: const TextStyle(
                    fontSize: 17,
                    fontWeight: FontWeight.w800,
                  ),
                ),
              ),
              if (isFeatured) const StatusBadge(status: 'active'),
            ],
          ),
          const SizedBox(height: 6),
          Text(
            price == null
                ? 'Free'
                : '$currency ${price.toString()} / $duration',
            style: const TextStyle(
              fontSize: 14,
              fontWeight: FontWeight.w700,
              color: AppColors.primary,
            ),
          ),
          if (features.isNotEmpty) ...[
            const Divider(height: 20),
            ...features
                .take(6)
                .map(
                  (f) => Padding(
                    padding: const EdgeInsets.symmetric(vertical: 3),
                    child: Row(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        const Icon(
                          Icons.check_circle,
                          size: 16,
                          color: AppColors.success,
                        ),
                        const SizedBox(width: 8),
                        Expanded(
                          child: Text(
                            f['label']?.toString() ??
                                f['key']?.toString() ??
                                '',
                            style: const TextStyle(
                              fontSize: 13,
                              color: AppColors.textSecondary,
                            ),
                          ),
                        ),
                      ],
                    ),
                  ),
                ),
          ],
        ],
      ),
    );
  }
}
