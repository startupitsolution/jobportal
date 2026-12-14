import 'package:flutter/material.dart';
import 'package:provider/provider.dart';

import '../../core/auth/auth_state.dart';
import '../../core/theme/app_theme.dart';
import '../../core/widgets/app_widgets.dart';
import 'applicant_detail_screen.dart';
import '../shared/conversations_screen.dart';

/// Paginated applicant list: `GET employer/applicants?status=&job_id=&page=`.
class EmployerApplicantsScreen extends StatefulWidget {
  const EmployerApplicantsScreen({super.key, this.initialJobId});

  /// Optional job id to pre-filter (e.g. opened from a job card).
  final dynamic initialJobId;

  @override
  State<EmployerApplicantsScreen> createState() =>
      _EmployerApplicantsScreenState();
}

class _EmployerApplicantsScreenState extends State<EmployerApplicantsScreen> {
  static const _statuses = [
    'all',
    'applied',
    'in_review',
    'shortlisted',
    'interview_scheduled',
    'assessment',
    'offered',
    'hired',
    'rejected',
    'withdrawn',
  ];

  late String _status;
  int? _jobId;
  List<dynamic> _items = [];
  List<dynamic> _jobs = [];
  Map<String, dynamic>? _pagination;
  bool _loading = true;
  bool _loadingMore = false;
  Object? _error;

  // Multi-select mode for `POST employer/applicants/bulk-status`.
  bool _selectMode = false;
  final Set<int> _selected = {};
  String? _bulkStatus;
  bool _bulkBusy = false;

  @override
  void initState() {
    super.initState();
    _status = 'all';
    _jobId = widget.initialJobId is int
        ? widget.initialJobId as int
        : int.tryParse('${widget.initialJobId}');
    _load();
    _loadJobs();
  }

  int get _page => (_pagination?['current_page'] as num?)?.toInt() ?? 1;
  int get _lastPage => (_pagination?['last_page'] as num?)?.toInt() ?? 1;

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
        'employer/applicants',
        token: auth.token,
        query: {
          'page': page,
          if (_status != 'all') 'status': _status,
          if (_jobId != null) 'job_id': _jobId,
        },
      );
      if (!mounted) return;
      final map = Map<String, dynamic>.from(data as Map);
      final items = map['items'] is List ? map['items'] as List : const [];
      setState(() {
        if (page == 1) {
          _items = items;
        } else {
          _items = [..._items, ...items];
        }
        _pagination = map['pagination'] is Map
            ? Map<String, dynamic>.from(map['pagination'] as Map)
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

  static int? _appId(Map<String, dynamic> a) =>
      a['id'] is int ? a['id'] as int : int.tryParse('${a['id']}');

  void _toggleSelectMode() {
    setState(() {
      _selectMode = !_selectMode;
      _selected.clear();
      _bulkStatus = null;
    });
  }

  void _exitSelectMode() {
    if (!_selectMode) return;
    setState(() {
      _selectMode = false;
      _selected.clear();
      _bulkStatus = null;
    });
  }

  void _toggleSelect(Map<String, dynamic> applicant) {
    final id = _appId(applicant);
    if (id == null) return;
    setState(() {
      if (_selected.contains(id)) {
        _selected.remove(id);
      } else {
        _selected.add(id);
      }
    });
  }

  void _selectAllLoaded() {
    setState(() {
      for (final raw in _items) {
        final id = raw is Map ? _appId(Map<String, dynamic>.from(raw)) : null;
        if (id != null) _selected.add(id);
      }
    });
  }

  Future<void> _applyBulkStatus() async {
    final status = _bulkStatus;
    if (status == null || _selected.isEmpty || _bulkBusy) return;
    setState(() => _bulkBusy = true);
    try {
      final auth = context.read<AuthState>();
      await auth.api.post('employer/applicants/bulk-status', {
        'ids': _selected.toList(),
        'status': status,
      }, token: auth.token);
      if (!mounted) return;
      showSuccess(
        context,
        '${_selected.length} applicant${_selected.length == 1 ? '' : 's'} '
        'updated to ${_cap(status)}.',
      );
      _exitSelectMode();
      _load();
    } catch (e) {
      if (mounted) showApiError(context, e);
    } finally {
      if (mounted) setState(() => _bulkBusy = false);
    }
  }

  /// Jobs for the filter dropdown (first page is enough for filtering UX).
  Future<void> _loadJobs() async {
    try {
      final auth = context.read<AuthState>();
      final data = await auth.api.get(
        'employer/jobs',
        token: auth.token,
        query: {'per_page': 50},
      );
      if (!mounted) return;
      final map = Map<String, dynamic>.from(data as Map);
      setState(() {
        _jobs = map['items'] is List ? map['items'] as List : const [];
      });
    } catch (_) {
      /* filter dropdown stays empty */
    }
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(
        title: Text(
          _selectMode ? '${_selected.length} selected' : 'Applicants',
        ),
        actions: [
          IconButton(
            tooltip: _selectMode ? 'Cancel selection' : 'Select applicants',
            icon: Icon(_selectMode ? Icons.close : Icons.checklist),
            onPressed: _toggleSelectMode,
          ),
        ],
      ),
      bottomNavigationBar: _selectMode ? _buildBulkBar() : null,
      body: Column(
        children: [
          _buildFilters(),
          Expanded(child: _buildBody()),
        ],
      ),
    );
  }

  Widget _buildFilters() {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        SizedBox(
          height: 48,
          child: ListView(
            scrollDirection: Axis.horizontal,
            padding: const EdgeInsets.symmetric(horizontal: 16),
            children: _statuses.map((s) {
              final selected = _status == s;
              return Padding(
                padding: const EdgeInsets.only(right: 8, top: 8),
                child: ChoiceChip(
                  label: Text(_cap(s)),
                  selected: selected,
                  onSelected: (_) {
                    if (_status == s) return;
                    _exitSelectMode();
                    setState(() => _status = s);
                    _load();
                  },
                ),
              );
            }).toList(),
          ),
        ),
        if (_jobs.isNotEmpty)
          Padding(
            padding: const EdgeInsets.fromLTRB(16, 0, 16, 8),
            child: DropdownButtonFormField<int?>(
              initialValue:
                  _jobs.any(
                    (j) =>
                        j is Map &&
                        (j['id'] is int
                            ? j['id'] == _jobId
                            : '${j['id']}' == '$_jobId'),
                  )
                  ? _jobId
                  : null,
              isExpanded: true,
              decoration: const InputDecoration(
                labelText: 'Filter by job',
                isDense: true,
                prefixIcon: Icon(Icons.work_outline, size: 18),
              ),
              items: [
                const DropdownMenuItem<int?>(
                  value: null,
                  child: Text('All jobs'),
                ),
                ..._jobs.whereType<Map>().map((j) {
                  final id = j['id'] is int
                      ? j['id'] as int
                      : int.tryParse('${j['id']}');
                  return DropdownMenuItem<int?>(
                    value: id,
                    child: Text(
                      j['title']?.toString() ?? '',
                      overflow: TextOverflow.ellipsis,
                    ),
                  );
                }),
              ],
              onChanged: (v) {
                _exitSelectMode();
                setState(() => _jobId = v);
                _load();
              },
            ),
          ),
      ],
    );
  }

  Widget _buildBody() {
    if (_loading) return const LoadingView();
    if (_error != null) return ErrorView(error: _error!, onRetry: _load);
    if (_items.isEmpty) {
      return EmptyState(
        icon: Icons.people_outline,
        title: 'No applicants',
        message: _status == 'all' && _jobId == null
            ? 'Candidates who apply to your jobs will appear here.'
            : 'No applicants match the current filters.',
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
          final a = Map<String, dynamic>.from(_items[i] as Map);
          return _ApplicantCard(
            applicant: a,
            selectMode: _selectMode,
            selected: _selected.contains(_appId(a)),
            onToggleSelect: () => _toggleSelect(a),
          );
        },
      ),
    );
  }

  Widget _buildBulkBar() {
    return SafeArea(
      child: Container(
        padding: const EdgeInsets.fromLTRB(16, 10, 16, 10),
        decoration: const BoxDecoration(
          color: AppColors.surface,
          border: Border(top: BorderSide(color: AppColors.border, width: 0.5)),
        ),
        child: Row(
          children: [
            TextButton(
              onPressed: _selected.isEmpty ? null : _selectAllLoaded,
              child: const Text('All'),
            ),
            const SizedBox(width: 4),
            Expanded(
              child: DropdownButtonFormField<String>(
                key: ValueKey('bulk-status-$_bulkStatus'),
                initialValue: _bulkStatus,
                isExpanded: true,
                isDense: true,
                decoration: const InputDecoration(
                  labelText: 'Set status',
                  isDense: true,
                ),
                items: _statuses
                    .where((s) => s != 'all')
                    .map(
                      (s) => DropdownMenuItem(
                        value: s,
                        child: Text(
                          _cap(s).replaceAll('_', ' '),
                          overflow: TextOverflow.ellipsis,
                        ),
                      ),
                    )
                    .toList(),
                onChanged: (v) => setState(() => _bulkStatus = v),
              ),
            ),
            const SizedBox(width: 8),
            FilledButton(
              onPressed:
                  (_bulkStatus != null && _selected.isNotEmpty && !_bulkBusy)
                  ? _applyBulkStatus
                  : null,
              child: _bulkBusy
                  ? const SizedBox(
                      height: 16,
                      width: 16,
                      child: CircularProgressIndicator(
                        strokeWidth: 2,
                        color: Colors.white,
                      ),
                    )
                  : const Text('Apply'),
            ),
          ],
        ),
      ),
    );
  }

  static String _cap(String s) =>
      s.isEmpty ? s : '${s[0].toUpperCase()}${s.substring(1)}';
}

class _ApplicantCard extends StatelessWidget {
  const _ApplicantCard({
    required this.applicant,
    this.selectMode = false,
    this.selected = false,
    this.onToggleSelect,
  });

  final Map<String, dynamic> applicant;
  final bool selectMode;
  final bool selected;
  final VoidCallback? onToggleSelect;

  @override
  Widget build(BuildContext context) {
    final candidate = applicant['candidate'] is Map
        ? Map<String, dynamic>.from(applicant['candidate'] as Map)
        : const <String, dynamic>{};
    final name = candidate['name']?.toString() ?? 'Candidate';
    final headline = candidate['headline']?.toString();
    final avatar = candidate['avatar']?.toString();

    return AppCard(
      padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 12),
      onTap: selectMode
          ? onToggleSelect
          : () => Navigator.of(context).push(
              MaterialPageRoute(
                builder: (_) =>
                    ApplicantDetailScreen(applicationId: applicant['id']),
              ),
            ),
      child: Row(
        children: [
          if (selectMode)
            Checkbox(value: selected, onChanged: (_) => onToggleSelect?.call()),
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
                if (headline != null && headline.isNotEmpty)
                  Text(
                    headline,
                    style: const TextStyle(
                      fontSize: 12,
                      color: AppColors.textSecondary,
                    ),
                    maxLines: 1,
                    overflow: TextOverflow.ellipsis,
                  ),
                Text(
                  applicant['job_title']?.toString() ?? '',
                  style: const TextStyle(
                    fontSize: 12,
                    color: AppColors.primary,
                  ),
                ),
              ],
            ),
          ),
          Column(
            crossAxisAlignment: CrossAxisAlignment.end,
            children: [
              StatusBadge(status: applicant['status']?.toString() ?? 'applied'),
              const SizedBox(height: 4),
              Text(
                _fmtDate(applicant['applied_at']?.toString()),
                style: const TextStyle(
                  fontSize: 11,
                  color: AppColors.textMuted,
                ),
              ),
              const SizedBox(height: 4),
              // Quick message — `candidate.id` is the user id.
              if (!selectMode && _candidateUserId(candidate) != null)
                IconButton(
                  tooltip: 'Message candidate',
                  visualDensity: VisualDensity.compact,
                  icon: const Icon(
                    Icons.chat_bubble_outline,
                    size: 18,
                    color: AppColors.primary,
                  ),
                  onPressed: () => startConversationWithUser(
                    context,
                    userId: _candidateUserId(candidate)!,
                    title: name,
                  ),
                ),
            ],
          ),
        ],
      ),
    );
  }

  static int? _candidateUserId(Map<String, dynamic> candidate) {
    final v = candidate['id'] ?? candidate['user_id'];
    return v is int ? v : int.tryParse('$v');
  }

  static String _fmtDate(String? iso) {
    if (iso == null || iso.isEmpty) return '';
    final dt = DateTime.tryParse(iso);
    if (dt == null) return iso;
    return '${dt.day}/${dt.month}/${dt.year}';
  }
}
