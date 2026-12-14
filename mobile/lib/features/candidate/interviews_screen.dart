import 'package:flutter/material.dart';
import 'package:provider/provider.dart';

import '../../core/auth/auth_state.dart';
import '../../core/theme/app_theme.dart';
import '../../core/widgets/app_widgets.dart';
import 'candidate_widgets.dart';

/// Paginated list of the candidate's scheduled interviews.
///
/// Endpoint: GET `candidate/interviews` → `{items:[...], pagination:{...}}`.
/// Each interview may carry `application.job.title` + `application.job.company.name`.
class CandidateInterviewsScreen extends StatefulWidget {
  const CandidateInterviewsScreen({super.key});

  @override
  State<CandidateInterviewsScreen> createState() =>
      _CandidateInterviewsScreenState();
}

class _CandidateInterviewsScreenState extends State<CandidateInterviewsScreen> {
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
          'candidate/interviews',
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
      appBar: AppBar(title: const Text('Interviews')),
      body: _loading
          ? const LoadingView(message: 'Loading interviews…')
          : _error != null && _items.isEmpty
          ? ErrorView(error: _error!, onRetry: () => _load(reset: true))
          : RefreshIndicator(
              onRefresh: () => _load(reset: true),
              child: _items.isEmpty
                  ? ListView(
                      children: const [
                        SizedBox(height: 120),
                        EmptyState(
                          icon: Icons.event_available_outlined,
                          title: 'No interviews',
                          message: 'Interviews scheduled for your applications will show up here.',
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
                          WidgetsBinding.instance.addPostFrameCallback(
                            (_) => _load(),
                          );
                          return const Padding(
                            padding: EdgeInsets.all(16),
                            child: Center(child: CircularProgressIndicator()),
                          );
                        }
                        return _interviewCard(_items[i]);
                      },
                    ),
            ),
    );
  }

  Widget _interviewCard(Map<String, dynamic> interview) {
    final application = asMap(interview['application']);
    final job = asMap(application['job']);
    final company = asMap(job['company']);
    final jobTitle = job['title']?.toString() ?? '';
    final companyName = company['name']?.toString() ?? '';

    final title = (interview['title']?.toString() ?? '').isNotEmpty
        ? interview['title'].toString()
        : (jobTitle.isNotEmpty ? jobTitle : 'Interview');
    final status = (interview['status'] ?? '').toString();
    final mode =
        (interview['mode'] ?? interview['type'] ?? interview['interview_type'])
            ?.toString();
    final duration = interview['duration_minutes'];
    final meetingLink =
        (interview['meeting_link'] ?? interview['location'] ?? '').toString();

    return AppCard(
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Container(
            width: 40,
            height: 40,
            decoration: BoxDecoration(
              color: AppColors.primary.withValues(alpha: 0.1),
              borderRadius: BorderRadius.circular(10),
            ),
            child: const Icon(Icons.event, color: AppColors.primary, size: 20),
          ),
          const SizedBox(width: 12),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Row(
                  children: [
                    Expanded(
                      child: Text(
                        title,
                        style: const TextStyle(
                          fontWeight: FontWeight.w700,
                          fontSize: 14,
                        ),
                        maxLines: 1,
                        overflow: TextOverflow.ellipsis,
                      ),
                    ),
                    if (status.isNotEmpty) StatusBadge(status: status),
                  ],
                ),
                if (companyName.isNotEmpty)
                  Padding(
                    padding: const EdgeInsets.only(top: 2),
                    child: Text(
                      companyName,
                      style: const TextStyle(
                        fontSize: 12,
                        color: AppColors.textSecondary,
                      ),
                    ),
                  ),
                const SizedBox(height: 6),
                Wrap(
                  spacing: 12,
                  runSpacing: 4,
                  children: [
                    if (interview['scheduled_at'] != null)
                      _meta(
                        Icons.schedule,
                        fmtDate(interview['scheduled_at'], withTime: true),
                      ),
                    if (duration != null)
                      _meta(Icons.timelapse, '$duration min'),
                    if (mode != null && mode.isNotEmpty)
                      _meta(Icons.videocam_outlined, mode),
                  ],
                ),
                if (meetingLink.isNotEmpty)
                  Padding(
                    padding: const EdgeInsets.only(top: 6),
                    child: Text(
                      meetingLink,
                      style: const TextStyle(
                        fontSize: 12,
                        color: AppColors.secondary,
                        decoration: TextDecoration.underline,
                      ),
                    ),
                  ),
              ],
            ),
          ),
        ],
      ),
    );
  }

  Widget _meta(IconData icon, String text) {
    return Row(
      mainAxisSize: MainAxisSize.min,
      children: [
        Icon(icon, size: 13, color: AppColors.textMuted),
        const SizedBox(width: 4),
        Text(
          text,
          style: const TextStyle(fontSize: 12, color: AppColors.textSecondary),
        ),
      ],
    );
  }
}
