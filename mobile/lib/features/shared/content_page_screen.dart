import 'package:flutter/material.dart';
import 'package:provider/provider.dart';

import '../../core/auth/auth_state.dart';
import '../../core/network/api_client.dart';
import '../../core/theme/app_theme.dart';
import '../../core/widgets/app_widgets.dart';
import '../../core/widgets/html_text.dart';
import '../candidate/candidate_widgets.dart';

/// CMS content page: `GET pages/{slug}` → `{page: {title, slug, content,
/// meta_title, meta_description}}`. Renders a safe HTML subset via
/// [HtmlText] (no webview). A 404 shows a clean "not available" state.
class ContentPageScreen extends StatefulWidget {
  const ContentPageScreen({
    super.key,
    required this.slug,
    this.title,
    this.fallbackTitle,
  });

  final String slug;
  final String? title;

  /// Shown when the page 404s or has no title (e.g. "Privacy Policy").
  final String? fallbackTitle;

  @override
  State<ContentPageScreen> createState() => _ContentPageScreenState();
}

class _ContentPageScreenState extends State<ContentPageScreen> {
  // Public endpoint — a bare ApiClient avoids depending on auth state.
  final _api = ApiClient();

  Map<String, dynamic>? _page;
  bool _loading = true;
  bool _notAvailable = false;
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
      _notAvailable = false;
    });
    try {
      final data = await _api.get('pages/${widget.slug}');
      if (!mounted) return;
      setState(() {
        final pageMap = asMap(asMap(data)['page']);
        _page = pageMap.isEmpty ? null : pageMap;
        if (_page == null || _page!.isEmpty) _notAvailable = true;
        _loading = false;
      });
    } on ApiException catch (e) {
      if (!mounted) return;
      setState(() {
        _notAvailable = e.statusCode == 404;
        _error = e.statusCode == 404 ? null : e;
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

  String get _displayTitle =>
      widget.title ??
      widget.fallbackTitle ??
      _page?['title']?.toString() ??
      'Page';

  @override
  Widget build(BuildContext context) {
    final page = _page;
    return Scaffold(
      appBar: AppBar(title: Text(_displayTitle)),
      body: _buildBody(page),
    );
  }

  Widget _buildBody(Map<String, dynamic>? page) {
    if (_loading && page == null) {
      return const LoadingView(message: 'Loading…');
    }
    if (_notAvailable || (page == null && _error == null)) {
      return EmptyState(
        icon: Icons.description_outlined,
        title: 'Not available',
        message:
            '"$_displayTitle" is not published yet. Please check back later.',
      );
    }
    if (_error != null && page == null) {
      return ErrorView(error: _error!, onRetry: _load);
    }
    if (page == null) {
      return const EmptyState(
        icon: Icons.description_outlined,
        title: 'Page not found',
      );
    }

    final content = page['content']?.toString() ?? '';
    return RefreshIndicator(
      onRefresh: _load,
      child: ListView(
        padding: const EdgeInsets.all(16),
        children: [
          Text(
            page['title']?.toString() ?? _displayTitle,
            style: const TextStyle(
              fontSize: 22,
              fontWeight: FontWeight.w800,
              height: 1.25,
            ),
          ),
          const SizedBox(height: 14),
          const Divider(),
          const SizedBox(height: 10),
          if (content.trim().isEmpty)
            const Text(
              'This page has no content yet.',
              style: TextStyle(color: AppColors.textSecondary),
            )
          else
            HtmlText(content),
          const SizedBox(height: 24),
        ],
      ),
    );
  }
}

/// Menu of legal/content pages plus live app info from `GET app-config`.
class LegalPagesScreen extends StatefulWidget {
  const LegalPagesScreen({super.key});

  @override
  State<LegalPagesScreen> createState() => _LegalPagesScreenState();
}

class _LegalPagesScreenState extends State<LegalPagesScreen> {
  static const _pages = [
    ('privacy-policy', 'Privacy Policy', Icons.privacy_tip_outlined),
    ('terms-and-conditions', 'Terms of Service', Icons.description_outlined),
    ('refund-policy', 'Refund Policy', Icons.currency_exchange_outlined),
    ('cookie-policy', 'Cookie Policy', Icons.cookie_outlined),
    ('about-us', 'About Us', Icons.info_outline),
  ];

  Map<String, dynamic>? _appConfig;

  @override
  void initState() {
    super.initState();
    _loadAppConfig();
  }

  Future<void> _loadAppConfig() async {
    try {
      final auth = context.read<AuthState>();
      final data = await auth.api.get('app-config', token: auth.token);
      if (!mounted) return;
      setState(() => _appConfig = asMap(data));
    } catch (_) {
      // app-config is optional; the menu still works without it.
    }
  }

  void _openPage(String slug, String title) {
    Navigator.of(context).push(
      MaterialPageRoute(
        builder: (_) => ContentPageScreen(slug: slug, fallbackTitle: title),
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    final app = asMap(_appConfig?['app']);
    final appName = app['name']?.toString();
    final tagline = app['tagline']?.toString();

    return Scaffold(
      appBar: AppBar(title: const Text('Legal & about')),
      body: ListView(
        padding: const EdgeInsets.all(16),
        children: [
          if (appName != null && appName.isNotEmpty)
            AppCard(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(
                    appName,
                    style: const TextStyle(
                      fontSize: 17,
                      fontWeight: FontWeight.w800,
                    ),
                  ),
                  if (tagline != null && tagline.isNotEmpty) ...[
                    const SizedBox(height: 4),
                    Text(
                      tagline,
                      style: const TextStyle(
                        fontSize: 13,
                        color: AppColors.textSecondary,
                      ),
                    ),
                  ],
                ],
              ),
            ),
          if (appName != null && appName.isNotEmpty) const SizedBox(height: 16),
          const SectionHeader(title: 'Policies & information'),
          AppCard(
            padding: EdgeInsets.zero,
            child: Column(
              children: [
                for (var i = 0; i < _pages.length; i++) ...[
                  if (i > 0) const Divider(height: 1),
                  ListTile(
                    leading: Icon(_pages[i].$3, color: AppColors.primary),
                    title: Text(
                      _pages[i].$2,
                      style: const TextStyle(fontWeight: FontWeight.w600),
                    ),
                    trailing: const Icon(
                      Icons.chevron_right,
                      color: AppColors.textMuted,
                    ),
                    onTap: () => _openPage(_pages[i].$1, _pages[i].$2),
                  ),
                ],
              ],
            ),
          ),
          const SizedBox(height: 24),
        ],
      ),
    );
  }
}
