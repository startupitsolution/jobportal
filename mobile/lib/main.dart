import 'dart:async';

import 'package:app_links/app_links.dart';
import 'package:flutter/material.dart';
import 'package:provider/provider.dart';

import 'core/auth/auth_state.dart';
import 'core/config/app_config.dart';
import 'core/network/api_client.dart';
import 'core/theme/app_theme.dart';
import 'core/widgets/app_widgets.dart';
import 'features/admin/admin_shell.dart';
import 'features/auth/login_screen.dart';
import 'features/auth/onboarding_screen.dart';
import 'features/auth/register_screen.dart';
import 'features/auth/splash_screen.dart';
import 'features/candidate/candidate_shell.dart';
import 'features/employer/employer_shell.dart';
import 'features/public/blog_detail_screen.dart';
import 'features/public/company_detail_screen.dart';
import 'features/public/home_screen.dart';
import 'features/public/job_detail_screen.dart';

void main() async {
  WidgetsFlutterBinding.ensureInitialized();
  await AppConfig.loadApiBaseUrl();
  final api = ApiClient();
  runApp(
    ChangeNotifierProvider(
      create: (_) => AuthState(api)..restore(),
      child: const JobPortalApp(),
    ),
  );
}

final _navigatorKey = GlobalKey<NavigatorState>();

class JobPortalApp extends StatefulWidget {
  const JobPortalApp({super.key});

  @override
  State<JobPortalApp> createState() => _JobPortalAppState();
}

class _JobPortalAppState extends State<JobPortalApp> {
  StreamSubscription<Uri>? _linkSub;

  @override
  void initState() {
    super.initState();
    final appLinks = AppLinks();
    _linkSub = appLinks.uriLinkStream.listen(_handleDeepLink);
    appLinks.getInitialLink().then((uri) {
      if (uri != null) _handleDeepLink(uri);
    });
  }

  @override
  void dispose() {
    _linkSub?.cancel();
    super.dispose();
  }

  void _handleDeepLink(Uri uri) {
    final nav = _navigatorKey.currentState;
    if (nav == null) return;

    // Supports both https://host/jobs/{slug} and jobportal://jobs/{slug}.
    final segments = uri.pathSegments;
    String? type;
    String? slug;
    if (segments.length >= 2) {
      type = segments[0];
      slug = segments[1];
    } else if (uri.host.isNotEmpty && segments.isNotEmpty) {
      type = uri.host;
      slug = segments[0];
    }
    if (type == null || slug == null) return;

    final Widget? screen = switch (type) {
      'jobs' => JobDetailScreen(slug: slug),
      'companies' => CompanyDetailScreen(slug: slug),
      'blogs' => BlogDetailScreen(slug: slug),
      _ => null,
    };
    if (screen != null) {
      nav.push(MaterialPageRoute(builder: (_) => screen));
    }
  }

  @override
  Widget build(BuildContext context) {
    return MaterialApp(
      navigatorKey: _navigatorKey,
      title: AppConfig.appName,
      debugShowCheckedModeBanner: false,
      theme: AppTheme.light,
      home: const RootGate(),
    );
  }
}

/// Routes between splash / onboarding / guest welcome / role dashboard
/// based on [AuthState].
class RootGate extends StatelessWidget {
  const RootGate({super.key});

  @override
  Widget build(BuildContext context) {
    final auth = context.watch<AuthState>();

    if (!auth.isInitialized) {
      return const SplashScreen();
    }

    if (auth.isLoggedIn) {
      if (auth.isEmployer) return const EmployerShell();
      if (auth.isCandidate) return const CandidateShell();
      if (auth.isAdmin) return const AdminShell();

      // Unknown role — offer logout.
      return Scaffold(
        body: EmptyState(
          icon: Icons.help_outline,
          title: 'Unsupported account type',
          message: 'Please contact support.',
          actionLabel: 'Sign out',
          onAction: () => context.read<AuthState>().logout(),
        ),
      );
    }

    // Guests see the first-run onboarding once, then the welcome screen.
    if (!auth.onboardingSeen) {
      return const OnboardingScreen();
    }
    return const WelcomeScreen();
  }
}

/// Guest landing screen: brand hero, role selection, and auth CTAs.
class WelcomeScreen extends StatelessWidget {
  const WelcomeScreen({super.key});

  void _push(BuildContext context, Widget screen) {
    Navigator.of(context).push(MaterialPageRoute(builder: (_) => screen));
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      body: SafeArea(
        child: LayoutBuilder(
          builder: (context, constraints) {
            return SingleChildScrollView(
              padding: const EdgeInsets.all(24),
              child: ConstrainedBox(
                constraints: BoxConstraints(
                  minHeight: constraints.maxHeight - 48,
                ),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.stretch,
                  children: [
                    const SizedBox(height: 24),
                    Row(
                      children: [
                        const AppLogo(size: 52),
                        const SizedBox(width: 12),
                        const Expanded(
                          child: Text(
                            AppConfig.appName,
                            style: TextStyle(
                              fontSize: 20,
                              fontWeight: FontWeight.w800,
                            ),
                          ),
                        ),
                      ],
                    ),
                    const SizedBox(height: 40),
                    const Text(
                      'Find your dream job',
                      style: TextStyle(
                        fontSize: 26,
                        fontWeight: FontWeight.w800,
                      ),
                    ),
                    const SizedBox(height: 8),
                    const Text(
                      'Search thousands of jobs, build your resume, and connect with top employers.',
                      style: TextStyle(
                        color: AppColors.textSecondary,
                        height: 1.4,
                      ),
                    ),
                    const SizedBox(height: 32),
                    AppButton(
                      label: 'Browse as guest',
                      icon: Icons.search,
                      onPressed: () => _push(context, const HomeScreen()),
                    ),
                    const SizedBox(height: 12),
                    AppButton(
                      label: 'Sign in',
                      icon: Icons.login,
                      outline: true,
                      onPressed: () => _push(context, const LoginScreen()),
                    ),
                    const SizedBox(height: 28),
                    const Text(
                      'New to JobPortal? Choose how you want to join',
                      style: TextStyle(
                        fontSize: 13,
                        fontWeight: FontWeight.w600,
                        color: AppColors.textSecondary,
                      ),
                    ),
                    const SizedBox(height: 12),
                    _RoleCard(
                      icon: Icons.person_outline_rounded,
                      title: 'Continue as Candidate',
                      subtitle: 'Find jobs and grow your career',
                      onTap: () => _push(
                        context,
                        const RegisterScreen(initialRole: 'candidate'),
                      ),
                    ),
                    const SizedBox(height: 12),
                    _RoleCard(
                      icon: Icons.business_outlined,
                      title: 'Continue as Employer',
                      subtitle: 'Post jobs and hire talent',
                      onTap: () => _push(
                        context,
                        const RegisterScreen(initialRole: 'employer'),
                      ),
                    ),
                    const SizedBox(height: 24),
                  ],
                ),
              ),
            );
          },
        ),
      ),
    );
  }
}

class _RoleCard extends StatelessWidget {
  const _RoleCard({
    required this.icon,
    required this.title,
    required this.subtitle,
    required this.onTap,
  });

  final IconData icon;
  final String title;
  final String subtitle;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) {
    return AppCard(
      onTap: onTap,
      child: Row(
        children: [
          Container(
            width: 44,
            height: 44,
            decoration: BoxDecoration(
              color: AppColors.primary.withValues(alpha: 0.1),
              borderRadius: BorderRadius.circular(12),
            ),
            child: Icon(icon, color: AppColors.primary, size: 22),
          ),
          const SizedBox(width: 14),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  title,
                  style: const TextStyle(
                    fontSize: 15,
                    fontWeight: FontWeight.w700,
                  ),
                ),
                const SizedBox(height: 2),
                Text(
                  subtitle,
                  style: const TextStyle(
                    fontSize: 12,
                    color: AppColors.textSecondary,
                  ),
                ),
              ],
            ),
          ),
          const Icon(Icons.chevron_right, color: AppColors.textMuted),
        ],
      ),
    );
  }
}
