import 'dart:async';

import 'package:flutter/material.dart';
import 'package:provider/provider.dart';
import 'package:shared_preferences/shared_preferences.dart';

import '../../core/auth/auth_state.dart';
import '../../core/network/api_client.dart';
import '../../core/theme/app_theme.dart';
import '../../core/widgets/app_widgets.dart';
import 'job_detail_screen.dart';

/// Public, guest-accessible job search & browse screen.
///
/// `GET jobs` returns `{ items: [...], pagination: {...} }` after the
/// ApiClient unwraps the `data` envelope.
///
/// Optional deep-link filters: [initialQuery], [category] (slug or id),
/// [companyId], [cityId], [industry] (slug or id).
class JobsScreen extends StatefulWidget {
  const JobsScreen({
    super.key,
    this.initialQuery,
    this.category,
    this.companyId,
    this.cityId,
    this.industry,
    this.remoteOnly = false,
    this.fresherOnly = false,
  });

  final String? initialQuery;
  final String? category;
  final int? companyId;
  final int? cityId;
  final String? industry;
  final bool remoteOnly;
  final bool fresherOnly;

  @override
  State<JobsScreen> createState() => _JobsScreenState();
}

class _JobsScreenState extends State<JobsScreen> {
  final _searchCtrl = TextEditingController();
  final _scrollCtrl = ScrollController();
  final _api = ApiClient();

  List<dynamic> _items = [];
  Map<String, dynamic> _pagination = {};
  bool _loading = true;
  bool _loadingMore = false;
  Object? _error;

  // Applied filters
  String _q = '';
  String _location = '';
  final Set<int> _jobTypeIds = {};
  final Set<int> _workModeIds = {};
  final Set<int> _categoryIds = {};
  bool _remoteOnly = false;
  bool _fresherOnly = false;
  String _sort = 'relevance';
  int? _experienceLevelId;
  int? _qualificationId;
  int? _countryId;
  int? _stateId;
  int? _cityId;
  double? _salaryMin;
  double? _salaryMax;
  int? _postedWithin; // days
  String? _category;
  int? _companyId;
  String? _industry;

  // Master data for filter options
  List<dynamic> _jobTypes = [];
  List<dynamic> _workModes = [];
  List<dynamic> _categories = [];
  List<dynamic> _qualifications = [];
  List<dynamic> _experienceLevels = [];
  List<dynamic> _countries = [];
  List<dynamic> _states = [];
  List<dynamic> _cities = [];

  // Recent searches + live suggestions
  static const _recentKey = 'recent_job_searches';
  List<String> _recentSearches = [];
  List<dynamic> _suggestions = [];
  Timer? _suggestDebounce;
  bool _showSuggestions = false;
  final _suggestFocus = FocusNode();

  static const _perPage = 15;
  static const _sortOptions = {
    'relevance': 'Relevance',
    'latest': 'Latest',
    'highest_salary': 'Highest salary',
    'lowest_salary': 'Lowest salary',
    'popular': 'Most popular',
  };
  static const _postedOptions = {
    1: 'Last 24 hours',
    3: 'Last 3 days',
    7: 'Last 7 days',
    15: 'Last 15 days',
    30: 'Last 30 days',
  };

  @override
  void initState() {
    super.initState();
    if (widget.initialQuery != null) {
      _q = widget.initialQuery!;
      _searchCtrl.text = _q;
    }
    _category = widget.category;
    _companyId = widget.companyId;
    _cityId = widget.cityId;
    _industry = widget.industry;
    _remoteOnly = widget.remoteOnly;
    _fresherOnly = widget.fresherOnly;
    _scrollCtrl.addListener(_onScroll);
    _suggestFocus.addListener(_onSuggestFocusChange);
    _loadRecentSearches();
    _loadMasterData();
    _fetch(reset: true);
  }

  @override
  void dispose() {
    _suggestDebounce?.cancel();
    _suggestFocus.dispose();
    _searchCtrl.dispose();
    _scrollCtrl.dispose();
    super.dispose();
  }

  void _onSuggestFocusChange() {
    setState(() => _showSuggestions = _suggestFocus.hasFocus);
  }

  void _onScroll() {
    if (_scrollCtrl.position.pixels >=
            _scrollCtrl.position.maxScrollExtent - 200 &&
        !_loadingMore &&
        _hasMore) {
      _fetchMore();
    }
  }

  bool get _hasMore {
    final current = (_pagination['current_page'] as num?)?.toInt() ?? 1;
    final last = (_pagination['last_page'] as num?)?.toInt() ?? 1;
    return current < last;
  }

  Future<void> _loadMasterData() async {
    try {
      final data = await _api.get('master-data');
      if (!mounted) return;
      setState(() {
        _jobTypes = (data['job_types'] as List?) ?? [];
        _workModes = (data['work_modes'] as List?) ?? [];
        _qualifications = (data['qualifications'] as List?) ?? [];
        _experienceLevels = (data['experience_levels'] as List?) ?? [];
        _countries = (data['countries'] as List?) ?? [];
        _states = (data['states'] as List?) ?? [];
        _cities = (data['cities'] as List?) ?? [];
      });
    } catch (_) {
      /* filters still usable as free-text */
    }
    // Job categories live on their own endpoint.
    try {
      final cats = await _api.get('categories');
      if (!mounted) return;
      setState(() {
        _categories = cats is List ? cats : (cats['items'] as List? ?? []);
      });
    } catch (_) {
      /* category filter optional */
    }
  }

  // ── Recent searches ──────────────────────────────────────────────

  Future<void> _loadRecentSearches() async {
    try {
      final prefs = await SharedPreferences.getInstance();
      final list = prefs.getStringList(_recentKey) ?? const [];
      if (mounted) setState(() => _recentSearches = List.of(list));
    } catch (_) {}
  }

  Future<void> _saveRecentSearch(String q) async {
    if (q.isEmpty) return;
    final list = [q, ..._recentSearches.where((s) => s != q)].take(8).toList();
    setState(() => _recentSearches = list);
    try {
      final prefs = await SharedPreferences.getInstance();
      await prefs.setStringList(_recentKey, list);
    } catch (_) {}
  }

  Future<void> _clearRecentSearches() async {
    setState(() => _recentSearches = []);
    try {
      final prefs = await SharedPreferences.getInstance();
      await prefs.remove(_recentKey);
    } catch (_) {}
  }

  // ── Search suggestions (debounced /skills?q=) ────────────────────

  void _onSearchChanged(String v) {
    _suggestDebounce?.cancel();
    final q = v.trim();
    if (q.length < 2) {
      setState(() => _suggestions = []);
      return;
    }
    setState(() {}); // refresh suffixIcon visibility
    _suggestDebounce = Timer(const Duration(milliseconds: 400), () async {
      try {
        final data = await _api.get('skills', query: {'q': q});
        if (!mounted) return;
        setState(() {
          _suggestions = data is List ? data : (data['items'] as List? ?? []);
          _showSuggestions = true;
        });
      } catch (_) {}
    });
  }

  void _pickSuggestion(String term) {
    _suggestDebounce?.cancel();
    _searchCtrl.text = term;
    _q = term;
    setState(() {
      _suggestions = [];
      _showSuggestions = false;
    });
    _suggestFocus.unfocus();
    _saveRecentSearch(term);
    _fetch(reset: true);
  }

  Map<String, dynamic> _query(int page) {
    // Params mirror JobSearchService::search on the backend.
    final q = <String, dynamic>{
      'q': _q.isEmpty ? null : _q,
      'location': _location.isEmpty ? null : _location,
      'sort': _sort == 'relevance' ? null : _sort,
      'is_remote': _remoteOnly ? 1 : null,
      'fresher': _fresherOnly ? 1 : null,
      'category': _category,
      'company_id': _companyId,
      'industry': _industry,
      'city_id': _cityId,
      'state_id': _stateId,
      'country_id': _countryId,
      'qualification': _qualificationId,
      'min_salary': _salaryMin,
      'max_salary': _salaryMax,
      'posted_within': _postedWithin,
      'per_page': _perPage,
      'page': page,
    }..removeWhere((_, v) => v == null);

    // Laravel parses `job_types[]=1` style keys into arrays.
    var i = 0;
    for (final id in _jobTypeIds) {
      q['job_types[$i]'] = id;
      i++;
    }
    i = 0;
    for (final id in _workModeIds) {
      q['work_modes[$i]'] = id;
      i++;
    }
    i = 0;
    for (final id in _categoryIds) {
      q['categories[$i]'] = id;
      i++;
    }
    if (_experienceLevelId != null) {
      q['experience_levels[0]'] = _experienceLevelId;
    }
    return q;
  }

  Future<void> _fetch({required bool reset}) async {
    if (reset) {
      setState(() {
        _loading = true;
        _error = null;
      });
    }
    try {
      final token = context.read<AuthState>().token;
      final data = await _api.get('jobs', query: _query(1), token: token);
      if (!mounted) return;
      setState(() {
        _items = (data['items'] as List?) ?? [];
        _pagination =
            (data['pagination'] as Map?)?.cast<String, dynamic>() ?? {};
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

  Future<void> _fetchMore() async {
    final current = (_pagination['current_page'] as num?)?.toInt() ?? 1;
    final last = (_pagination['last_page'] as num?)?.toInt() ?? 1;
    if (current >= last) return;
    setState(() => _loadingMore = true);
    try {
      final token = context.read<AuthState>().token;
      final data = await _api.get(
        'jobs',
        query: _query(current + 1),
        token: token,
      );
      if (!mounted) return;
      setState(() {
        _items = [..._items, ...((data['items'] as List?) ?? [])];
        _pagination =
            (data['pagination'] as Map?)?.cast<String, dynamic>() ?? {};
        _loadingMore = false;
      });
    } catch (_) {
      if (mounted) setState(() => _loadingMore = false);
    }
  }

  void _applyFilters() {
    setState(() {});
    _fetch(reset: true);
  }

  void _submitSearch(String value) {
    _q = value.trim();
    setState(() {
      _suggestions = [];
      _showSuggestions = false;
    });
    _suggestFocus.unfocus();
    _saveRecentSearch(_q);
    _fetch(reset: true);
  }

  void _clearFilters() {
    setState(() {
      _location = '';
      _jobTypeIds.clear();
      _workModeIds.clear();
      _categoryIds.clear();
      _remoteOnly = false;
      _fresherOnly = false;
      _sort = 'relevance';
      _experienceLevelId = null;
      _qualificationId = null;
      _countryId = null;
      _stateId = null;
      _cityId = null;
      _salaryMin = null;
      _salaryMax = null;
      _postedWithin = null;
    });
    _fetch(reset: true);
  }

  int get _activeFilterCount =>
      (_location.isNotEmpty ? 1 : 0) +
      _jobTypeIds.length +
      _workModeIds.length +
      _categoryIds.length +
      (_remoteOnly ? 1 : 0) +
      (_fresherOnly ? 1 : 0) +
      (_sort != 'relevance' ? 1 : 0) +
      (_experienceLevelId != null ? 1 : 0) +
      (_qualificationId != null ? 1 : 0) +
      (_cityId != null || _stateId != null || _countryId != null ? 1 : 0) +
      (_salaryMin != null || _salaryMax != null ? 1 : 0) +
      (_postedWithin != null ? 1 : 0);

  Future<void> _openFilters() async {
    final result = await showModalBottomSheet<Map<String, dynamic>>(
      context: context,
      isScrollControlled: true,
      showDragHandle: true,
      builder: (_) => _FilterSheet(
        location: _location,
        jobTypes: _jobTypes,
        selectedJobTypes: Set.of(_jobTypeIds),
        workModes: _workModes,
        selectedWorkModes: Set.of(_workModeIds),
        categories: _categories,
        selectedCategories: Set.of(_categoryIds),
        qualifications: _qualifications,
        experienceLevels: _experienceLevels,
        countries: _countries,
        states: _states,
        cities: _cities,
        remoteOnly: _remoteOnly,
        fresherOnly: _fresherOnly,
        sort: _sort,
        sortOptions: _sortOptions,
        experienceLevelId: _experienceLevelId,
        qualificationId: _qualificationId,
        countryId: _countryId,
        stateId: _stateId,
        cityId: _cityId,
        salaryMin: _salaryMin,
        salaryMax: _salaryMax,
        postedWithin: _postedWithin,
        postedOptions: _postedOptions,
      ),
    );
    if (result != null && mounted) {
      setState(() {
        _location = result['location'] as String;
        _jobTypeIds
          ..clear()
          ..addAll((result['jobTypes'] as Set).cast<int>());
        _workModeIds
          ..clear()
          ..addAll((result['workModes'] as Set).cast<int>());
        _categoryIds
          ..clear()
          ..addAll((result['categories'] as Set).cast<int>());
        _remoteOnly = result['remoteOnly'] as bool;
        _fresherOnly = result['fresherOnly'] as bool;
        _sort = result['sort'] as String;
        _experienceLevelId = result['experienceLevelId'] as int?;
        _qualificationId = result['qualificationId'] as int?;
        _countryId = result['countryId'] as int?;
        _stateId = result['stateId'] as int?;
        _cityId = result['cityId'] as int?;
        _salaryMin = result['salaryMin'] as double?;
        _salaryMax = result['salaryMax'] as double?;
        _postedWithin = result['postedWithin'] as int?;
      });
      _fetch(reset: true);
    }
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(
        title: const Text('Find Jobs'),
        actions: [
          IconButton(
            tooltip: 'Filters',
            icon: Badge(
              isLabelVisible: _activeFilterCount > 0,
              label: Text('$_activeFilterCount'),
              child: const Icon(Icons.tune_rounded),
            ),
            onPressed: _openFilters,
          ),
        ],
      ),
      body: Column(
        children: [
          Padding(
            padding: const EdgeInsets.fromLTRB(16, 8, 16, 4),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                TextField(
                  controller: _searchCtrl,
                  focusNode: _suggestFocus,
                  onChanged: _onSearchChanged,
                  textInputAction: TextInputAction.search,
                  onSubmitted: _submitSearch,
                  decoration: InputDecoration(
                    hintText: 'Search title, skill, company…',
                    prefixIcon: const Icon(Icons.search_rounded, size: 20),
                    suffixIcon: _searchCtrl.text.isNotEmpty
                        ? IconButton(
                            icon: const Icon(Icons.close_rounded, size: 18),
                            onPressed: () {
                              _searchCtrl.clear();
                              _onSearchChanged('');
                              _q = '';
                              _fetch(reset: true);
                            },
                          )
                        : null,
                  ),
                ),
                if (_showSuggestions && _suggestions.isNotEmpty)
                  _SuggestionList(
                    query: _searchCtrl.text.trim(),
                    suggestions: _suggestions,
                    onPick: _pickSuggestion,
                    onSearchAll: _submitSearch,
                  ),
                if (_q.isEmpty && _recentSearches.isNotEmpty)
                  _RecentSearches(
                    searches: _recentSearches,
                    onPick: (s) {
                      _searchCtrl.text = s;
                      _submitSearch(s);
                    },
                    onClear: _clearRecentSearches,
                  ),
              ],
            ),
          ),
          if (_activeFilterCount > 0 || _sort != 'relevance')
            SizedBox(
              height: 44,
              child: ListView(
                scrollDirection: Axis.horizontal,
                padding: const EdgeInsets.symmetric(horizontal: 16),
                children: [
                  if (_location.isNotEmpty)
                    _chip('Location: $_location', () {
                      _location = '';
                      _applyFilters();
                    }),
                  if (_remoteOnly)
                    _chip('Remote', () {
                      _remoteOnly = false;
                      _applyFilters();
                    }),
                  if (_fresherOnly)
                    _chip('Fresher', () {
                      _fresherOnly = false;
                      _applyFilters();
                    }),
                  if (_sort != 'relevance')
                    _chip('Sort: ${_sortOptions[_sort]}', () {
                      _sort = 'relevance';
                      _applyFilters();
                    }),
                  if (_activeFilterCount > 1 || _sort != 'relevance')
                    TextButton(
                      onPressed: _clearFilters,
                      child: const Text('Clear all'),
                    ),
                ],
              ),
            ),
          Expanded(child: _buildBody()),
        ],
      ),
    );
  }

  Widget _chip(String label, VoidCallback onRemove) {
    return Padding(
      padding: const EdgeInsets.only(right: 8),
      child: Chip(
        label: Text(label, style: const TextStyle(fontSize: 12)),
        onDeleted: onRemove,
        visualDensity: VisualDensity.compact,
      ),
    );
  }

  Widget _buildBody() {
    if (_loading) {
      return ListView.separated(
        padding: const EdgeInsets.all(16),
        itemCount: 6,
        separatorBuilder: (_, _) => const SizedBox(height: 12),
        itemBuilder: (_, _) => const _JobCardSkeleton(),
      );
    }
    if (_error != null) {
      return ErrorView(error: _error!, onRetry: () => _fetch(reset: true));
    }
    if (_items.isEmpty) {
      return RefreshIndicator(
        onRefresh: () => _fetch(reset: true),
        child: ListView(
          children: [
            SizedBox(
              height: MediaQuery.of(context).size.height * 0.6,
              child: EmptyState(
                icon: Icons.work_off_outlined,
                title: 'No jobs found',
                message: 'Try adjusting your search or filters.',
                actionLabel: 'Clear filters',
                onAction: _clearFilters,
              ),
            ),
          ],
        ),
      );
    }
    return RefreshIndicator(
      onRefresh: () => _fetch(reset: true),
      child: ListView.separated(
        controller: _scrollCtrl,
        padding: const EdgeInsets.all(16),
        itemCount: _items.length + (_hasMore ? 1 : 0),
        separatorBuilder: (_, _) => const SizedBox(height: 12),
        itemBuilder: (context, i) {
          if (i >= _items.length) {
            return const Padding(
              padding: EdgeInsets.symmetric(vertical: 16),
              child: Center(child: CircularProgressIndicator()),
            );
          }
          final job = Map<String, dynamic>.from(_items[i] as Map);
          return JobCard(
            job: job,
            onTap: () async {
              await Navigator.of(context).push(
                MaterialPageRoute(
                  builder: (_) =>
                      JobDetailScreen(slug: job['slug']?.toString()),
                ),
              );
              _fetch(reset: true);
            },
          );
        },
      ),
    );
  }
}

/// Shared job card used by Jobs / Company detail lists.
class JobCard extends StatelessWidget {
  const JobCard({super.key, required this.job, this.onTap});

  final Map<String, dynamic> job;
  final VoidCallback? onTap;

  @override
  Widget build(BuildContext context) {
    final company = (job['company'] as Map?)?.cast<String, dynamic>() ?? {};
    final skills = (job['skills'] as List?)?.take(3).toList() ?? [];
    final location = [
      job['location'],
      job['is_remote'] == true ? 'Remote' : null,
    ].whereType<String>().where((s) => s.isNotEmpty).join(', ');

    return AppCard(
      onTap: onTap,
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              AppAvatar(
                name: company['name']?.toString(),
                imageUrl: company['logo']?.toString(),
                radius: 24,
              ),
              const SizedBox(width: 12),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Row(
                      children: [
                        Flexible(
                          child: Text(
                            job['title']?.toString() ?? '',
                            style: const TextStyle(
                              fontSize: 15,
                              fontWeight: FontWeight.w700,
                            ),
                            maxLines: 2,
                            overflow: TextOverflow.ellipsis,
                          ),
                        ),
                        if (job['is_featured'] == true) ...[
                          const SizedBox(width: 6),
                          const Icon(
                            Icons.star_rounded,
                            size: 16,
                            color: AppColors.warning,
                          ),
                        ],
                      ],
                    ),
                    const SizedBox(height: 2),
                    Row(
                      children: [
                        Flexible(
                          child: Text(
                            company['name']?.toString() ?? '',
                            style: const TextStyle(
                              fontSize: 13,
                              color: AppColors.textSecondary,
                            ),
                            overflow: TextOverflow.ellipsis,
                          ),
                        ),
                        if (company['verified'] == true) ...[
                          const SizedBox(width: 4),
                          const Icon(
                            Icons.verified_rounded,
                            size: 14,
                            color: AppColors.secondary,
                          ),
                        ],
                      ],
                    ),
                  ],
                ),
              ),
              if (job['salary'] != null && job['salary'].toString().isNotEmpty)
                Text(
                  job['salary'].toString(),
                  style: const TextStyle(
                    fontSize: 13,
                    fontWeight: FontWeight.w700,
                    color: AppColors.success,
                  ),
                ),
            ],
          ),
          const SizedBox(height: 10),
          Wrap(
            spacing: 8,
            runSpacing: 4,
            children: [
              if (location.isNotEmpty) _meta(Icons.place_outlined, location),
              if (job['job_type'] != null)
                _meta(Icons.work_outline_rounded, job['job_type'].toString()),
              if (job['work_mode'] != null)
                _meta(Icons.laptop_outlined, job['work_mode'].toString()),
              if (job['posted_at'] != null)
                _meta(Icons.schedule_rounded, job['posted_at'].toString()),
            ],
          ),
          if (skills.isNotEmpty) ...[
            const SizedBox(height: 8),
            Wrap(
              spacing: 6,
              runSpacing: 6,
              children: skills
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
                        s.toString(),
                        style: const TextStyle(
                          fontSize: 11,
                          color: AppColors.primary,
                          fontWeight: FontWeight.w600,
                        ),
                      ),
                    ),
                  )
                  .toList(),
            ),
          ],
        ],
      ),
    );
  }

  Widget _meta(IconData icon, String text) {
    return Row(
      mainAxisSize: MainAxisSize.min,
      children: [
        Icon(icon, size: 13, color: AppColors.textMuted),
        const SizedBox(width: 3),
        Text(
          text,
          style: const TextStyle(fontSize: 12, color: AppColors.textSecondary),
        ),
      ],
    );
  }
}

class _JobCardSkeleton extends StatelessWidget {
  const _JobCardSkeleton();

  @override
  Widget build(BuildContext context) {
    Widget bar(double w, double h, {double r = 8}) => Container(
      width: w,
      height: h,
      decoration: BoxDecoration(
        color: AppColors.border,
        borderRadius: BorderRadius.circular(r),
      ),
    );
    return AppCard(
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              bar(48, 48, r: 24),
              const SizedBox(width: 12),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    bar(double.infinity, 14),
                    const SizedBox(height: 8),
                    bar(140, 12),
                  ],
                ),
              ),
            ],
          ),
          const SizedBox(height: 14),
          bar(220, 12),
          const SizedBox(height: 10),
          Row(
            children: [
              bar(90, 20, r: 20),
              const SizedBox(width: 8),
              bar(90, 20, r: 20),
            ],
          ),
        ],
      ),
    );
  }
}

/// Horizontal "recent searches" chips shown while the query is empty.
class _RecentSearches extends StatelessWidget {
  const _RecentSearches({
    required this.searches,
    required this.onPick,
    required this.onClear,
  });

  final List<String> searches;
  final ValueChanged<String> onPick;
  final VoidCallback onClear;

  @override
  Widget build(BuildContext context) {
    return SizedBox(
      height: 40,
      child: ListView(
        scrollDirection: Axis.horizontal,
        padding: const EdgeInsets.only(top: 6),
        children: [
          const Padding(
            padding: EdgeInsets.only(right: 6, top: 4),
            child: Icon(
              Icons.history_rounded,
              size: 15,
              color: AppColors.textMuted,
            ),
          ),
          ...searches.map(
            (s) => Padding(
              padding: const EdgeInsets.only(right: 8),
              child: ActionChip(
                label: Text(s, style: const TextStyle(fontSize: 12)),
                onPressed: () => onPick(s),
                visualDensity: VisualDensity.compact,
              ),
            ),
          ),
          TextButton(
            onPressed: onClear,
            style: TextButton.styleFrom(
              visualDensity: VisualDensity.compact,
              padding: const EdgeInsets.symmetric(horizontal: 8),
            ),
            child: const Text('Clear', style: TextStyle(fontSize: 12)),
          ),
        ],
      ),
    );
  }
}

/// Dropdown of skill suggestions fetched from `GET skills?q=`.
class _SuggestionList extends StatelessWidget {
  const _SuggestionList({
    required this.query,
    required this.suggestions,
    required this.onPick,
    required this.onSearchAll,
  });

  final String query;
  final List<dynamic> suggestions;
  final ValueChanged<String> onPick;
  final ValueChanged<String> onSearchAll;

  @override
  Widget build(BuildContext context) {
    return Container(
      margin: const EdgeInsets.only(top: 4),
      decoration: BoxDecoration(
        color: AppColors.surface,
        borderRadius: BorderRadius.circular(12),
        border: Border.all(color: AppColors.border),
      ),
      child: Column(
        mainAxisSize: MainAxisSize.min,
        children: [
          ListTile(
            dense: true,
            leading: const Icon(Icons.search_rounded, size: 18),
            title: Text(
              'Search for "$query"',
              style: const TextStyle(fontSize: 13),
              maxLines: 1,
              overflow: TextOverflow.ellipsis,
            ),
            onTap: () => onSearchAll(query),
          ),
          const Divider(height: 1),
          ConstrainedBox(
            constraints: const BoxConstraints(maxHeight: 220),
            child: ListView.builder(
              shrinkWrap: true,
              padding: EdgeInsets.zero,
              itemCount: suggestions.length,
              itemBuilder: (_, i) {
                final name = suggestions[i]['name']?.toString() ?? '';
                if (name.isEmpty) return const SizedBox.shrink();
                return ListTile(
                  dense: true,
                  leading: const Icon(
                    Icons.sell_outlined,
                    size: 16,
                    color: AppColors.textMuted,
                  ),
                  title: Text(
                    name,
                    style: const TextStyle(fontSize: 13),
                    maxLines: 1,
                    overflow: TextOverflow.ellipsis,
                  ),
                  onTap: () => onPick(name),
                );
              },
            ),
          ),
        ],
      ),
    );
  }
}

/// Bottom-sheet filter panel. Pops a result map on Apply.
///
/// Every key maps to a parameter understood by the backend
/// `JobSearchService::search`.
class _FilterSheet extends StatefulWidget {
  const _FilterSheet({
    required this.location,
    required this.jobTypes,
    required this.selectedJobTypes,
    required this.workModes,
    required this.selectedWorkModes,
    required this.categories,
    required this.selectedCategories,
    required this.qualifications,
    required this.experienceLevels,
    required this.countries,
    required this.states,
    required this.cities,
    required this.remoteOnly,
    required this.fresherOnly,
    required this.sort,
    required this.sortOptions,
    required this.experienceLevelId,
    required this.qualificationId,
    required this.countryId,
    required this.stateId,
    required this.cityId,
    required this.salaryMin,
    required this.salaryMax,
    required this.postedWithin,
    required this.postedOptions,
  });

  final String location;
  final List<dynamic> jobTypes;
  final Set<int> selectedJobTypes;
  final List<dynamic> workModes;
  final Set<int> selectedWorkModes;
  final List<dynamic> categories;
  final Set<int> selectedCategories;
  final List<dynamic> qualifications;
  final List<dynamic> experienceLevels;
  final List<dynamic> countries;
  final List<dynamic> states;
  final List<dynamic> cities;
  final bool remoteOnly;
  final bool fresherOnly;
  final String sort;
  final Map<String, String> sortOptions;
  final int? experienceLevelId;
  final int? qualificationId;
  final int? countryId;
  final int? stateId;
  final int? cityId;
  final double? salaryMin;
  final double? salaryMax;
  final int? postedWithin;
  final Map<int, String> postedOptions;

  @override
  State<_FilterSheet> createState() => _FilterSheetState();
}

class _FilterSheetState extends State<_FilterSheet> {
  late final TextEditingController _locationCtrl;
  late final TextEditingController _salaryMinCtrl;
  late final TextEditingController _salaryMaxCtrl;
  late final Set<int> _jobTypes;
  late final Set<int> _workModes;
  late final Set<int> _categories;
  late bool _remoteOnly;
  late bool _fresherOnly;
  late String _sort;
  int? _experienceLevelId;
  int? _qualificationId;
  int? _countryId;
  int? _stateId;
  int? _cityId;
  int? _postedWithin;

  List<dynamic> get _statesForCountry => widget.states
      .where((s) => _countryId == null || s['country_id'] == _countryId)
      .toList();

  List<dynamic> get _citiesForState => widget.cities
      .where((c) => _stateId == null || c['state_id'] == _stateId)
      .toList();

  @override
  void initState() {
    super.initState();
    _locationCtrl = TextEditingController(text: widget.location);
    _salaryMinCtrl = TextEditingController(
      text: widget.salaryMin?.toStringAsFixed(0) ?? '',
    );
    _salaryMaxCtrl = TextEditingController(
      text: widget.salaryMax?.toStringAsFixed(0) ?? '',
    );
    _jobTypes = Set.of(widget.selectedJobTypes);
    _workModes = Set.of(widget.selectedWorkModes);
    _categories = Set.of(widget.selectedCategories);
    _remoteOnly = widget.remoteOnly;
    _fresherOnly = widget.fresherOnly;
    _sort = widget.sort;
    _experienceLevelId = widget.experienceLevelId;
    _qualificationId = widget.qualificationId;
    _countryId = widget.countryId;
    _stateId = widget.stateId;
    _cityId = widget.cityId;
    _postedWithin = widget.postedWithin;
  }

  @override
  void dispose() {
    _locationCtrl.dispose();
    _salaryMinCtrl.dispose();
    _salaryMaxCtrl.dispose();
    super.dispose();
  }

  double? _parseSalary(TextEditingController c) {
    final v = double.tryParse(c.text.trim());
    return (v != null && v > 0) ? v : null;
  }

  void _apply() {
    Navigator.of(context).pop({
      'location': _locationCtrl.text.trim(),
      'jobTypes': Set.of(_jobTypes),
      'workModes': Set.of(_workModes),
      'categories': Set.of(_categories),
      'remoteOnly': _remoteOnly,
      'fresherOnly': _fresherOnly,
      'sort': _sort,
      'experienceLevelId': _experienceLevelId,
      'qualificationId': _qualificationId,
      'countryId': _countryId,
      'stateId': _stateId,
      'cityId': _cityId,
      'salaryMin': _parseSalary(_salaryMinCtrl),
      'salaryMax': _parseSalary(_salaryMaxCtrl),
      'postedWithin': _postedWithin,
    });
  }

  void _reset() {
    setState(() {
      _locationCtrl.clear();
      _salaryMinCtrl.clear();
      _salaryMaxCtrl.clear();
      _jobTypes.clear();
      _workModes.clear();
      _categories.clear();
      _remoteOnly = false;
      _fresherOnly = false;
      _sort = 'relevance';
      _experienceLevelId = null;
      _qualificationId = null;
      _countryId = null;
      _stateId = null;
      _cityId = null;
      _postedWithin = null;
    });
  }

  @override
  Widget build(BuildContext context) {
    final bottom = MediaQuery.of(context).viewInsets.bottom;
    return Padding(
      padding: EdgeInsets.only(bottom: bottom),
      child: DraggableScrollableSheet(
        expand: false,
        initialChildSize: 0.75,
        maxChildSize: 0.92,
        builder: (context, scroll) => ListView(
          controller: scroll,
          padding: const EdgeInsets.fromLTRB(20, 0, 20, 20),
          children: [
            const Text(
              'Filters',
              style: TextStyle(fontSize: 18, fontWeight: FontWeight.w800),
            ),
            const SizedBox(height: 16),
            AppTextField(
              controller: _locationCtrl,
              label: 'Location',
              hint: 'City, state or country',
              prefixIcon: Icons.place_outlined,
            ),
            const SizedBox(height: 16),

            // ── Category ──────────────────────────────────────────
            if (widget.categories.isNotEmpty) ...[
              const Text(
                'Category',
                style: TextStyle(fontSize: 14, fontWeight: FontWeight.w700),
              ),
              const SizedBox(height: 8),
              Wrap(
                spacing: 8,
                runSpacing: 8,
                children: widget.categories.map((c) {
                  final id = (c['id'] as num).toInt();
                  final name = c['name']?.toString() ?? '';
                  return FilterChip(
                    label: Text(name),
                    selected: _categories.contains(id),
                    onSelected: (sel) => setState(
                      () => sel ? _categories.add(id) : _categories.remove(id),
                    ),
                  );
                }).toList(),
              ),
              const SizedBox(height: 16),
            ],

            // ── Job type ──────────────────────────────────────────
            const Text(
              'Job type',
              style: TextStyle(fontSize: 14, fontWeight: FontWeight.w700),
            ),
            const SizedBox(height: 8),
            Wrap(
              spacing: 8,
              runSpacing: 8,
              children: widget.jobTypes.map((t) {
                final id = (t['id'] as num).toInt();
                final name = t['name']?.toString() ?? '';
                return FilterChip(
                  label: Text(name),
                  selected: _jobTypes.contains(id),
                  onSelected: (sel) => setState(
                    () => sel ? _jobTypes.add(id) : _jobTypes.remove(id),
                  ),
                );
              }).toList(),
            ),
            const SizedBox(height: 16),

            // ── Work mode ─────────────────────────────────────────
            const Text(
              'Work mode',
              style: TextStyle(fontSize: 14, fontWeight: FontWeight.w700),
            ),
            const SizedBox(height: 8),
            Wrap(
              spacing: 8,
              runSpacing: 8,
              children: widget.workModes.map((m) {
                final id = (m['id'] as num).toInt();
                final name = m['name']?.toString() ?? '';
                return FilterChip(
                  label: Text(name),
                  selected: _workModes.contains(id),
                  onSelected: (sel) => setState(
                    () => sel ? _workModes.add(id) : _workModes.remove(id),
                  ),
                );
              }).toList(),
            ),
            const SizedBox(height: 16),

            // ── Experience / qualification ────────────────────────
            if (widget.experienceLevels.isNotEmpty)
              _dropdown<int>(
                label: 'Experience level',
                value: _experienceLevelId,
                items: widget.experienceLevels,
                onChanged: (v) => setState(() => _experienceLevelId = v),
              ),
            if (widget.qualifications.isNotEmpty) ...[
              const SizedBox(height: 12),
              _dropdown<int>(
                label: 'Qualification',
                value: _qualificationId,
                items: widget.qualifications,
                onChanged: (v) => setState(() => _qualificationId = v),
              ),
            ],
            const SizedBox(height: 16),

            // ── Country / state / city ────────────────────────────
            if (widget.countries.isNotEmpty ||
                widget.states.isNotEmpty ||
                widget.cities.isNotEmpty) ...[
              const Text(
                'Location (structured)',
                style: TextStyle(fontSize: 14, fontWeight: FontWeight.w700),
              ),
              const SizedBox(height: 8),
              if (widget.countries.isNotEmpty)
                _dropdown<int>(
                  label: 'Country',
                  value: _countryId,
                  items: widget.countries,
                  onChanged: (v) => setState(() {
                    _countryId = v;
                    if (_stateId != null &&
                        !widget.states.any(
                          (s) =>
                              s['id'] == _stateId &&
                              (v == null || s['country_id'] == v),
                        )) {
                      _stateId = null;
                      _cityId = null;
                    }
                  }),
                ),
              if (_statesForCountry.isNotEmpty) ...[
                const SizedBox(height: 12),
                _dropdown<int>(
                  label: 'State',
                  value: _stateId,
                  items: _statesForCountry,
                  onChanged: (v) => setState(() {
                    _stateId = v;
                    if (_cityId != null &&
                        !widget.cities.any(
                          (c) => c['id'] == _cityId && c['state_id'] == v,
                        )) {
                      _cityId = null;
                    }
                  }),
                ),
              ],
              if (_citiesForState.isNotEmpty) ...[
                const SizedBox(height: 12),
                _dropdown<int>(
                  label: 'City',
                  value: _cityId,
                  items: _citiesForState,
                  onChanged: (v) => setState(() => _cityId = v),
                ),
              ],
              const SizedBox(height: 16),
            ],

            // ── Salary range ──────────────────────────────────────
            const Text(
              'Salary range (annual)',
              style: TextStyle(fontSize: 14, fontWeight: FontWeight.w700),
            ),
            const SizedBox(height: 8),
            Row(
              children: [
                Expanded(
                  child: AppTextField(
                    controller: _salaryMinCtrl,
                    label: 'Min',
                    hint: 'e.g. 300000',
                    keyboardType: TextInputType.number,
                  ),
                ),
                const SizedBox(width: 12),
                Expanded(
                  child: AppTextField(
                    controller: _salaryMaxCtrl,
                    label: 'Max',
                    hint: 'e.g. 800000',
                    keyboardType: TextInputType.number,
                  ),
                ),
              ],
            ),
            const SizedBox(height: 16),

            // ── Date posted ───────────────────────────────────────
            const Text(
              'Date posted',
              style: TextStyle(fontSize: 14, fontWeight: FontWeight.w700),
            ),
            const SizedBox(height: 8),
            Wrap(
              spacing: 8,
              runSpacing: 8,
              children: [
                ChoiceChip(
                  label: const Text('Any time'),
                  selected: _postedWithin == null,
                  onSelected: (_) => setState(() => _postedWithin = null),
                ),
                ...widget.postedOptions.entries.map(
                  (e) => ChoiceChip(
                    label: Text(e.value),
                    selected: _postedWithin == e.key,
                    onSelected: (_) => setState(() => _postedWithin = e.key),
                  ),
                ),
              ],
            ),
            const SizedBox(height: 16),

            SwitchListTile(
              contentPadding: EdgeInsets.zero,
              title: const Text('Remote only', style: TextStyle(fontSize: 14)),
              value: _remoteOnly,
              onChanged: (v) => setState(() => _remoteOnly = v),
            ),
            SwitchListTile(
              contentPadding: EdgeInsets.zero,
              title: const Text(
                'Fresher friendly',
                style: TextStyle(fontSize: 14),
              ),
              value: _fresherOnly,
              onChanged: (v) => setState(() => _fresherOnly = v),
            ),
            const SizedBox(height: 8),
            const Text(
              'Sort by',
              style: TextStyle(fontSize: 14, fontWeight: FontWeight.w700),
            ),
            const SizedBox(height: 8),
            Wrap(
              spacing: 8,
              runSpacing: 8,
              children: widget.sortOptions.entries
                  .map(
                    (e) => ChoiceChip(
                      label: Text(e.value),
                      selected: _sort == e.key,
                      onSelected: (_) => setState(() => _sort = e.key),
                    ),
                  )
                  .toList(),
            ),
            const SizedBox(height: 24),
            Row(
              children: [
                Expanded(
                  child: AppButton(
                    label: 'Reset',
                    outline: true,
                    onPressed: _reset,
                  ),
                ),
                const SizedBox(width: 12),
                Expanded(
                  flex: 2,
                  child: AppButton(label: 'Apply filters', onPressed: _apply),
                ),
              ],
            ),
          ],
        ),
      ),
    );
  }

  Widget _dropdown<T>({
    required String label,
    required T? value,
    required List<dynamic> items,
    required ValueChanged<T?> onChanged,
  }) {
    return DropdownButtonFormField<T>(
      initialValue: value,
      isExpanded: true,
      decoration: InputDecoration(labelText: label, isDense: true),
      items: [
        DropdownMenuItem<T>(
          child: Text('Any', style: TextStyle(color: AppColors.textSecondary)),
        ),
        ...items.map((e) {
          final id = (e['id'] as num).toInt();
          return DropdownMenuItem<T>(
            value: id as T,
            child: Text(
              e['name']?.toString() ?? '',
              maxLines: 1,
              overflow: TextOverflow.ellipsis,
            ),
          );
        }),
      ],
      onChanged: onChanged,
    );
  }
}
