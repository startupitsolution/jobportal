import 'package:flutter/material.dart';

import '../../core/network/api_client.dart';
import '../../core/theme/app_theme.dart';
import '../../core/widgets/app_widgets.dart';
import '../../core/widgets/html_text.dart';

/// Public career resources library.
/// `GET career-resources` → `{ category: [{id, title, slug, category,
/// content}] }` grouped by category.
class CareerResourcesScreen extends StatefulWidget {
  const CareerResourcesScreen({super.key});

  @override
  State<CareerResourcesScreen> createState() => _CareerResourcesScreenState();
}

class _CareerResourcesScreenState extends State<CareerResourcesScreen> {
  final _api = ApiClient();

  /// category label → list of resource maps.
  Map<String, List<Map<String, dynamic>>> _groups = {};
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
      final data = await _api.get('career-resources');
      if (!mounted) return;
      setState(() {
        _groups = _parseGroups(data);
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

  Map<String, List<Map<String, dynamic>>> _parseGroups(dynamic data) {
    final groups = <String, List<Map<String, dynamic>>>{};
    if (data is! Map) return groups;
    for (final entry in data.entries) {
      final label = _pretty(entry.key.toString());
      final list = entry.value is List ? entry.value as List : const [];
      groups[label] = list
          .whereType<Map>()
          .map((e) => Map<String, dynamic>.from(e))
          .toList();
    }
    return groups;
  }

  /// 'resume_tips' → 'Resume Tips'
  static String _pretty(String key) {
    final spaced = key.replaceAll('_', ' ').trim();
    if (spaced.isEmpty) return 'General';
    return spaced
        .split(' ')
        .map(
          (w) =>
              w.isEmpty ? w : w[0].toUpperCase() + w.substring(1).toLowerCase(),
        )
        .join(' ');
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(title: const Text('Career Resources')),
      body: _buildBody(),
    );
  }

  Widget _buildBody() {
    if (_loading) {
      return ListView.separated(
        padding: const EdgeInsets.all(16),
        itemCount: 6,
        separatorBuilder: (_, _) => const SizedBox(height: 10),
        itemBuilder: (_, _) => const _ResourceSkeleton(),
      );
    }
    if (_error != null) {
      return ErrorView(error: _error!, onRetry: _load);
    }
    if (_groups.isEmpty || _groups.values.every((v) => v.isEmpty)) {
      return RefreshIndicator(
        onRefresh: _load,
        child: ListView(
          children: [
            SizedBox(
              height: MediaQuery.of(context).size.height * 0.6,
              child: const EmptyState(
                icon: Icons.menu_book_outlined,
                title: 'No resources yet',
                message: 'Career guides and resources will appear here.',
              ),
            ),
          ],
        ),
      );
    }

    final entries = _groups.entries.where((e) => e.value.isNotEmpty).toList();

    return RefreshIndicator(
      onRefresh: _load,
      child: ListView(
        padding: const EdgeInsets.all(16),
        children: [
          for (final group in entries) ...[
            Padding(
              padding: const EdgeInsets.only(top: 8, bottom: 10),
              child: Text(
                group.key,
                style: const TextStyle(
                  fontSize: 15,
                  fontWeight: FontWeight.w800,
                ),
              ),
            ),
            AppCard(
              padding: EdgeInsets.zero,
              child: Column(
                children: [
                  for (var i = 0; i < group.value.length; i++) ...[
                    if (i > 0) const Divider(height: 1, indent: 16),
                    ExpansionTile(
                      tilePadding: const EdgeInsets.symmetric(
                        horizontal: 16,
                        vertical: 2,
                      ),
                      childrenPadding: const EdgeInsets.fromLTRB(16, 0, 16, 14),
                      leading: const Icon(
                        Icons.article_outlined,
                        size: 20,
                        color: AppColors.primary,
                      ),
                      title: Text(
                        group.value[i]['title']?.toString() ?? '',
                        style: const TextStyle(
                          fontSize: 13.5,
                          fontWeight: FontWeight.w600,
                        ),
                      ),
                      children: [
                        Align(
                          alignment: Alignment.centerLeft,
                          child: HtmlText(
                            group.value[i]['content']?.toString() ?? '',
                            textStyle: const TextStyle(
                              fontSize: 13,
                              height: 1.55,
                              color: AppColors.textSecondary,
                            ),
                          ),
                        ),
                      ],
                    ),
                  ],
                ],
              ),
            ),
            const SizedBox(height: 16),
          ],
        ],
      ),
    );
  }
}

class _ResourceSkeleton extends StatelessWidget {
  const _ResourceSkeleton();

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
      padding: const EdgeInsets.all(14),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          bar(double.infinity, 14),
          const SizedBox(height: 10),
          bar(160, 12),
        ],
      ),
    );
  }
}
