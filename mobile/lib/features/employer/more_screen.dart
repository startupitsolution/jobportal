import 'package:flutter/material.dart';
import 'package:provider/provider.dart';

import '../../core/auth/auth_state.dart';
import '../../core/theme/app_theme.dart';
import '../../core/widgets/app_widgets.dart';
import 'analytics_screen.dart';
import 'candidates_screen.dart';
import 'company_profile_screen.dart';
import 'interviews_screen.dart';
import 'offers_screen.dart';
import 'payments_screen.dart';
import 'subscription_screen.dart';
import 'team_screen.dart';
import '../shared/account_security_screen.dart';
import '../shared/content_page_screen.dart';
import '../shared/conversations_screen.dart';
import '../shared/notification_preferences_screen.dart';
import '../shared/notifications_screen.dart';
import '../support/support_center_screen.dart';

/// "More" tab of the employer shell: account menu + sign out.
class EmployerMoreScreen extends StatelessWidget {
  const EmployerMoreScreen({super.key});

  Future<void> _signOut(BuildContext context) async {
    final ok = await showDialog<bool>(
      context: context,
      builder: (ctx) => AlertDialog(
        title: const Text('Sign out?'),
        content: const Text(
          'You will need to sign in again to access your employer account.',
        ),
        actions: [
          TextButton(
            onPressed: () => Navigator.pop(ctx, false),
            child: const Text('Cancel'),
          ),
          FilledButton(
            style: FilledButton.styleFrom(backgroundColor: AppColors.danger),
            onPressed: () => Navigator.pop(ctx, true),
            child: const Text('Sign out'),
          ),
        ],
      ),
    );
    if (ok == true && context.mounted) {
      await context.read<AuthState>().logout();
    }
  }

  @override
  Widget build(BuildContext context) {
    final auth = context.watch<AuthState>();
    final user = auth.user ?? const {};

    return Scaffold(
      appBar: AppBar(title: const Text('More')),
      body: ListView(
        padding: const EdgeInsets.all(16),
        children: [
          AppCard(
            child: Row(
              children: [
                AppAvatar(
                  name: user['name']?.toString(),
                  imageUrl: user['avatar']?.toString(),
                  radius: 26,
                ),
                const SizedBox(width: 12),
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(
                        user['name']?.toString() ?? 'Employer',
                        style: const TextStyle(
                          fontWeight: FontWeight.w700,
                          fontSize: 15,
                        ),
                      ),
                      Text(
                        user['email']?.toString() ?? '',
                        style: const TextStyle(
                          fontSize: 12,
                          color: AppColors.textSecondary,
                        ),
                      ),
                      const SizedBox(height: 4),
                      const StatusBadge(status: 'employer'),
                    ],
                  ),
                ),
              ],
            ),
          ),
          const SizedBox(height: 16),
          _tile(
            context,
            Icons.business_outlined,
            'Company Profile',
            const EmployerCompanyProfileScreen(),
          ),
          _tile(
            context,
            Icons.group_outlined,
            'Team',
            const EmployerTeamScreen(),
          ),
          _tile(
            context,
            Icons.bar_chart_outlined,
            'Analytics',
            const EmployerAnalyticsScreen(),
          ),
          _tile(
            context,
            Icons.event_available_outlined,
            'Interviews',
            const EmployerInterviewsScreen(),
          ),
          _tile(
            context,
            Icons.workspace_premium_outlined,
            'Offers',
            const EmployerOffersScreen(),
          ),
          _tile(
            context,
            Icons.workspace_premium,
            'Subscription',
            const EmployerSubscriptionScreen(),
          ),
          _tile(
            context,
            Icons.person_search_outlined,
            'Find candidates',
            const EmployerCandidatesScreen(),
          ),
          _tile(
            context,
            Icons.receipt_long_outlined,
            'Payments & invoices',
            const EmployerPaymentsScreen(),
          ),
          _tile(
            context,
            Icons.notifications_outlined,
            'Notifications',
            const NotificationsScreen(),
          ),
          _tile(
            context,
            Icons.tune_outlined,
            'Notification preferences',
            const NotificationPreferencesScreen(),
          ),
          _tile(
            context,
            Icons.chat_bubble_outline,
            'Messages',
            const ConversationsScreen(),
          ),
          _tile(
            context,
            Icons.shield_outlined,
            'Account security',
            const AccountSecurityScreen(),
          ),
          _tile(
            context,
            Icons.support_agent,
            'Support center',
            const SupportCenterScreen(),
          ),
          _tile(
            context,
            Icons.gavel_outlined,
            'Legal & policies',
            const LegalPagesScreen(),
          ),
          const Divider(height: 32),
          ListTile(
            leading: const Icon(Icons.logout, color: AppColors.danger),
            title: const Text(
              'Sign out',
              style: TextStyle(color: AppColors.danger),
            ),
            onTap: () => _signOut(context),
          ),
          const SizedBox(height: 24),
        ],
      ),
    );
  }

  Widget _tile(
    BuildContext context,
    IconData icon,
    String title,
    Widget screen,
  ) {
    return Padding(
      padding: const EdgeInsets.only(bottom: 8),
      child: AppCard(
        padding: EdgeInsets.zero,
        onTap: () =>
            Navigator.of(context)
                .push(MaterialPageRoute(builder: (_) => screen)),
        child: ListTile(
          leading: Icon(icon, color: AppColors.primary),
          title: Text(title),
          trailing: const Icon(Icons.chevron_right, color: AppColors.textMuted),
        ),
      ),
    );
  }
}
