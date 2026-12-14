import 'package:flutter/material.dart';
import 'package:provider/provider.dart';

import '../../core/auth/auth_state.dart';
import '../../core/theme/app_theme.dart';
import '../../core/widgets/app_widgets.dart';

/// Hiring analytics: `GET employer/analytics` →
/// { applications_by_day, funnel, top_jobs }.
class EmployerAnalyticsScreen extends StatefulWidget {
  const EmployerAnalyticsScreen({super.key});

  @override
  State<EmployerAnalyticsScreen> createState() =>
      _EmployerAnalyticsScreenState();
}

class _EmployerAnalyticsScreenState extends State<EmployerAnalyticsScreen> {
  Map<String, dynamic>? _data;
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
      final auth = context.read<AuthState>();
      final data = await auth.api.get('employer/analytics', token: auth.token);
      if (!mounted) return;
      setState(() {
        _data = data is Map ? Map<String, dynamic>.from(data) : const {};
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
    return Scaffold(
      appBar: AppBar(title: const Text('Analytics')),
      body: _loading
          ? const LoadingView()
          : _error != null
          ? ErrorView(error: _error!, onRetry: _load)
          : _buildBody(),
    );
  }

  Widget _buildBody() {
    final funnel = _data?['funnel'];
    final byDay = _data?['applications_by_day'];
    final topJobs = _data?['top_jobs'];

    final funnelMap = funnel is Map
        ? funnel.map((k, v) => MapEntry('$k', (v as num?)?.toInt() ?? 0))
        : <String, int>{};
    final totalFunnel = funnelMap.values.fold<int>(0, (a, b) => a + b);

    int total30 = 0;
    if (byDay is Map) {
      for (final v in byDay.values) {
        total30 += (v as num?)?.toInt() ?? 0;
      }
    }

    return RefreshIndicator(
      onRefresh: _load,
      child: ListView(
        padding: const EdgeInsets.all(16),
        children: [
          Row(
            children: [
              Expanded(
                child: _miniStat(
                  Icons.inbox_outlined,
                  '$total30',
                  'Applications (30 days)',
                ),
              ),
              const SizedBox(width: 10),
              Expanded(
                child: _miniStat(
                  Icons.work_outline,
                  '${funnelMap.length}',
                  'Active statuses',
                ),
              ),
            ],
          ),
          const SizedBox(height: 20),
          const SectionHeader(title: 'Hiring funnel'),
          AppCard(
            child: funnelMap.isEmpty
                ? const Text(
                    'No applications yet.',
                    style: TextStyle(color: AppColors.textSecondary),
                  )
                : Column(
                    children: funnelMap.entries.map((e) {
                      final pct = totalFunnel == 0
                          ? 0.0
                          : e.value / totalFunnel;
                      return Padding(
                        padding: const EdgeInsets.symmetric(vertical: 5),
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            Row(
                              mainAxisAlignment: MainAxisAlignment.spaceBetween,
                              children: [
                                Text(
                                  _cap(e.key),
                                  style: const TextStyle(
                                    fontSize: 13,
                                    fontWeight: FontWeight.w600,
                                  ),
                                ),
                                Text(
                                  '${e.value}',
                                  style: const TextStyle(
                                    fontSize: 13,
                                    color: AppColors.textSecondary,
                                  ),
                                ),
                              ],
                            ),
                            const SizedBox(height: 4),
                            ClipRRect(
                              borderRadius: BorderRadius.circular(4),
                              child: LinearProgressIndicator(
                                value: pct,
                                minHeight: 8,
                                backgroundColor: AppColors.border,
                                valueColor: AlwaysStoppedAnimation(
                                  StatusBadge.colorFor(e.key),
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
          const SectionHeader(title: 'Top jobs by applications'),
          if (topJobs is List && topJobs.isNotEmpty)
            ...topJobs.map((raw) {
              final j = Map<String, dynamic>.from(raw as Map);
              final count = (j['applications_count'] as num?)?.toInt() ?? 0;
              return Padding(
                padding: const EdgeInsets.only(bottom: 8),
                child: AppCard(
                  padding: const EdgeInsets.symmetric(
                    horizontal: 14,
                    vertical: 10,
                  ),
                  child: Row(
                    children: [
                      Expanded(
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            Text(
                              j['title']?.toString() ?? '',
                              style: const TextStyle(
                                fontWeight: FontWeight.w600,
                                fontSize: 14,
                              ),
                            ),
                            StatusBadge(
                              status: j['status']?.toString() ?? 'draft',
                            ),
                          ],
                        ),
                      ),
                      Text(
                        '$count',
                        style: const TextStyle(
                          fontSize: 18,
                          fontWeight: FontWeight.w800,
                          color: AppColors.primary,
                        ),
                      ),
                    ],
                  ),
                ),
              );
            })
          else
            const AppCard(
              child: Text(
                'No jobs yet.',
                style: TextStyle(color: AppColors.textSecondary),
              ),
            ),
          const SizedBox(height: 24),
        ],
      ),
    );
  }

  Widget _miniStat(IconData icon, String value, String label) {
    return AppCard(
      child: Row(
        children: [
          Icon(icon, color: AppColors.primary),
          const SizedBox(width: 10),
          Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Text(
                value,
                style: const TextStyle(
                  fontSize: 18,
                  fontWeight: FontWeight.w800,
                ),
              ),
              Text(
                label,
                style: const TextStyle(
                  fontSize: 11,
                  color: AppColors.textSecondary,
                ),
              ),
            ],
          ),
        ],
      ),
    );
  }

  static String _cap(String s) =>
      s.isEmpty ? s : '${s[0].toUpperCase()}${s.substring(1)}';
}
