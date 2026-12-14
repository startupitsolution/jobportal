import 'package:flutter/material.dart';
import 'package:provider/provider.dart';

import '../../core/auth/auth_state.dart';
import '../../core/config/app_config.dart';
import '../../core/network/api_client.dart';
import '../../core/theme/app_theme.dart';
import '../../core/widgets/app_widgets.dart';

/// First-run onboarding carousel. Screens are served from
/// `GET /app-config → onboarding` (admin-configurable, incl. images);
/// falls back to bundled defaults when the API is unreachable.
class OnboardingScreen extends StatefulWidget {
  const OnboardingScreen({super.key});

  @override
  State<OnboardingScreen> createState() => _OnboardingScreenState();
}

class _Page {
  const _Page({
    required this.icon,
    required this.title,
    required this.description,
    this.imageUrl,
  });

  final IconData icon;
  final String title;
  final String description;
  final String? imageUrl;
}

const _fallbackPages = [
  _Page(
    icon: Icons.work_outline_rounded,
    title: 'Discover jobs that fit',
    description: 'Browse thousands of verified openings from companies hiring right now.',
  ),
  _Page(
    icon: Icons.description_outlined,
    title: 'Build a standout resume',
    description: 'Create and manage professional resumes so employers can find and hire you.',
  ),
  _Page(
    icon: Icons.handshake_outlined,
    title: 'Connect with employers',
    description:
        'Apply directly, track your applications, and get hired faster.',
  ),
];

const _fallbackIcons = [
  Icons.work_outline_rounded,
  Icons.description_outlined,
  Icons.handshake_outlined,
];

class _OnboardingScreenState extends State<OnboardingScreen> {
  final _controller = PageController();
  List<_Page> _pages = _fallbackPages;
  int _index = 0;

  @override
  void initState() {
    super.initState();
    _loadRemotePages();
  }

  Future<void> _loadRemotePages() async {
    try {
      final api = context.read<AuthState>().api;
      final data = await api.get('app-config');
      final raw = (data as Map?)?['onboarding'];
      if (raw is! List || raw.isEmpty || !mounted) return;
      final pages = <_Page>[
        for (var i = 0; i < raw.length; i++)
          if (raw[i] is Map)
            _Page(
              icon: _fallbackIcons[i % _fallbackIcons.length],
              title: raw[i]['title']?.toString() ?? '',
              description: raw[i]['description']?.toString() ?? '',
              imageUrl: (raw[i]['image']?.toString() ?? '').isEmpty
                  ? null
                  : raw[i]['image'].toString(),
            ),
      ];
      if (pages.isEmpty) return;
      setState(() {
        _pages = pages;
        _index = _index.clamp(0, pages.length - 1);
      });
    } on ApiException {
      /* keep bundled fallback pages */
    } catch (_) {
      /* keep bundled fallback pages */
    }
  }

  @override
  void dispose() {
    _controller.dispose();
    super.dispose();
  }

  Future<void> _finish() async {
    await context.read<AuthState>().markOnboardingSeen();
    if (!mounted) return;
    Navigator.of(context).maybePop();
  }

  void _next() {
    if (_index < _pages.length - 1) {
      _controller.nextPage(
        duration: const Duration(milliseconds: 300),
        curve: Curves.easeOut,
      );
    } else {
      _finish();
    }
  }

  @override
  Widget build(BuildContext context) {
    final isLast = _index == _pages.length - 1;

    return Scaffold(
      body: SafeArea(
        child: Padding(
          padding: const EdgeInsets.symmetric(horizontal: 24),
          child: Column(
            children: [
              Row(
                children: [
                  const AppLogo(size: 30),
                  const SizedBox(width: 8),
                  const Text(
                    AppConfig.appName,
                    style: TextStyle(fontSize: 15, fontWeight: FontWeight.w800),
                  ),
                  const Spacer(),
                  TextButton(
                    onPressed: _finish,
                    child: const Text('Skip'),
                  ),
                ],
              ),
              Expanded(
                child: PageView.builder(
                  controller: _controller,
                  itemCount: _pages.length,
                  onPageChanged: (i) => setState(() => _index = i),
                  itemBuilder: (context, i) => _OnboardingPage(page: _pages[i]),
                ),
              ),
              Row(
                mainAxisAlignment: MainAxisAlignment.center,
                children: List.generate(
                  _pages.length,
                  (i) => AnimatedContainer(
                    duration: const Duration(milliseconds: 250),
                    margin: const EdgeInsets.symmetric(horizontal: 4),
                    width: i == _index ? 24 : 8,
                    height: 8,
                    decoration: BoxDecoration(
                      color: i == _index ? AppColors.primary : AppColors.border,
                      borderRadius: BorderRadius.circular(4),
                    ),
                  ),
                ),
              ),
              const SizedBox(height: 24),
              AppButton(
                label: isLast ? 'Get started' : 'Next',
                icon: isLast ? Icons.arrow_forward : null,
                onPressed: _next,
              ),
              const SizedBox(height: 16),
            ],
          ),
        ),
      ),
    );
  }
}

class _OnboardingPage extends StatelessWidget {
  const _OnboardingPage({required this.page});

  final _Page page;

  Widget _visual(double size) {
    final url = page.imageUrl;
    return ClipRRect(
      borderRadius: BorderRadius.circular(28),
      child: SizedBox(
        height: size,
        width: double.infinity,
        child: Stack(
          fit: StackFit.expand,
          children: [
            if (url != null)
              Image.network(
                url,
                fit: BoxFit.cover,
                loadingBuilder: (context, child, progress) =>
                    progress == null ? child : _iconBox(size),
                errorBuilder: (_, _, _) => _iconBox(size),
              )
            else
              _iconBox(size),
            if (url != null)
              const DecoratedBox(
                decoration: BoxDecoration(
                  gradient: LinearGradient(
                    colors: [Colors.transparent, Color(0xB3101040)],
                    begin: Alignment(0, 0.35),
                    end: Alignment.bottomCenter,
                  ),
                ),
              ),
            if (url != null)
              Positioned(
                left: 14,
                bottom: 14,
                child: Container(
                  width: 44,
                  height: 44,
                  decoration: BoxDecoration(
                    color: Colors.white.withValues(alpha: 0.92),
                    borderRadius: BorderRadius.circular(14),
                  ),
                  child: Icon(page.icon, color: AppColors.primary, size: 24),
                ),
              ),
          ],
        ),
      ),
    );
  }

  Widget _iconBox(double size) {
    final iconSize = size > 260 ? 110.0 : 80.0;
    return Container(
      decoration: const BoxDecoration(
        gradient: LinearGradient(
          colors: [AppColors.gradientStart, AppColors.gradientEnd],
          begin: Alignment.topLeft,
          end: Alignment.bottomRight,
        ),
      ),
      child: Center(
        child: Container(
          width: iconSize,
          height: iconSize,
          decoration: BoxDecoration(
            color: Colors.white.withValues(alpha: 0.16),
            borderRadius: BorderRadius.circular(iconSize * 0.28),
            border: Border.all(color: Colors.white.withValues(alpha: 0.28)),
          ),
          child: Icon(page.icon, color: Colors.white, size: iconSize * 0.45),
        ),
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    return LayoutBuilder(
      builder: (context, constraints) {
        final visualHeight =
            (constraints.maxHeight * 0.58).clamp(200.0, 380.0);
        return SingleChildScrollView(
          child: ConstrainedBox(
            constraints: BoxConstraints(minHeight: constraints.maxHeight),
            child: Column(
              mainAxisAlignment: MainAxisAlignment.center,
              children: [
                _visual(visualHeight),
                const SizedBox(height: 32),
                Text(
                  page.title,
                  textAlign: TextAlign.center,
                  style: const TextStyle(
                    fontSize: 22,
                    fontWeight: FontWeight.w800,
                    color: AppColors.textPrimary,
                  ),
                ),
                const SizedBox(height: 12),
                Text(
                  page.description,
                  textAlign: TextAlign.center,
                  style: const TextStyle(
                    fontSize: 14,
                    height: 1.5,
                    color: AppColors.textSecondary,
                  ),
                ),
              ],
            ),
          ),
        );
      },
    );
  }
}
