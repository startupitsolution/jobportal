import 'package:flutter/material.dart';
import 'package:provider/provider.dart';

import '../../core/auth/auth_state.dart';
import '../../core/theme/app_theme.dart';
import '../../core/widgets/app_widgets.dart';
import '../candidate/candidate_widgets.dart';

/// Support ticket detail: message thread + reply + close.
///
/// Endpoints:
/// - `GET support/tickets/{id}` → `{ticket: {..., messages: [...]}}`
/// - `POST support/tickets/{id}/reply` `{message}`
/// - `POST support/tickets/{id}/close`
class TicketDetailScreen extends StatefulWidget {
  const TicketDetailScreen({super.key, required this.ticketId});

  final String ticketId;

  @override
  State<TicketDetailScreen> createState() => _TicketDetailScreenState();
}

class _TicketDetailScreenState extends State<TicketDetailScreen> {
  final _reply = TextEditingController();

  Map<String, dynamic>? _ticket;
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

  List<Map<String, dynamic>> get _messages => asMapList(_ticket?['messages']);

  bool get _isClosed => _ticket?['status']?.toString() == 'closed';

  Future<void> _load() async {
    setState(() {
      _loading = true;
      _error = null;
    });
    try {
      final auth = context.read<AuthState>();
      final data = await auth.api.get(
        'support/tickets/${widget.ticketId}',
        token: auth.token,
      );
      if (!mounted) return;
      setState(() {
        _ticket = asMap(asMap(data)['ticket']);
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
      await auth.api.post('support/tickets/${widget.ticketId}/reply', {
        'message': text,
      }, token: auth.token);
      _reply.clear();
      await _load();
    } catch (e) {
      if (mounted) showApiError(context, e);
    } finally {
      if (mounted) setState(() => _sending = false);
    }
  }

  Future<void> _closeTicket() async {
    final confirmed = await showDialog<bool>(
      context: context,
      builder: (ctx) => AlertDialog(
        title: const Text('Close ticket?'),
        content: const Text(
          'Closing marks this ticket as resolved. You can still view it later, '
          'and replying will reopen it.',
        ),
        actions: [
          TextButton(
            onPressed: () => Navigator.pop(ctx, false),
            child: const Text('Cancel'),
          ),
          FilledButton(
            style: FilledButton.styleFrom(backgroundColor: AppColors.danger),
            onPressed: () => Navigator.pop(ctx, true),
            child: const Text('Close ticket'),
          ),
        ],
      ),
    );
    if (confirmed != true || !mounted) return;

    setState(() => _closing = true);
    try {
      final auth = context.read<AuthState>();
      await auth.api.post(
        'support/tickets/${widget.ticketId}/close',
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
          ? ErrorView(error: _error!, onRetry: _load)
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
                        ..._messages.map(_messageBubble),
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
                          ),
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
    final category = asMap(ticket['category']);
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
              if (category['name'] != null)
                Text(
                  category['name'].toString(),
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
    final isStaff = message['is_staff'] == true;
    final user = asMap(message['user']);
    final author = isStaff
        ? 'Support team'
        : (user['name']?.toString() ?? 'You');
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
            Text(
              message['message']?.toString() ?? '',
              style: const TextStyle(fontSize: 14, height: 1.45),
            ),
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
                  hintText: 'Write a reply…',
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
