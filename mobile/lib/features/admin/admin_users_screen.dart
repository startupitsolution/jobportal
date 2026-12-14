import 'package:flutter/material.dart';
import 'package:provider/provider.dart';

import '../../core/auth/auth_state.dart';
import '../../core/theme/app_theme.dart';
import '../../core/widgets/app_widgets.dart';
import 'admin_utils.dart';

/// User management: list/filter users and change account status.
///
/// Endpoints:
/// - `GET admin/users?user_type&status&q&per_page&page`
/// - `POST admin/users/{id}/status` `{status}`
class AdminUsersScreen extends StatefulWidget {
  const AdminUsersScreen({super.key});

  @override
  State<AdminUsersScreen> createState() => _AdminUsersScreenState();
}

class _AdminUsersScreenState extends State<AdminUsersScreen> {
  static const _types = ['all', 'candidate', 'employer', 'admin'];
  static const _statuses = ['all', 'active', 'pending', 'suspended', 'blocked'];

  final _search = TextEditingController();
  List<Map<String, dynamic>> _items = const [];
  Map<String, dynamic> _pagination = const {};
  String _type = 'all';
  String _status = 'all';
  int _page = 1;
  bool _loading = true;
  Object? _error;
  final Set<int> _busy = {};

  @override
  void initState() {
    super.initState();
    _load();
  }

  @override
  void dispose() {
    _search.dispose();
    super.dispose();
  }

  Future<void> _load() async {
    setState(() {
      _loading = true;
      _error = null;
    });
    try {
      final auth = context.read<AuthState>();
      final data = await auth.api.get(
        'admin/users',
        query: {
          'per_page': 20,
          'page': _page,
          if (_type != 'all') 'user_type': _type,
          if (_status != 'all') 'status': _status,
          if (_search.text.trim().isNotEmpty) 'q': _search.text.trim(),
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

  void _reload() {
    setState(() => _page = 1);
    _load();
  }

  /// Available moderation actions for a given current status.
  List<({String label, String status, bool danger, String message})>
  _actionsFor(String current) {
    switch (current) {
      case 'active':
        return [
          (
            label: 'Suspend',
            status: 'suspended',
            danger: true,
            message: 'The user will be temporarily suspended.',
          ),
          (
            label: 'Block',
            status: 'blocked',
            danger: true,
            message: 'The user will be permanently blocked.',
          ),
        ];
      case 'pending':
        return [
          (
            label: 'Activate',
            status: 'active',
            danger: false,
            message: 'The user account will be activated.',
          ),
          (
            label: 'Block',
            status: 'blocked',
            danger: true,
            message: 'The user will be permanently blocked.',
          ),
        ];
      case 'suspended':
      case 'blocked':
        return [
          (
            label: 'Activate',
            status: 'active',
            danger: false,
            message: 'The user account will be reactivated.',
          ),
        ];
      default:
        return const [];
    }
  }

  Future<void> _changeStatus(
    Map<String, dynamic> user,
    ({String label, String status, bool danger, String message}) action,
  ) async {
    final id = (user['id'] as num?)?.toInt();
    if (id == null) return;
    final name = user['name']?.toString() ?? 'this user';
    final ok = await confirmAdminAction(
      context,
      title: '${action.label} $name?',
      message: action.message,
      confirmLabel: action.label,
      danger: action.danger,
    );
    if (!ok || !mounted) return;

    setState(() => _busy.add(id));
    try {
      final auth = context.read<AuthState>();
      await auth.api.post('admin/users/$id/status', {
        'status': action.status,
      }, token: auth.token);
      if (!mounted) return;
      showSuccess(context, 'User ${action.status}.');
      await _load();
    } catch (e) {
      if (mounted) showApiError(context, e);
    } finally {
      if (mounted) setState(() => _busy.remove(id));
    }
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      body: Column(
        children: [
          _toolbar(),
          Expanded(
            child: _loading
                ? const LoadingView(message: 'Loading users…')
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
                                icon: Icons.people_outline,
                                title: 'No users found',
                                message: 'Try a different filter or search.',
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
                              return _userCard(_items[i]);
                            },
                          ),
                  ),
          ),
        ],
      ),
    );
  }

  Widget _chipRow(
    List<String> options,
    String selected,
    void Function(String) onSelect,
  ) {
    return SizedBox(
      height: 36,
      child: ListView.separated(
        scrollDirection: Axis.horizontal,
        itemCount: options.length,
        separatorBuilder: (_, _) => const SizedBox(width: 8),
        itemBuilder: (context, i) {
          final s = options[i];
          return ChoiceChip(
            label: Text(s == 'all' ? 'All' : s),
            selected: s == selected,
            onSelected: (_) => onSelect(s),
          );
        },
      ),
    );
  }

  Widget _toolbar() {
    return Container(
      color: AppColors.surface,
      padding: const EdgeInsets.fromLTRB(16, 12, 16, 8),
      child: Column(
        children: [
          TextField(
            controller: _search,
            textInputAction: TextInputAction.search,
            onSubmitted: (_) => _reload(),
            decoration: InputDecoration(
              hintText: 'Search name, email or phone…',
              prefixIcon: const Icon(Icons.search, size: 20),
              suffixIcon: IconButton(
                icon: const Icon(Icons.tune, size: 20),
                onPressed: _reload,
              ),
              isDense: true,
            ),
          ),
          const SizedBox(height: 8),
          _chipRow(_types, _type, (v) {
            setState(() => _type = v);
            _reload();
          }),
          const SizedBox(height: 6),
          _chipRow(_statuses, _status, (v) {
            setState(() => _status = v);
            _reload();
          }),
        ],
      ),
    );
  }

  Widget _userCard(Map<String, dynamic> user) {
    final id = (user['id'] as num?)?.toInt();
    final name = user['name']?.toString() ?? 'Unknown user';
    final email = user['email']?.toString() ?? '';
    final type = user['user_type']?.toString() ?? '';
    final status = user['status']?.toString() ?? 'active';
    final busy = id != null && _busy.contains(id);
    final actions = _actionsFor(status);
    // Don't offer moderation actions on the signed-in admin's own account.
    final myId = context.read<AuthState>().user?['id'];
    final isSelf = myId != null && '$myId' == '${user['id']}';

    return AppCard(
      padding: const EdgeInsets.all(14),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          AppAvatar(
            name: name,
            imageUrl: user['avatar']?.toString(),
            radius: 22,
          ),
          const SizedBox(width: 12),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  name,
                  style: const TextStyle(
                    fontSize: 15,
                    fontWeight: FontWeight.w700,
                  ),
                  maxLines: 1,
                  overflow: TextOverflow.ellipsis,
                ),
                if (email.isNotEmpty)
                  Text(
                    email,
                    style: const TextStyle(
                      fontSize: 12,
                      color: AppColors.textSecondary,
                    ),
                    maxLines: 1,
                    overflow: TextOverflow.ellipsis,
                  ),
                const SizedBox(height: 6),
                Wrap(
                  spacing: 6,
                  runSpacing: 4,
                  crossAxisAlignment: WrapCrossAlignment.center,
                  children: [
                    if (type.isNotEmpty) StatusBadge(status: type),
                    StatusBadge(status: status),
                    if (user['phone'] != null &&
                        user['phone'].toString().isNotEmpty)
                      Text(
                        user['phone'].toString(),
                        style: const TextStyle(
                          fontSize: 11,
                          color: AppColors.textMuted,
                        ),
                      ),
                  ],
                ),
              ],
            ),
          ),
          if (busy)
            const Padding(
              padding: EdgeInsets.all(8),
              child: SizedBox(
                width: 20,
                height: 20,
                child: CircularProgressIndicator(strokeWidth: 2),
              ),
            )
          else if (actions.isNotEmpty && !isSelf)
            PopupMenuButton<int>(
              icon: const Icon(Icons.more_vert, color: AppColors.textSecondary),
              onSelected: (i) => _changeStatus(user, actions[i]),
              itemBuilder: (context) => [
                for (var i = 0; i < actions.length; i++)
                  PopupMenuItem(
                    value: i,
                    child: Text(
                      actions[i].label,
                      style: TextStyle(
                        color: actions[i].danger ? AppColors.danger : null,
                      ),
                    ),
                  ),
              ],
            ),
        ],
      ),
    );
  }
}
