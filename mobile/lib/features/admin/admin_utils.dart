import 'package:flutter/material.dart';

import '../../core/network/api_client.dart';
import '../../core/theme/app_theme.dart';
import '../../core/widgets/app_widgets.dart';

/// Returns true when the failure is an HTTP 403 (admin-only endpoint).
bool isForbidden(Object error) =>
    error is ApiException && error.statusCode == 403;

/// Standard forbidden-access view shown instead of a raw error.
class AdminForbiddenView extends StatelessWidget {
  const AdminForbiddenView({super.key, this.onRetry});

  final VoidCallback? onRetry;

  @override
  Widget build(BuildContext context) {
    return EmptyState(
      icon: Icons.lock_outline_rounded,
      title: 'Admin access required',
      message:
          'Your account does not have permission to use the admin area. '
          'Please sign in with an administrator account.',
      actionLabel: onRetry != null ? 'Retry' : null,
      onAction: onRetry,
    );
  }
}

/// Simple yes/no confirmation dialog for destructive/moderation actions.
/// Returns true when confirmed.
Future<bool> confirmAdminAction(
  BuildContext context, {
  required String title,
  required String message,
  String confirmLabel = 'Confirm',
  bool danger = false,
}) async {
  final result = await showDialog<bool>(
    context: context,
    builder: (ctx) => AlertDialog(
      title: Text(title),
      content: Text(message),
      actions: [
        TextButton(
          onPressed: () => Navigator.pop(ctx, false),
          child: const Text('Cancel'),
        ),
        FilledButton(
          style: danger
              ? FilledButton.styleFrom(backgroundColor: AppColors.danger)
              : null,
          onPressed: () => Navigator.pop(ctx, true),
          child: Text(confirmLabel),
        ),
      ],
    ),
  );
  return result == true;
}

/// Dialog that collects a required reason (reject / suspend / block flows).
/// Returns the trimmed reason, or null when cancelled.
Future<String?> promptAdminReason(
  BuildContext context, {
  required String title,
  String label = 'Reason',
  String hint = 'Explain why…',
}) async {
  final controller = TextEditingController();
  final result = await showDialog<String>(
    context: context,
    builder: (ctx) => AlertDialog(
      title: Text(title),
      content: TextField(
        controller: controller,
        maxLines: 3,
        minLines: 1,
        textCapitalization: TextCapitalization.sentences,
        decoration: InputDecoration(labelText: label, hintText: hint),
      ),
      actions: [
        TextButton(
          onPressed: () => Navigator.pop(ctx),
          child: const Text('Cancel'),
        ),
        FilledButton(
          onPressed: () {
            final text = controller.text.trim();
            if (text.isEmpty) return;
            Navigator.pop(ctx, text);
          },
          child: const Text('Submit'),
        ),
      ],
    ),
  );
  controller.dispose();
  return result;
}

/// Previous/next pager for `{items, pagination}` list responses.
class AdminPager extends StatelessWidget {
  const AdminPager({super.key, required this.pagination, required this.onPage});

  final Map<String, dynamic> pagination;
  final ValueChanged<int> onPage;

  @override
  Widget build(BuildContext context) {
    final current = (pagination['current_page'] as num?)?.toInt() ?? 1;
    final last = (pagination['last_page'] as num?)?.toInt() ?? 1;
    if (last <= 1) return const SizedBox.shrink();

    return Padding(
      padding: const EdgeInsets.symmetric(vertical: 12),
      child: Row(
        mainAxisAlignment: MainAxisAlignment.center,
        children: [
          OutlinedButton.icon(
            onPressed: current > 1 ? () => onPage(current - 1) : null,
            icon: const Icon(Icons.chevron_left, size: 18),
            label: const Text('Prev'),
          ),
          const SizedBox(width: 16),
          Text(
            'Page $current of $last',
            style: const TextStyle(
              fontSize: 13,
              color: AppColors.textSecondary,
            ),
          ),
          const SizedBox(width: 16),
          OutlinedButton.icon(
            onPressed: current < last ? () => onPage(current + 1) : null,
            icon: const Icon(Icons.chevron_right, size: 18),
            label: const Text('Next'),
          ),
        ],
      ),
    );
  }
}

/// Extracts the `items` list + `pagination` map from a paginated response.
({List<Map<String, dynamic>> items, Map<String, dynamic> pagination})
splitPaginated(dynamic data) {
  if (data is Map) {
    final map = Map<String, dynamic>.from(data);
    final items = map['items'] is List
        ? (map['items'] as List)
              .whereType<Map>()
              .map((e) => Map<String, dynamic>.from(e))
              .toList()
        : const <Map<String, dynamic>>[];
    final pagination = map['pagination'] is Map
        ? Map<String, dynamic>.from(map['pagination'] as Map)
        : const <String, dynamic>{};
    return (items: items, pagination: pagination);
  }
  return (
    items: const <Map<String, dynamic>>[],
    pagination: <String, dynamic>{},
  );
}
