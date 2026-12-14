import 'package:flutter/material.dart';
import 'package:provider/provider.dart';

import '../../core/auth/auth_state.dart';
import '../../core/theme/app_theme.dart';
import '../../core/widgets/app_widgets.dart';
import '../candidate/candidate_widgets.dart';
import 'new_ticket_screen.dart';
import 'ticket_detail_screen.dart';

/// Support center: help categories + the user's support tickets.
///
/// Endpoints:
/// - `GET support/categories` → `[{id, name, slug}]`
/// - `GET support/tickets` → `{items: [...], pagination: {...}}`
class SupportCenterScreen extends StatefulWidget {
  const SupportCenterScreen({super.key});

  @override
  State<SupportCenterScreen> createState() => _SupportCenterScreenState();
}

class _SupportCenterScreenState extends State<SupportCenterScreen> {
  List<Map<String, dynamic>> _categories = [];
  List<Map<String, dynamic>> _tickets = [];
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
      final results = await Future.wait([
        auth.api.get('support/categories', token: auth.token),
        auth.api.get('support/tickets', token: auth.token),
      ]);
      if (!mounted) return;
      setState(() {
        _categories = asMapList(results[0]);
        final ticketsData = asMap(results[1]);
        _tickets = ticketsData.containsKey('items')
            ? asMapList(ticketsData['items'])
            : asMapList(results[1]);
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

  Future<void> _openNewTicket([int? categoryId]) async {
    final created = await Navigator.of(context).push<bool>(
      MaterialPageRoute(
        builder: (_) => NewTicketScreen(initialCategoryId: categoryId),
      ),
    );
    if (created == true) _load();
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(title: const Text('Support center')),
      floatingActionButton: FloatingActionButton.extended(
        onPressed: () => _openNewTicket(),
        icon: const Icon(Icons.add),
        label: const Text('New ticket'),
      ),
      body: _loading
          ? const LoadingView(message: 'Loading support…')
          : _error != null
          ? ErrorView(error: _error!, onRetry: _load)
          : RefreshIndicator(
              onRefresh: _load,
              child: ListView(
                padding: const EdgeInsets.all(16),
                children: [
                  const SectionHeader(title: 'How can we help?'),
                  if (_categories.isEmpty)
                    const AppCard(
                      child: Text(
                        'No categories available right now.',
                        style: TextStyle(color: AppColors.textSecondary),
                      ),
                    )
                  else
                    Wrap(
                      spacing: 8,
                      runSpacing: 8,
                      children: _categories.map((c) {
                        return ActionChip(
                          avatar: const Icon(
                            Icons.support_agent,
                            size: 16,
                            color: AppColors.primary,
                          ),
                          label: Text(c['name']?.toString() ?? 'Category'),
                          onPressed: () =>
                              _openNewTicket((c['id'] as num?)?.toInt()),
                        );
                      }).toList(),
                    ),
                  const SizedBox(height: 24),
                  SectionHeader(
                    title: 'My tickets',
                    action: 'New',
                    onAction: () => _openNewTicket(),
                  ),
                  if (_tickets.isEmpty)
                    const AppCard(
                      child: Text(
                        'You have not opened any support tickets yet.',
                        style: TextStyle(color: AppColors.textSecondary),
                      ),
                    )
                  else
                    ..._tickets.map(_ticketCard),
                  const SizedBox(height: 80),
                ],
              ),
            ),
    );
  }

  Widget _ticketCard(Map<String, dynamic> ticket) {
    final category = asMap(ticket['category']);
    final categoryName =
        category['name']?.toString() ??
        ticket['category_name']?.toString() ??
        '';
    final status = ticket['status']?.toString() ?? 'open';
    final priority = ticket['priority']?.toString() ?? '';

    return Padding(
      padding: const EdgeInsets.only(bottom: 10),
      child: AppCard(
        padding: EdgeInsets.zero,
        onTap: () async {
          await Navigator.of(context).push(
            MaterialPageRoute(
              builder: (_) =>
                  TicketDetailScreen(ticketId: ticket['id'].toString()),
            ),
          );
          _load();
        },
        child: ListTile(
          title: Text(
            ticket['subject']?.toString() ?? 'Ticket',
            style: const TextStyle(fontWeight: FontWeight.w600),
            maxLines: 1,
            overflow: TextOverflow.ellipsis,
          ),
          subtitle: Text(
            [
              if (ticket['ticket_number'] != null)
                ticket['ticket_number'].toString(),
              if (categoryName.isNotEmpty) categoryName,
              if (fmtDate(ticket['created_at']).isNotEmpty)
                fmtDate(ticket['created_at']),
            ].join('  ·  '),
            style: const TextStyle(fontSize: 12),
            maxLines: 1,
            overflow: TextOverflow.ellipsis,
          ),
          trailing: Column(
            mainAxisAlignment: MainAxisAlignment.center,
            crossAxisAlignment: CrossAxisAlignment.end,
            children: [
              StatusBadge(status: status),
              if (priority.isNotEmpty) ...[
                const SizedBox(height: 4),
                Text(
                  priority,
                  style: const TextStyle(
                    fontSize: 11,
                    color: AppColors.textMuted,
                  ),
                ),
              ],
            ],
          ),
        ),
      ),
    );
  }
}
