import 'package:flutter/material.dart';
import 'package:provider/provider.dart';

import '../../core/auth/auth_state.dart';
import '../../core/config/app_config.dart';
import '../../core/network/api_client.dart';
import '../../core/theme/app_theme.dart';
import '../../core/widgets/app_widgets.dart';
import '../auth/login_screen.dart';
import '../auth/register_screen.dart';
import '../shared/notifications_screen.dart';
import 'banner_carousel.dart';
import 'blog_detail_screen.dart';
import 'blogs_screen.dart';
import 'career_resources_screen.dart';
import 'companies_screen.dart';
import 'company_detail_screen.dart';
import 'contact_screen.dart';
import 'faqs_screen.dart';
import 'job_detail_screen.dart';
import 'jobs_screen.dart';
import 'pages_screen.dart';
import 'pricing_screen.dart';

/// Guest home shell mirroring the website homepage.
///
/// Bottom tabs: Home (aggregated `home` payload), Jobs, Companies, Menu.
class HomeScreen extends StatefulWidget {
  const HomeScreen({super.key});

  @override
  State<HomeScreen> createState() => _HomeScreenState();
}

class _HomeScreenState extends State<HomeScreen> {
  final _api = ApiClient();
  final _homeTabKey = GlobalKey<ScaffoldState>();
  int _tab = 0;

  Map<String, dynamic> _home = {};
  bool _loading = true;
  Object? _error;

  String _appName = AppConfig.appName;
  String? _tagline;

  @override
  void initState() {
    super.initState();
    _load();
    _loadAppConfig();
  }

  Future<void> _loadAppConfig() async {
    try {
      final data = await _api.get('app-config');
      if (!mounted) return;
      final app = (data['app'] as Map?)?.cast<String, dynamic>() ?? {};
      setState(() {
        _appName = app['name']?.toString() ?? _appName;
        _tagline = app['tagline']?.toString();
      });
    } catch (_) {
      /* fall back to AppConfig defaults */
    }
  }

  Future<void> _load() async {
    setState(() {
      _loading = true;
      _error = null;
    });
    try {
      final token = context.read<AuthState>().token;
      final data = await _api.get('home', token: token);
      if (!mounted) return;
      setState(() {
        _home = data is Map ? Map<String, dynamic>.from(data) : {};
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

  bool _sectionEnabled(String key) {
    final sections = _home['sections'];
    if (sections is! List || sections.isEmpty) return true;
    return sections.contains(key);
  }

  List<dynamic> _list(String key) {
    final v = _home[key];
    return v is List ? v : const [];
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      body: IndexedStack(
        index: _tab,
        children: [
          _buildHomeTab(),
          const JobsScreen(),
          const CompaniesScreen(),
          const _MenuTab(),
        ],
      ),
      bottomNavigationBar: NavigationBar(
        selectedIndex: _tab,
        onDestinationSelected: (i) => setState(() => _tab = i),
        destinations: const [
          NavigationDestination(
            icon: Icon(Icons.home_outlined),
            selectedIcon: Icon(Icons.home_rounded),
            label: 'Home',
          ),
          NavigationDestination(
            icon: Icon(Icons.search_outlined),
            selectedIcon: Icon(Icons.search_rounded),
            label: 'Jobs',
          ),
          NavigationDestination(
            icon: Icon(Icons.business_outlined),
            selectedIcon: Icon(Icons.business_rounded),
            label: 'Companies',
          ),
          NavigationDestination(
            icon: Icon(Icons.menu_rounded),
            selectedIcon: Icon(Icons.menu_rounded),
            label: 'Menu',
          ),
        ],
      ),
    );
  }

  Widget _buildHomeTab() {
    final banners = _sectionEnabled('hero') ? _list('banners') : const [];
    return Scaffold(
      key: _homeTabKey,
      appBar: AppBar(
        centerTitle: true,
        leading: IconButton(
          icon: const Icon(Icons.menu_rounded),
          tooltip: 'Menu',
          onPressed: () => _homeTabKey.currentState?.openDrawer(),
        ),
        title: Row(
          mainAxisSize: MainAxisSize.min,
          children: [
            const AppLogo(size: 26),
            const SizedBox(width: 8),
            Flexible(
              child: Text(
                _appName,
                maxLines: 1,
                overflow: TextOverflow.ellipsis,
                style: const TextStyle(fontSize: 16, fontWeight: FontWeight.w800),
              ),
            ),
          ],
        ),
        actions: [
          IconButton(
            icon: const Icon(Icons.notifications_outlined),
            tooltip: 'Notifications',
            onPressed: _openNotifications,
          ),
        ],
      ),
      drawer: Drawer(
        child: SafeArea(
          child: Column(
            children: [
              AppDrawerHeader(title: _appName, subtitle: _tagline),
              const Expanded(child: _MenuList()),
            ],
          ),
        ),
      ),
      body: RefreshIndicator(
        onRefresh: _load,
        child: ListView(
          padding: EdgeInsets.zero,
          children: [
            _buildBannerSection(banners),
            _buildHero(),
            Padding(padding: const EdgeInsets.all(16), child: _buildSections()),
          ],
        ),
      ),
    );
  }

  void _openNotifications() {
    final auth = context.read<AuthState>();
    Navigator.of(context).push(
      MaterialPageRoute(
        builder: (_) => auth.isLoggedIn
            ? const NotificationsScreen()
            : const LoginScreen(),
      ),
    );
  }

  /// Banner carousel slot directly under the app bar. Falls back to a
  /// branded promo card when the CMS has no active app banners.
  Widget _buildBannerSection(List<dynamic> banners) {
    if (!_sectionEnabled('hero')) return const SizedBox.shrink();
    if (_loading && _home.isEmpty) {
      return Padding(
        padding: const EdgeInsets.fromLTRB(16, 10, 16, 0),
        child: Container(
          height: 188,
          decoration: BoxDecoration(
            color: AppColors.border.withValues(alpha: 0.45),
            borderRadius: BorderRadius.circular(20),
          ),
        ),
      );
    }
    if (banners.isEmpty) return _fallbackBanner();
    return Padding(
      padding: const EdgeInsets.fromLTRB(16, 10, 16, 0),
      child: BannerCarousel(banners: banners),
    );
  }

  Widget _fallbackBanner() {
    return Padding(
      padding: const EdgeInsets.fromLTRB(16, 10, 16, 0),
      child: Container(
        height: 188,
        padding: const EdgeInsets.all(20),
        decoration: BoxDecoration(
          gradient: const LinearGradient(
            colors: [AppColors.gradientStart, AppColors.gradientEnd],
            begin: Alignment.topLeft,
            end: Alignment.bottomRight,
          ),
          borderRadius: BorderRadius.circular(20),
          boxShadow: [
            BoxShadow(
              color: AppColors.primary.withValues(alpha: 0.28),
              blurRadius: 20,
              offset: const Offset(0, 8),
            ),
          ],
        ),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Row(
              children: [
                Container(
                  padding: const EdgeInsets.symmetric(
                    horizontal: 10,
                    vertical: 4,
                  ),
                  decoration: BoxDecoration(
                    color: Colors.white.withValues(alpha: 0.16),
                    borderRadius: BorderRadius.circular(20),
                    border: Border.all(
                      color: Colors.white.withValues(alpha: 0.25),
                    ),
                  ),
                  child: const Text(
                    'JOBPORTAL',
                    style: TextStyle(
                      color: Colors.white,
                      fontSize: 10,
                      fontWeight: FontWeight.w800,
                      letterSpacing: 1.1,
                    ),
                  ),
                ),
              ],
            ),
            const Spacer(),
            const Text(
              'Find your next opportunity',
              style: TextStyle(
                color: Colors.white,
                fontSize: 20,
                fontWeight: FontWeight.w800,
                height: 1.2,
              ),
            ),
            const SizedBox(height: 6),
            Text(
              'Browse thousands of verified jobs from top companies.',
              style: TextStyle(
                color: Colors.white.withValues(alpha: 0.8),
                fontSize: 12,
                height: 1.4,
              ),
            ),
            const SizedBox(height: 14),
            Row(
              children: [
                Material(
                  color: Colors.white,
                  borderRadius: BorderRadius.circular(20),
                  child: InkWell(
                    onTap: () => Navigator.of(context).push(
                      MaterialPageRoute(builder: (_) => const JobsScreen()),
                    ),
                    borderRadius: BorderRadius.circular(20),
                    child: const Padding(
                      padding: EdgeInsets.symmetric(
                        horizontal: 16,
                        vertical: 9,
                      ),
                      child: Row(
                        mainAxisSize: MainAxisSize.min,
                        children: [
                          Icon(
                            Icons.search_rounded,
                            size: 15,
                            color: AppColors.primary,
                          ),
                          SizedBox(width: 6),
                          Text(
                            'Explore jobs',
                            style: TextStyle(
                              color: AppColors.primary,
                              fontSize: 12,
                              fontWeight: FontWeight.w800,
                            ),
                          ),
                        ],
                      ),
                    ),
                  ),
                ),
                const SizedBox(width: 10),
                Material(
                  color: Colors.white.withValues(alpha: 0.14),
                  borderRadius: BorderRadius.circular(20),
                  child: InkWell(
                    onTap: () => Navigator.of(context).push(
                      MaterialPageRoute(
                        builder: (_) =>
                            const PricingScreen(target: 'employer'),
                      ),
                    ),
                    borderRadius: BorderRadius.circular(20),
                    child: const Padding(
                      padding: EdgeInsets.symmetric(
                        horizontal: 14,
                        vertical: 9,
                      ),
                      child: Text(
                        'For employers',
                        style: TextStyle(
                          color: Colors.white,
                          fontSize: 12,
                          fontWeight: FontWeight.w700,
                        ),
                      ),
                    ),
                  ),
                ),
              ],
            ),
          ],
        ),
      ),
    );
  }

  Widget _buildHero() {
    return Padding(
      padding: const EdgeInsets.fromLTRB(16, 12, 16, 0),
      child: Container(
        width: double.infinity,
        padding: const EdgeInsets.fromLTRB(18, 16, 18, 18),
        decoration: const BoxDecoration(
          gradient: LinearGradient(
            colors: [AppColors.gradientStart, AppColors.gradientEnd],
            begin: Alignment.topLeft,
            end: Alignment.bottomRight,
          ),
          borderRadius: BorderRadius.all(Radius.circular(20)),
          boxShadow: [
            BoxShadow(
              color: Color(0x337138E8),
              blurRadius: 20,
              offset: Offset(0, 8),
            ),
          ],
        ),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            if (_tagline != null && _tagline!.isNotEmpty) ...[
              Text(
                _tagline!,
                style: TextStyle(
                  color: Colors.white.withValues(alpha: 0.85),
                  fontSize: 12,
                  height: 1.4,
                ),
                maxLines: 2,
                overflow: TextOverflow.ellipsis,
              ),
              const SizedBox(height: 14),
            ],
            _HeroSearch(
              onSubmit: (q) => Navigator.of(context).push(
                MaterialPageRoute(builder: (_) => JobsScreen(initialQuery: q)),
              ),
            ),
            const SizedBox(height: 12),
            Row(
              children: [
                Expanded(
                  child: _heroButton(
                    icon: Icons.payments_outlined,
                    label: 'Pricing',
                    onTap: () => Navigator.of(context).push(
                      MaterialPageRoute(builder: (_) => const PricingScreen()),
                    ),
                  ),
                ),
                const SizedBox(width: 10),
                Expanded(
                  child: _heroButton(
                    icon: Icons.business_center_outlined,
                    label: 'For Employers',
                    onTap: () => Navigator.of(context).push(
                      MaterialPageRoute(
                        builder: (_) =>
                            const PricingScreen(target: 'employer'),
                      ),
                    ),
                  ),
                ),
              ],
            ),
          ],
        ),
      ),
    );
  }

  Widget _heroButton({
    required IconData icon,
    required String label,
    required VoidCallback onTap,
  }) {
    return Material(
      color: Colors.white.withValues(alpha: 0.14),
      borderRadius: BorderRadius.circular(12),
      child: InkWell(
        onTap: onTap,
        borderRadius: BorderRadius.circular(12),
        child: Padding(
          padding: const EdgeInsets.symmetric(vertical: 10),
          child: Row(
            mainAxisAlignment: MainAxisAlignment.center,
            children: [
              Icon(icon, size: 16, color: Colors.white),
              const SizedBox(width: 6),
              Text(
                label,
                style: const TextStyle(
                  color: Colors.white,
                  fontSize: 13,
                  fontWeight: FontWeight.w600,
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }

  Widget _buildSections() {
    if (_loading && _home.isEmpty) {
      return const Padding(
        padding: EdgeInsets.symmetric(vertical: 80),
        child: LoadingView(message: 'Loading…'),
      );
    }
    if (_error != null && _home.isEmpty) {
      return SizedBox(
        height: 320,
        child: ErrorView(error: _error!, onRetry: _load),
      );
    }

    final statsRaw = _home['stats'];
    final stats = statsRaw is Map
        ? statsRaw.cast<String, dynamic>()
        : <String, dynamic>{};
    final featured = _list('featured_jobs');
    final latest = _list('latest_jobs');
    final recommended = _list('recommended_jobs');
    final remote = _list('remote_jobs');
    final fresher = _list('fresher_jobs');
    final categories = _list('categories');
    final companies = _list('companies');
    final banners = _list('banners');
    final cities = _list('popular_cities');
    final industries = _list('industries');
    final testimonials = _list('testimonials');
    final blogs = _list('blogs');
    final faqs = _list('faqs');

    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        if (stats.isNotEmpty && _sectionEnabled('stats')) ...[
          _StatsRow(stats: stats),
          const SizedBox(height: 20),
        ],
        if (featured.isNotEmpty && _sectionEnabled('featured_jobs')) ...[
          SectionHeader(
            title: 'Featured Jobs',
            action: 'View all',
            onAction: () => Navigator.of(context)
                .push(MaterialPageRoute(builder: (_) => const JobsScreen())),
          ),
          ...featured
              .take(5)
              .map(
                (j) => Padding(
                  padding: const EdgeInsets.only(bottom: 12),
                  child: JobCard(
                    job: Map<String, dynamic>.from(j as Map),
                    onTap: () => _openJob(j),
                  ),
                ),
              ),
          const SizedBox(height: 8),
        ],
        if (latest.isNotEmpty && _sectionEnabled('latest_jobs')) ...[
          SectionHeader(
            title: 'Latest Jobs',
            action: 'View all',
            onAction: () => Navigator.of(context)
                .push(MaterialPageRoute(builder: (_) => const JobsScreen())),
          ),
          ...latest
              .take(6)
              .map(
                (j) => Padding(
                  padding: const EdgeInsets.only(bottom: 12),
                  child: JobCard(
                    job: Map<String, dynamic>.from(j as Map),
                    onTap: () => _openJob(j),
                  ),
                ),
              ),
          const SizedBox(height: 8),
        ],
        if (categories.isNotEmpty && _sectionEnabled('popular_categories')) ...[
          const SectionHeader(title: 'Popular Categories'),
          Wrap(
            spacing: 8,
            runSpacing: 8,
            children: categories.map((c) {
              final cat = c as Map;
              final filter = cat['slug']?.toString() ?? cat['id']?.toString();
              return ActionChip(
                avatar: const Icon(Icons.category_outlined, size: 15),
                label: Text(
                  '${cat['name'] ?? ''}'
                  '${cat['jobs_count'] != null ? ' (${cat['jobs_count']})' : ''}',
                  style: const TextStyle(fontSize: 12),
                ),
                onPressed: filter == null
                    ? null
                    : () => Navigator.of(context).push(
                        MaterialPageRoute(
                          builder: (_) => JobsScreen(category: filter),
                        ),
                      ),
              );
            }).toList(),
          ),
          const SizedBox(height: 20),
        ],
        if (companies.isNotEmpty && _sectionEnabled('top_companies')) ...[
          SectionHeader(
            title: 'Top Companies',
            action: 'View all',
            onAction: () => Navigator.of(
              context,
            ).push(MaterialPageRoute(builder: (_) => const CompaniesScreen())),
          ),
          ...companies.take(5).map((c) {
            final company = Map<String, dynamic>.from(c as Map);
            final companyId = (company['id'] as num?)?.toInt();
            return Padding(
              padding: const EdgeInsets.only(bottom: 12),
              child: _CompanyTile(
                company: company,
                onTap: company['slug'] != null
                    ? () => Navigator.of(context).push(
                        MaterialPageRoute(
                          builder: (_) => CompanyDetailScreen(
                            slug: company['slug'].toString(),
                          ),
                        ),
                      )
                    : null,
                onJobsTap: companyId != null
                    ? () => Navigator.of(context).push(
                        MaterialPageRoute(
                          builder: (_) => JobsScreen(companyId: companyId),
                        ),
                      )
                    : null,
              ),
            );
          }),
        ],
        // ── Curated job rails ────────────────────────────────────
        if (recommended.isNotEmpty && _sectionEnabled('recommended_jobs')) ...[
          SectionHeader(
            title: 'Recommended for you',
            action: 'View all',
            onAction: () => Navigator.of(context)
                .push(MaterialPageRoute(builder: (_) => const JobsScreen())),
          ),
          _horizontalJobCards(recommended),
          const SizedBox(height: 20),
        ],
        if (remote.isNotEmpty && _sectionEnabled('remote_jobs')) ...[
          SectionHeader(
            title: 'Remote jobs',
            action: 'View all',
            onAction: () => Navigator.of(context).push(
              MaterialPageRoute(
                builder: (_) => const JobsScreen(remoteOnly: true),
              ),
            ),
          ),
          _horizontalJobCards(remote),
          const SizedBox(height: 20),
        ],
        if (fresher.isNotEmpty && _sectionEnabled('fresher_jobs')) ...[
          SectionHeader(
            title: 'Fresher friendly',
            action: 'View all',
            onAction: () => Navigator.of(context).push(
              MaterialPageRoute(
                builder: (_) => const JobsScreen(fresherOnly: true),
              ),
            ),
          ),
          _horizontalJobCards(fresher),
          const SizedBox(height: 20),
        ],
        if (cities.isNotEmpty && _sectionEnabled('jobs_by_city')) ...[
          const SectionHeader(title: 'Popular cities'),
          Wrap(
            spacing: 8,
            runSpacing: 8,
            children: cities.map((c) {
              final city = c as Map;
              final cityId = (city['id'] as num?)?.toInt();
              return ActionChip(
                avatar: const Icon(Icons.location_city_outlined, size: 15),
                label: Text(
                  '${city['name'] ?? ''}'
                  '${city['jobs_count'] != null ? ' (${city['jobs_count']})' : ''}',
                  style: const TextStyle(fontSize: 12),
                ),
                onPressed: cityId == null
                    ? null
                    : () => Navigator.of(context).push(
                        MaterialPageRoute(
                          builder: (_) => JobsScreen(cityId: cityId),
                        ),
                      ),
              );
            }).toList(),
          ),
          const SizedBox(height: 20),
        ],
        if (industries.isNotEmpty && _sectionEnabled('browse_industries')) ...[
          const SectionHeader(title: 'Browse industries'),
          Wrap(
            spacing: 8,
            runSpacing: 8,
            children: industries.map((i) {
              final ind = i as Map;
              final filter = ind['slug']?.toString() ?? ind['id']?.toString();
              return ActionChip(
                avatar: const Icon(Icons.business_outlined, size: 15),
                label: Text(
                  '${ind['name'] ?? ''}'
                  '${ind['jobs_count'] != null ? ' (${ind['jobs_count']})' : ''}',
                  style: const TextStyle(fontSize: 12),
                ),
                onPressed: filter == null
                    ? null
                    : () => Navigator.of(context).push(
                        MaterialPageRoute(
                          builder: (_) => JobsScreen(industry: filter),
                        ),
                      ),
              );
            }).toList(),
          ),
          const SizedBox(height: 20),
        ],
        if (testimonials.isNotEmpty && _sectionEnabled('testimonials')) ...[
          const SectionHeader(title: 'What people say'),
          SizedBox(
            height: 170,
            child: ListView.separated(
              scrollDirection: Axis.horizontal,
              itemCount: testimonials.length,
              separatorBuilder: (_, _) => const SizedBox(width: 12),
              itemBuilder: (_, i) =>
                  _TestimonialCard(t: testimonials[i] as Map),
            ),
          ),
          const SizedBox(height: 20),
        ],
        if (blogs.isNotEmpty && _sectionEnabled('career_blogs')) ...[
          SectionHeader(
            title: 'From the blog',
            action: 'View all',
            onAction: () => Navigator.of(context)
                .push(MaterialPageRoute(builder: (_) => const BlogsScreen())),
          ),
          ...blogs.take(3).map((b) {
            final blog = b as Map;
            return Padding(
              padding: const EdgeInsets.only(bottom: 12),
              child: _BlogTile(
                blog: blog,
                onTap: blog['slug'] != null
                    ? () => Navigator.of(context).push(
                        MaterialPageRoute(
                          builder: (_) =>
                              BlogDetailScreen(slug: blog['slug'].toString()),
                        ),
                      )
                    : null,
              ),
            );
          }),
          const SizedBox(height: 8),
        ],
        if (faqs.isNotEmpty && _sectionEnabled('faqs')) ...[
          const SectionHeader(title: 'Frequently asked questions'),
          AppCard(
            padding: const EdgeInsets.symmetric(horizontal: 16),
            child: Column(
              children: faqs.take(5).toList().asMap().entries.map((e) {
                final f = e.value as Map;
                return Theme(
                  data: Theme.of(context)
                      .copyWith(dividerColor: Colors.transparent),
                  child: ExpansionTile(
                    tilePadding: EdgeInsets.zero,
                    title: Text(
                      f['question']?.toString() ?? '',
                      style: const TextStyle(
                        fontSize: 13,
                        fontWeight: FontWeight.w600,
                      ),
                    ),
                    children: [
                      Align(
                        alignment: Alignment.centerLeft,
                        child: Padding(
                          padding: const EdgeInsets.only(bottom: 12),
                          child: Text(
                            f['answer']?.toString() ?? '',
                            style: const TextStyle(
                              fontSize: 13,
                              color: AppColors.textSecondary,
                              height: 1.5,
                            ),
                          ),
                        ),
                      ),
                    ],
                  ),
                );
              }).toList(),
            ),
          ),
          const SizedBox(height: 20),
        ],
        if (!_loading &&
            featured.isEmpty &&
            latest.isEmpty &&
            recommended.isEmpty &&
            remote.isEmpty &&
            fresher.isEmpty &&
            categories.isEmpty &&
            companies.isEmpty &&
            cities.isEmpty &&
            industries.isEmpty &&
            testimonials.isEmpty &&
            blogs.isEmpty &&
            banners.isEmpty &&
            stats.isEmpty)
          const SizedBox(
            height: 200,
            child: EmptyState(
              icon: Icons.inbox_outlined,
              title: 'Nothing here yet',
              message: 'Check back soon for new jobs and companies.',
            ),
          ),
      ],
    );
  }

  void _openJob(Map job) {
    Navigator.of(context).push(
      MaterialPageRoute(
        builder: (_) => JobDetailScreen(slug: job['slug']?.toString()),
      ),
    );
  }

  /// Horizontally scrolling job cards used by the curated home rails.
  Widget _horizontalJobCards(List<dynamic> jobs) {
    return SizedBox(
      height: 215,
      child: ListView.separated(
        scrollDirection: Axis.horizontal,
        itemCount: jobs.length,
        separatorBuilder: (_, _) => const SizedBox(width: 12),
        itemBuilder: (_, i) {
          final job = Map<String, dynamic>.from(jobs[i] as Map);
          return SizedBox(
            width: 270,
            child: JobCard(job: job, onTap: () => _openJob(job)),
          );
        },
      ),
    );
  }
}

/// Gradient hero search field.
class _HeroSearch extends StatefulWidget {
  const _HeroSearch({required this.onSubmit});

  final ValueChanged<String> onSubmit;

  @override
  State<_HeroSearch> createState() => _HeroSearchState();
}

class _HeroSearchState extends State<_HeroSearch> {
  final _ctrl = TextEditingController();

  @override
  void dispose() {
    _ctrl.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    return TextField(
      controller: _ctrl,
      textInputAction: TextInputAction.search,
      onSubmitted: (v) {
        final q = v.trim();
        if (q.isNotEmpty) widget.onSubmit(q);
      },
      decoration: InputDecoration(
        hintText: 'Job title, skill or company…',
        hintStyle: const TextStyle(color: AppColors.textMuted, fontSize: 14),
        filled: true,
        fillColor: Colors.white,
        prefixIcon: const Icon(
          Icons.search_rounded,
          size: 20,
          color: AppColors.textMuted,
        ),
        suffixIcon: IconButton(
          icon: const Icon(
            Icons.arrow_forward_rounded,
            size: 18,
            color: AppColors.primary,
          ),
          onPressed: () {
            final q = _ctrl.text.trim();
            if (q.isNotEmpty) widget.onSubmit(q);
          },
        ),
        border: OutlineInputBorder(
          borderRadius: BorderRadius.circular(14),
          borderSide: BorderSide.none,
        ),
        enabledBorder: OutlineInputBorder(
          borderRadius: BorderRadius.circular(14),
          borderSide: BorderSide.none,
        ),
        focusedBorder: OutlineInputBorder(
          borderRadius: BorderRadius.circular(14),
          borderSide: BorderSide.none,
        ),
      ),
    );
  }
}

/// Row of stat tiles built from the `stats` map.
class _StatsRow extends StatelessWidget {
  const _StatsRow({required this.stats});

  final Map<String, dynamic> stats;

  static const _icons = {
    'active_jobs': Icons.work_outline_rounded,
    'companies': Icons.business_outlined,
    'candidates': Icons.people_outline_rounded,
    'jobs': Icons.work_outline_rounded,
  };

  @override
  Widget build(BuildContext context) {
    final entries = stats.entries.take(4).toList();
    if (entries.isEmpty) return const SizedBox.shrink();
    return Row(
      children: [
        for (var i = 0; i < entries.length; i++) ...[
          if (i > 0) const SizedBox(width: 10),
          Expanded(child: _statTile(entries[i])),
        ],
      ],
    );
  }

  Widget _statTile(MapEntry<String, dynamic> e) {
    final label = e.key.replaceAll('_', ' ').trim();
    final pretty = label.isEmpty
        ? 'Stat'
        : label[0].toUpperCase() + label.substring(1);
    return AppCard(
      padding: const EdgeInsets.symmetric(vertical: 14, horizontal: 8),
      child: Column(
        children: [
          Icon(
            _icons[e.key] ?? Icons.insights_outlined,
            size: 20,
            color: AppColors.primary,
          ),
          const SizedBox(height: 6),
          Text(
            '${e.value ?? 0}',
            style: const TextStyle(fontSize: 18, fontWeight: FontWeight.w800),
          ),
          Text(
            pretty,
            style: const TextStyle(
              fontSize: 11,
              color: AppColors.textSecondary,
            ),
            textAlign: TextAlign.center,
            maxLines: 1,
            overflow: TextOverflow.ellipsis,
          ),
        ],
      ),
    );
  }
}

/// Compact company row for the home "Top Companies" section.
class _CompanyTile extends StatelessWidget {
  const _CompanyTile({required this.company, this.onTap, this.onJobsTap});

  final Map<String, dynamic> company;
  final VoidCallback? onTap;
  final VoidCallback? onJobsTap;

  @override
  Widget build(BuildContext context) {
    final logo = company['logo']?.toString();
    return AppCard(
      onTap: onTap,
      padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 12),
      child: Row(
        children: [
          if (logo != null && logo.isNotEmpty)
            ClipRRect(
              borderRadius: BorderRadius.circular(10),
              child: Image.network(
                logo,
                width: 44,
                height: 44,
                fit: BoxFit.cover,
                errorBuilder: (_, _, _) => _fallback(),
              ),
            )
          else
            _fallback(),
          const SizedBox(width: 12),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Row(
                  children: [
                    Flexible(
                      child: Text(
                        company['name']?.toString() ?? '',
                        style: const TextStyle(
                          fontSize: 14,
                          fontWeight: FontWeight.w700,
                        ),
                        overflow: TextOverflow.ellipsis,
                      ),
                    ),
                    if (company['verified'] == true) ...[
                      const SizedBox(width: 4),
                      const Icon(
                        Icons.verified_rounded,
                        size: 15,
                        color: AppColors.secondary,
                      ),
                    ],
                  ],
                ),
                Text(
                  [
                    company['industry'],
                    company['headquarters'],
                    '${company['jobs_count'] ?? 0} jobs',
                  ].whereType<String>().where((s) => s.isNotEmpty).join(' · '),
                  style: const TextStyle(
                    fontSize: 12,
                    color: AppColors.textSecondary,
                  ),
                  maxLines: 1,
                  overflow: TextOverflow.ellipsis,
                ),
              ],
            ),
          ),
          if (onJobsTap != null)
            TextButton(
              onPressed: onJobsTap,
              style: TextButton.styleFrom(
                visualDensity: VisualDensity.compact,
                padding: const EdgeInsets.symmetric(horizontal: 8),
                minimumSize: const Size(0, 32),
              ),
              child: const Text('Jobs', style: TextStyle(fontSize: 12)),
            ),
          const Icon(Icons.chevron_right_rounded, color: AppColors.textMuted),
        ],
      ),
    );
  }

  Widget _fallback() {
    return Container(
      width: 44,
      height: 44,
      decoration: BoxDecoration(
        color: AppColors.primary.withValues(alpha: 0.1),
        borderRadius: BorderRadius.circular(10),
      ),
      child: Center(
        child: Text(
          (company['name']?.toString() ?? '?').characters.first.toUpperCase(),
          style: const TextStyle(
            fontSize: 18,
            fontWeight: FontWeight.w800,
            color: AppColors.primary,
          ),
        ),
      ),
    );
  }
}

/// Menu tab: links to every public CMS section + auth entry points.
class _MenuTab extends StatelessWidget {
  const _MenuTab();

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(title: const Text('Menu')),
      body: const _MenuList(),
    );
  }
}

/// Scrollable menu shared by the Menu tab and the home navigation drawer.
class _MenuList extends StatelessWidget {
  const _MenuList();

  /// Closes the drawer when the list is shown inside one; no-op elsewhere.
  void _closeDrawer(BuildContext context) {
    final scaffold = Scaffold.maybeOf(context);
    if (scaffold != null && scaffold.isDrawerOpen) {
      scaffold.closeDrawer();
    }
  }

  Future<void> _showApiSettings(BuildContext context) async {
    final controller = TextEditingController(text: AppConfig.apiBaseUrl);
    final action = await showDialog<String>(
      context: context,
      builder: (ctx) => AlertDialog(
        title: const Text('API Server'),
        content: Column(
          mainAxisSize: MainAxisSize.min,
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            const Text(
              'USB device: http://127.0.0.1:8000/api/v1 (after adb reverse)\n'
              'Emulator: http://10.0.2.2:8000/api/v1\n'
              'Wi-Fi device: use PC LAN IP, e.g. http://192.168.1.10:8000/api/v1',
              style: TextStyle(fontSize: 12, color: AppColors.textSecondary),
            ),
            const SizedBox(height: 12),
            TextField(
              controller: controller,
              autofocus: true,
              keyboardType: TextInputType.url,
              decoration: const InputDecoration(
                labelText: 'API base URL',
                hintText: 'http://192.168.1.10:8000',
                isDense: true,
              ),
            ),
          ],
        ),
        actions: [
          TextButton(
            onPressed: () => Navigator.pop(ctx),
            child: const Text('Cancel'),
          ),
          TextButton(
            onPressed: () => Navigator.pop(ctx, '__reset__'),
            child: const Text('Reset'),
          ),
          FilledButton(
            onPressed: () => Navigator.pop(ctx, controller.text.trim()),
            child: const Text('Save'),
          ),
        ],
      ),
    );
    controller.dispose();
    if (action == null || !context.mounted) return;

    if (action == '__reset__') {
      await AppConfig.resetApiBaseUrl();
    } else {
      await AppConfig.saveApiBaseUrl(action);
    }
    if (!context.mounted) return;
    ScaffoldMessenger.of(context).showSnackBar(
      const SnackBar(
        content: Text('API base URL updated. Pull to refresh or retry.'),
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    void push(Widget screen) {
      _closeDrawer(context);
      Navigator.of(context).push(MaterialPageRoute(builder: (_) => screen));
    }

    void apiSettings() {
      _closeDrawer(context);
      _showApiSettings(context);
    }

    Widget tile(
      IconData icon,
      String title,
      VoidCallback onTap, {
      bool divider = false,
    }) => Column(
      children: [
        ListTile(
          leading: Icon(icon, color: AppColors.primary, size: 22),
          title: Text(
            title,
            style: const TextStyle(fontSize: 14, fontWeight: FontWeight.w600),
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

    Widget page(IconData icon, String title, String slug) => tile(
      icon,
      title,
      () => push(StaticPageScreen(slug: slug, title: title)),
    );

    return ListView(
        children: [
          const Padding(
            padding: EdgeInsets.fromLTRB(16, 16, 16, 4),
            child: Text(
              'Explore',
              style: TextStyle(
                fontSize: 13,
                fontWeight: FontWeight.w700,
                color: AppColors.textSecondary,
              ),
            ),
          ),
          tile(
            Icons.sell_outlined,
            'Pricing',
            () => push(const PricingScreen()),
          ),
          tile(
            Icons.article_outlined,
            'Blogs',
            () => push(const BlogsScreen()),
          ),
          tile(
            Icons.help_outline_rounded,
            'FAQs',
            () => push(const FaqsScreen()),
          ),
          tile(
            Icons.menu_book_outlined,
            'Career Resources',
            () => push(const CareerResourcesScreen()),
          ),
          tile(
            Icons.mail_outline_rounded,
            'Contact Us',
            () => push(const ContactScreen()),
            divider: true,
          ),
          const Padding(
            padding: EdgeInsets.fromLTRB(16, 16, 16, 4),
            child: Text(
              'Company',
              style: TextStyle(
                fontSize: 13,
                fontWeight: FontWeight.w700,
                color: AppColors.textSecondary,
              ),
            ),
          ),
          page(Icons.info_outline_rounded, 'About Us', 'about-us'),
          page(Icons.privacy_tip_outlined, 'Privacy Policy', 'privacy-policy'),
          page(
            Icons.gavel_outlined,
            'Terms & Conditions',
            'terms-and-conditions',
          ),
          page(Icons.currency_rupee_rounded, 'Refund Policy', 'refund-policy'),
          page(Icons.support_agent_rounded, 'Help Center', 'help-center'),
          const Divider(height: 24),
          tile(Icons.login_rounded, 'Sign In', () => push(const LoginScreen())),
          tile(
            Icons.person_add_alt_1_rounded,
            'Create account',
            () => push(const RegisterScreen()),
            divider: true,
          ),
          const Divider(height: 24),
          tile(Icons.dns_outlined, 'API Server', apiSettings),
        ],
    );
  }
}

/// Horizontal testimonial card for the home "What people say" rail.
class _TestimonialCard extends StatelessWidget {
  const _TestimonialCard({required this.t});

  final Map t;

  @override
  Widget build(BuildContext context) {
    final rating = (t['rating'] as num?)?.toInt() ?? 0;
    return Container(
      width: 240,
      padding: const EdgeInsets.all(14),
      decoration: BoxDecoration(
        color: AppColors.surface,
        borderRadius: BorderRadius.circular(14),
        border: Border.all(color: AppColors.border),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: List.generate(
              5,
              (i) => Icon(
                i < rating ? Icons.star_rounded : Icons.star_outline_rounded,
                size: 14,
                color: AppColors.warning,
              ),
            ),
          ),
          const SizedBox(height: 8),
          Expanded(
            child: Text(
              t['content']?.toString() ?? '',
              style: const TextStyle(fontSize: 12, height: 1.45),
              maxLines: 4,
              overflow: TextOverflow.ellipsis,
            ),
          ),
          const SizedBox(height: 8),
          Row(
            children: [
              AppAvatar(
                name: t['name']?.toString(),
                imageUrl: t['avatar']?.toString(),
                radius: 14,
              ),
              const SizedBox(width: 8),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      t['name']?.toString() ?? '',
                      style: const TextStyle(
                        fontSize: 12,
                        fontWeight: FontWeight.w700,
                      ),
                      maxLines: 1,
                      overflow: TextOverflow.ellipsis,
                    ),
                    Text(
                      [t['designation'], t['company']]
                          .whereType<String>()
                          .where((s) => s.isNotEmpty)
                          .join(' � '),
                      style: const TextStyle(
                        fontSize: 10,
                        color: AppColors.textSecondary,
                      ),
                      maxLines: 1,
                      overflow: TextOverflow.ellipsis,
                    ),
                  ],
                ),
              ),
            ],
          ),
        ],
      ),
    );
  }
}

/// Compact blog row for the home "From the blog" section.
class _BlogTile extends StatelessWidget {
  const _BlogTile({required this.blog, this.onTap});

  final Map blog;
  final VoidCallback? onTap;

  @override
  Widget build(BuildContext context) {
    final cover = blog['cover_image']?.toString();
    return AppCard(
      onTap: onTap,
      padding: const EdgeInsets.all(12),
      child: Row(
        children: [
          ClipRRect(
            borderRadius: BorderRadius.circular(10),
            child: SizedBox(
              width: 72,
              height: 72,
              child: cover != null && cover.isNotEmpty
                  ? Image.network(
                      cover,
                      fit: BoxFit.cover,
                      errorBuilder: (_, _, _) => _coverFallback(),
                    )
                  : _coverFallback(),
            ),
          ),
          const SizedBox(width: 12),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                if (blog['category'] != null)
                  Text(
                    blog['category'].toString(),
                    style: const TextStyle(
                      fontSize: 10,
                      fontWeight: FontWeight.w700,
                      color: AppColors.primary,
                    ),
                  ),
                const SizedBox(height: 3),
                Text(
                  blog['title']?.toString() ?? '',
                  style: const TextStyle(
                    fontSize: 13,
                    fontWeight: FontWeight.w700,
                    height: 1.3,
                  ),
                  maxLines: 2,
                  overflow: TextOverflow.ellipsis,
                ),
                if ((blog['excerpt']?.toString() ?? '').isNotEmpty) ...[
                  const SizedBox(height: 3),
                  Text(
                    blog['excerpt'].toString(),
                    style: const TextStyle(
                      fontSize: 11,
                      color: AppColors.textSecondary,
                    ),
                    maxLines: 2,
                    overflow: TextOverflow.ellipsis,
                  ),
                ],
              ],
            ),
          ),
          const Icon(Icons.chevron_right_rounded, color: AppColors.textMuted),
        ],
      ),
    );
  }

  Widget _coverFallback() {
    return Container(
      color: AppColors.primary.withValues(alpha: 0.1),
      child: const Icon(
        Icons.article_outlined,
        color: AppColors.primary,
        size: 26,
      ),
    );
  }
}
