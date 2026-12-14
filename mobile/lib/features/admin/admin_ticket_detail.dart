import 'package:flutter/material.dart';
import 'package:provider/provider.dart';

import '../../core/auth/auth_state.dart';
import '../../core/theme/app_theme.dart';
import '../../core/widgets/app_widgets.dart';
import '../candidate/candidate_widgets.dart';
import 'admin_utils.dart';

/// Admin ticket detail: full thread, reply as staff, and close.
///
/// Endpoints:
/// - `GET admin/support/tickets/{id}`
/// - `POST admin/support/tickets/{id}/messages` `{message}` (fallback `/reply`)
/// - `POST admin/support/tickets/{id}/close`
class AdminTicketDetailScreen extends StatefulWidget {
  const AdminTicketDetailScreen({super.key, required this.ticketId});

  final String ticketId;

  @override
  State<AdminTicketDetailScreen> createState() =>
      _AdminTicketDetailScreenState();
}

class _AdminTicketDetailScreenState extends State<AdminTicketDetailScreen> {
  final _reply = TextEditingController();

  Map<String, dynamic>? _ticket;
  Map<String, dynamic> _raw = const {};
  bool _loading = true;
  bool _sending = false;
  bool _closing = false;
  Object? _error;

  @override
  void initState() {
    super.initState();
    _load();
  }

  @override
  void dispose() {
    _reply.dispose();
    super.dispose();
  }

  List<Map<String, dynamic>> get _messages {
    // Accept `ticket.messages`, a top-level `messages` list, or `data.messages`.
    final nested = asMapList(_ticket?['messages']);
    if (nested.isNotEmpty) return nested;
    final top = asMapList(_raw['messages']);
    if (top.isNotEmpty) return top;
    return asMapList(asMap(_raw['data'])['messages']);
  }

  bool get _isClosed => _ticket?['status']?.toString() == 'closed';

  Future<void> _load() async {
    setState(() {
      _loading = true;
      _error = null;
    });
    try {
      final auth = context.read<AuthState>();
      final data = asMap(
        await auth.api.get(
          'admin/support/tickets/${widget.ticketId}',
          token: auth.token,
        ),
      );
      if (!mounted) return;
      // Response may be `{ticket: {...}}` or the ticket map directly.
      final ticket = data['ticket'] is Map ? asMap(data['ticket']) : data;
      setState(() {
        _raw = data;
        _ticket = ticket;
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

  Future<void> _sendReply() async {
    final text = _reply.text.trim();
    if (text.isEmpty) return;
    setState(() => _sending = true);
    try {
      final auth = context.read<AuthState>();
      try {
        await auth.api.post(
          'admin/support/tickets/${widget.ticketId}/messages',
          {'message': text},
          token: auth.token,
        );
      } catch (_) {
        // Some backends expose the staff reply under `/reply` instead.
        await auth.api.post('admin/support/tickets/${widget.ticketId}/reply', {
          'message': text,
        }, token: auth.token);
      }
      _reply.clear();
      await _load();
    } catch (e) {
      if (mounted) showApiError(context, e);
    } finally {
      if (mounted) setState(() => _sending = false);
    }
  }

  Future<void> _closeTicket() async {
    final ok = await confirmAdminAction(
      context,
      title: 'Close ticket?',
      message: 'This ticket will be marked as closed.',
      confirmLabel: 'Close ticket',
      danger: true,
    );
    if (!ok || !mounted) return;

    setState(() => _closing = true);
    try {
      final auth = context.read<AuthState>();
      await auth.api.post(
        'admin/support/tickets/${widget.ticketId}/close',
        const {},
        token: auth.token,
      );
      await _load();
      if (mounted) showSuccess(context, 'Ticket closed.');
    } catch (e) {
      if (mounted) showApiError(context, e);
    } finally {
      if (mounted) setState(() => _closing = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final ticket = _ticket;
    return Scaffold(
      appBar: AppBar(
        title: Text(ticket?['ticket_number']?.toString() ?? 'Ticket'),
        actions: [
          if (ticket != null && !_isClosed)
            IconButton(
              tooltip: 'Close ticket',
              icon: _closing
                  ? const SizedBox(
                      width: 18,
                      height: 18,
                      child: CircularProgressIndicator(strokeWidth: 2),
                    )
                  : const Icon(Icons.lock_outline),
              onPressed: _closing ? null : _closeTicket,
            ),
        ],
      ),
      body: _loading && ticket == null
          ? const LoadingView(message: 'Loading ticket…')
          : _error != null && ticket == null
          ? isForbidden(_error!)
                ? AdminForbiddenView(onRetry: _load)
                : ErrorView(error: _error!, onRetry: _load)
          : ticket == null
          ? const EmptyState(
              icon: Icons.confirmation_number_outlined,
              title: 'Ticket not found',
            )
          : Column(
              children: [
                _header(ticket),
                const Divider(height: 1),
                Expanded(
                  child: RefreshIndicator(
                    onRefresh: _load,
                    child: ListView(
                      padding: const EdgeInsets.all(16),
                      children: [
                        if (_messages.isEmpty)
                          const Padding(
                            padding: EdgeInsets.all(24),
                            child: Center(
                              child: Text(
                                'No messages yet.',
                                style: TextStyle(
                                  color: AppColors.textSecondary,
                                ),
                              ),
                            ),
                          )
                        else
                          ..._messages.map(_messageBubble),
                        const SizedBox(height: 8),
                      ],
                    ),
                  ),
                ),
                if (!_isClosed) _replyBar(),
              ],
            ),
    );
  }

  Widget _header(Map<String, dynamic> ticket) {
    final user = asMap(ticket['user']);
    final requester =
        user['name']?.toString() ?? ticket['user_name']?.toString() ?? '';
    return Padding(
      padding: const EdgeInsets.fromLTRB(16, 14, 16, 12),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(
            ticket['subject']?.toString() ?? 'Ticket',
            style: const TextStyle(
              fontSize: 17,
              fontWeight: FontWeight.w800,
              height: 1.3,
            ),
          ),
          const SizedBox(height: 8),
          Wrap(
            spacing: 8,
            runSpacing: 6,
            crossAxisAlignment: WrapCrossAlignment.center,
            children: [
              StatusBadge(status: ticket['status']?.toString() ?? 'open'),
              if (ticket['priority'] != null)
                StatusBadge(status: ticket['priority'].toString()),
              if (requester.isNotEmpty)
                Text(
                  requester,
                  style: const TextStyle(
                    fontSize: 12,
                    color: AppColors.textSecondary,
                  ),
                ),
            ],
          ),
        ],
      ),
    );
  }

  Widget _messageBubble(Map<String, dynamic> message) {
    final isStaff =
        message['is_staff'] == true ||
        message['is_admin'] == true ||
        message['sender_type']?.toString() == 'admin';
    final user = asMap(message['user']);
    final author = isStaff
        ? 'Support team'
        : (user['name']?.toString() ??
              message['sender_name']?.toString() ??
              'User');
    final body =
        message['message']?.toString() ?? message['body']?.toString() ?? '';
    final when = fmtDate(message['created_at'], withTime: true);

    return Align(
      alignment: isStaff ? Alignment.centerLeft : Alignment.centerRight,
      child: Container(
        margin: const EdgeInsets.only(bottom: 10),
        padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 10),
        constraints: BoxConstraints(
          maxWidth: MediaQuery.of(context).size.width * 0.85,
        ),
        decoration: BoxDecoration(
          color: isStaff
              ? AppColors.primary.withValues(alpha: 0.08)
              : AppColors.primary.withValues(alpha: 0.12),
          borderRadius: BorderRadius.circular(14),
        ),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Text(
              author,
              style: TextStyle(
                fontSize: 11,
                fontWeight: FontWeight.w700,
                color: isStaff ? AppColors.primary : AppColors.textSecondary,
              ),
            ),
            const SizedBox(height: 4),
            Text(body, style: const TextStyle(fontSize: 14, height: 1.45)),
            if (when.isNotEmpty) ...[
              const SizedBox(height: 4),
              Text(
                when,
                style: const TextStyle(
                  fontSize: 10,
                  color: AppColors.textMuted,
                ),
              ),
            ],
          ],
        ),
      ),
    );
  }

  Widget _replyBar() {
    return SafeArea(
      top: false,
      child: Container(
        padding: const EdgeInsets.fromLTRB(12, 8, 12, 8),
        decoration: const BoxDecoration(
          color: AppColors.surface,
          border: Border(top: BorderSide(color: AppColors.border)),
        ),
        child: Row(
          crossAxisAlignment: CrossAxisAlignment.end,
          children: [
            Expanded(
              child: TextField(
                controller: _reply,
                minLines: 1,
                maxLines: 4,
                textCapitalization: TextCapitalization.sentences,
                decoration: const InputDecoration(
                  hintText: 'Reply as support…',
                  isDense: true,
                ),
              ),
            ),
            const SizedBox(width: 8),
            IconButton.filled(
              onPressed: _sending ? null : _sendReply,
              icon: _sending
                  ? const SizedBox(
                      width: 18,
                      height: 18,
                      child: CircularProgressIndicator(
                        strokeWidth: 2,
                        color: Colors.white,
                      ),
                    )
                  : const Icon(Icons.send),
            ),
          ],
        ),
      ),
    );
  }
}
