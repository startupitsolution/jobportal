import 'package:flutter/material.dart';
import 'package:provider/provider.dart';

import '../../core/auth/auth_state.dart';
import '../../core/theme/app_theme.dart';
import '../../core/widgets/app_widgets.dart';
import '../candidate/candidate_widgets.dart';
import 'admin_ticket_detail.dart';
import 'admin_utils.dart';

/// Admin support inbox: all tickets with status filter + detail view.
///
/// Endpoints:
/// - `GET admin/support/tickets?status&per_page&page`
/// - `GET admin/support/tickets/{id}`
/// - `POST admin/support/tickets/{id}/messages` or `/reply` `{message}`
/// - `POST admin/support/tickets/{id}/close`
class AdminSupportScreen extends StatefulWidget {
  const AdminSupportScreen({super.key});

  @override
  State<AdminSupportScreen> createState() => _AdminSupportScreenState();
}

class _AdminSupportScreenState extends State<AdminSupportScreen> {
  static const _statuses = ['all', 'open', 'in_progress', 'pending', 'closed'];

  List<Map<String, dynamic>> _items = const [];
  Map<String, dynamic> _pagination = const {};
  String _status = 'all';
  int _page = 1;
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
      final data = await auth.api.get(
        'admin/support/tickets',
        query: {
          'per_page': 20,
          'page': _page,
          if (_status != 'all') 'status': _status,
        },
        token: auth.token,
      );
      if (!mounted) return;
      final split = splitPaginated(data);
      setState(() {
        _items = split.items;
        _pagination = split.pagination;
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

  void _applyFilter(String s) {
    if (s == _status) return;
    setState(() {
      _status = s;
      _page = 1;
    });
    _load();
  }

  Future<void> _openTicket(Map<String, dynamic> ticket) async {
    final id = ticket['id'];
    if (id == null) return;
    await Navigator.of(context).push(
      MaterialPageRoute(
        builder: (_) => AdminTicketDetailScreen(ticketId: id.toString()),
      ),
    );
    _load();
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      body: Column(
        children: [
          Container(
            color: AppColors.surface,
            padding: const EdgeInsets.fromLTRB(16, 12, 16, 8),
            child: SizedBox(
              height: 36,
              child: ListView.separated(
                scrollDirection: Axis.horizontal,
                itemCount: _statuses.length,
                separatorBuilder: (_, _) => const SizedBox(width: 8),
                itemBuilder: (context, i) {
                  final s = _statuses[i];
                  return ChoiceChip(
                    label: Text(s == 'all' ? 'All' : s.replaceAll('_', ' ')),
                    selected: s == _status,
                    onSelected: (_) => _applyFilter(s),
                  );
                },
              ),
            ),
          ),
          Expanded(
            child: _loading
                ? const LoadingView(message: 'Loading tickets…')
                : _error != null
                ? isForbidden(_error!)
                      ? AdminForbiddenView(onRetry: _load)
                      : ErrorView(error: _error!, onRetry: _load)
                : RefreshIndicator(
                    onRefresh: _load,
                    child: _items.isEmpty
                        ? ListView(
                            children: const [
                              SizedBox(height: 120),
                              EmptyState(
                                icon: Icons.support_agent_outlined,
                                title: 'No tickets found',
                                message: 'Try a different status filter.',
                              ),
                            ],
                          )
                        : ListView.separated(
                            padding: const EdgeInsets.fromLTRB(16, 4, 16, 16),
                            itemCount: _items.length + 1,
                            separatorBuilder: (_, _) =>
                                const SizedBox(height: 10),
                            itemBuilder: (context, i) {
                              if (i == _items.length) {
                                return AdminPager(
                                  pagination: _pagination,
                                  onPage: (p) {
                                    setState(() => _page = p);
                                    _load();
                                  },
                                );
                              }
                              return _ticketCard(_items[i]);
                            },
                          ),
                  ),
          ),
        ],
      ),
    );
  }

  Widget _ticketCard(Map<String, dynamic> ticket) {
    final user = asMap(ticket['user']);
    final requester =
        user['name']?.toString() ??
        ticket['user_name']?.toString() ??
        ticket['email']?.toString() ??
        '';
    final status = ticket['status']?.toString() ?? 'open';
    final priority = ticket['priority']?.toString() ?? '';

    return AppCard(
      padding: EdgeInsets.zero,
      onTap: () => _openTicket(ticket),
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
            if (requester.isNotEmpty) requester,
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
    );
  }
}
