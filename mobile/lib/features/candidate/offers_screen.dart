import 'package:flutter/material.dart';
import 'package:provider/provider.dart';

import '../../core/auth/auth_state.dart';
import '../../core/theme/app_theme.dart';
import '../../core/widgets/app_widgets.dart';
import 'candidate_widgets.dart';

/// Paginated list of job offers with accept/decline actions.
///
/// Endpoint: GET `candidate/offers` → `{items:[...], pagination:{...}}`.
/// Respond: POST `candidate/offers/{id}/respond` `{action, note?}`.
class CandidateOffersScreen extends StatefulWidget {
  const CandidateOffersScreen({super.key});

  @override
  State<CandidateOffersScreen> createState() => _CandidateOffersScreenState();
}

class _CandidateOffersScreenState extends State<CandidateOffersScreen> {
  final List<Map<String, dynamic>> _items = [];
  Map<String, dynamic> _pagination = {};
  Object? _error;
  bool _loading = true;
  bool _loadingMore = false;
  final Set<String> _responding = {};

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
          'candidate/offers',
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

  bool _isPending(Map<String, dynamic> offer) =>
      (offer['status'] ?? '').toString() == 'sent';

  Future<void> _respond(Map<String, dynamic> offer, String action) async {
    final id = offer['id'];
    if (id == null) return;
    final key = '${id}_$action';

    final noteController = TextEditingController();
    final confirmed = await showDialog<bool>(
      context: context,
      builder: (ctx) => AlertDialog(
        title: Text(action == 'accept' ? 'Accept offer?' : 'Decline offer?'),
        content: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            Text(
              action == 'accept'
                  ? 'Confirm that you accept this offer.'
                  : 'Confirm that you decline this offer.',
            ),
            const SizedBox(height: 12),
            TextField(
              controller: noteController,
              maxLines: 2,
              decoration: const InputDecoration(
                labelText: 'Note (optional)',
                hintText: 'Add a message for the employer',
              ),
            ),
          ],
        ),
        actions: [
          TextButton(
            onPressed: () => Navigator.pop(ctx, false),
            child: const Text('Cancel'),
          ),
          TextButton(
            onPressed: () => Navigator.pop(ctx, true),
            child: Text(
              action == 'accept' ? 'Accept' : 'Decline',
              style: TextStyle(
                color: action == 'accept'
                    ? AppColors.success
                    : AppColors.danger,
              ),
            ),
          ),
        ],
      ),
    );
    if (confirmed != true || !mounted) return;

    setState(() => _responding.add(key));
    try {
      final note = noteController.text.trim();
      await context.read<AuthState>().api.post('candidate/offers/$id/respond', {
        'action': action,
        if (note.isNotEmpty) 'note': note,
      }, token: context.read<AuthState>().token);
      if (!mounted) return;
      showSuccess(
        context,
        action == 'accept' ? 'Offer accepted.' : 'Offer declined.',
      );
      _load(reset: true);
    } catch (e) {
      if (mounted) showApiError(context, e);
    } finally {
      if (mounted) setState(() => _responding.remove(key));
    }
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(title: const Text('Offers')),
      body: _loading
          ? const LoadingView(message: 'Loading offers…')
          : _error != null && _items.isEmpty
          ? ErrorView(error: _error!, onRetry: () => _load(reset: true))
          : RefreshIndicator(
              onRefresh: () => _load(reset: true),
              child: _items.isEmpty
                  ? ListView(
                      children: const [
                        SizedBox(height: 120),
                        EmptyState(
                          icon: Icons.local_offer_outlined,
                          title: 'No offers',
                          message: 'Job offers made to you will show up here.',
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
                        return _offerCard(_items[i]);
                      },
                    ),
            ),
    );
  }

  Widget _offerCard(Map<String, dynamic> offer) {
    final application = asMap(offer['application']);
    final job = asMap(application['job']);
    final company = asMap(job['company']);
    final title = (offer['designation']?.toString().isNotEmpty == true)
        ? offer['designation'].toString()
        : (job['title']?.toString() ?? 'Offer');
    final companyName = company['name']?.toString() ?? '';
    final status = (offer['status'] ?? '').toString();
    final isPending = _isPending(offer);
    final busyAccept = _responding.contains('${offer['id']}_accept');
    final busyDecline = _responding.contains('${offer['id']}_decline');
    final busy = busyAccept || busyDecline;

    final salary = offer['salary'] ?? offer['ctc'] ?? offer['salary_amount'];
    final currency = (offer['currency'] ?? offer['salary_currency'] ?? '')
        .toString();
    final period = (offer['salary_period'] ?? offer['period'] ?? '').toString();
    final joiningDate = offer['joining_date'] ?? offer['start_date'];
    final expiresAt = offer['expires_at'] ?? offer['valid_until'];

    return AppCard(
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              const Icon(
                Icons.local_offer_outlined,
                color: AppColors.success,
                size: 20,
              ),
              const SizedBox(width: 10),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      title,
                      style: const TextStyle(
                        fontWeight: FontWeight.w700,
                        fontSize: 15,
                      ),
                      maxLines: 1,
                      overflow: TextOverflow.ellipsis,
                    ),
                    if (companyName.isNotEmpty)
                      Text(
                        companyName,
                        style: const TextStyle(
                          fontSize: 12,
                          color: AppColors.textSecondary,
                        ),
                      ),
                  ],
                ),
              ),
              StatusBadge(status: status),
            ],
          ),
          if (salary != null) ...[
            const SizedBox(height: 10),
            InfoRow(
              label: 'Compensation',
              value:
                  '$currency ${salary.toString()} ${period.isNotEmpty ? '/ $period' : ''}'
                      .trim(),
            ),
          ],
          if (joiningDate != null)
            InfoRow(label: 'Joining', value: fmtDate(joiningDate)),
          if (expiresAt != null)
            InfoRow(label: 'Expires', value: fmtDate(expiresAt)),
          if ((offer['message']?.toString() ?? '').isNotEmpty) ...[
            const SizedBox(height: 6),
            Text(
              offer['message'].toString(),
              style: const TextStyle(
                fontSize: 13,
                color: AppColors.textSecondary,
                height: 1.35,
              ),
            ),
          ],
          if (isPending) ...[
            const Divider(height: 24),
            Row(
              children: [
                Expanded(
                  child: AppButton(
                    label: 'Decline',
                    outline: true,
                    loading: busyDecline,
                    onPressed: busy ? null : () => _respond(offer, 'decline'),
                  ),
                ),
                const SizedBox(width: 12),
                Expanded(
                  child: AppButton(
                    label: 'Accept',
                    icon: Icons.check,
                    loading: busyAccept,
                    onPressed: busy ? null : () => _respond(offer, 'accept'),
                  ),
                ),
              ],
            ),
          ],
        ],
      ),
    );
  }
}
