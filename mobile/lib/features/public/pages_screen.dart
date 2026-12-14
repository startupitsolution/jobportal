import 'package:flutter/material.dart';

import '../../core/network/api_client.dart';
import '../../core/widgets/app_widgets.dart';
import '../../core/widgets/html_text.dart';

/// Renders a CMS static page. `GET pages/{slug}` →
/// `{ page: { title, slug, content, meta_title, meta_description } }`.
class StaticPageScreen extends StatefulWidget {
  const StaticPageScreen({super.key, required this.slug, this.title});

  final String slug;
  final String? title;

  @override
  State<StaticPageScreen> createState() => _StaticPageScreenState();
}

class _StaticPageScreenState extends State<StaticPageScreen> {
  final _api = ApiClient();

  Map<String, dynamic>? _page;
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
      final data = await _api.get('pages/${widget.slug}');
      if (!mounted) return;
      setState(() {
        _page = data is Map
            ? Map<String, dynamic>.from((data['page'] as Map?) ?? data)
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
    final page = _page;
    return Scaffold(
      appBar: AppBar(
        title: Text(widget.title ?? page?['title']?.toString() ?? 'Page'),
      ),
      body: _buildBody(page),
    );
  }

  Widget _buildBody(Map<String, dynamic>? page) {
    if (_loading && page == null) {
      return const LoadingView(message: 'Loading…');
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

    return RefreshIndicator(
      onRefresh: _load,
      child: ListView(
        padding: const EdgeInsets.all(16),
        children: [
          Text(
            page['title']?.toString() ?? '',
            style: const TextStyle(
              fontSize: 22,
              fontWeight: FontWeight.w800,
              height: 1.25,
            ),
          ),
          const SizedBox(height: 14),
          const Divider(),
          const SizedBox(height: 10),
          HtmlText(page['content']?.toString() ?? ''),
          const SizedBox(height: 24),
        ],
      ),
    );
  }
}
