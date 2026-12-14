import 'package:flutter/material.dart';
import 'package:provider/provider.dart';

import '../../core/auth/auth_state.dart';
import '../../core/widgets/app_widgets.dart';
import 'candidate_widgets.dart';

/// Paginated list of saved/bookmarked jobs.
class SavedJobsScreen extends StatefulWidget {
  const SavedJobsScreen({super.key});

  @override
  State<SavedJobsScreen> createState() => _SavedJobsScreenState();
}

class _SavedJobsScreenState extends State<SavedJobsScreen> {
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
          'candidate/saved-jobs',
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
      appBar: AppBar(title: const Text('Saved jobs')),
      body: _loading
          ? const LoadingView(message: 'Loading saved jobs…')
          : _error != null && _items.isEmpty
          ? ErrorView(error: _error!, onRetry: () => _load(reset: true))
          : RefreshIndicator(
              onRefresh: () => _load(reset: true),
              child: _items.isEmpty
                  ? ListView(
                      children: const [
                        SizedBox(height: 120),
                        EmptyState(
                          icon: Icons.bookmark_border,
                          title: 'No saved jobs',
                          message:
                              'Tap the bookmark icon on a job to save it here.',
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
                        return CandidateJobCard(job: _items[i]);
                      },
                    ),
            ),
    );
  }
}
