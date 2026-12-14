import 'dart:async';

import 'package:flutter/material.dart';
import 'package:provider/provider.dart';

import '../../core/auth/auth_state.dart';
import '../../core/theme/app_theme.dart';
import '../../core/widgets/app_widgets.dart';
import '../candidate/candidate_widgets.dart';
import '../shared/conversations_screen.dart';

/// Paginated candidate directory for employers:
/// `GET employer/candidates?q=&page=`.
class EmployerCandidatesScreen extends StatefulWidget {
  const EmployerCandidatesScreen({super.key});

  @override
  State<EmployerCandidatesScreen> createState() =>
      _EmployerCandidatesScreenState();
}

class _EmployerCandidatesScreenState extends State<EmployerCandidatesScreen> {
  final _searchController = TextEditingController();
  Timer? _debounce;

  List<dynamic> _items = [];
  Map<String, dynamic>? _pagination;
  bool _loading = true;
  bool _loadingMore = false;
  Object? _error;

  /// Local override of the saved flag per candidate id, since the list
  /// payload may or may not include `is_saved`.
  final Set<int> _savedIds = {};
  final Set<int> _unsavedIds = {};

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

  String get _query => _searchController.text.trim();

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
        'employer/candidates',
        token: auth.token,
        query: {'page': page, if (_query.isNotEmpty) 'q': _query},
      );
      if (!mounted) return;
      final items = _extractItems(data);
      setState(() {
        if (page == 1) {
          _items = items;
        } else {
          _items = [..._items, ...items];
        }
        _pagination = _extractPagination(data);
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

  /// The endpoint may return `{items, pagination}` or `{candidates, ...}`.
  List<dynamic> _extractItems(dynamic data) {
    if (data is List) return data;
    final map = asMap(data);
    for (final key in ['items', 'candidates', 'data']) {
      final v = map[key];
      if (v is List) return v;
    }
    // Laravel paginator shape: {data: [...], current_page, last_page}
    return const [];
  }

  Map<String, dynamic>? _extractPagination(dynamic data) {
    if (data is Map) {
      final map = Map<String, dynamic>.from(data);
      if (map['pagination'] is Map) {
        return Map<String, dynamic>.from(map['pagination'] as Map);
      }
      // Flat paginator fallback.
      if (map['current_page'] != null || map['last_page'] != null) {
        return {
          'current_page': map['current_page'],
          'last_page': map['last_page'] ?? 1,
        };
      }
    }
    return null;
  }

  void _onSearchChanged(String _) {
    _debounce?.cancel();
    _debounce = Timer(const Duration(milliseconds: 400), () {
      if (mounted) _load();
    });
  }

  bool _isSaved(Map<String, dynamic> c) {
    final id = _idOf(c);
    if (id != null && _savedIds.contains(id)) return true;
    if (id != null && _unsavedIds.contains(id)) return false;
    return c['is_saved'] == true || c['saved'] == true || c['isSaved'] == true;
  }

  Future<void> _toggleSave(Map<String, dynamic> candidate) async {
    final auth = context.read<AuthState>();
    final id = _idOf(candidate);
    if (id == null) return;
    final wasSaved = _isSaved(candidate);
    // Optimistic update.
    setState(() {
      if (wasSaved) {
        _savedIds.remove(id);
        _unsavedIds.add(id);
      } else {
        _savedIds.add(id);
        _unsavedIds.remove(id);
      }
    });
    try {
      if (wasSaved) {
        await auth.api.delete(
          'employer/candidates/$id/save',
          token: auth.token,
        );
      } else {
        await auth.api.post(
          'employer/candidates/$id/save',
          {},
          token: auth.token,
        );
      }
    } catch (e) {
      if (!mounted) return;
      setState(() {
        if (wasSaved) {
          _savedIds.add(id);
          _unsavedIds.remove(id);
        } else {
          _savedIds.remove(id);
          _unsavedIds.add(id);
        }
      });
      showApiError(context, e);
    }
  }

  int? _idOf(Map<String, dynamic> c) =>
      c['id'] is int ? c['id'] as int : int.tryParse('${c['id']}');

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(
        title: const Text('Find candidates'),
        actions: [
          IconButton(
            tooltip: 'Talent pools',
            icon: const Icon(Icons.groups_outlined),
            onPressed: () => Navigator.of(context).push(
              MaterialPageRoute(builder: (_) => const TalentPoolsScreen()),
            ),
          ),
        ],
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
                hintText: 'Search by name, email or skills…',
                prefixIcon: const Icon(Icons.search, size: 20),
                suffixIcon: _query.isEmpty
                    ? null
                    : IconButton(
                        icon: const Icon(Icons.close, size: 18),
                        onPressed: () {
                          _searchController.clear();
                          _load();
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
        icon: Icons.person_search_outlined,
        title: _query.isEmpty
            ? 'No candidates found'
            : 'No candidates match "$_query"',
        message: _query.isEmpty
            ? 'Try a different search or check back later.'
            : 'Try a different name, email or skill.',
      );
    }
    return RefreshIndicator(
      onRefresh: _load,
      child: ListView.separated(
        padding: const EdgeInsets.fromLTRB(16, 4, 16, 24),
        itemCount: _items.length + (_page < _lastPage ? 1 : 0),
        separatorBuilder: (_, _) => const SizedBox(height: 10),
        itemBuilder: (context, i) {
          if (i >= _items.length) {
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
          final c = asMap(_items[i]);
          return _CandidateCard(
            candidate: c,
            saved: _isSaved(c),
            onToggleSave: () => _toggleSave(c),
          );
        },
      ),
    );
  }
}

class _CandidateCard extends StatelessWidget {
  const _CandidateCard({
    required this.candidate,
    required this.saved,
    required this.onToggleSave,
  });

  final Map<String, dynamic> candidate;
  final bool saved;
  final VoidCallback onToggleSave;

  @override
  Widget build(BuildContext context) {
    final name = candidate['name']?.toString() ?? 'Candidate';
    final email = candidate['email']?.toString() ?? '';
    final avatar = candidate['avatar']?.toString();
    final headline = candidate['headline']?.toString();

    return AppCard(
      padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 12),
      onTap: () {
        final id = candidate['id'];
        Navigator.of(context).push(
          MaterialPageRoute(
            builder: (_) => CandidateDetailScreen(candidateId: id),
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
                Text(
                  name,
                  style: const TextStyle(fontWeight: FontWeight.w600),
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
                if (headline != null && headline.isNotEmpty)
                  Text(
                    headline,
                    style: const TextStyle(
                      fontSize: 12,
                      color: AppColors.primary,
                    ),
                    maxLines: 1,
                    overflow: TextOverflow.ellipsis,
                  ),
              ],
            ),
          ),
          IconButton(
            tooltip: saved ? 'Remove from saved' : 'Save candidate',
            icon: Icon(
              saved ? Icons.bookmark : Icons.bookmark_border,
              color: saved ? AppColors.primary : AppColors.textMuted,
            ),
            onPressed: onToggleSave,
          ),
          const Icon(Icons.chevron_right, color: AppColors.textMuted),
        ],
      ),
    );
  }
}

/// Candidate detail: `GET employer/candidates/{id}` →
/// profile, experience, education, skills (parsed defensively).
class CandidateDetailScreen extends StatefulWidget {
  const CandidateDetailScreen({super.key, required this.candidateId});

  final dynamic candidateId;

  @override
  State<CandidateDetailScreen> createState() => _CandidateDetailScreenState();
}

class _CandidateDetailScreenState extends State<CandidateDetailScreen> {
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
      final data = await auth.api.get(
        'employer/candidates/${widget.candidateId}',
        token: auth.token,
      );
      if (!mounted) return;
      setState(() {
        _data = asMap(data);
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
      appBar: AppBar(title: const Text('Candidate')),
      body: _loading
          ? const LoadingView()
          : _error != null
          ? ErrorView(error: _error!, onRetry: _load)
          : RefreshIndicator(
              onRefresh: _load,
              child: ListView(
                padding: const EdgeInsets.all(16),
                children: [
                  _header(),
                  const SizedBox(height: 12),
                  _messageButton(),
                  const SizedBox(height: 12),
                  _aboutCard(),
                  _skillsCard(),
                  _experienceCard(),
                  _educationCard(),
                  const SizedBox(height: 24),
                ],
              ),
            ),
    );
  }

  Map<String, dynamic> get _d => _data ?? const {};

  /// The payload may nest user fields under `user`, `profile`, or at root.
  Map<String, dynamic> get _user =>
      asMap(_d['user']).isNotEmpty ? asMap(_d['user']) : _d;

  Widget _header() {
    final name = _user['name']?.toString() ?? 'Candidate';
    final email = _user['email']?.toString() ?? '';
    final avatar = _user['avatar']?.toString();
    final headline = (_user['headline'] ?? _user['title'])?.toString();
    final location = (_user['location'] ?? _user['city'])?.toString();
    final status = (_user['status'] ?? _user['availability'])?.toString();

    return AppCard(
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          AppAvatar(name: name, imageUrl: avatar, radius: 28),
          const SizedBox(width: 14),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  name,
                  style: const TextStyle(
                    fontSize: 17,
                    fontWeight: FontWeight.w800,
                  ),
                ),
                if (headline != null && headline.isNotEmpty)
                  Text(
                    headline,
                    style: const TextStyle(
                      fontSize: 13,
                      color: AppColors.textSecondary,
                    ),
                  ),
                if (email.isNotEmpty)
                  Text(
                    email,
                    style: const TextStyle(
                      fontSize: 12,
                      color: AppColors.textSecondary,
                    ),
                  ),
                const SizedBox(height: 6),
                Wrap(
                  spacing: 8,
                  runSpacing: 4,
                  children: [
                    if (location != null && location.isNotEmpty)
                      _chip(Icons.place_outlined, location),
                    if (status != null && status.isNotEmpty)
                      StatusBadge(status: status),
                  ],
                ),
              ],
            ),
          ),
        ],
      ),
    );
  }

  /// "Message" — `candidateId` is the candidate's user id
  /// (`employer/candidates/{user}` route binding), usable with
  /// `POST conversations {user_id}`.
  Widget _messageButton() {
    final raw = widget.candidateId;
    final userId = raw is int ? raw : int.tryParse('$raw');
    final name = _user['name']?.toString();
    if (userId == null) return const SizedBox.shrink();
    return AppButton(
      label: 'Message candidate',
      icon: Icons.chat_bubble_outline,
      outline: true,
      onPressed: () =>
          startConversationWithUser(context, userId: userId, title: name),
    );
  }

  Widget _chip(IconData icon, String text) {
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

  Widget _aboutCard() {
    final about =
        (_user['about'] ??
                _user['bio'] ??
                _user['summary'] ??
                _d['about'] ??
                _d['bio'] ??
                _d['summary'])
            ?.toString() ??
        '';
    if (about.isEmpty) return const SizedBox.shrink();
    return Padding(
      padding: const EdgeInsets.only(bottom: 12),
      child: AppCard(
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            const SectionHeader(title: 'About'),
            Text(
              about,
              style: const TextStyle(
                fontSize: 13,
                color: AppColors.textSecondary,
                height: 1.5,
              ),
            ),
          ],
        ),
      ),
    );
  }

  Widget _skillsCard() {
    final raw = _user['skills'] ?? _d['skills'] ?? const [];
    final names = raw is List
        ? raw
              .map(
                (e) => e is Map
                    ? (e['name'] ?? e['skill'] ?? '').toString()
                    : e.toString(),
              )
              .where((e) => e.isNotEmpty)
              .toList()
        : <String>[];
    if (names.isEmpty) return const SizedBox.shrink();
    return Padding(
      padding: const EdgeInsets.only(bottom: 12),
      child: AppCard(
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            const SectionHeader(title: 'Skills'),
            Wrap(
              spacing: 8,
              runSpacing: 6,
              children: names
                  .map(
                    (s) => Container(
                      padding: const EdgeInsets.symmetric(
                        horizontal: 10,
                        vertical: 4,
                      ),
                      decoration: BoxDecoration(
                        color: AppColors.primary.withValues(alpha: 0.08),
                        borderRadius: BorderRadius.circular(20),
                      ),
                      child: Text(
                        s,
                        style: const TextStyle(
                          fontSize: 12,
                          color: AppColors.primary,
                          fontWeight: FontWeight.w600,
                        ),
                      ),
                    ),
                  )
                  .toList(),
            ),
          ],
        ),
      ),
    );
  }

  List<Map<String, dynamic>> _listOf(List<String> keys) {
    for (final key in keys) {
      final v = _d[key] ?? _user[key];
      if (v is List && v.isNotEmpty) return asMapList(v);
    }
    return const [];
  }

  Widget _experienceCard() {
    final exp = _listOf(['experience', 'experiences', 'work_experience']);
    if (exp.isEmpty) return const SizedBox.shrink();
    return Padding(
      padding: const EdgeInsets.only(bottom: 12),
      child: AppCard(
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            const SectionHeader(title: 'Experience'),
            ...exp.map((e) {
              final title =
                  e['title']?.toString() ?? e['position']?.toString() ?? 'Role';
              final company = e['company'] is Map
                  ? asMap(e['company'])['name']?.toString()
                  : e['company']?.toString();
              final period = [
                if ((e['start_date'] ?? e['from']) != null)
                  fmtDate(e['start_date'] ?? e['from']),
                if ((e['end_date'] ?? e['to']) != null)
                  fmtDate(e['end_date'] ?? e['to'])
                else if (e['current'] == true)
                  'Present',
              ].where((s) => s.isNotEmpty).join(' – ');
              return Padding(
                padding: const EdgeInsets.only(bottom: 10),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      title,
                      style: const TextStyle(
                        fontWeight: FontWeight.w600,
                        fontSize: 14,
                      ),
                    ),
                    if (company != null && company.isNotEmpty)
                      Text(
                        company,
                        style: const TextStyle(
                          fontSize: 12,
                          color: AppColors.textSecondary,
                        ),
                      ),
                    if (period.isNotEmpty)
                      Text(
                        period,
                        style: const TextStyle(
                          fontSize: 11,
                          color: AppColors.textMuted,
                        ),
                      ),
                    if ((e['description'] ?? e['summary'])
                            ?.toString()
                            .isNotEmpty ==
                        true)
                      Padding(
                        padding: const EdgeInsets.only(top: 4),
                        child: Text(
                          (e['description'] ?? e['summary']).toString(),
                          style: const TextStyle(
                            fontSize: 12,
                            color: AppColors.textSecondary,
                            height: 1.4,
                          ),
                        ),
                      ),
                  ],
                ),
              );
            }),
          ],
        ),
      ),
    );
  }

  Widget _educationCard() {
    final edu = _listOf(['education', 'educations']);
    if (edu.isEmpty) return const SizedBox.shrink();
    return Padding(
      padding: const EdgeInsets.only(bottom: 12),
      child: AppCard(
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            const SectionHeader(title: 'Education'),
            ...edu.map((e) {
              final degree =
                  e['degree']?.toString() ??
                  e['qualification']?.toString() ??
                  '';
              final school =
                  (e['school'] is Map
                      ? asMap(e['school'])['name']?.toString()
                      : e['school']?.toString() ??
                            e['institution']?.toString()) ??
                  '';
              final year = (e['year'] ?? e['end_year'])?.toString() ?? '';
              return Padding(
                padding: const EdgeInsets.only(bottom: 10),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    if (degree.isNotEmpty)
                      Text(
                        degree,
                        style: const TextStyle(
                          fontWeight: FontWeight.w600,
                          fontSize: 14,
                        ),
                      ),
                    if (school.isNotEmpty)
                      Text(
                        school,
                        style: const TextStyle(
                          fontSize: 12,
                          color: AppColors.textSecondary,
                        ),
                      ),
                    if (year.isNotEmpty)
                      Text(
                        year,
                        style: const TextStyle(
                          fontSize: 11,
                          color: AppColors.textMuted,
                        ),
                      ),
                  ],
                ),
              );
            }),
          ],
        ),
      ),
    );
  }
}

// ─────────────────────────────────────────────────────────────────────
// Talent pools
//
// `GET/POST employer/talent-pools`,
// `POST/DELETE employer/talent-pools/{pool}/candidates/{user}`.
// ─────────────────────────────────────────────────────────────────────

/// Lists the employer's talent pools with member counts, supports
/// creating pools and adding/removing candidates.
class TalentPoolsScreen extends StatefulWidget {
  const TalentPoolsScreen({super.key});

  @override
  State<TalentPoolsScreen> createState() => _TalentPoolsScreenState();
}

class _TalentPoolsScreenState extends State<TalentPoolsScreen> {
  List<dynamic> _pools = [];
  bool _loading = true;
  bool _creating = false;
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
        'employer/talent-pools',
        token: auth.token,
      );
      if (!mounted) return;
      final map = asMap(data);
      setState(() {
        _pools = map['pools'] is List ? map['pools'] as List : const [];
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

  Future<void> _createPool() async {
    final nameController = TextEditingController();
    final descController = TextEditingController();
    final created = await showDialog<bool>(
      context: context,
      builder: (ctx) => AlertDialog(
        title: const Text('New talent pool'),
        content: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            TextField(
              controller: nameController,
              autofocus: true,
              decoration: const InputDecoration(
                labelText: 'Pool name *',
                hintText: 'e.g. Senior Flutter developers',
              ),
            ),
            const SizedBox(height: 12),
            TextField(
              controller: descController,
              maxLines: 2,
              decoration: const InputDecoration(
                labelText: 'Description',
                hintText: 'Optional notes about this pool',
              ),
            ),
          ],
        ),
        actions: [
          TextButton(
            onPressed: () => Navigator.pop(ctx, false),
            child: const Text('Cancel'),
          ),
          FilledButton(
            onPressed: () {
              if (nameController.text.trim().isEmpty) return;
              Navigator.pop(ctx, true);
            },
            child: const Text('Create'),
          ),
        ],
      ),
    );
    if (created != true || !mounted) return;
    setState(() => _creating = true);
    try {
      final auth = context.read<AuthState>();
      await auth.api.post('employer/talent-pools', {
        'name': nameController.text.trim(),
        'description': descController.text.trim(),
      }, token: auth.token);
      if (!mounted) return;
      nameController.dispose();
      descController.dispose();
      showSuccess(context, 'Talent pool created.');
      _load();
    } catch (e) {
      if (mounted) showApiError(context, e);
    } finally {
      if (mounted) setState(() => _creating = false);
    }
  }

  Future<void> _openPool(Map<String, dynamic> pool) async {
    final changed = await showModalBottomSheet<bool>(
      context: context,
      isScrollControlled: true,
      builder: (_) => _PoolMembersSheet(pool: pool),
    );
    if (changed == true) _load();
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(title: const Text('Talent pools')),
      floatingActionButton: FloatingActionButton.extended(
        onPressed: _creating ? null : _createPool,
        icon: const Icon(Icons.add),
        label: const Text('New pool'),
      ),
      body: _loading
          ? const LoadingView()
          : _error != null
          ? ErrorView(error: _error!, onRetry: _load)
          : RefreshIndicator(
              onRefresh: _load,
              child: _pools.isEmpty
                  ? ListView(
                      children: const [
                        SizedBox(height: 120),
                        EmptyState(
                          icon: Icons.groups_outlined,
                          title: 'No talent pools yet',
                          message:
                              'Create a pool to shortlist and organise '
                              'candidates for future roles.',
                        ),
                      ],
                    )
                  : ListView.separated(
                      padding: const EdgeInsets.fromLTRB(16, 12, 16, 90),
                      itemCount: _pools.length,
                      separatorBuilder: (_, _) => const SizedBox(height: 10),
                      itemBuilder: (context, i) {
                        final pool = asMap(_pools[i]);
                        final count =
                            (pool['members_count'] as num?)?.toInt() ??
                            (pool['candidates'] is List
                                ? (pool['candidates'] as List).length
                                : 0);
                        return AppCard(
                          onTap: () => _openPool(pool),
                          child: Row(
                            children: [
                              const CircleAvatar(
                                backgroundColor: Color(0x1A7138E8),
                                child: Icon(
                                  Icons.groups_outlined,
                                  color: AppColors.primary,
                                ),
                              ),
                              const SizedBox(width: 12),
                              Expanded(
                                child: Column(
                                  crossAxisAlignment: CrossAxisAlignment.start,
                                  children: [
                                    Text(
                                      pool['name']?.toString() ?? 'Pool',
                                      style: const TextStyle(
                                        fontWeight: FontWeight.w700,
                                      ),
                                      maxLines: 1,
                                      overflow: TextOverflow.ellipsis,
                                    ),
                                    if ((pool['description']?.toString() ?? '')
                                        .isNotEmpty)
                                      Text(
                                        pool['description'].toString(),
                                        style: const TextStyle(
                                          fontSize: 12,
                                          color: AppColors.textSecondary,
                                        ),
                                        maxLines: 2,
                                        overflow: TextOverflow.ellipsis,
                                      ),
                                    const SizedBox(height: 4),
                                    Text(
                                      '$count candidate${count == 1 ? '' : 's'}',
                                      style: const TextStyle(
                                        fontSize: 12,
                                        color: AppColors.textMuted,
                                      ),
                                    ),
                                  ],
                                ),
                              ),
                              const Icon(
                                Icons.chevron_right,
                                color: AppColors.textMuted,
                              ),
                            ],
                          ),
                        );
                      },
                    ),
            ),
    );
  }
}

/// Bottom sheet listing a pool's members with remove + add actions.
class _PoolMembersSheet extends StatefulWidget {
  const _PoolMembersSheet({required this.pool});

  final Map<String, dynamic> pool;

  @override
  State<_PoolMembersSheet> createState() => _PoolMembersSheetState();
}

class _PoolMembersSheetState extends State<_PoolMembersSheet> {
  bool _busy = false;

  int? get _poolId {
    final v = widget.pool['id'];
    return v is int ? v : int.tryParse('$v');
  }

  List<Map<String, dynamic>> get _members =>
      asMapList(widget.pool['candidates']);

  Future<void> _removeCandidate(Map<String, dynamic> member) async {
    final poolId = _poolId;
    final userId = member['id'] is int
        ? member['id'] as int
        : int.tryParse('${member['id']}');
    if (poolId == null || userId == null || _busy) return;
    setState(() => _busy = true);
    try {
      final auth = context.read<AuthState>();
      await auth.api.delete(
        'employer/talent-pools/$poolId/candidates/$userId',
        token: auth.token,
      );
      if (!mounted) return;
      showSuccess(
        context,
        '${member['name'] ?? 'Candidate'} removed from pool.',
      );
      Navigator.of(context).pop(true);
    } catch (e) {
      if (mounted) showApiError(context, e);
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  Future<void> _addCandidate() async {
    final poolId = _poolId;
    if (poolId == null) return;
    final added = await showModalBottomSheet<bool>(
      context: context,
      isScrollControlled: true,
      builder: (_) => _PoolCandidatePicker(poolId: poolId),
    );
    if (added == true && mounted) {
      Navigator.of(context).pop(true);
    }
  }

  @override
  Widget build(BuildContext context) {
    final name = widget.pool['name']?.toString() ?? 'Talent pool';
    return SafeArea(
      child: Padding(
        padding: EdgeInsets.only(
          bottom: MediaQuery.of(context).viewInsets.bottom,
        ),
        child: SizedBox(
          height: MediaQuery.of(context).size.height * 0.7,
          child: Column(
            children: [
              const SizedBox(height: 8),
              Container(
                width: 40,
                height: 4,
                decoration: BoxDecoration(
                  color: AppColors.border,
                  borderRadius: BorderRadius.circular(2),
                ),
              ),
              Padding(
                padding: const EdgeInsets.fromLTRB(16, 12, 8, 4),
                child: Row(
                  children: [
                    Expanded(
                      child: Text(
                        name,
                        style: const TextStyle(
                          fontSize: 17,
                          fontWeight: FontWeight.w800,
                        ),
                        maxLines: 1,
                        overflow: TextOverflow.ellipsis,
                      ),
                    ),
                    IconButton(
                      tooltip: 'Close',
                      icon: const Icon(Icons.close),
                      onPressed: () => Navigator.of(context).pop(),
                    ),
                  ],
                ),
              ),
              if ((widget.pool['description']?.toString() ?? '').isNotEmpty)
                Padding(
                  padding: const EdgeInsets.symmetric(horizontal: 16),
                  child: Align(
                    alignment: Alignment.centerLeft,
                    child: Text(
                      widget.pool['description'].toString(),
                      style: const TextStyle(
                        fontSize: 12,
                        color: AppColors.textSecondary,
                      ),
                    ),
                  ),
                ),
              const SizedBox(height: 8),
              Align(
                alignment: Alignment.centerLeft,
                child: Padding(
                  padding: const EdgeInsets.symmetric(horizontal: 16),
                  child: TextButton.icon(
                    onPressed: _busy ? null : _addCandidate,
                    icon: const Icon(Icons.person_add_alt, size: 18),
                    label: const Text('Add candidate'),
                  ),
                ),
              ),
              const Divider(height: 1),
              Expanded(
                child: _members.isEmpty
                    ? const Center(
                        child: Padding(
                          padding: EdgeInsets.all(24),
                          child: Text(
                            'No candidates in this pool yet.\n'
                            'Use "Add candidate" to search and add.',
                            textAlign: TextAlign.center,
                            style: TextStyle(
                              color: AppColors.textSecondary,
                              fontSize: 13,
                            ),
                          ),
                        ),
                      )
                    : ListView.separated(
                        padding: const EdgeInsets.all(16),
                        itemCount: _members.length,
                        separatorBuilder: (_, _) => const SizedBox(height: 8),
                        itemBuilder: (context, i) {
                          final m = _members[i];
                          final mName = m['name']?.toString() ?? 'Candidate';
                          return AppCard(
                            padding: const EdgeInsets.symmetric(
                              horizontal: 12,
                              vertical: 8,
                            ),
                            child: Row(
                              children: [
                                AppAvatar(
                                  name: mName,
                                  imageUrl: m['avatar']?.toString(),
                                  radius: 18,
                                ),
                                const SizedBox(width: 10),
                                Expanded(
                                  child: Column(
                                    crossAxisAlignment:
                                        CrossAxisAlignment.start,
                                    children: [
                                      Text(
                                        mName,
                                        style: const TextStyle(
                                          fontWeight: FontWeight.w600,
                                          fontSize: 14,
                                        ),
                                        maxLines: 1,
                                        overflow: TextOverflow.ellipsis,
                                      ),
                                      if ((m['headline']?.toString() ?? '')
                                          .isNotEmpty)
                                        Text(
                                          m['headline'].toString(),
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
                                IconButton(
                                  tooltip: 'Remove from pool',
                                  visualDensity: VisualDensity.compact,
                                  icon: const Icon(
                                    Icons.person_remove_outlined,
                                    color: AppColors.danger,
                                    size: 20,
                                  ),
                                  onPressed: _busy
                                      ? null
                                      : () => _removeCandidate(m),
                                ),
                              ],
                            ),
                          );
                        },
                      ),
              ),
            ],
          ),
        ),
      ),
    );
  }
}

/// Searchable picker (`GET employer/candidates?q=`) used to add a
/// candidate to a talent pool via `POST employer/talent-pools/{pool}/
/// candidates/{user}`.
class _PoolCandidatePicker extends StatefulWidget {
  const _PoolCandidatePicker({required this.poolId});

  final int poolId;

  @override
  State<_PoolCandidatePicker> createState() => _PoolCandidatePickerState();
}

class _PoolCandidatePickerState extends State<_PoolCandidatePicker> {
  final _searchController = TextEditingController();
  Timer? _debounce;

  List<dynamic> _items = [];
  bool _loading = true;
  bool _busy = false;
  Object? _error;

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
      final q = _searchController.text.trim();
      final data = await auth.api.get(
        'employer/candidates',
        token: auth.token,
        query: {'page': 1, if (q.isNotEmpty) 'q': q},
      );
      if (!mounted) return;
      final map = asMap(data);
      setState(() {
        _items = map['items'] is List ? map['items'] as List : const [];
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

  void _onSearchChanged(String _) {
    _debounce?.cancel();
    _debounce = Timer(const Duration(milliseconds: 400), _load);
  }

  Future<void> _add(Map<String, dynamic> candidate) async {
    final id = candidate['id'] is int
        ? candidate['id'] as int
        : int.tryParse('${candidate['id']}');
    if (id == null || _busy) return;
    setState(() => _busy = true);
    try {
      final auth = context.read<AuthState>();
      await auth.api.post(
        'employer/talent-pools/${widget.poolId}/candidates/$id',
        const {},
        token: auth.token,
      );
      if (!mounted) return;
      showSuccess(
        context,
        '${candidate['name'] ?? 'Candidate'} added to pool.',
      );
      Navigator.of(context).pop(true);
    } catch (e) {
      if (mounted) showApiError(context, e);
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    return Padding(
      padding: EdgeInsets.only(
        bottom: MediaQuery.of(context).viewInsets.bottom,
      ),
      child: SizedBox(
        height: MediaQuery.of(context).size.height * 0.7,
        child: Column(
          children: [
            const SizedBox(height: 8),
            Container(
              width: 40,
              height: 4,
              decoration: BoxDecoration(
                color: AppColors.border,
                borderRadius: BorderRadius.circular(2),
              ),
            ),
            Padding(
              padding: const EdgeInsets.fromLTRB(16, 12, 8, 4),
              child: Row(
                children: [
                  const Expanded(
                    child: Text(
                      'Add candidate',
                      style: TextStyle(
                        fontSize: 17,
                        fontWeight: FontWeight.w800,
                      ),
                    ),
                  ),
                  IconButton(
                    tooltip: 'Close',
                    icon: const Icon(Icons.close),
                    onPressed: () => Navigator.of(context).pop(),
                  ),
                ],
              ),
            ),
            Padding(
              padding: const EdgeInsets.fromLTRB(16, 0, 16, 8),
              child: TextField(
                controller: _searchController,
                onChanged: _onSearchChanged,
                autofocus: true,
                decoration: const InputDecoration(
                  hintText: 'Search candidates…',
                  prefixIcon: Icon(Icons.search, size: 20),
                  isDense: true,
                ),
              ),
            ),
            const Divider(height: 1),
            Expanded(
              child: _loading
                  ? const LoadingView()
                  : _error != null
                  ? ErrorView(error: _error!, onRetry: _load)
                  : _items.isEmpty
                  ? const Center(
                      child: Text(
                        'No candidates found.',
                        style: TextStyle(color: AppColors.textSecondary),
                      ),
                    )
                  : ListView.separated(
                      padding: const EdgeInsets.all(16),
                      itemCount: _items.length,
                      separatorBuilder: (_, _) => const SizedBox(height: 8),
                      itemBuilder: (context, i) {
                        final c = asMap(_items[i]);
                        final cName = c['name']?.toString() ?? 'Candidate';
                        return AppCard(
                          padding: const EdgeInsets.symmetric(
                            horizontal: 12,
                            vertical: 8,
                          ),
                          onTap: _busy ? null : () => _add(c),
                          child: Row(
                            children: [
                              AppAvatar(
                                name: cName,
                                imageUrl: c['avatar']?.toString(),
                                radius: 18,
                              ),
                              const SizedBox(width: 10),
                              Expanded(
                                child: Column(
                                  crossAxisAlignment: CrossAxisAlignment.start,
                                  children: [
                                    Text(
                                      cName,
                                      style: const TextStyle(
                                        fontWeight: FontWeight.w600,
                                        fontSize: 14,
                                      ),
                                      maxLines: 1,
                                      overflow: TextOverflow.ellipsis,
                                    ),
                                    if ((c['headline']?.toString() ?? '')
                                        .isNotEmpty)
                                      Text(
                                        c['headline'].toString(),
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
                              const Icon(
                                Icons.add_circle_outline,
                                color: AppColors.primary,
                              ),
                            ],
                          ),
                        );
                      },
                    ),
            ),
          ],
        ),
      ),
    );
  }
}
