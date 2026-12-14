import 'package:flutter/material.dart';
import 'package:provider/provider.dart';

import '../../core/auth/auth_state.dart';
import '../../core/theme/app_theme.dart';
import '../../core/widgets/app_widgets.dart';
import '../candidate/candidate_widgets.dart';
import '../shared/subscription_checkout.dart';

/// Payments & invoices: subscription summary plus paginated payment and
/// invoice history (`GET payments/history`, `GET invoices`).
class EmployerPaymentsScreen extends StatefulWidget {
  const EmployerPaymentsScreen({super.key});

  @override
  State<EmployerPaymentsScreen> createState() => _EmployerPaymentsScreenState();
}

class _EmployerPaymentsScreenState extends State<EmployerPaymentsScreen>
    with SingleTickerProviderStateMixin {
  late final TabController _tabController;

  /// Bumped after checkout/invoice flows so all tabs reload their data.
  int _refreshTick = 0;

  @override
  void initState() {
    super.initState();
    _tabController = TabController(length: 3, vsync: this);
  }

  void _bumpRefresh() {
    if (mounted) setState(() => _refreshTick++);
  }

  Future<void> _openInvoice(Map<String, dynamic> record) async {
    final id = record['id'];
    if (id == null) return;
    final changed = await Navigator.of(context).push<bool>(
      MaterialPageRoute(builder: (_) => InvoiceDetailScreen(invoiceId: id)),
    );
    if (changed == true) _bumpRefresh();
  }

  Future<void> _requestRefund(Map<String, dynamic> record) async {
    final id = record['id'];
    if (id == null) return;
    final ok = await requestRefund(context, id.toString());
    if (ok) _bumpRefresh();
  }

  @override
  void dispose() {
    _tabController.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(
        title: const Text('Payments & invoices'),
        bottom: TabBar(
          controller: _tabController,
          tabs: const [
            Tab(text: 'Subscription'),
            Tab(text: 'Payment history'),
            Tab(text: 'Invoices'),
          ],
        ),
      ),
      body: TabBarView(
        controller: _tabController,
        children: [
          _SubscriptionTab(refreshTick: _refreshTick, onChanged: _bumpRefresh),
          _RecordsTab(
            endpoint: 'payments/history',
            icon: Icons.payments_outlined,
            emptyTitle: 'No payments yet',
            emptyMessage: 'Your payment history will appear here.',
            refreshTick: _refreshTick,
            onChanged: _bumpRefresh,
            onRefundTap: _requestRefund,
          ),
          _RecordsTab(
            endpoint: 'invoices',
            icon: Icons.receipt_long_outlined,
            emptyTitle: 'No invoices',
            emptyMessage: 'Invoices you receive will appear here.',
            refreshTick: _refreshTick,
            onChanged: _bumpRefresh,
            onRecordTap: (record) => _openInvoice(record),
          ),
        ],
      ),
    );
  }
}

/// Current subscription card from `GET subscriptions` → {subscriptions:[...]}.
class _SubscriptionTab extends StatefulWidget {
  const _SubscriptionTab({this.refreshTick = 0, this.onChanged});

  final int refreshTick;
  final VoidCallback? onChanged;

  @override
  State<_SubscriptionTab> createState() => _SubscriptionTabState();
}

class _SubscriptionTabState extends State<_SubscriptionTab> {
  Map<String, dynamic>? _sub;
  bool _loading = true;
  Object? _error;
  int _lastRefreshTick = 0;

  @override
  void initState() {
    super.initState();
    _load();
  }

  @override
  void didUpdateWidget(covariant _SubscriptionTab oldWidget) {
    super.didUpdateWidget(oldWidget);
    if (widget.refreshTick != _lastRefreshTick) {
      _lastRefreshTick = widget.refreshTick;
      _load();
    }
  }

  Future<void> _openCheckout() async {
    final activated = await Navigator.of(context).push<bool>(
      MaterialPageRoute(
        builder: (_) => const SubscriptionCheckoutScreen(target: 'employer'),
      ),
    );
    if (activated == true) {
      _load();
      widget.onChanged?.call();
    }
  }

  Future<void> _load() async {
    setState(() {
      _loading = true;
      _error = null;
    });
    try {
      final auth = context.read<AuthState>();
      final data = await auth.api.get('subscriptions', token: auth.token);
      if (!mounted) return;
      final subs = asMap(data)['subscriptions'];
      setState(() {
        _sub = subs is List && subs.isNotEmpty ? asMap(subs.first) : null;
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
    if (_loading) return const LoadingView();
    if (_error != null) return ErrorView(error: _error!, onRetry: _load);
    if (_sub == null) {
      return EmptyState(
        icon: Icons.workspace_premium_outlined,
        title: 'No subscription',
        message: 'You do not have an active subscription yet.',
        actionLabel: 'Browse plans',
        onAction: _openCheckout,
      );
    }
    final s = _sub!;
    final plan = asMap(s['plan']);
    return RefreshIndicator(
      onRefresh: _load,
      child: ListView(
        padding: const EdgeInsets.all(16),
        children: [
          const SectionHeader(title: 'Current plan'),
          AppCard(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Row(
                  children: [
                    Expanded(
                      child: Text(
                        plan['name']?.toString() ?? 'Subscription',
                        style: const TextStyle(
                          fontSize: 16,
                          fontWeight: FontWeight.w800,
                        ),
                      ),
                    ),
                    StatusBadge(status: s['status']?.toString() ?? 'unknown'),
                  ],
                ),
                const SizedBox(height: 8),
                if (plan['price'] != null)
                  Text(
                    '${plan['currency'] ?? ''} ${plan['price']} / ${plan['duration'] ?? ''}'
                        .replaceAll(RegExp(r'\s+/\s*$'), ''),
                    style: const TextStyle(
                      fontSize: 13,
                      color: AppColors.textSecondary,
                    ),
                  ),
                if ((s['starts_at']?.toString() ?? '').isNotEmpty)
                  InfoRow(label: 'Started', value: fmtDate(s['starts_at'])),
                if ((s['ends_at']?.toString() ?? '').isNotEmpty)
                  InfoRow(label: 'Ends', value: fmtDate(s['ends_at'])),
                if (s['amount_paid'] != null)
                  InfoRow(
                    label: 'Amount paid',
                    value:
                        '${s['amount_paid']}${plan['currency'] != null ? ' ${plan['currency']}' : ''}',
                  ),
              ],
            ),
          ),
          const SizedBox(height: 16),
          AppButton(
            label: 'Subscribe / upgrade plan',
            icon: Icons.workspace_premium_outlined,
            outline: true,
            onPressed: _openCheckout,
          ),
          const SizedBox(height: 24),
        ],
      ),
    );
  }
}

/// Generic paginated list for `payments/history` and `invoices`.
class _RecordsTab extends StatefulWidget {
  const _RecordsTab({
    required this.endpoint,
    required this.icon,
    required this.emptyTitle,
    required this.emptyMessage,
    this.refreshTick = 0,
    this.onChanged,
    this.onRecordTap,
    this.onRefundTap,
  });

  final String endpoint;
  final IconData icon;
  final String emptyTitle;
  final String emptyMessage;
  final int refreshTick;
  final VoidCallback? onChanged;
  final void Function(Map<String, dynamic> record)? onRecordTap;
  final void Function(Map<String, dynamic> record)? onRefundTap;

  @override
  State<_RecordsTab> createState() => _RecordsTabState();
}

class _RecordsTabState extends State<_RecordsTab>
    with AutomaticKeepAliveClientMixin {
  List<dynamic> _items = [];
  Map<String, dynamic>? _pagination;
  bool _loading = true;
  bool _loadingMore = false;
  Object? _error;
  int _lastRefreshTick = 0;

  @override
  bool get wantKeepAlive => true;

  @override
  void initState() {
    super.initState();
    _load();
  }

  @override
  void didUpdateWidget(covariant _RecordsTab oldWidget) {
    super.didUpdateWidget(oldWidget);
    if (widget.refreshTick != _lastRefreshTick) {
      _lastRefreshTick = widget.refreshTick;
      _load();
    }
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
        widget.endpoint,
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

  @override
  Widget build(BuildContext context) {
    super.build(context);
    if (_loading) return const LoadingView();
    if (_error != null) {
      return ErrorView(error: _error!, onRetry: _load);
    }
    if (_items.isEmpty) {
      return EmptyState(
        icon: widget.icon,
        title: widget.emptyTitle,
        message: widget.emptyMessage,
      );
    }
    return RefreshIndicator(
      onRefresh: _load,
      child: ListView.separated(
        padding: const EdgeInsets.fromLTRB(16, 8, 16, 24),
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
          final record = asMap(_items[i]);
          return _RecordCard(
            record: record,
            onTap: widget.onRecordTap == null
                ? null
                : () => widget.onRecordTap!(record),
            onRefundTap: widget.onRefundTap == null
                ? null
                : () => widget.onRefundTap!(record),
          );
        },
      ),
    );
  }
}

class _RecordCard extends StatelessWidget {
  const _RecordCard({required this.record, this.onTap, this.onRefundTap});

  final Map<String, dynamic> record;
  final VoidCallback? onTap;
  final VoidCallback? onRefundTap;

  @override
  Widget build(BuildContext context) {
    final amount = record['amount'] ?? record['total'] ?? record['price'];
    final currency = record['currency']?.toString() ?? '';
    final status = (record['status'] ?? 'unknown').toString();
    final date = fmtDate(
      record['paid_at'] ?? record['created_at'] ?? record['date'],
    );
    final reference =
        (record['invoice_number'] ?? record['number'] ?? record['id'])
            ?.toString();
    final method = record['payment_method'] is Map
        ? asMap(record['payment_method'])['name']?.toString()
        : record['payment_method']?.toString();

    return AppCard(
      padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 12),
      onTap: onTap,
      child: Row(
        children: [
          Container(
            width: 40,
            height: 40,
            decoration: BoxDecoration(
              color: AppColors.primary.withValues(alpha: 0.1),
              borderRadius: BorderRadius.circular(10),
            ),
            child: const Icon(
              Icons.receipt_long_outlined,
              color: AppColors.primary,
              size: 20,
            ),
          ),
          const SizedBox(width: 12),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  amount != null
                      ? '$currency $amount'.trim()
                      : (reference ?? 'Record'),
                  style: const TextStyle(
                    fontWeight: FontWeight.w700,
                    fontSize: 14,
                  ),
                ),
                if (reference != null && amount != null)
                  Text(
                    reference,
                    style: const TextStyle(
                      fontSize: 12,
                      color: AppColors.textMuted,
                    ),
                  ),
                if (method != null && method.isNotEmpty)
                  Text(
                    method,
                    style: const TextStyle(
                      fontSize: 12,
                      color: AppColors.textSecondary,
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
          if (onRefundTap != null && status == 'paid' && record['id'] != null)
            IconButton(
              icon: const Icon(
                Icons.undo_rounded,
                size: 20,
                color: AppColors.textSecondary,
              ),
              tooltip: 'Request refund',
              visualDensity: VisualDensity.compact,
              onPressed: onRefundTap,
            ),
          if (onTap != null)
            const Padding(
              padding: EdgeInsets.only(left: 4),
              child: Icon(
                Icons.chevron_right,
                size: 18,
                color: AppColors.textMuted,
              ),
            ),
          StatusBadge(status: status),
        ],
      ),
    );
  }
}
