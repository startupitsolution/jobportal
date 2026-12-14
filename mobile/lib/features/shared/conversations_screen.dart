import 'dart:async';

import 'package:flutter/material.dart';
import 'package:provider/provider.dart';

import '../../core/auth/auth_state.dart';
import '../../core/network/api_client.dart';
import '../../core/theme/app_theme.dart';
import '../../core/widgets/app_widgets.dart';
import '../candidate/candidate_widgets.dart';
import 'conversation_screen.dart';

/// Starts (or reuses) a direct conversation with [userId] via
/// `POST conversations {user_id}` and pushes the chat screen.
/// Returns true when navigation happened.
Future<bool> startConversationWithUser(
  BuildContext context, {
  required int userId,
  String? title,
}) async {
  final auth = context.read<AuthState>();
  try {
    final data = await auth.api.post('conversations', {
      'user_id': userId,
    }, token: auth.token);
    final conv = asMap(asMap(data)['conversation']);
    final id = conv['id'] is int
        ? conv['id'] as int
        : int.tryParse('${conv['id']}');
    if (id == null) {
      throw ApiException('Could not start the conversation.');
    }
    if (!context.mounted) return false;
    await Navigator.of(context).push(
      MaterialPageRoute(
        builder: (_) => ConversationScreen(
          conversationId: id,
          title: title ?? 'Conversation',
        ),
      ),
    );
    return true;
  } catch (e) {
    if (context.mounted) showApiError(context, e);
    return false;
  }
}

/// Paginated conversation list: `GET conversations`.
class ConversationsScreen extends StatefulWidget {
  const ConversationsScreen({super.key});

  @override
  State<ConversationsScreen> createState() => _ConversationsScreenState();
}

class _ConversationsScreenState extends State<ConversationsScreen> {
  final _searchController = TextEditingController();
  Timer? _debounce;

  List<dynamic> _items = [];
  Map<String, dynamic>? _pagination;
  bool _loading = true;
  bool _loadingMore = false;
  Object? _error;
  String _query = '';

  @override
  void initState() {
    super.initState();
    _load();
  }

  @override
  void dispose() {
    _debounce?.cancel();
    _searchController.dispose();
    super.dispose();
  }

  int get _page => (_pagination?['current_page'] as num?)?.toInt() ?? 1;
  int get _lastPage => (_pagination?['last_page'] as num?)?.toInt() ?? 1;

  /// Client-side filter over name / last-message preview.
  bool _matches(Map<String, dynamic> c) {
    if (_query.isEmpty) return true;
    final q = _query.toLowerCase();
    final other = asMap(c['other']);
    final name =
        (other['name'] ?? asMap(c['participant'])['name'] ?? c['title'] ?? '')
            .toString()
            .toLowerCase();
    final preview =
        (asMap(c['last_message'])['body'] ?? c['last_message_preview'] ?? '')
            .toString()
            .toLowerCase();
    return name.contains(q) || preview.contains(q);
  }

  List<Map<String, dynamic>> get _visible =>
      _items.map(asMap).where(_matches).toList();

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
        'conversations',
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
    } catch (e) {
      if (!mounted) return;
      setState(() {
        _error = e;
        _loading = false;
        _loadingMore = false;
      });
    }
  }

  void _onSearchChanged(String value) {
    _debounce?.cancel();
    _debounce = Timer(const Duration(milliseconds: 250), () {
      if (mounted) setState(() => _query = value.trim());
    });
  }

  Future<void> _openNewConversation() async {
    await showModalBottomSheet<void>(
      context: context,
      isScrollControlled: true,
      showDragHandle: true,
      builder: (_) => const _NewConversationSheet(),
    );
    // Refresh unread badges / ordering after returning.
    if (mounted) _load();
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(title: const Text('Messages')),
      floatingActionButton: FloatingActionButton.extended(
        onPressed: _openNewConversation,
        icon: const Icon(Icons.edit_outlined),
        label: const Text('New conversation'),
      ),
      body: Column(
        children: [
          Padding(
            padding: const EdgeInsets.fromLTRB(16, 12, 16, 8),
            child: TextField(
              controller: _searchController,
              onChanged: _onSearchChanged,
              textInputAction: TextInputAction.search,
              decoration: InputDecoration(
                hintText: 'Search conversations…',
                prefixIcon: const Icon(Icons.search, size: 20),
                suffixIcon: _query.isEmpty && _searchController.text.isEmpty
                    ? null
                    : IconButton(
                        icon: const Icon(Icons.close, size: 18),
                        onPressed: () {
                          _searchController.clear();
                          _onSearchChanged('');
                        },
                      ),
                isDense: true,
              ),
            ),
          ),
          Expanded(child: _buildBody()),
        ],
      ),
    );
  }

  Widget _buildBody() {
    if (_loading) return const LoadingView();
    if (_error != null) return ErrorView(error: _error!, onRetry: _load);
    if (_items.isEmpty) {
      return EmptyState(
        icon: Icons.chat_bubble_outline,
        title: 'No conversations',
        message: _query.isNotEmpty
            ? 'No conversations match "$_query".'
            : 'Your chats will appear here.',
        actionLabel: _query.isEmpty ? 'New conversation' : null,
        onAction: _query.isEmpty ? _openNewConversation : null,
      );
    }
    final visible = _visible;
    if (visible.isEmpty) {
      return EmptyState(
        icon: Icons.search_off_outlined,
        title: 'No matches',
        message: 'No conversations match "$_query".',
      );
    }
    return RefreshIndicator(
      onRefresh: _load,
      child: ListView.separated(
        padding: const EdgeInsets.fromLTRB(16, 4, 16, 96),
        itemCount: visible.length + (_page < _lastPage ? 1 : 0),
        separatorBuilder: (_, _) => const SizedBox(height: 8),
        itemBuilder: (context, i) {
          if (i >= visible.length) {
            return Center(
              child: _loadingMore
                  ? const Padding(
                      padding: EdgeInsets.all(12),
                      child: CircularProgressIndicator(strokeWidth: 2),
                    )
                  : TextButton(
                      onPressed: () => _load(page: _page + 1),
                      child: const Text('Load more'),
                    ),
            );
          }
          return _ConversationTile(conversation: visible[i]);
        },
      ),
    );
  }
}

class _ConversationTile extends StatelessWidget {
  const _ConversationTile({required this.conversation});

  final Map<String, dynamic> conversation;

  int? get _id => conversation['id'] is int
      ? conversation['id'] as int
      : int.tryParse('${conversation['id']}');

  int? get _otherUserId {
    final other = asMap(conversation['other']);
    final v = other['id'] ?? asMap(conversation['participant'])['id'];
    return v is int ? v : int.tryParse('$v');
  }

  @override
  Widget build(BuildContext context) {
    final other = asMap(conversation['other']);
    final otherFallback = asMap(conversation['participant']);
    final name =
        (other['name'] ??
                otherFallback['name'] ??
                conversation['title'] ??
                'Conversation')
            .toString();
    final avatar = (other['avatar'] ?? otherFallback['avatar'])?.toString();
    final last = asMap(conversation['last_message']);
    final preview =
        last['body']?.toString() ??
        conversation['last_message_preview']?.toString() ??
        '';
    final time = fmtDate(
      last['created_at'] ?? conversation['updated_at'],
      withTime: true,
    );
    final unread =
        (conversation['unread'] as num?)?.toInt() ??
        (conversation['unread_count'] as num?)?.toInt() ??
        0;

    return AppCard(
      padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 12),
      onTap: () {
        final id = _id;
        if (id == null) return;
        Navigator.of(context).push(
          MaterialPageRoute(
            builder: (_) => ConversationScreen(
              conversationId: id,
              title: name,
              otherUserId: _otherUserId,
              otherName: name,
            ),
          ),
        );
      },
      child: Row(
        children: [
          AppAvatar(name: name, imageUrl: avatar, radius: 22),
          const SizedBox(width: 12),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Row(
                  children: [
                    Expanded(
                      child: Text(
                        name,
                        style: const TextStyle(
                          fontWeight: FontWeight.w600,
                          fontSize: 14,
                        ),
                        maxLines: 1,
                        overflow: TextOverflow.ellipsis,
                      ),
                    ),
                    if (time.isNotEmpty)
                      Text(
                        time,
                        style: const TextStyle(
                          fontSize: 11,
                          color: AppColors.textMuted,
                        ),
                      ),
                  ],
                ),
                const SizedBox(height: 2),
                Row(
                  children: [
                    Expanded(
                      child: Text(
                        preview.isEmpty ? 'No messages yet' : preview,
                        style: TextStyle(
                          fontSize: 13,
                          color: unread > 0
                              ? AppColors.textPrimary
                              : AppColors.textSecondary,
                          fontWeight: unread > 0
                              ? FontWeight.w600
                              : FontWeight.w400,
                        ),
                        maxLines: 1,
                        overflow: TextOverflow.ellipsis,
                      ),
                    ),
                    if (unread > 0) ...[
                      const SizedBox(width: 8),
                      Container(
                        padding: const EdgeInsets.symmetric(
                          horizontal: 7,
                          vertical: 2,
                        ),
                        decoration: BoxDecoration(
                          color: AppColors.primary,
                          borderRadius: BorderRadius.circular(12),
                        ),
                        child: Text(
                          unread > 99 ? '99+' : '$unread',
                          style: const TextStyle(
                            color: Colors.white,
                            fontSize: 11,
                            fontWeight: FontWeight.w700,
                          ),
                        ),
                      ),
                    ],
                  ],
                ),
              ],
            ),
          ),
        ],
      ),
    );
  }
}

/// "New conversation" sheet.
///
/// There is no public user-search endpoint, so targets are only offered
/// where a real user id exists:
///  - Employers: `GET employer/candidates?q=` candidate directory.
///  - Candidates: their applications — the application detail payload
///    exposes `job.posted_by` (the employer's user id).
class _NewConversationSheet extends StatefulWidget {
  const _NewConversationSheet();

  @override
  State<_NewConversationSheet> createState() => _NewConversationSheetState();
}

class _NewConversationSheetState extends State<_NewConversationSheet> {
  final _searchController = TextEditingController();
  Timer? _debounce;

  bool _loading = true;
  Object? _error;
  List<Map<String, dynamic>> _items = [];
  bool _starting = false;

  bool get _isEmployer => context.read<AuthState>().isEmployer;

  @override
  void initState() {
    super.initState();
    _load();
  }

  @override
  void dispose() {
    _debounce?.cancel();
    _searchController.dispose();
    super.dispose();
  }

  Future<void> _load() async {
    setState(() {
      _loading = true;
      _error = null;
    });
    try {
      final auth = context.read<AuthState>();
      final List<dynamic> raw;
      if (_isEmployer) {
        final q = _searchController.text.trim();
        final data = await auth.api.get(
          'employer/candidates',
          token: auth.token,
          query: {'per_page': 20, if (q.isNotEmpty) 'q': q},
        );
        raw = _extractItems(data);
      } else {
        final data = await auth.api.get(
          'candidate/applications',
          token: auth.token,
          query: {'page': 1, 'per_page': 20},
        );
        raw = _extractItems(data);
      }
      if (!mounted) return;
      setState(() {
        _items = raw.map(asMap).toList();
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

  List<dynamic> _extractItems(dynamic data) {
    if (data is List) return data;
    final map = asMap(data);
    for (final key in ['items', 'candidates', 'applications', 'data']) {
      final v = map[key];
      if (v is List) return v;
    }
    return const [];
  }

  void _onSearchChanged(String _) {
    _debounce?.cancel();
    _debounce = Timer(const Duration(milliseconds: 400), () {
      if (mounted) _load();
    });
  }

  int? _intOf(dynamic v) => v is int ? v : int.tryParse('$v');

  /// Employer path: candidate id is the user id directly.
  Future<void> _messageCandidate(Map<String, dynamic> c) async {
    final id = _intOf(c['id'] ?? c['user_id']);
    if (id == null) {
      showApiError(context, ApiException('This candidate cannot be messaged.'));
      return;
    }
    setState(() => _starting = true);
    final ok = await startConversationWithUser(
      context,
      userId: id,
      title: c['name']?.toString(),
    );
    if (mounted) {
      setState(() => _starting = false);
      if (ok) Navigator.of(context).pop();
    }
  }

  /// Candidate path: resolve the employer's user id from the application.
  Future<void> _messageEmployer(Map<String, dynamic> app) async {
    final appId = app['id'];
    if (appId == null) return;
    setState(() => _starting = true);
    try {
      final auth = context.read<AuthState>();
      final data = await auth.api.get(
        'candidate/applications/$appId',
        token: auth.token,
      );
      final application = asMap(asMap(data)['application']);
      final job = asMap(application['job']);
      final employerId =
          _intOf(job['posted_by']) ??
          _intOf(job['posted_by_id']) ??
          _intOf(job['employer_id']);
      if (employerId == null) {
        if (!mounted) return;
        showApiError(
          context,
          ApiException(
            'The employer contact is not available for this application yet.',
          ),
        );
        return;
      }
      // `company` may be a name string (list payload) or a map (detail).
      final companyRaw = job['company'];
      final companyName = companyRaw is Map
          ? asMap(companyRaw)['name']?.toString() ?? ''
          : companyRaw?.toString() ?? '';
      final title = companyName.isNotEmpty
          ? companyName
          : job['title']?.toString();
      if (!mounted) return;
      final ok = await startConversationWithUser(
        context,
        userId: employerId,
        title: title,
      );
      if (mounted) {
        setState(() => _starting = false);
        if (ok) Navigator.of(context).pop();
      }
    } catch (e) {
      if (!mounted) return;
      setState(() => _starting = false);
      showApiError(context, e);
    }
  }

  @override
  Widget build(BuildContext context) {
    final auth = context.watch<AuthState>();
    return Padding(
      padding: EdgeInsets.only(
        bottom: MediaQuery.of(context).viewInsets.bottom,
      ),
      child: SafeArea(
        child: SizedBox(
          height: MediaQuery.of(context).size.height * 0.75,
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Padding(
                padding: const EdgeInsets.fromLTRB(20, 0, 20, 8),
                child: Text(
                  _isEmployer ? 'Message a candidate' : 'Message an employer',
                  style: const TextStyle(
                    fontSize: 17,
                    fontWeight: FontWeight.w800,
                  ),
                ),
              ),
              Padding(
                padding: const EdgeInsets.symmetric(horizontal: 20),
                child: TextField(
                  controller: _searchController,
                  enabled: _isEmployer,
                  onChanged: _onSearchChanged,
                  decoration: InputDecoration(
                    hintText: _isEmployer
                        ? 'Search candidates…'
                        : 'Pick an application below',
                    prefixIcon: const Icon(Icons.search, size: 20),
                    isDense: true,
                  ),
                ),
              ),
              const SizedBox(height: 8),
              Expanded(child: _buildList(auth)),
              Padding(
                padding: const EdgeInsets.fromLTRB(20, 4, 20, 16),
                child: Text(
                  _isEmployer
                      ? 'You can only start chats with candidates who have a public profile.'
                      : 'You can message the employer of jobs you have applied to. Open an application to start a chat.',
                  style: const TextStyle(
                    fontSize: 12,
                    color: AppColors.textMuted,
                  ),
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }

  Widget _buildList(AuthState auth) {
    if (_loading) return const LoadingView();
    if (_error != null) return ErrorView(error: _error!, onRetry: _load);
    if (_items.isEmpty) {
      return EmptyState(
        icon: _isEmployer
            ? Icons.person_search_outlined
            : Icons.assignment_outlined,
        title: _isEmployer ? 'No candidates found' : 'No applications yet',
        message: _isEmployer
            ? 'Try a different search.'
            : 'Apply to a job first — you can message that employer from here.',
      );
    }
    return ListView.separated(
      padding: const EdgeInsets.symmetric(horizontal: 16),
      itemCount: _items.length,
      separatorBuilder: (_, _) => const SizedBox(height: 8),
      itemBuilder: (context, i) =>
          _isEmployer ? _candidateTile(_items[i]) : _applicationTile(_items[i]),
    );
  }

  Widget _candidateTile(Map<String, dynamic> c) {
    final name = c['name']?.toString() ?? 'Candidate';
    final subtitle = [
      c['headline']?.toString(),
      c['location']?.toString(),
    ].where((s) => s != null && s.isNotEmpty).join(' • ');
    return AppCard(
      padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 10),
      onTap: _starting ? null : () => _messageCandidate(c),
      child: Row(
        children: [
          AppAvatar(name: name, imageUrl: c['avatar']?.toString(), radius: 20),
          const SizedBox(width: 12),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  name,
                  style: const TextStyle(
                    fontWeight: FontWeight.w600,
                    fontSize: 14,
                  ),
                  maxLines: 1,
                  overflow: TextOverflow.ellipsis,
                ),
                if (subtitle.isNotEmpty)
                  Text(
                    subtitle,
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
          const Icon(Icons.chat_bubble_outline, color: AppColors.primary),
        ],
      ),
    );
  }

  Widget _applicationTile(Map<String, dynamic> app) {
    final job = asMap(app['job']);
    // `company` may be a name string (list payload) or a map (detail).
    final companyRaw = job['company'];
    final companyName = companyRaw is Map
        ? asMap(companyRaw)['name']?.toString() ?? ''
        : companyRaw?.toString() ?? '';
    final title = job['title']?.toString() ?? 'Application';
    final status = app['status']?.toString() ?? '';
    return AppCard(
      padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 10),
      onTap: _starting ? null : () => _messageEmployer(app),
      child: Row(
        children: [
          AppAvatar(
            name: companyName.isNotEmpty ? companyName : title,
            imageUrl: companyRaw is Map
                ? asMap(companyRaw)['logo']?.toString()
                : null,
            radius: 20,
          ),
          const SizedBox(width: 12),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  title,
                  style: const TextStyle(
                    fontWeight: FontWeight.w600,
                    fontSize: 14,
                  ),
                  maxLines: 1,
                  overflow: TextOverflow.ellipsis,
                ),
                Text(
                  [
                    if (companyName.isNotEmpty) companyName,
                    if (status.isNotEmpty) status.replaceAll('_', ' '),
                  ].join(' • '),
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
          const Icon(Icons.chat_bubble_outline, color: AppColors.primary),
        ],
      ),
    );
  }
}
