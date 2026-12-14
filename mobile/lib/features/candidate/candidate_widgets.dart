import 'package:flutter/material.dart';
import 'package:intl/intl.dart';

import '../../core/theme/app_theme.dart';
import '../../core/widgets/app_widgets.dart';
import '../public/job_detail_screen.dart';

/// Shared small helpers + widgets for the candidate feature area.

Map<String, dynamic> asMap(dynamic v) =>
    v is Map<String, dynamic> ? v : const <String, dynamic>{};

List<Map<String, dynamic>> asMapList(dynamic v) => v is List
    ? v.whereType<Map>().map((e) => Map<String, dynamic>.from(e)).toList()
    : const [];

/// Formats ISO date/datetime strings defensively.
String fmtDate(dynamic v, {bool withTime = false}) {
  if (v == null) return '';
  final s = v.toString();
  if (s.isEmpty) return '';
  final dt = DateTime.tryParse(s);
  if (dt == null) return s;
  return withTime
      ? DateFormat('d MMM y, h:mm a').format(dt.toLocal())
      : DateFormat('d MMM y').format(dt.toLocal());
}

/// Compact stat tile used on the dashboard.
class StatCard extends StatelessWidget {
  const StatCard({
    super.key,
    required this.label,
    required this.value,
    required this.icon,
    this.color = AppColors.primary,
    this.onTap,
  });

  final String label;
  final String value;
  final IconData icon;
  final Color color;
  final VoidCallback? onTap;

  @override
  Widget build(BuildContext context) {
    return AppCard(
      onTap: onTap,
      padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 14),
      child: Row(
        children: [
          Container(
            width: 40,
            height: 40,
            decoration: BoxDecoration(
              color: color.withValues(alpha: 0.1),
              borderRadius: BorderRadius.circular(10),
            ),
            child: Icon(icon, color: color, size: 20),
          ),
          const SizedBox(width: 12),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  value,
                  style: const TextStyle(
                    fontSize: 20,
                    fontWeight: FontWeight.w800,
                  ),
                ),
                Text(
                  label,
                  style: const TextStyle(
                    fontSize: 12,
                    color: AppColors.textSecondary,
                  ),
                ),
              ],
            ),
          ),
        ],
      ),
    );
  }
}

/// Job card matching the `PublicController::jobCard` payload.
/// Tapping pushes [JobDetailScreen] by slug.
class CandidateJobCard extends StatelessWidget {
  const CandidateJobCard({super.key, required this.job});

  final Map<String, dynamic> job;

  @override
  Widget build(BuildContext context) {
    final company = asMap(job['company']);
    final companyName = company['name']?.toString() ?? '';
    final location = job['location']?.toString() ?? '';
    final jobType = job['job_type']?.toString() ?? '';
    final salary = job['salary']?.toString() ?? '';
    final skills = asMapList(job['skills']).map((s) => s.toString()).toList();
    // skills may also arrive as a plain list of strings
    final skillNames = job['skills'] is List
        ? (job['skills'] as List)
              .map(
                (e) => e is Map ? (e['name'] ?? '').toString() : e.toString(),
              )
              .where((e) => e.isNotEmpty)
              .take(4)
              .toList()
        : skills;

    return AppCard(
      onTap: () {
        final slug = job['slug']?.toString();
        if (slug != null && slug.isNotEmpty) {
          Navigator.of(context).push(
            MaterialPageRoute(builder: (_) => JobDetailScreen(slug: slug)),
          );
        }
      },
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              AppAvatar(
                name: companyName.isNotEmpty
                    ? companyName
                    : job['title']?.toString(),
                imageUrl: company['logo']?.toString(),
              ),
              const SizedBox(width: 12),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      job['title']?.toString() ?? 'Job',
                      style: const TextStyle(
                        fontSize: 15,
                        fontWeight: FontWeight.w700,
                      ),
                      maxLines: 1,
                      overflow: TextOverflow.ellipsis,
                    ),
                    if (companyName.isNotEmpty)
                      Text(
                        companyName,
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
              if (job['is_featured'] == true)
                const StatusBadge(status: 'active'),
            ],
          ),
          const SizedBox(height: 10),
          Wrap(
            spacing: 12,
            runSpacing: 4,
            children: [
              if (location.isNotEmpty) _meta(Icons.place_outlined, location),
              if (jobType.isNotEmpty) _meta(Icons.work_outline, jobType),
              if (salary.isNotEmpty && salary != 'null')
                _meta(Icons.payments_outlined, salary),
            ],
          ),
          if (skillNames.isNotEmpty) ...[
            const SizedBox(height: 8),
            Wrap(
              spacing: 6,
              runSpacing: 4,
              children: skillNames
                  .map(
                    (s) => Container(
                      padding: const EdgeInsets.symmetric(
                        horizontal: 8,
                        vertical: 3,
                      ),
                      decoration: BoxDecoration(
                        color: AppColors.primary.withValues(alpha: 0.08),
                        borderRadius: BorderRadius.circular(20),
                      ),
                      child: Text(
                        s,
                        style: const TextStyle(
                          fontSize: 11,
                          color: AppColors.primary,
                          fontWeight: FontWeight.w600,
                        ),
                      ),
                    ),
                  )
                  .toList(),
            ),
          ],
        ],
      ),
    );
  }

  Widget _meta(IconData icon, String text) {
    return Row(
      mainAxisSize: MainAxisSize.min,
      children: [
        Icon(icon, size: 14, color: AppColors.textMuted),
        const SizedBox(width: 4),
        Text(
          text,
          style: const TextStyle(fontSize: 12, color: AppColors.textSecondary),
        ),
      ],
    );
  }
}
