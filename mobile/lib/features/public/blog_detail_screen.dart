import 'package:flutter/material.dart';
import 'package:intl/intl.dart';

import '../../core/network/api_client.dart';
import '../../core/theme/app_theme.dart';
import '../../core/widgets/app_widgets.dart';
import '../../core/widgets/html_text.dart';

/// Public blog article. `GET blogs/{slug}` → `{ blog: {...} }`.
class BlogDetailScreen extends StatefulWidget {
  const BlogDetailScreen({super.key, required this.slug});

  final String slug;

  @override
  State<BlogDetailScreen> createState() => _BlogDetailScreenState();
}

class _BlogDetailScreenState extends State<BlogDetailScreen> {
  final _api = ApiClient();

  Map<String, dynamic>? _blog;
  bool _loading = true;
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
    });
    try {
      final data = await _api.get('blogs/${widget.slug}');
      if (!mounted) return;
      setState(() {
        _blog = data is Map
            ? Map<String, dynamic>.from((data['blog'] as Map?) ?? data)
            : null;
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
    final blog = _blog;
    return Scaffold(
      appBar: AppBar(title: Text(blog?['title']?.toString() ?? 'Article')),
      body: _buildBody(blog),
    );
  }

  Widget _buildBody(Map<String, dynamic>? blog) {
    if (_loading && blog == null) {
      return const LoadingView(message: 'Loading article…');
    }
    if (_error != null && blog == null) {
      return ErrorView(error: _error!, onRetry: _load);
    }
    if (blog == null) {
      return const EmptyState(
        icon: Icons.article_outlined,
        title: 'Article not found',
      );
    }

    final cover = blog['cover_image']?.toString();
    final category = blog['category']?.toString();
    final date = _fmtDate(blog['published_at']);

    return RefreshIndicator(
      onRefresh: _load,
      child: ListView(
        padding: const EdgeInsets.all(16),
        children: [
          if (cover != null && cover.isNotEmpty)
            ClipRRect(
              borderRadius: BorderRadius.circular(14),
              child: Image.network(
                cover,
                height: 200,
                width: double.infinity,
                fit: BoxFit.cover,
                errorBuilder: (_, _, _) => _coverFallback(),
              ),
            )
          else
            _coverFallback(),
          const SizedBox(height: 16),
          if (category != null && category.isNotEmpty)
            Container(
              padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 3),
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
          const SizedBox(height: 10),
          Text(
            blog['title']?.toString() ?? '',
            style: const TextStyle(
              fontSize: 22,
              fontWeight: FontWeight.w800,
              height: 1.25,
            ),
          ),
          if (date.isNotEmpty) ...[
            const SizedBox(height: 8),
            Row(
              children: [
                const Icon(
                  Icons.schedule_rounded,
                  size: 14,
                  color: AppColors.textMuted,
                ),
                const SizedBox(width: 5),
                Text(
                  'Published $date',
                  style: const TextStyle(
                    fontSize: 12,
                    color: AppColors.textSecondary,
                  ),
                ),
              ],
            ),
          ],
          const SizedBox(height: 14),
          const Divider(),
          const SizedBox(height: 10),
          HtmlText(
            blog['content']?.toString() ?? blog['body']?.toString() ?? '',
          ),
        ],
      ),
    );
  }

  Widget _coverFallback() {
    return Container(
      height: 200,
      width: double.infinity,
      decoration: BoxDecoration(
        color: AppColors.primary.withValues(alpha: 0.06),
        borderRadius: BorderRadius.circular(14),
      ),
      child: const Center(
        child: Icon(
          Icons.article_outlined,
          size: 48,
          color: AppColors.textMuted,
        ),
      ),
    );
  }

  String _fmtDate(dynamic v) {
    if (v == null) return '';
    final dt = DateTime.tryParse(v.toString());
    if (dt == null) return '';
    return DateFormat('d MMMM y').format(dt.toLocal());
  }
}
