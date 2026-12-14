import 'package:flutter/material.dart';
import 'package:provider/provider.dart';

import '../../core/auth/auth_state.dart';
import '../../core/theme/app_theme.dart';
import '../../core/widgets/app_widgets.dart';
import 'candidate_widgets.dart';
import 'dashboard_screen.dart';
import '../shared/conversations_screen.dart';

/// Paginated list of the candidate's job applications.
class ApplicationsScreen extends StatefulWidget {
  const ApplicationsScreen({super.key});

  @override
  State<ApplicationsScreen> createState() => _ApplicationsScreenState();
}

class _ApplicationsScreenState extends State<ApplicationsScreen> {
  final List<Map<String, dynamic>> _items = [];
  Map<String, dynamic> _pagination = {};
  Object? _error;
  bool _loading = true;
  bool _loadingMore = false;

  @override
  void initState() {
    super.initState();
    _load(reset: true);
  }

  int get _lastPage => (_pagination['last_page'] as num?)?.toInt() ?? 1;
  int get _currentPage => (_pagination['current_page'] as num?)?.toInt() ?? 1;

  Future<void> _load({bool reset = false}) async {
    final auth = context.read<AuthState>();
    final token = auth.token;
    if (token == null) {
      setState(() {
        _loading = false;
        _error = Exception('Not signed in.');
      });
      return;
    }
    if (!reset && _loadingMore) return;
    if (reset) {
      setState(() {
        _loading = true;
        _error = null;
        _items.clear();
        _pagination = {};
      });
    } else {
      setState(() => _loadingMore = true);
    }
    try {
      final page = reset ? 1 : _currentPage + 1;
      final data = asMap(
        await auth.api.get(
          'candidate/applications',
          query: {'page': page, 'per_page': 15},
          token: token,
        ),
      );
      if (!mounted) return;
      setState(() {
        _items.addAll(asMapList(data['items']));
        _pagination = asMap(data['pagination']);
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

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(title: const Text('My Applications')),
      body: _loading
          ? const LoadingView(message: 'Loading applications…')
          : _error != null && _items.isEmpty
          ? ErrorView(error: _error!, onRetry: () => _load(reset: true))
          : RefreshIndicator(
              onRefresh: () => _load(reset: true),
              child: _items.isEmpty
                  ? ListView(
                      children: const [
                        SizedBox(height: 120),
                        EmptyState(
                          icon: Icons.assignment_outlined,
                          title: 'No applications yet',
                          message: 'Jobs you apply to will show up here.',
                        ),
                      ],
                    )
                  : ListView.separated(
                      padding: const EdgeInsets.all(16),
                      itemCount:
                          _items.length + (_currentPage < _lastPage ? 1 : 0),
                      separatorBuilder: (_, _) => const SizedBox(height: 10),
                      itemBuilder: (context, i) {
                        if (i >= _items.length) {
                          // Trigger next page load lazily.
                          WidgetsBinding.instance.addPostFrameCallback(
                            (_) => _load(),
                          );
                          return const Padding(
                            padding: EdgeInsets.all(16),
                            child: Center(child: CircularProgressIndicator()),
                          );
                        }
                        return ApplicationTile(application: _items[i]);
                      },
                    ),
            ),
    );
  }
}

/// Full application detail: status timeline, interviews, offers, answers.
class ApplicationDetailScreen extends StatefulWidget {
  const ApplicationDetailScreen({super.key, required this.id});

  final String id;

  @override
  State<ApplicationDetailScreen> createState() =>
      _ApplicationDetailScreenState();
}

class _ApplicationDetailScreenState extends State<ApplicationDetailScreen> {
  Map<String, dynamic>? _application;
  Object? _error;
  bool _loading = true;
  bool _withdrawing = false;

  @override
  void initState() {
    super.initState();
    _load();
  }

  Future<void> _load() async {
    final auth = context.read<AuthState>();
    final token = auth.token;
    if (token == null) return;
    setState(() {
      _loading = true;
      _error = null;
    });
    try {
      final data = asMap(
        await auth.api.get('candidate/applications/${widget.id}', token: token),
      );
      if (!mounted) return;
      setState(() {
        _application = asMap(data['application']);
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

  bool get _canWithdraw {
    final status = (_application?['status'] ?? '').toString();
    return status == 'applied' || status == 'in_review';
  }

  /// The application detail payload embeds the full `job` model, which
  /// carries `posted_by` — the employer's user id for `POST conversations`.
  int? get _employerUserId {
    final job = asMap(_application?['job']);
    for (final key in ['posted_by', 'posted_by_id', 'employer_id']) {
      final v = job[key];
      final id = v is int ? v : int.tryParse('$v');
      if (id != null) return id;
    }
    return null;
  }

  Future<void> _messageEmployer() async {
    final id = _employerUserId;
    if (id == null) return;
    final job = asMap(_application?['job']);
    // `company` is a map in the detail payload; tolerate a plain name too.
    final companyRaw = job['company'];
    final companyName = companyRaw is Map
        ? asMap(companyRaw)['name']?.toString() ?? ''
        : companyRaw?.toString() ?? '';
    final title = companyName.isNotEmpty
        ? companyName
        : job['title']?.toString();
    await startConversationWithUser(context, userId: id, title: title);
  }

  Future<void> _withdraw() async {
    final confirmed = await showDialog<bool>(
      context: context,
      builder: (ctx) => AlertDialog(
        title: const Text('Withdraw application?'),
        content: const Text(
          'This will withdraw your application. This action cannot be undone.',
        ),
        actions: [
          TextButton(
            onPressed: () => Navigator.pop(ctx, false),
            child: const Text('Cancel'),
          ),
          TextButton(
            onPressed: () => Navigator.pop(ctx, true),
            child: const Text(
              'Withdraw',
              style: TextStyle(color: AppColors.danger),
            ),
          ),
        ],
      ),
    );
    if (confirmed != true || !mounted) return;

    setState(() => _withdrawing = true);
    try {
      await context.read<AuthState>().api.post(
        'candidate/applications/${widget.id}/withdraw',
        const {},
        token: context.read<AuthState>().token,
      );
      if (!mounted) return;
      showSuccess(context, 'Application withdrawn.');
      _load();
    } catch (e) {
      if (mounted) showApiError(context, e);
    } finally {
      if (mounted) setState(() => _withdrawing = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final app = _application;
    return Scaffold(
      appBar: AppBar(title: const Text('Application')),
      body: _loading
          ? const LoadingView()
          : _error != null
          ? ErrorView(error: _error!, onRetry: _load)
          : app == null
          ? const EmptyState(icon: Icons.error_outline, title: 'Not found')
          : RefreshIndicator(
              onRefresh: _load,
              child: ListView(
                padding: const EdgeInsets.all(16),
                children: [
                  _header(app),
                  const SizedBox(height: 16),
                  _section('Status history', _statusHistory(app)),
                  _section('Interviews', _interviews(app)),
                  _section('Offers', _offers(app)),
                  _section('Your answers', _answers(app)),
                  const SizedBox(height: 24),
                ],
              ),
            ),
      bottomNavigationBar:
          (_canWithdraw && app != null && !_loading) || _employerUserId != null
          ? SafeArea(
              child: Padding(
                padding: const EdgeInsets.all(16),
                child: Column(
                  mainAxisSize: MainAxisSize.min,
                  children: [
                    if (_employerUserId != null)
                      Padding(
                        padding: const EdgeInsets.only(bottom: 10),
                        child: AppButton(
                          label: 'Message employer',
                          icon: Icons.chat_bubble_outline,
                          outline: true,
                          onPressed: _messageEmployer,
                        ),
                      ),
                    if (_canWithdraw && app != null && !_loading)
                      AppButton(
                        label: 'Withdraw application',
                        outline: true,
                        loading: _withdrawing,
                        onPressed: _withdraw,
                      ),
                  ],
                ),
              ),
            )
          : null,
    );
  }

  Widget _header(Map<String, dynamic> app) {
    final job = asMap(app['job']);
    final company = asMap(job['company']);
    final jobType = asMap(job['job_type']);
    final companyName = company['name']?.toString() ?? '';
    final jobTitle = job['title']?.toString() ?? 'Application';

    return AppCard(
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              AppAvatar(
                name: companyName.isNotEmpty ? companyName : jobTitle,
                imageUrl: company['logo']?.toString(),
              ),
              const SizedBox(width: 12),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      jobTitle,
                      style: const TextStyle(
                        fontSize: 16,
                        fontWeight: FontWeight.w700,
                      ),
                    ),
                    if (companyName.isNotEmpty)
                      Text(
                        companyName,
                        style: const TextStyle(
                          fontSize: 13,
                          color: AppColors.textSecondary,
                        ),
                      ),
                  ],
                ),
              ),
              StatusBadge(status: (app['status'] ?? '').toString()),
            ],
          ),
          const Divider(height: 24),
          InfoRow(label: 'Applied on', value: fmtDate(app['applied_at'])),
          if (jobType['name'] != null)
            InfoRow(label: 'Job type', value: jobType['name'].toString()),
          if (job['location'] != null)
            InfoRow(label: 'Location', value: job['location'].toString()),
          if (app['expected_salary'] != null)
            InfoRow(
              label: 'Expected salary',
              value: app['expected_salary'].toString(),
            ),
          if ((app['cover_letter']?.toString() ?? '').isNotEmpty) ...[
            const SizedBox(height: 8),
            const Text(
              'Cover letter',
              style: TextStyle(
                fontWeight: FontWeight.w600,
                color: AppColors.textSecondary,
                fontSize: 13,
              ),
            ),
            const SizedBox(height: 4),
            Text(
              app['cover_letter'].toString(),
              style: const TextStyle(fontSize: 13, height: 1.4),
            ),
          ],
        ],
      ),
    );
  }

  Widget _section(String title, Widget child) {
    return Padding(
      padding: const EdgeInsets.only(bottom: 16),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          SectionHeader(title: title),
          child,
        ],
      ),
    );
  }

  Widget _emptySection(String text) {
    return AppCard(
      child: Text(
        text,
        style: const TextStyle(color: AppColors.textSecondary, fontSize: 13),
      ),
    );
  }

  Widget _statusHistory(Map<String, dynamic> app) {
    final history = asMapList(app['status_histories']);
    if (history.isEmpty) return _emptySection('No status updates yet.');
    return AppCard(
      padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 8),
      child: Column(
        children: history.map((h) {
          final status = (h['status'] ?? h['to_status'] ?? '').toString();
          final changedAt = fmtDate(
            h['changed_at'] ?? h['created_at'],
            withTime: true,
          );
          return Padding(
            padding: const EdgeInsets.symmetric(vertical: 8),
            child: Row(
              children: [
                StatusBadge(status: status),
                const SizedBox(width: 10),
                Expanded(
                  child: Text(
                    changedAt,
                    style: const TextStyle(
                      fontSize: 12,
                      color: AppColors.textSecondary,
                    ),
                  ),
                ),
              ],
            ),
          );
        }).toList(),
      ),
    );
  }

  Widget _interviews(Map<String, dynamic> app) {
    final interviews = asMapList(app['interviews']);
    if (interviews.isEmpty) return _emptySection('No interviews scheduled.');
    return Column(
      children: interviews.map((i) {
        return Padding(
          padding: const EdgeInsets.only(bottom: 10),
          child: AppCard(
            child: Row(
              children: [
                const Icon(Icons.event, color: AppColors.primary),
                const SizedBox(width: 12),
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(
                        i['title']?.toString() ?? 'Interview',
                        style: const TextStyle(
                          fontWeight: FontWeight.w700,
                          fontSize: 14,
                        ),
                      ),
                      if (i['type'] != null)
                        Text(
                          i['type'].toString(),
                          style: const TextStyle(
                            fontSize: 12,
                            color: AppColors.textSecondary,
                          ),
                        ),
                      Text(
                        fmtDate(i['scheduled_at'], withTime: true),
                        style: const TextStyle(
                          fontSize: 12,
                          color: AppColors.info,
                        ),
                      ),
                      if ((i['meeting_link']?.toString() ?? '').isNotEmpty)
                        Text(
                          i['meeting_link'].toString(),
                          style: const TextStyle(
                            fontSize: 11,
                            color: AppColors.secondary,
                          ),
                        ),
                    ],
                  ),
                ),
                StatusBadge(status: (i['status'] ?? '').toString()),
              ],
            ),
          ),
        );
      }).toList(),
    );
  }

  Widget _offers(Map<String, dynamic> app) {
    final offers = asMapList(app['offers']);
    if (offers.isEmpty) return _emptySection('No offers yet.');
    return Column(
      children: offers.map((o) {
        return Padding(
          padding: const EdgeInsets.only(bottom: 10),
          child: AppCard(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Row(
                  children: [
                    const Icon(
                      Icons.local_offer_outlined,
                      color: AppColors.success,
                    ),
                    const SizedBox(width: 8),
                    Expanded(
                      child: Text(
                        o['designation']?.toString() ?? 'Offer',
                        style: const TextStyle(
                          fontWeight: FontWeight.w700,
                          fontSize: 14,
                        ),
                      ),
                    ),
                    StatusBadge(status: (o['status'] ?? '').toString()),
                  ],
                ),
                if (o['salary'] != null)
                  Padding(
                    padding: const EdgeInsets.only(top: 6),
                    child: InfoRow(
                      label: 'Salary',
                      value:
                          '${o['salary']} ${o['salary_currency'] ?? ''} ${o['salary_period'] ?? ''}'
                              .trim(),
                    ),
                  ),
                if (o['joining_date'] != null)
                  InfoRow(label: 'Joining', value: fmtDate(o['joining_date'])),
              ],
            ),
          ),
        );
      }).toList(),
    );
  }

  Widget _answers(Map<String, dynamic> app) {
    final answers = asMapList(app['answers']);
    if (answers.isEmpty) return _emptySection('No screening answers.');
    return AppCard(
      padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 8),
      child: Column(
        children: answers.map((a) {
          final question = asMap(a['question']);
          final qText =
              question['question'] ??
              question['title'] ??
              question['text'] ??
              'Question';
          final answer = a['answer']?.toString() ?? '';
          return Padding(
            padding: const EdgeInsets.symmetric(vertical: 8),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  qText.toString(),
                  style: const TextStyle(
                    fontWeight: FontWeight.w600,
                    fontSize: 13,
                  ),
                ),
                const SizedBox(height: 2),
                Text(
                  answer,
                  style: const TextStyle(
                    fontSize: 13,
                    color: AppColors.textSecondary,
                    height: 1.35,
                  ),
                ),
              ],
            ),
          );
        }).toList(),
      ),
    );
  }
}
