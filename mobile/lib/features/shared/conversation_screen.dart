import 'package:file_picker/file_picker.dart';
import 'package:flutter/material.dart';
import 'package:provider/provider.dart';

import '../../core/auth/auth_state.dart';
import '../../core/config/app_config.dart';
import '../../core/theme/app_theme.dart';
import '../../core/widgets/app_widgets.dart';
import '../candidate/candidate_widgets.dart';

/// Single conversation chat view.
/// `GET conversations/{id}/messages`, `POST conversations/{id}/messages`
/// (JSON body or multipart `attachment`), `POST conversations/{id}/read`,
/// `POST messages/{id}/report`, `GET/POST/DELETE users/{id}/block(-status)`.
class ConversationScreen extends StatefulWidget {
  const ConversationScreen({
    super.key,
    required this.conversationId,
    this.title,
    this.otherUserId,
    this.otherName,
  });

  final int conversationId;
  final String? title;

  /// Other participant's user id — enables block/report actions.
  final int? otherUserId;
  final String? otherName;

  @override
  State<ConversationScreen> createState() => _ConversationScreenState();
}

class _PendingAttachment {
  _PendingAttachment({required this.path, required this.name});

  final String path;
  final String name;
}

class _ConversationScreenState extends State<ConversationScreen> {
  final _inputController = TextEditingController();
  final _scrollController = ScrollController();

  List<dynamic> _items = [];
  Map<String, dynamic>? _pagination;
  bool _loading = true;
  bool _loadingMore = false;
  bool _sending = false;
  Object? _error;

  _PendingAttachment? _pendingAttachment;

  /// null = unknown, true/false once `users/{id}/block-status` resolves.
  bool? _blocked;
  bool _blockBusy = false;

  @override
  void initState() {
    super.initState();
    _load();
    _markRead();
    _loadBlockStatus();
  }

  @override
  void dispose() {
    _inputController.dispose();
    _scrollController.dispose();
    super.dispose();
  }

  int get _page => (_pagination?['current_page'] as num?)?.toInt() ?? 1;
  int get _lastPage => (_pagination?['last_page'] as num?)?.toInt() ?? 1;

  /// Messages arrive newest-first; reverse for chat display.
  List<Map<String, dynamic>> get _messages {
    final list = _items.map(asMap).toList().reversed.toList();
    return list;
  }

  Future<void> _load({int page = 1}) async {
    if (page == 1) {
      setState(() {
        _loading = true;
        _error = null;
      });
    } else {
      setState(() => _loadingMore = true);
    }
    try {
      final auth = context.read<AuthState>();
      final data = await auth.api.get(
        'conversations/${widget.conversationId}/messages',
        token: auth.token,
        query: {'page': page},
      );
      if (!mounted) return;
      final map = asMap(data);
      final items = map['items'] is List
          ? map['items'] as List
          : map['data'] is List
          ? map['data'] as List
          : data is List
          ? data
          : const [];
      setState(() {
        if (page == 1) {
          _items = items;
        } else {
          _items = [..._items, ...items];
        }
        _pagination = map['pagination'] is Map
            ? Map<String, dynamic>.from(map['pagination'] as Map)
            : map['current_page'] != null
            ? Map<String, dynamic>.from(map)
            : null;
        _loading = false;
        _loadingMore = false;
      });
      if (page == 1) _scrollToBottom();
    } catch (e) {
      if (!mounted) return;
      setState(() {
        _error = e;
        _loading = false;
        _loadingMore = false;
      });
    }
  }

  Future<void> _markRead() async {
    try {
      final auth = context.read<AuthState>();
      await auth.api.post(
        'conversations/${widget.conversationId}/read',
        {},
        token: auth.token,
      );
    } catch (_) {
      /* non-fatal */
    }
  }

  Future<void> _loadBlockStatus() async {
    final userId = widget.otherUserId;
    if (userId == null) return;
    try {
      final auth = context.read<AuthState>();
      final data = await auth.api.get(
        'users/$userId/block-status',
        token: auth.token,
      );
      if (!mounted) return;
      setState(() => _blocked = asMap(data)['blocked'] == true);
    } catch (_) {
      /* leave unknown */
    }
  }

  Future<void> _toggleBlock() async {
    final userId = widget.otherUserId;
    if (userId == null || _blockBusy) return;
    final currentlyBlocked = _blocked == true;
    final name = widget.otherName ?? 'this user';
    final confirmed = await showDialog<bool>(
      context: context,
      builder: (ctx) => AlertDialog(
        title: Text(currentlyBlocked ? 'Unblock user?' : 'Block user?'),
        content: Text(
          currentlyBlocked
              ? 'You will be able to message $name again.'
              : 'You will no longer be able to message $name, and they will not be able to message you.',
        ),
        actions: [
          TextButton(
            onPressed: () => Navigator.pop(ctx, false),
            child: const Text('Cancel'),
          ),
          FilledButton(
            style: currentlyBlocked
                ? null
                : FilledButton.styleFrom(backgroundColor: AppColors.danger),
            onPressed: () => Navigator.pop(ctx, true),
            child: Text(currentlyBlocked ? 'Unblock' : 'Block'),
          ),
        ],
      ),
    );
    if (confirmed != true || !mounted) return;

    setState(() => _blockBusy = true);
    try {
      final auth = context.read<AuthState>();
      if (currentlyBlocked) {
        await auth.api.delete('users/$userId/block', token: auth.token);
      } else {
        await auth.api.post('users/$userId/block', const {}, token: auth.token);
      }
      if (!mounted) return;
      setState(() => _blocked = !currentlyBlocked);
      showSuccess(
        context,
        currentlyBlocked ? 'User unblocked.' : 'User blocked.',
      );
    } catch (e) {
      if (mounted) showApiError(context, e);
    } finally {
      if (mounted) setState(() => _blockBusy = false);
    }
  }

  Future<void> _pickAttachment() async {
    try {
      final result = await FilePicker.platform.pickFiles(
        type: FileType.any,
        allowMultiple: false,
      );
      final path = result?.files.single.path;
      if (path == null || !mounted) return;
      setState(() {
        _pendingAttachment = _PendingAttachment(
          path: path,
          name: result!.files.single.name,
        );
      });
    } catch (e) {
      if (mounted) showApiError(context, e);
    }
  }

  Future<void> _send() async {
    final body = _inputController.text.trim();
    final attachment = _pendingAttachment;
    if ((body.isEmpty && attachment == null) || _sending) return;
    final auth = context.read<AuthState>();
    setState(() => _sending = true);
    try {
      if (attachment != null) {
        await auth.api.postFile(
          'conversations/${widget.conversationId}/messages',
          filePath: attachment.path,
          fileField: 'attachment',
          fields: {if (body.isNotEmpty) 'body': body},
          token: auth.token,
        );
      } else {
        await auth.api.post('conversations/${widget.conversationId}/messages', {
          'body': body,
        }, token: auth.token);
      }
      if (!mounted) return;
      _inputController.clear();
      setState(() => _pendingAttachment = null);
      // Refresh first page and scroll to bottom.
      await _load();
      _markRead();
    } catch (e) {
      if (!mounted) return;
      showApiError(context, e);
    } finally {
      if (mounted) setState(() => _sending = false);
    }
  }

  Future<void> _reportMessage(Map<String, dynamic> message) async {
    final id = message['id'] is int
        ? message['id'] as int
        : int.tryParse('${message['id']}');
    if (id == null) return;
    final reason = await showModalBottomSheet<String>(
      context: context,
      showDragHandle: true,
      builder: (_) => const _ReportReasonSheet(),
    );
    if (reason == null || !mounted) return;
    // Optional details follow-up.
    final detailsController = TextEditingController();
    final details = await showDialog<String>(
      context: context,
      builder: (ctx) => AlertDialog(
        title: const Text('Report message'),
        content: TextField(
          controller: detailsController,
          maxLines: 3,
          decoration: const InputDecoration(hintText: 'Add details (optional)'),
        ),
        actions: [
          TextButton(
            onPressed: () => Navigator.pop(ctx),
            child: const Text('Cancel'),
          ),
          FilledButton(
            onPressed: () => Navigator.pop(ctx, detailsController.text.trim()),
            child: const Text('Submit'),
          ),
        ],
      ),
    );
    detailsController.dispose();
    if (details == null || !mounted) return; // cancelled
    try {
      final auth = context.read<AuthState>();
      await auth.api.post('messages/$id/report', {
        'reason': reason,
        'details': details,
      }, token: auth.token);
      if (!mounted) return;
      showSuccess(context, 'Report submitted. Thank you.');
    } catch (e) {
      if (mounted) showApiError(context, e);
    }
  }

  void _scrollToBottom() {
    WidgetsBinding.instance.addPostFrameCallback((_) {
      if (_scrollController.hasClients) {
        _scrollController.jumpTo(_scrollController.position.maxScrollExtent);
      }
    });
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(
        title: Text(widget.title ?? 'Conversation'),
        actions: [
          if (widget.otherUserId != null)
            PopupMenuButton<String>(
              icon: _blockBusy
                  ? const SizedBox(
                      width: 18,
                      height: 18,
                      child: CircularProgressIndicator(strokeWidth: 2),
                    )
                  : const Icon(Icons.more_vert),
              onSelected: (v) {
                if (v == 'block') _toggleBlock();
              },
              itemBuilder: (context) => [
                PopupMenuItem(
                  value: 'block',
                  child: Row(
                    children: [
                      Icon(
                        _blocked == true
                            ? Icons.person_off_outlined
                            : Icons.block_outlined,
                        size: 18,
                        color: AppColors.danger,
                      ),
                      const SizedBox(width: 10),
                      Text(
                        _blocked == true
                            ? 'Unblock ${widget.otherName ?? 'user'}'
                            : 'Block ${widget.otherName ?? 'user'}',
                        style: const TextStyle(color: AppColors.danger),
                      ),
                    ],
                  ),
                ),
              ],
            ),
        ],
      ),
      body: Column(
        children: [
          if (_blocked == true)
            Container(
              width: double.infinity,
              color: AppColors.danger.withValues(alpha: 0.08),
              padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 8),
              child: Row(
                children: [
                  const Icon(Icons.block, size: 16, color: AppColors.danger),
                  const SizedBox(width: 8),
                  Expanded(
                    child: Text(
                      'You have blocked ${widget.otherName ?? 'this user'}.',
                      style: const TextStyle(
                        fontSize: 12,
                        color: AppColors.danger,
                      ),
                    ),
                  ),
                  TextButton(
                    onPressed: _toggleBlock,
                    child: const Text('Unblock'),
                  ),
                ],
              ),
            ),
          Expanded(child: _buildBody()),
          _buildInput(),
        ],
      ),
    );
  }

  Widget _buildBody() {
    if (_loading) return const LoadingView();
    if (_error != null) {
      return ErrorView(error: _error!, onRetry: _load);
    }
    if (_messages.isEmpty) {
      return const EmptyState(
        icon: Icons.chat_bubble_outline,
        title: 'No messages yet',
        message: 'Say hello to start the conversation.',
      );
    }
    return RefreshIndicator(
      onRefresh: _load,
      child: ListView.builder(
        controller: _scrollController,
        padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 12),
        itemCount: _messages.length + (_page < _lastPage ? 1 : 0),
        itemBuilder: (context, i) {
          if (i >= _messages.length) {
            return Center(
              child: _loadingMore
                  ? const Padding(
                      padding: EdgeInsets.all(12),
                      child: CircularProgressIndicator(strokeWidth: 2),
                    )
                  : TextButton(
                      onPressed: () => _load(page: _page + 1),
                      child: const Text('Load older'),
                    ),
            );
          }
          final message = _messages[i];
          return _MessageBubble(
            message: message,
            onLongPress: () => _reportMessage(message),
          );
        },
      ),
    );
  }

  Widget _buildInput() {
    return SafeArea(
      top: false,
      child: Container(
        padding: const EdgeInsets.fromLTRB(12, 8, 12, 8),
        decoration: const BoxDecoration(
          color: AppColors.surface,
          border: Border(top: BorderSide(color: AppColors.border)),
        ),
        child: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            if (_pendingAttachment != null)
              Align(
                alignment: Alignment.centerLeft,
                child: Padding(
                  padding: const EdgeInsets.only(bottom: 8),
                  child: InputChip(
                    avatar: const Icon(Icons.attach_file, size: 16),
                    label: Text(
                      _pendingAttachment!.name,
                      maxLines: 1,
                      overflow: TextOverflow.ellipsis,
                    ),
                    onDeleted: _sending
                        ? null
                        : () => setState(() => _pendingAttachment = null),
                  ),
                ),
              ),
            Row(
              children: [
                IconButton(
                  tooltip: 'Attach file',
                  onPressed: _sending ? null : _pickAttachment,
                  icon: const Icon(Icons.attach_file),
                ),
                Expanded(
                  child: TextField(
                    controller: _inputController,
                    minLines: 1,
                    maxLines: 4,
                    textInputAction: TextInputAction.send,
                    onSubmitted: (_) => _send(),
                    decoration: const InputDecoration(
                      hintText: 'Type a message…',
                      isDense: true,
                      contentPadding: EdgeInsets.symmetric(
                        horizontal: 14,
                        vertical: 10,
                      ),
                    ),
                  ),
                ),
                const SizedBox(width: 8),
                IconButton.filled(
                  onPressed: _sending ? null : _send,
                  icon: _sending
                      ? const SizedBox(
                          width: 18,
                          height: 18,
                          child: CircularProgressIndicator(
                            strokeWidth: 2,
                            color: Colors.white,
                          ),
                        )
                      : const Icon(Icons.send, size: 18),
                ),
              ],
            ),
          ],
        ),
      ),
    );
  }
}

class _ReportReasonSheet extends StatelessWidget {
  const _ReportReasonSheet();

  static const _reasons = [
    ('spam', 'Spam'),
    ('harassment', 'Harassment'),
    ('abuse', 'Abuse'),
    ('inappropriate', 'Inappropriate content'),
    ('other', 'Other'),
  ];

  @override
  Widget build(BuildContext context) {
    return SafeArea(
      child: Column(
        mainAxisSize: MainAxisSize.min,
        children: [
          const Padding(
            padding: EdgeInsets.fromLTRB(20, 0, 20, 8),
            child: Text(
              'Report message',
              style: TextStyle(fontSize: 17, fontWeight: FontWeight.w800),
            ),
          ),
          ..._reasons.map(
            (r) => ListTile(
              leading: const Icon(Icons.flag_outlined, size: 20),
              title: Text(r.$2),
              onTap: () => Navigator.of(context).pop(r.$1),
            ),
          ),
          const SizedBox(height: 8),
        ],
      ),
    );
  }
}

class _MessageBubble extends StatelessWidget {
  const _MessageBubble({required this.message, this.onLongPress});

  final Map<String, dynamic> message;
  final VoidCallback? onLongPress;

  /// Builds a loadable URL for an attachment. The API stores files on a
  /// private disk, so only absolute URLs or `storage/...` paths resolve.
  static String? _attachmentUrl(Map<String, dynamic> att) {
    final raw =
        (att['url'] ?? att['file_url'] ?? att['path'] ?? att['file_path'])
            ?.toString() ??
        '';
    if (raw.isEmpty) return null;
    if (raw.startsWith('http://') || raw.startsWith('https://')) return raw;
    final base = AppConfig.apiBaseUrl.replaceAll(RegExp(r'/api/v\d+$'), '');
    final clean = raw.startsWith('/') ? raw.substring(1) : raw;
    return '$base/storage/$clean';
  }

  static bool _isImage(Map<String, dynamic> att) {
    final mime = (att['mime_type'] ?? att['mime'] ?? '').toString();
    return mime.startsWith('image/');
  }

  /// Read state is only shown when the API actually provides it.
  static String? _readState(Map<String, dynamic> message, bool isMine) {
    if (!isMine) return null;
    if (message['is_read'] == true ||
        message['read'] == true ||
        message['read_at'] != null) {
      return 'Read';
    }
    if (message['delivered'] == true || message['is_delivered'] == true) {
      return 'Delivered';
    }
    return null;
  }

  @override
  Widget build(BuildContext context) {
    final isMine = message['is_mine'] == true;
    final body = message['body']?.toString() ?? '';
    final time = fmtDate(message['created_at'], withTime: true);
    final readState = _readState(message, isMine);
    final attachments = (message['attachments'] is List)
        ? (message['attachments'] as List)
              .whereType<Map>()
              .map((e) => Map<String, dynamic>.from(e))
              .toList()
        : const <Map<String, dynamic>>[];

    if (message['type']?.toString() == 'system') {
      return Padding(
        padding: const EdgeInsets.symmetric(vertical: 8),
        child: Center(
          child: Text(
            body.isEmpty ? 'System message' : body,
            textAlign: TextAlign.center,
            style: const TextStyle(
              fontSize: 12,
              color: AppColors.textMuted,
              fontStyle: FontStyle.italic,
            ),
          ),
        ),
      );
    }

    return GestureDetector(
      onLongPress: onLongPress,
      child: Align(
        alignment: isMine ? Alignment.centerRight : Alignment.centerLeft,
        child: Container(
          margin: const EdgeInsets.only(bottom: 8),
          padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 10),
          constraints: BoxConstraints(
            maxWidth: MediaQuery.of(context).size.width * 0.75,
          ),
          decoration: BoxDecoration(
            color: isMine ? AppColors.primary : AppColors.surface,
            borderRadius: BorderRadius.only(
              topLeft: const Radius.circular(14),
              topRight: const Radius.circular(14),
              bottomLeft: Radius.circular(isMine ? 14 : 4),
              bottomRight: Radius.circular(isMine ? 4 : 14),
            ),
            border: isMine ? null : Border.all(color: AppColors.border),
          ),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.end,
            children: [
              if (body.isNotEmpty)
                Text(
                  body,
                  style: TextStyle(
                    fontSize: 14,
                    height: 1.35,
                    color: isMine ? Colors.white : AppColors.textPrimary,
                  ),
                ),
              for (final att in attachments)
                Padding(
                  padding: EdgeInsets.only(top: body.isNotEmpty ? 6 : 0),
                  child: _attachmentTile(att, isMine),
                ),
              if (time.isNotEmpty || readState != null)
                Padding(
                  padding: const EdgeInsets.only(top: 3),
                  child: Row(
                    mainAxisSize: MainAxisSize.min,
                    children: [
                      if (time.isNotEmpty)
                        Text(
                          time,
                          style: TextStyle(
                            fontSize: 10,
                            color: isMine
                                ? Colors.white.withValues(alpha: 0.75)
                                : AppColors.textMuted,
                          ),
                        ),
                      if (readState != null) ...[
                        const SizedBox(width: 6),
                        Text(
                          readState,
                          style: TextStyle(
                            fontSize: 10,
                            fontWeight: FontWeight.w600,
                            color: isMine
                                ? Colors.white.withValues(alpha: 0.85)
                                : AppColors.textMuted,
                          ),
                        ),
                      ],
                    ],
                  ),
                ),
            ],
          ),
        ),
      ),
    );
  }

  Widget _attachmentTile(Map<String, dynamic> att, bool isMine) {
    final name = (att['file_name'] ?? att['name'] ?? 'Attachment').toString();
    final url = _attachmentUrl(att);
    final fg = isMine ? Colors.white : AppColors.textPrimary;

    if (_isImage(att) && url != null) {
      return ClipRRect(
        borderRadius: BorderRadius.circular(10),
        child: ConstrainedBox(
          constraints: const BoxConstraints(maxWidth: 220, maxHeight: 220),
          child: Image.network(
            url,
            fit: BoxFit.cover,
            loadingBuilder: (_, child, progress) => progress == null
                ? child
                : const SizedBox(
                    width: 120,
                    height: 120,
                    child: Center(child: CircularProgressIndicator()),
                  ),
            errorBuilder: (_, _, _) => _attachmentChip(name, fg),
          ),
        ),
      );
    }

    return _attachmentChip(name, fg);
  }

  Widget _attachmentChip(String name, Color fg) {
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 8),
      decoration: BoxDecoration(
        color: fg.withValues(alpha: 0.12),
        borderRadius: BorderRadius.circular(10),
      ),
      child: Row(
        mainAxisSize: MainAxisSize.min,
        children: [
          Icon(Icons.insert_drive_file_outlined, size: 16, color: fg),
          const SizedBox(width: 8),
          Flexible(
            child: Text(
              name,
              style: TextStyle(fontSize: 12, color: fg),
              maxLines: 1,
              overflow: TextOverflow.ellipsis,
            ),
          ),
        ],
      ),
    );
  }
}
