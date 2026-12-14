import 'package:flutter/material.dart';
import 'package:provider/provider.dart';

import '../../core/auth/auth_state.dart';
import '../../core/theme/app_theme.dart';
import '../../core/widgets/app_widgets.dart';
import '../public/company_detail_screen.dart';
import 'candidate_widgets.dart';

/// Paginated list of companies the candidate follows.
///
/// Endpoint: GET `candidate/followed-companies` → `{items:[...], pagination:{...}}`.
/// Each item is a companyCard `{id,name,slug,logo,industry,headquarters,verified,
/// jobs_count,followers_count}`; tapping opens [CompanyDetailScreen] by slug.
class FollowedCompaniesScreen extends StatefulWidget {
  const FollowedCompaniesScreen({super.key});

  @override
  State<FollowedCompaniesScreen> createState() =>
      _FollowedCompaniesScreenState();
}

class _FollowedCompaniesScreenState extends State<FollowedCompaniesScreen> {
  final List<Map<String, dynamic>> _items = [];
  Map<String, dynamic> _pagination = {};
  Object? _error;
  bool _loading = true;
  bool _loadingMore = false;

  @override
  void initState() {
    super.initState();
    _load(reset: true);
  }

  int get _lastPage => (_pagination['last_page'] as num?)?.toInt() ?? 1;
  int get _currentPage => (_pagination['current_page'] as num?)?.toInt() ?? 1;

  Future<void> _load({bool reset = false}) async {
    final auth = context.read<AuthState>();
    final token = auth.token;
    if (token == null) {
      setState(() {
        _loading = false;
        _error = Exception('Not signed in.');
      });
      return;
    }
    if (!reset && _loadingMore) return;
    if (reset) {
      setState(() {
        _loading = true;
        _error = null;
        _items.clear();
        _pagination = {};
      });
    } else {
      setState(() => _loadingMore = true);
    }
    try {
      final page = reset ? 1 : _currentPage + 1;
      final data = asMap(
        await auth.api.get(
          'candidate/followed-companies',
          query: {'page': page, 'per_page': 15},
          token: token,
        ),
      );
      if (!mounted) return;
      setState(() {
        _items.addAll(asMapList(data['items']));
        _pagination = asMap(data['pagination']);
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

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(title: const Text('Followed companies')),
      body: _loading
          ? const LoadingView(message: 'Loading companies…')
          : _error != null && _items.isEmpty
          ? ErrorView(error: _error!, onRetry: () => _load(reset: true))
          : RefreshIndicator(
              onRefresh: () => _load(reset: true),
              child: _items.isEmpty
                  ? ListView(
                      children: const [
                        SizedBox(height: 120),
                        EmptyState(
                          icon: Icons.business_outlined,
                          title: 'No followed companies',
                          message: 'Companies you follow will show up here.',
                        ),
                      ],
                    )
                  : ListView.separated(
                      padding: const EdgeInsets.all(16),
                      itemCount:
                          _items.length + (_currentPage < _lastPage ? 1 : 0),
                      separatorBuilder: (_, _) => const SizedBox(height: 10),
                      itemBuilder: (context, i) {
                        if (i >= _items.length) {
                          WidgetsBinding.instance.addPostFrameCallback(
                            (_) => _load(),
                          );
                          return const Padding(
                            padding: EdgeInsets.all(16),
                            child: Center(child: CircularProgressIndicator()),
                          );
                        }
                        return _companyCard(_items[i]);
                      },
                    ),
            ),
    );
  }

  Widget _companyCard(Map<String, dynamic> company) {
    final name = company['name']?.toString() ?? 'Company';
    final industry = company['industry']?.toString() ?? '';
    final headquarters = company['headquarters']?.toString() ?? '';
    final verified = company['verified'] == true;
    final jobsCount = company['jobs_count'];
    final followersCount = company['followers_count'];
    final slug = company['slug']?.toString() ?? '';

    return AppCard(
      onTap: slug.isEmpty
          ? null
          : () => Navigator.of(context).push(
              MaterialPageRoute(
                builder: (_) => CompanyDetailScreen(slug: slug),
              ),
            ),
      child: Row(
        children: [
          AppAvatar(name: name, imageUrl: company['logo']?.toString()),
          const SizedBox(width: 12),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Row(
                  children: [
                    Flexible(
                      child: Text(
                        name,
                        style: const TextStyle(
                          fontSize: 15,
                          fontWeight: FontWeight.w700,
                        ),
                        maxLines: 1,
                        overflow: TextOverflow.ellipsis,
                      ),
                    ),
                    if (verified) ...[
                      const SizedBox(width: 4),
                      const Icon(
                        Icons.verified,
                        size: 16,
                        color: AppColors.info,
                      ),
                    ],
                  ],
                ),
                const SizedBox(height: 4),
                Wrap(
                  spacing: 12,
                  runSpacing: 4,
                  children: [
                    if (industry.isNotEmpty)
                      _meta(Icons.category_outlined, industry),
                    if (headquarters.isNotEmpty)
                      _meta(Icons.place_outlined, headquarters),
                    if (jobsCount != null)
                      _meta(
                        Icons.work_outline,
                        '$jobsCount open job${jobsCount == 1 ? '' : 's'}',
                      ),
                    if (followersCount != null)
                      _meta(Icons.people_outline, '$followersCount followers'),
                  ],
                ),
              ],
            ),
          ),
          const Icon(Icons.chevron_right, color: AppColors.textMuted),
        ],
      ),
    );
  }

  Widget _meta(IconData icon, String text) {
    return Row(
      mainAxisSize: MainAxisSize.min,
      children: [
        Icon(icon, size: 13, color: AppColors.textMuted),
        const SizedBox(width: 4),
        Text(
          text,
          style: const TextStyle(fontSize: 12, color: AppColors.textSecondary),
        ),
      ],
    );
  }
}
