import 'package:flutter/material.dart';
import 'package:provider/provider.dart';

import '../../core/auth/auth_state.dart';
import '../../core/theme/app_theme.dart';
import '../../core/widgets/app_widgets.dart';
import '../shared/subscription_checkout.dart';
import 'candidate_widgets.dart';

/// Payments & invoices hub with three tabs:
/// Subscription(s), Payment history, Invoices.
///
/// Endpoints: GET `subscriptions`, GET `payments/history`, GET `invoices`.
class CandidatePaymentsScreen extends StatefulWidget {
  const CandidatePaymentsScreen({super.key});

  @override
  State<CandidatePaymentsScreen> createState() =>
      _CandidatePaymentsScreenState();
}

class _CandidatePaymentsScreenState extends State<CandidatePaymentsScreen> {
  /// Bumped after checkout/invoice flows so all tabs reload their data.
  int _refreshTick = 0;

  void _bumpRefresh() {
    if (mounted) setState(() => _refreshTick++);
  }

  @override
  Widget build(BuildContext context) {
    return DefaultTabController(
      length: 3,
      child: Scaffold(
        appBar: AppBar(
          title: const Text('Payments & invoices'),
          bottom: const TabBar(
            tabs: [
              Tab(text: 'Subscription'),
              Tab(text: 'History'),
              Tab(text: 'Invoices'),
            ],
          ),
        ),
        body: TabBarView(
          children: [
            _SubscriptionsTab(
              refreshTick: _refreshTick,
              onChanged: _bumpRefresh,
            ),
            _PaymentsHistoryTab(refreshTick: _refreshTick),
            _InvoicesTab(refreshTick: _refreshTick, onChanged: _bumpRefresh),
          ],
        ),
      ),
    );
  }
}

/// Shared paginated-list state for the History and Invoices tabs.
abstract class _PaginatedTabState<W extends StatefulWidget> extends State<W> {
  /// When this changes (checkout/invoice flows), the list reloads.
  int get refreshTick => 0;

  /// Optional callback so a tab can ask siblings to refresh after an action.
  VoidCallback? get onChanged => null;

  final List<Map<String, dynamic>> items = [];
  Map<String, dynamic> pagination = {};
  Object? error;
  bool loading = true;
  bool loadingMore = false;

  String get endpoint;

  int get lastPage => (pagination['last_page'] as num?)?.toInt() ?? 1;
  int get currentPage => (pagination['current_page'] as num?)?.toInt() ?? 1;

  @override
  void initState() {
    super.initState();
    load(reset: true);
  }

  int _lastRefreshTick = 0;

  @override
  void didUpdateWidget(covariant W oldWidget) {
    super.didUpdateWidget(oldWidget);
    if (refreshTick != _lastRefreshTick) {
      _lastRefreshTick = refreshTick;
      load(reset: true);
    }
  }

  Future<void> load({bool reset = false}) async {
    final auth = context.read<AuthState>();
    final token = auth.token;
    if (token == null) {
      setState(() {
        loading = false;
        error = Exception('Not signed in.');
      });
      return;
    }
    if (!reset && loadingMore) return;
    if (reset) {
      setState(() {
        loading = true;
        error = null;
        items.clear();
        pagination = {};
      });
    } else {
      setState(() => loadingMore = true);
    }
    try {
      final page = reset ? 1 : currentPage + 1;
      final data = asMap(
        await auth.api.get(
          endpoint,
          query: {'page': page, 'per_page': 15},
          token: token,
        ),
      );
      if (!mounted) return;
      setState(() {
        items.addAll(asMapList(data['items']));
        pagination = asMap(data['pagination']);
        loading = false;
        loadingMore = false;
      });
    } catch (e) {
      if (!mounted) return;
      setState(() {
        error = e;
        loading = false;
        loadingMore = false;
      });
    }
  }

  Widget pagedList({
    required IconData emptyIcon,
    required String emptyTitle,
    required String emptyMessage,
    required String loadingMessage,
    required Widget Function(Map<String, dynamic> item) itemBuilder,
  }) {
    return loading
        ? LoadingView(message: loadingMessage)
        : error != null && items.isEmpty
        ? ErrorView(error: error!, onRetry: () => load(reset: true))
        : RefreshIndicator(
            onRefresh: () => load(reset: true),
            child: items.isEmpty
                ? ListView(
                    children: [
                      const SizedBox(height: 120),
                      EmptyState(
                        icon: emptyIcon,
                        title: emptyTitle,
                        message: emptyMessage,
                      ),
                    ],
                  )
                : ListView.separated(
                    padding: const EdgeInsets.all(16),
                    itemCount: items.length + (currentPage < lastPage ? 1 : 0),
                    separatorBuilder: (_, _) => const SizedBox(height: 10),
                    itemBuilder: (context, i) {
                      if (i >= items.length) {
                        WidgetsBinding.instance.addPostFrameCallback(
                          (_) => load(),
                        );
                        return const Padding(
                          padding: EdgeInsets.all(16),
                          child: Center(child: CircularProgressIndicator()),
                        );
                      }
                      return itemBuilder(items[i]);
                    },
                  ),
          );
  }
}

/// Tab 1: current subscription card + subscription history.
/// Endpoint: GET `subscriptions` → `{subscriptions:[...]}` (or a bare list).
class _SubscriptionsTab extends StatefulWidget {
  const _SubscriptionsTab({this.refreshTick = 0, this.onChanged});

  final int refreshTick;
  final VoidCallback? onChanged;

  @override
  State<_SubscriptionsTab> createState() => _SubscriptionsTabState();
}

class _SubscriptionsTabState extends State<_SubscriptionsTab> {
  List<Map<String, dynamic>> _subs = [];
  Object? _error;
  bool _loading = true;
  int _lastRefreshTick = 0;

  @override
  void initState() {
    super.initState();
    _load();
  }

  @override
  void didUpdateWidget(covariant _SubscriptionsTab oldWidget) {
    super.didUpdateWidget(oldWidget);
    if (widget.refreshTick != _lastRefreshTick) {
      _lastRefreshTick = widget.refreshTick;
      _load();
    }
  }

  Future<void> _openCheckout() async {
    final activated = await Navigator.of(context).push<bool>(
      MaterialPageRoute(
        builder: (_) => const SubscriptionCheckoutScreen(target: 'candidate'),
      ),
    );
    if (activated == true) {
      _load();
      widget.onChanged?.call();
    }
  }

  Future<void> _load() async {
    final auth = context.read<AuthState>();
    final token = auth.token;
    if (token == null) {
      setState(() {
        _loading = false;
        _error = Exception('Not signed in.');
      });
      return;
    }
    setState(() {
      _loading = true;
      _error = null;
    });
    try {
      final data = await auth.api.get('subscriptions', token: token);
      if (!mounted) return;
      // Shape may be `{subscriptions:[...]}`, `{items:[...]}`, or a bare list.
      final List<dynamic> raw;
      if (data is List) {
        raw = data;
      } else {
        final m = asMap(data);
        final rawList = m['subscriptions'] ?? m['items'];
        raw = rawList is List ? rawList : const [];
      }
      setState(() {
        _subs = asMapList(raw);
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

  Map<String, dynamic>? get _current {
    for (final s in _subs) {
      final status = (s['status'] ?? '').toString();
      if (status == 'active' || status == 'trialing') return s;
    }
    return _subs.isNotEmpty ? _subs.first : null;
  }

  @override
  Widget build(BuildContext context) {
    return _loading
        ? const LoadingView(message: 'Loading subscriptions…')
        : _error != null && _subs.isEmpty
        ? ErrorView(error: _error!, onRetry: _load)
        : RefreshIndicator(
            onRefresh: _load,
            child: _subs.isEmpty
                ? ListView(
                    children: [
                      const SizedBox(height: 80),
                      EmptyState(
                        icon: Icons.workspace_premium_outlined,
                        title: 'No subscriptions',
                        message:
                            'Subscriptions you purchase will show up here.',
                        actionLabel: 'Browse plans',
                        onAction: _openCheckout,
                      ),
                    ],
                  )
                : ListView(
                    padding: const EdgeInsets.all(16),
                    children: [
                      AppButton(
                        label: 'Subscribe / upgrade plan',
                        icon: Icons.workspace_premium_outlined,
                        outline: true,
                        onPressed: _openCheckout,
                      ),
                      const SizedBox(height: 16),
                      if (_current != null) ...[
                        _subscriptionCard(_current!),
                        const SizedBox(height: 16),
                        const SectionHeader(title: 'Subscription history'),
                      ],
                      ..._subs.map(_subscriptionRow),
                      const SizedBox(height: 16),
                    ],
                  ),
          );
  }

  String _planName(Map<String, dynamic> sub) =>
      asMap(sub['plan'])['name']?.toString() ??
      sub['plan_name']?.toString() ??
      'Subscription';

  Widget _subscriptionCard(Map<String, dynamic> sub) {
    final status = (sub['status'] ?? '').toString();
    final endsAt = sub['ends_at'] ?? sub['current_period_end'];
    final startsAt = sub['starts_at'] ?? sub['current_period_start'];

    return AppCard(
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              const Icon(
                Icons.workspace_premium,
                color: AppColors.primary,
                size: 22,
              ),
              const SizedBox(width: 10),
              Expanded(
                child: Text(
                  _planName(sub),
                  style: const TextStyle(
                    fontSize: 16,
                    fontWeight: FontWeight.w800,
                  ),
                ),
              ),
              StatusBadge(status: status.isEmpty ? 'active' : status),
            ],
          ),
          const SizedBox(height: 10),
          if (startsAt != null)
            InfoRow(label: 'Started', value: fmtDate(startsAt)),
          if (endsAt != null)
            InfoRow(label: 'Renews/ends', value: fmtDate(endsAt)),
          if ((sub['notes']?.toString() ?? '').isNotEmpty)
            Text(
              sub['notes'].toString(),
              style: const TextStyle(
                fontSize: 12,
                color: AppColors.textSecondary,
              ),
            ),
        ],
      ),
    );
  }

  Widget _subscriptionRow(Map<String, dynamic> sub) {
    final status = (sub['status'] ?? '').toString();
    final date = fmtDate(sub['ends_at'] ?? sub['created_at']);

    return Padding(
      padding: const EdgeInsets.only(bottom: 10),
      child: AppCard(
        padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 12),
        child: Row(
          children: [
            Expanded(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(
                    _planName(sub),
                    style: const TextStyle(
                      fontSize: 14,
                      fontWeight: FontWeight.w600,
                    ),
                  ),
                  if (date.isNotEmpty)
                    Text(
                      date,
                      style: const TextStyle(
                        fontSize: 12,
                        color: AppColors.textSecondary,
                      ),
                    ),
                ],
              ),
            ),
            StatusBadge(status: status.isEmpty ? '—' : status),
          ],
        ),
      ),
    );
  }
}

/// Tab 2: payment history. GET `payments/history` → paginated.
class _PaymentsHistoryTab extends StatefulWidget {
  const _PaymentsHistoryTab({this.refreshTick = 0});

  final int refreshTick;

  @override
  State<_PaymentsHistoryTab> createState() => _PaymentsHistoryTabState();
}

class _PaymentsHistoryTabState extends _PaginatedTabState<_PaymentsHistoryTab> {
  @override
  int get refreshTick => widget.refreshTick;

  @override
  String get endpoint => 'payments/history';

  Future<void> _refund(Map<String, dynamic> payment) async {
    final id = payment['id'];
    if (id == null) return;
    final ok = await requestRefund(context, id.toString());
    if (ok) load(reset: true);
  }

  @override
  Widget build(BuildContext context) {
    return pagedList(
      emptyIcon: Icons.payments_outlined,
      emptyTitle: 'No payments yet',
      emptyMessage: 'Your payment history will show up here.',
      loadingMessage: 'Loading payments…',
      itemBuilder: _paymentRow,
    );
  }

  Widget _paymentRow(Map<String, dynamic> payment) {
    final amount = payment['amount'];
    final currency = (payment['currency'] ?? '').toString();
    final status = (payment['status'] ?? '').toString();
    final date = fmtDate(
      payment['paid_at'] ?? payment['created_at'],
      withTime: true,
    );
    final payable = asMap(payment['payable']);
    final payableTitle =
        payable['title'] ??
        payable['name'] ??
        payable['plan_name'] ??
        payment['description'];

    return AppCard(
      padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 12),
      child: Row(
        children: [
          Container(
            width: 36,
            height: 36,
            decoration: BoxDecoration(
              color: AppColors.success.withValues(alpha: 0.1),
              borderRadius: BorderRadius.circular(10),
            ),
            child: const Icon(
              Icons.payments_outlined,
              color: AppColors.success,
              size: 18,
            ),
          ),
          const SizedBox(width: 12),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  amount == null ? 'Payment' : '$currency ${amount.toString()}',
                  style: const TextStyle(
                    fontSize: 14,
                    fontWeight: FontWeight.w700,
                  ),
                ),
                if (payableTitle != null)
                  Text(
                    payableTitle.toString(),
                    style: const TextStyle(
                      fontSize: 12,
                      color: AppColors.textSecondary,
                    ),
                    maxLines: 1,
                    overflow: TextOverflow.ellipsis,
                  ),
                if (date.isNotEmpty)
                  Text(
                    date,
                    style: const TextStyle(
                      fontSize: 11,
                      color: AppColors.textMuted,
                    ),
                  ),
              ],
            ),
          ),
          if (status == 'paid' && payment['id'] != null)
            IconButton(
              icon: const Icon(
                Icons.undo_rounded,
                size: 20,
                color: AppColors.textSecondary,
              ),
              tooltip: 'Request refund',
              visualDensity: VisualDensity.compact,
              onPressed: () => _refund(payment),
            ),
          StatusBadge(status: status.isEmpty ? '—' : status),
        ],
      ),
    );
  }
}

/// Tab 3: invoices. GET `invoices` → paginated.
class _InvoicesTab extends StatefulWidget {
  const _InvoicesTab({this.refreshTick = 0, this.onChanged});

  final int refreshTick;
  final VoidCallback? onChanged;

  @override
  State<_InvoicesTab> createState() => _InvoicesTabState();
}

class _InvoicesTabState extends _PaginatedTabState<_InvoicesTab> {
  @override
  int get refreshTick => widget.refreshTick;

  @override
  VoidCallback? get onChanged => widget.onChanged;

  @override
  String get endpoint => 'invoices';

  @override
  Widget build(BuildContext context) {
    return pagedList(
      emptyIcon: Icons.receipt_long_outlined,
      emptyTitle: 'No invoices',
      emptyMessage: 'Invoices for your payments will show up here.',
      loadingMessage: 'Loading invoices…',
      itemBuilder: _invoiceRow,
    );
  }

  Widget _invoiceRow(Map<String, dynamic> invoice) {
    final number =
        (invoice['invoice_number'] ??
                invoice['number'] ??
                'INV-${invoice['id'] ?? ''}')
            .toString();
    final total = invoice['total'] ?? invoice['amount'];
    final currency = (invoice['currency'] ?? '').toString();
    final status = (invoice['status'] ?? '').toString();
    final date = fmtDate(invoice['created_at'] ?? invoice['issued_at']);
    final id = invoice['id'];

    return AppCard(
      padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 12),
      onTap: id == null
          ? null
          : () async {
              final changed = await Navigator.of(context).push<bool>(
                MaterialPageRoute(
                  builder: (_) => InvoiceDetailScreen(invoiceId: id),
                ),
              );
              if (changed == true) {
                load(reset: true);
                onChanged?.call();
              }
            },
      child: Row(
        children: [
          Container(
            width: 36,
            height: 36,
            decoration: BoxDecoration(
              color: AppColors.info.withValues(alpha: 0.1),
              borderRadius: BorderRadius.circular(10),
            ),
            child: const Icon(
              Icons.receipt_long_outlined,
              color: AppColors.info,
              size: 18,
            ),
          ),
          const SizedBox(width: 12),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  number,
                  style: const TextStyle(
                    fontSize: 14,
                    fontWeight: FontWeight.w700,
                  ),
                ),
                if (date.isNotEmpty)
                  Text(
                    date,
                    style: const TextStyle(
                      fontSize: 11,
                      color: AppColors.textMuted,
                    ),
                  ),
              ],
            ),
          ),
          Column(
            crossAxisAlignment: CrossAxisAlignment.end,
            children: [
              Text(
                total == null ? '—' : '$currency ${total.toString()}',
                style: const TextStyle(
                  fontSize: 14,
                  fontWeight: FontWeight.w700,
                ),
              ),
              if (status.isNotEmpty) StatusBadge(status: status),
            ],
          ),
          if (id != null)
            const Padding(
              padding: EdgeInsets.only(left: 4),
              child: Icon(
                Icons.chevron_right,
                size: 18,
                color: AppColors.textMuted,
              ),
            ),
        ],
      ),
    );
  }
}
