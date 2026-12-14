import 'package:flutter/material.dart';
import 'package:intl/intl.dart';

import '../../core/network/api_client.dart';
import '../../core/theme/app_theme.dart';
import '../../core/widgets/app_widgets.dart';
import 'blog_detail_screen.dart';

/// Public, paginated blog list. `GET blogs` →
/// `{ items: [...], pagination: {...} }`.
class BlogsScreen extends StatefulWidget {
  const BlogsScreen({super.key});

  @override
  State<BlogsScreen> createState() => _BlogsScreenState();
}

class _BlogsScreenState extends State<BlogsScreen> {
  final _api = ApiClient();
  final _scrollCtrl = ScrollController();

  List<dynamic> _items = [];
  Map<String, dynamic> _pagination = {};
  bool _loading = true;
  bool _loadingMore = false;
  Object? _error;

  static const _perPage = 10;

  @override
  void initState() {
    super.initState();
    _scrollCtrl.addListener(_onScroll);
    _fetch(reset: true);
  }

  @override
  void dispose() {
    _scrollCtrl.dispose();
    super.dispose();
  }

  void _onScroll() {
    if (_scrollCtrl.position.pixels >=
            _scrollCtrl.position.maxScrollExtent - 200 &&
        !_loadingMore &&
        _hasMore) {
      _fetchMore();
    }
  }

  bool get _hasMore {
    final current = (_pagination['current_page'] as num?)?.toInt() ?? 1;
    final last = (_pagination['last_page'] as num?)?.toInt() ?? 1;
    return current < last;
  }

  Future<void> _fetch({required bool reset}) async {
    if (reset) {
      setState(() {
        _loading = true;
        _error = null;
      });
    }
    try {
      final data = await _api.get(
        'blogs',
        query: {'per_page': _perPage, 'page': 1},
      );
      if (!mounted) return;
      setState(() {
        _items = _extractItems(data);
        _pagination = _extractPagination(data);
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

  Future<void> _fetchMore() async {
    final current = (_pagination['current_page'] as num?)?.toInt() ?? 1;
    final last = (_pagination['last_page'] as num?)?.toInt() ?? 1;
    if (current >= last) return;
    setState(() => _loadingMore = true);
    try {
      final data = await _api.get(
        'blogs',
        query: {'per_page': _perPage, 'page': current + 1},
      );
      if (!mounted) return;
      setState(() {
        _items = [..._items, ..._extractItems(data)];
        final pag = _extractPagination(data);
        if (pag.isNotEmpty) _pagination = pag;
        _loadingMore = false;
      });
    } catch (_) {
      if (mounted) setState(() => _loadingMore = false);
    }
  }

  /// `GET blogs` returns `{items, pagination}` — tolerate a bare list too.
  List<dynamic> _extractItems(dynamic data) {
    if (data is List) return data;
    if (data is Map) return (data['items'] as List?) ?? const [];
    return const [];
  }

  Map<String, dynamic> _extractPagination(dynamic data) {
    if (data is! Map) return {};
    final pag = data['pagination'];
    return pag is Map ? Map<String, dynamic>.from(pag) : {};
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(title: const Text('Blogs')),
      body: _buildBody(),
    );
  }

  Widget _buildBody() {
    if (_loading) {
      return ListView.separated(
        padding: const EdgeInsets.all(16),
        itemCount: 4,
        separatorBuilder: (_, _) => const SizedBox(height: 14),
        itemBuilder: (_, _) => const _BlogCardSkeleton(),
      );
    }
    if (_error != null) {
      return ErrorView(error: _error!, onRetry: () => _fetch(reset: true));
    }
    if (_items.isEmpty) {
      return RefreshIndicator(
        onRefresh: () => _fetch(reset: true),
        child: ListView(
          children: [
            SizedBox(
              height: MediaQuery.of(context).size.height * 0.6,
              child: const EmptyState(
                icon: Icons.article_outlined,
                title: 'No articles yet',
                message: 'New blog posts are on the way.',
              ),
            ),
          ],
        ),
      );
    }
    return RefreshIndicator(
      onRefresh: () => _fetch(reset: true),
      child: ListView.separated(
        controller: _scrollCtrl,
        padding: const EdgeInsets.all(16),
        itemCount: _items.length + (_hasMore ? 1 : 0),
        separatorBuilder: (_, _) => const SizedBox(height: 14),
        itemBuilder: (context, i) {
          if (i >= _items.length) {
            return const Padding(
              padding: EdgeInsets.symmetric(vertical: 16),
              child: Center(child: CircularProgressIndicator()),
            );
          }
          final blog = Map<String, dynamic>.from(_items[i] as Map);
          return _BlogCard(
            blog: blog,
            onTap: () => Navigator.of(context).push(
              MaterialPageRoute(
                builder: (_) =>
                    BlogDetailScreen(slug: blog['slug']?.toString() ?? ''),
              ),
            ),
          );
        },
      ),
    );
  }
}

class _BlogCard extends StatelessWidget {
  const _BlogCard({required this.blog, this.onTap});

  final Map<String, dynamic> blog;
  final VoidCallback? onTap;

  @override
  Widget build(BuildContext context) {
    final cover = blog['cover_image']?.toString();
    final category = blog['category']?.toString();
    final date = _fmtDate(blog['published_at']);

    return AppCard(
      onTap: onTap,
      padding: EdgeInsets.zero,
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          if (cover != null && cover.isNotEmpty)
            ClipRRect(
              borderRadius: const BorderRadius.vertical(
                top: Radius.circular(14),
              ),
              child: Image.network(
                cover,
                height: 160,
                width: double.infinity,
                fit: BoxFit.cover,
                errorBuilder: (_, _, _) => _coverFallback(),
              ),
            )
          else
            _coverFallback(),
          Padding(
            padding: const EdgeInsets.all(14),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Row(
                  children: [
                    if (category != null && category.isNotEmpty)
                      Container(
                        padding: const EdgeInsets.symmetric(
                          horizontal: 10,
                          vertical: 3,
                        ),
                        decoration: BoxDecoration(
                          color: AppColors.primary.withValues(alpha: 0.08),
                          borderRadius: BorderRadius.circular(20),
                        ),
                        child: Text(
                          category,
                          style: const TextStyle(
                            fontSize: 11,
                            color: AppColors.primary,
                            fontWeight: FontWeight.w600,
                          ),
                        ),
                      ),
                    const Spacer(),
                    if (date.isNotEmpty)
                      Row(
                        mainAxisSize: MainAxisSize.min,
                        children: [
                          const Icon(
                            Icons.schedule_rounded,
                            size: 13,
                            color: AppColors.textMuted,
                          ),
                          const SizedBox(width: 4),
                          Text(
                            date,
                            style: const TextStyle(
                              fontSize: 11,
                              color: AppColors.textSecondary,
                            ),
                          ),
                        ],
                      ),
                  ],
                ),
                const SizedBox(height: 8),
                Text(
                  blog['title']?.toString() ?? '',
                  style: const TextStyle(
                    fontSize: 15,
                    fontWeight: FontWeight.w700,
                  ),
                  maxLines: 2,
                  overflow: TextOverflow.ellipsis,
                ),
                if ((blog['excerpt']?.toString() ?? '').isNotEmpty) ...[
                  const SizedBox(height: 6),
                  Text(
                    blog['excerpt'].toString(),
                    style: const TextStyle(
                      fontSize: 13,
                      height: 1.45,
                      color: AppColors.textSecondary,
                    ),
                    maxLines: 2,
                    overflow: TextOverflow.ellipsis,
                  ),
                ],
              ],
            ),
          ),
        ],
      ),
    );
  }

  Widget _coverFallback() {
    return Container(
      height: 160,
      width: double.infinity,
      color: AppColors.primary.withValues(alpha: 0.06),
      child: const Center(
        child: Icon(
          Icons.article_outlined,
          size: 40,
          color: AppColors.textMuted,
        ),
      ),
    );
  }

  String _fmtDate(dynamic v) {
    if (v == null) return '';
    final dt = DateTime.tryParse(v.toString());
    if (dt == null) return '';
    return DateFormat('d MMM y').format(dt.toLocal());
  }
}

class _BlogCardSkeleton extends StatelessWidget {
  const _BlogCardSkeleton();

  @override
  Widget build(BuildContext context) {
    Widget bar(double w, double h, {double r = 8}) => Container(
      width: w,
      height: h,
      decoration: BoxDecoration(
        color: AppColors.border,
        borderRadius: BorderRadius.circular(r),
      ),
    );
    return AppCard(
      padding: EdgeInsets.zero,
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          bar(double.infinity, 160, r: 0),
          Padding(
            padding: const EdgeInsets.all(14),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                bar(80, 20, r: 20),
                const SizedBox(height: 10),
                bar(double.infinity, 15),
                const SizedBox(height: 8),
                bar(220, 15),
                const SizedBox(height: 8),
                bar(double.infinity, 12),
              ],
            ),
          ),
        ],
      ),
    );
  }
}
