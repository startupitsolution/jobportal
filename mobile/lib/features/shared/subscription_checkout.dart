import 'package:flutter/material.dart';
import 'package:provider/provider.dart';

import '../../core/auth/auth_state.dart';
import '../../core/network/api_client.dart';
import '../../core/theme/app_theme.dart';
import '../../core/widgets/app_widgets.dart';
import '../candidate/candidate_widgets.dart';

/// Subscription checkout flow shared by candidate and employer areas.
///
/// Steps:
///  1. Pick a plan (`GET plans?target=candidate|employer` — or a preselected
///     [plan] passed in).
///  2. Optionally validate a coupon (`POST coupons/validate`).
///  3. `POST payments/create-order {plan_slug, coupon?}` →
///     `{mode, payment_id, order_id, amount, currency, key?, prefill?}`.
///  4. `mode == 'test'`  → confirm a test payment, then
///     `POST payments/verify {payment_id}` activates the subscription.
///     `mode == 'live'`  → show the order summary and explain that live
///     Razorpay checkout requires the Razorpay SDK/web flow (no fake
///     success is shown).
///
/// Pops with `true` when a subscription was activated so callers can
/// refresh their subscription/payment lists.
class SubscriptionCheckoutScreen extends StatefulWidget {
  const SubscriptionCheckoutScreen({
    super.key,
    this.target = 'candidate',
    this.plan,
  });

  /// 'candidate' or 'employer' — used for `GET plans?target=`.
  final String target;

  /// Optional preselected plan map (skips plan browsing when provided).
  final Map<String, dynamic>? plan;

  @override
  State<SubscriptionCheckoutScreen> createState() =>
      _SubscriptionCheckoutScreenState();
}

class _SubscriptionCheckoutScreenState
    extends State<SubscriptionCheckoutScreen> {
  List<Map<String, dynamic>> _plans = [];
  Map<String, dynamic>? _selected;
  bool _loadingPlans = false;
  Object? _plansError;

  final _couponCtrl = TextEditingController();
  bool _couponBusy = false;
  String? _couponError;
  bool _couponValid = false;
  num? _couponDiscount;
  num? _couponFinalPrice;
  String? _couponCode;

  /// 0 = choose plan, 1 = order created, 2 = success.
  int _stage = 0;
  Map<String, dynamic> _order = const {};
  bool _creating = false;
  bool _verifying = false;

  @override
  void initState() {
    super.initState();
    _selected = widget.plan;
    if (widget.plan == null) _loadPlans();
  }

  @override
  void dispose() {
    _couponCtrl.dispose();
    super.dispose();
  }

  String? get _token => context.read<AuthState>().token;

  Future<void> _loadPlans() async {
    setState(() {
      _loadingPlans = true;
      _plansError = null;
    });
    try {
      final data = await context.read<AuthState>().api.get(
        'plans',
        query: {'target': widget.target},
      );
      if (!mounted) return;
      setState(() {
        _plans = asMapList(data);
        _loadingPlans = false;
      });
    } catch (e) {
      if (!mounted) return;
      setState(() {
        _plansError = e;
        _loadingPlans = false;
      });
    }
  }

  String _planSlug(Map<String, dynamic> plan) => plan['slug']?.toString() ?? '';

  String _planName(Map<String, dynamic> plan) =>
      plan['name']?.toString() ?? 'Plan';

  String _priceLabel(Map<String, dynamic> plan) {
    final price = plan['price'];
    final currency = plan['currency']?.toString() ?? '';
    final duration = plan['duration']?.toString() ?? '';
    if (price == null || '$price'.isEmpty) return 'Free';
    final base = currency.isEmpty ? '$price' : '$currency $price';
    return duration.isEmpty ? base : '$base / $duration';
  }

  Future<void> _validateCoupon() async {
    final code = _couponCtrl.text.trim();
    final slug = _selected == null ? '' : _planSlug(_selected!);
    if (code.isEmpty || slug.isEmpty) return;
    setState(() {
      _couponBusy = true;
      _couponError = null;
      _couponValid = false;
      _couponDiscount = null;
      _couponFinalPrice = null;
      _couponCode = null;
    });
    try {
      final data = asMap(
        await context.read<AuthState>().api.post('coupons/validate', {
          'code': code,
          'plan_slug': slug,
        }, token: _token),
      );
      if (!mounted) return;
      final valid = data['valid'] == true;
      setState(() {
        _couponBusy = false;
        _couponValid = valid;
        _couponCode = valid ? code : null;
        _couponDiscount =
            (data['discount'] as num?) ?? (data['discount_amount'] as num?);
        _couponFinalPrice = data['final_price'] as num?;
        _couponError = valid
            ? null
            : (data['message']?.toString() ?? 'Invalid coupon.');
      });
    } catch (e) {
      if (!mounted) return;
      setState(() {
        _couponBusy = false;
        _couponError = e is ApiException
            ? e.message
            : 'Could not validate coupon.';
      });
    }
  }

  Future<void> _createOrder() async {
    final plan = _selected;
    if (plan == null) return;
    final slug = _planSlug(plan);
    if (slug.isEmpty) {
      showApiError(context, Exception('This plan cannot be purchased.'));
      return;
    }
    setState(() => _creating = true);
    try {
      final body = <String, dynamic>{'plan_slug': slug};
      final code = _couponCtrl.text.trim();
      if (code.isNotEmpty) body['coupon'] = code;
      final data = asMap(
        await context.read<AuthState>().api.post(
          'payments/create-order',
          body,
          token: _token,
        ),
      );
      if (!mounted) return;
      setState(() {
        _order = data;
        _stage = 1;
        _creating = false;
      });
    } catch (e) {
      if (!mounted) return;
      setState(() => _creating = false);
      showApiError(context, e);
    }
  }

  /// Test-mode only: `POST payments/verify` with just `payment_id`.
  Future<void> _verifyTestPayment() async {
    final paymentId = _order['payment_id'];
    if (paymentId == null) return;
    setState(() => _verifying = true);
    try {
      await context.read<AuthState>().api.post('payments/verify', {
        'payment_id': paymentId,
      }, token: _token);
      if (!mounted) return;
      setState(() {
        _stage = 2;
        _verifying = false;
      });
    } catch (e) {
      if (!mounted) return;
      setState(() => _verifying = false);
      showApiError(context, e);
    }
  }

  Future<bool> _confirmTestPayment() async {
    final orderId = _order['order_id'];
    final amount = _order['amount'];
    final currency = _order['currency']?.toString() ?? '';
    final result = await showDialog<bool>(
      context: context,
      builder: (ctx) => AlertDialog(
        icon: const Icon(
          Icons.science_outlined,
          size: 40,
          color: AppColors.warning,
        ),
        title: const Text('Test payment'),
        content: Text(
          'This is a TEST order${orderId != null ? ' #$orderId' : ''}'
          '${amount != null ? ' for $currency $amount' : ''}.\n\n'
          'Confirm to simulate a successful payment and activate your '
          'subscription. No real money is charged.',
        ),
        actions: [
          TextButton(
            onPressed: () => Navigator.of(ctx).pop(false),
            child: const Text('Cancel'),
          ),
          FilledButton(
            onPressed: () => Navigator.of(ctx).pop(true),
            child: const Text('Confirm test payment'),
          ),
        ],
      ),
    );
    return result == true;
  }

  void _finish() => Navigator.of(context).pop(_stage == 2);

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(title: const Text('Subscribe')),
      body: switch (_stage) {
        1 => _buildOrderStage(),
        2 => _buildSuccessStage(),
        _ => _buildChooseStage(),
      },
    );
  }

  // ---------- Stage 0: choose plan + coupon ----------

  Widget _buildChooseStage() {
    final plan = _selected;
    return ListView(
      padding: const EdgeInsets.all(16),
      children: [
        if (widget.plan != null) ...[
          const SectionHeader(title: 'Selected plan'),
          _planTile(plan!),
          const SizedBox(height: 16),
        ] else ...[
          const SectionHeader(title: 'Choose a plan'),
          if (_loadingPlans)
            const Padding(
              padding: EdgeInsets.all(24),
              child: Center(child: CircularProgressIndicator()),
            )
          else if (_plansError != null)
            ErrorView(error: _plansError!, onRetry: _loadPlans)
          else if (_plans.isEmpty)
            const AppCard(
              child: Text(
                'No plans available right now.',
                style: TextStyle(color: AppColors.textSecondary),
              ),
            )
          else
            ..._plans.map(
              (p) => Padding(
                padding: const EdgeInsets.only(bottom: 10),
                child: _planTile(p, selectable: true),
              ),
            ),
        ],
        if (plan != null) ...[
          const SizedBox(height: 8),
          const SectionHeader(title: 'Coupon (optional)'),
          Row(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Expanded(
                child: AppTextField(
                  controller: _couponCtrl,
                  hint: 'Enter coupon code',
                  prefixIcon: Icons.local_offer_outlined,
                  enabled: !_couponBusy,
                  onSubmitted: (_) => _validateCoupon(),
                ),
              ),
              const SizedBox(width: 8),
              Padding(
                padding: const EdgeInsets.only(top: 4),
                child: TextButton(
                  onPressed: _couponBusy ? null : _validateCoupon,
                  child: Text(_couponBusy ? '…' : 'Apply'),
                ),
              ),
            ],
          ),
          if (_couponError != null)
            Padding(
              padding: const EdgeInsets.only(top: 6, left: 4),
              child: Text(
                _couponError!,
                style: const TextStyle(fontSize: 12, color: AppColors.danger),
              ),
            ),
          if (_couponValid) ...[
            const SizedBox(height: 6),
            Container(
              padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 8),
              decoration: BoxDecoration(
                color: AppColors.success.withValues(alpha: 0.08),
                borderRadius: BorderRadius.circular(10),
                border: Border.all(
                  color: AppColors.success.withValues(alpha: 0.3),
                ),
              ),
              child: Row(
                children: [
                  const Icon(
                    Icons.check_circle,
                    size: 16,
                    color: AppColors.success,
                  ),
                  const SizedBox(width: 8),
                  Expanded(
                    child: Text(
                      'Coupon $_couponCode applied'
                      '${_couponDiscount != null ? ' — you save ${_couponDiscount!.toString()}' : ''}'
                      '${_couponFinalPrice != null ? ' · final ${_couponFinalPrice!.toString()}' : ''}',
                      style: const TextStyle(
                        fontSize: 12,
                        color: AppColors.success,
                        fontWeight: FontWeight.w600,
                      ),
                    ),
                  ),
                ],
              ),
            ),
          ],
          const SizedBox(height: 16),
          AppButton(
            label: 'Continue to payment',
            icon: Icons.arrow_forward_rounded,
            loading: _creating,
            onPressed: _creating ? null : _createOrder,
          ),
        ],
        const SizedBox(height: 24),
      ],
    );
  }

  Widget _planTile(Map<String, dynamic> p, {bool selectable = false}) {
    final selected = _selected != null && _planSlug(_selected!) == _planSlug(p);
    return AppCard(
      onTap: selectable ? () => setState(() => _selected = p) : null,
      child: Row(
        children: [
          if (selectable)
            Icon(
              selected ? Icons.radio_button_checked : Icons.radio_button_off,
              color: selected ? AppColors.primary : AppColors.textMuted,
              size: 20,
            ),
          if (selectable) const SizedBox(width: 10),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  _planName(p),
                  style: const TextStyle(
                    fontSize: 15,
                    fontWeight: FontWeight.w700,
                  ),
                ),
                Text(
                  _priceLabel(p),
                  style: const TextStyle(
                    fontSize: 13,
                    color: AppColors.primary,
                    fontWeight: FontWeight.w600,
                  ),
                ),
              ],
            ),
          ),
          if (p['is_featured'] == true) const StatusBadge(status: 'featured'),
        ],
      ),
    );
  }

  // ---------- Stage 1: order created ----------

  Widget _buildOrderStage() {
    final mode = _order['mode']?.toString() ?? '';
    final isTest = mode == 'test';
    final amount = _order['amount'];
    final currency = _order['currency']?.toString() ?? '';
    final plan = _selected ?? const <String, dynamic>{};
    final orderId = _order['order_id'];
    final paymentId = _order['payment_id'];
    final key = _order['key']?.toString();
    final prefill = asMap(_order['prefill']);

    return ListView(
      padding: const EdgeInsets.all(16),
      children: [
        AppCard(
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Row(
                children: [
                  Icon(
                    isTest ? Icons.science_outlined : Icons.lock_outline,
                    color: isTest ? AppColors.warning : AppColors.primary,
                  ),
                  const SizedBox(width: 10),
                  Expanded(
                    child: Text(
                      isTest ? 'Test order created' : 'Order created',
                      style: const TextStyle(
                        fontSize: 16,
                        fontWeight: FontWeight.w800,
                      ),
                    ),
                  ),
                  StatusBadge(status: isTest ? 'test' : 'pending'),
                ],
              ),
              const SizedBox(height: 10),
              InfoRow(label: 'Plan', value: _planName(plan)),
              if (amount != null)
                InfoRow(label: 'Amount', value: '$currency $amount'.trim()),
              if (orderId != null)
                InfoRow(label: 'Order ID', value: orderId.toString()),
              if (paymentId != null)
                InfoRow(label: 'Payment ID', value: paymentId.toString()),
              if (key != null && key.isNotEmpty)
                InfoRow(label: 'Gateway key', value: key),
              ...prefill.entries.map(
                (e) => InfoRow(label: e.key, value: e.value?.toString() ?? ''),
              ),
            ],
          ),
        ),
        const SizedBox(height: 16),
        if (isTest) ...[
          const AppCard(
            child: Row(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Icon(Icons.info_outline, size: 18, color: AppColors.warning),
                SizedBox(width: 10),
                Expanded(
                  child: Text(
                    'This is a test order. Confirm below to simulate a '
                    'successful payment — the subscription will be activated '
                    'immediately without any real charge.',
                    style: TextStyle(
                      fontSize: 13,
                      color: AppColors.textSecondary,
                    ),
                  ),
                ),
              ],
            ),
          ),
          const SizedBox(height: 16),
          AppButton(
            label: 'Confirm test payment',
            icon: Icons.check_circle_outline,
            loading: _verifying,
            onPressed: _verifying ? null : _payTest,
          ),
        ] else ...[
          const AppCard(
            child: Row(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Icon(Icons.credit_card, size: 18, color: AppColors.info),
                SizedBox(width: 10),
                Expanded(
                  child: Text(
                    'Live checkout requires the Razorpay payment SDK / web '
                    'checkout flow, which is not embedded in this app yet. '
                    'Complete the payment on the web portal — your '
                    'subscription will activate automatically once the '
                    'payment is verified.',
                    style: TextStyle(
                      fontSize: 13,
                      color: AppColors.textSecondary,
                    ),
                  ),
                ),
              ],
            ),
          ),
          const SizedBox(height: 16),
          AppButton(label: 'Done', outline: true, onPressed: _finish),
        ],
        TextButton(
          onPressed: _creating ? null : () => setState(() => _stage = 0),
          child: const Text('Back'),
        ),
        const SizedBox(height: 16),
      ],
    );
  }

  Future<void> _payTest() async {
    final ok = await _confirmTestPayment();
    if (ok && mounted) await _verifyTestPayment();
  }

  // ---------- Stage 2: success ----------

  Widget _buildSuccessStage() {
    return Center(
      child: Padding(
        padding: const EdgeInsets.all(32),
        child: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            Container(
              width: 84,
              height: 84,
              decoration: BoxDecoration(
                color: AppColors.success.withValues(alpha: 0.12),
                shape: BoxShape.circle,
              ),
              child: const Icon(
                Icons.check_circle,
                size: 48,
                color: AppColors.success,
              ),
            ),
            const SizedBox(height: 20),
            const Text(
              'Subscription activated',
              style: TextStyle(fontSize: 18, fontWeight: FontWeight.w800),
            ),
            const SizedBox(height: 8),
            Text(
              'Your ${_selected != null ? _planName(_selected!) : 'plan'} '
              'is now active. You can view it under Payments & invoices.',
              textAlign: TextAlign.center,
              style: const TextStyle(
                fontSize: 13,
                color: AppColors.textSecondary,
              ),
            ),
            const SizedBox(height: 24),
            SizedBox(
              width: double.infinity,
              child: AppButton(label: 'Done', onPressed: _finish),
            ),
          ],
        ),
      ),
    );
  }
}

/// Opens a refund-request dialog for a paid payment and posts
/// `POST payments/{paymentId}/refund-request {reason}`.
/// Returns true when the request was submitted successfully.
Future<bool> requestRefund(BuildContext context, String paymentId) async {
  final reasonCtrl = TextEditingController();
  final ok = await showDialog<bool>(
    context: context,
    builder: (ctx) => AlertDialog(
      title: const Text('Request refund'),
      content: Column(
        mainAxisSize: MainAxisSize.min,
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          const Text(
            'Tell us why you are requesting a refund. The support team '
            'will review your request.',
            style: TextStyle(fontSize: 13, color: AppColors.textSecondary),
          ),
          const SizedBox(height: 12),
          AppTextField(
            controller: reasonCtrl,
            label: 'Reason',
            hint: 'e.g. Duplicate payment, plan not as expected…',
            maxLines: 3,
          ),
        ],
      ),
      actions: [
        TextButton(
          onPressed: () => Navigator.of(ctx).pop(false),
          child: const Text('Cancel'),
        ),
        FilledButton(
          onPressed: () {
            if (reasonCtrl.text.trim().isEmpty) return;
            Navigator.of(ctx).pop(true);
          },
          child: const Text('Submit request'),
        ),
      ],
    ),
  );
  if (ok != true || !context.mounted) {
    reasonCtrl.dispose();
    return false;
  }

  try {
    final auth = context.read<AuthState>();
    await auth.api.post('payments/$paymentId/refund-request', {
      'reason': reasonCtrl.text.trim(),
    }, token: auth.token);
    reasonCtrl.dispose();
    if (context.mounted) showSuccess(context, 'Refund request submitted.');
    return true;
  } catch (e) {
    reasonCtrl.dispose();
    if (context.mounted) showApiError(context, e);
    return false;
  }
}

/// Invoice detail screen: `GET invoices/{id}` → invoice with items/payment.
/// Shows a refund action on the linked payment when it is paid.
class InvoiceDetailScreen extends StatefulWidget {
  const InvoiceDetailScreen({super.key, required this.invoiceId});

  final dynamic invoiceId;

  @override
  State<InvoiceDetailScreen> createState() => _InvoiceDetailScreenState();
}

class _InvoiceDetailScreenState extends State<InvoiceDetailScreen> {
  Map<String, dynamic>? _invoice;
  bool _loading = true;
  Object? _error;
  bool _refundBusy = false;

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
        'invoices/${widget.invoiceId}',
        token: auth.token,
      );
      if (!mounted) return;
      setState(() {
        _invoice = asMap(data);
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

  String get _invoiceNumber {
    final inv = _invoice ?? const {};
    return (inv['invoice_number'] ?? inv['number'] ?? 'INV-${widget.invoiceId}')
        .toString();
  }

  Map<String, dynamic> get _payment {
    final inv = _invoice ?? const {};
    if (inv['payment'] is Map) return asMap(inv['payment']);
    // Some payloads nest payment fields on the invoice itself.
    if (inv['payment_id'] != null || inv['transaction_id'] != null) {
      return inv;
    }
    return const {};
  }

  dynamic get _paymentId =>
      _payment['id'] ?? _payment['payment_id'] ?? _invoice?['payment_id'];

  bool get _canRefund {
    final status = (_payment['status'] ?? '').toString().toLowerCase();
    final refundStatus =
        (_payment['refund_status'] ?? _payment['refund_requested'] ?? '')
            .toString()
            .toLowerCase();
    return status == 'paid' &&
        refundStatus != 'requested' &&
        refundStatus != 'refunded' &&
        refundStatus != 'true' &&
        _paymentId != null;
  }

  Future<void> _doRefund() async {
    final id = _paymentId;
    if (id == null) return;
    setState(() => _refundBusy = true);
    final ok = await requestRefund(context, id.toString());
    if (!mounted) return;
    setState(() => _refundBusy = false);
    if (ok) {
      // Pop with true so the invoice/payment lists reload behind us.
      Navigator.of(context).pop(true);
    }
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(title: Text(_invoiceNumber)),
      body: _loading
          ? const LoadingView(message: 'Loading invoice…')
          : _error != null
          ? ErrorView(error: _error!, onRetry: _load)
          : _buildBody(),
    );
  }

  Widget _buildBody() {
    final inv = _invoice ?? const {};
    final currency = inv['currency']?.toString() ?? '';
    final items = asMapList(inv['items']);
    final payment = _payment;
    final paymentStatus = (payment['status'] ?? '').toString();

    return RefreshIndicator(
      onRefresh: _load,
      child: ListView(
        padding: const EdgeInsets.all(16),
        children: [
          AppCard(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Row(
                  children: [
                    const Icon(
                      Icons.receipt_long_outlined,
                      color: AppColors.primary,
                    ),
                    const SizedBox(width: 10),
                    Expanded(
                      child: Text(
                        _invoiceNumber,
                        style: const TextStyle(
                          fontSize: 16,
                          fontWeight: FontWeight.w800,
                        ),
                      ),
                    ),
                    if ((inv['status'] ?? '').toString().isNotEmpty)
                      StatusBadge(status: inv['status'].toString()),
                  ],
                ),
                const SizedBox(height: 8),
                if (fmtDate(inv['issued_at'] ?? inv['created_at']).isNotEmpty)
                  InfoRow(
                    label: 'Issued',
                    value: fmtDate(inv['issued_at'] ?? inv['created_at']),
                  ),
                if (fmtDate(inv['due_at'] ?? inv['due_date']).isNotEmpty)
                  InfoRow(
                    label: 'Due',
                    value: fmtDate(inv['due_at'] ?? inv['due_date']),
                  ),
                if ((inv['bill_to'] ?? inv['customer'] ?? inv['user']) != null)
                  InfoRow(label: 'Billed to', value: _billToLabel(inv)),
              ],
            ),
          ),
          const SizedBox(height: 12),
          const SectionHeader(title: 'Items'),
          if (items.isEmpty)
            const AppCard(
              child: Text(
                'No line items.',
                style: TextStyle(color: AppColors.textSecondary),
              ),
            )
          else
            AppCard(
              padding: EdgeInsets.zero,
              child: Column(
                children: [
                  for (var i = 0; i < items.length; i++) ...[
                    if (i > 0) const Divider(height: 1),
                    _itemRow(items[i], currency),
                  ],
                ],
              ),
            ),
          const SizedBox(height: 12),
          const SectionHeader(title: 'Summary'),
          AppCard(
            child: Column(
              children: [
                _totalRow('Subtotal', inv['subtotal'], currency),
                _totalRow('Discount', inv['discount'], currency),
                _totalRow('Tax', inv['tax'] ?? inv['tax_amount'], currency),
                const Divider(height: 20),
                _totalRow(
                  'Total',
                  inv['total'] ?? inv['amount'],
                  currency,
                  bold: true,
                ),
              ],
            ),
          ),
          if (payment.isNotEmpty) ...[
            const SizedBox(height: 12),
            const SectionHeader(title: 'Payment'),
            AppCard(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Row(
                    children: [
                      Expanded(
                        child: Text(
                          'Amount: ${payment['amount'] ?? '—'}'
                          '${payment['currency'] != null ? ' ${payment['currency']}' : ''}',
                          style: const TextStyle(fontWeight: FontWeight.w700),
                        ),
                      ),
                      if (paymentStatus.isNotEmpty)
                        StatusBadge(status: paymentStatus),
                    ],
                  ),
                  if ((payment['method'] ?? payment['payment_method'] ?? '')
                      .toString()
                      .isNotEmpty)
                    InfoRow(
                      label: 'Method',
                      value: (payment['method'] ?? payment['payment_method'])
                          .toString(),
                    ),
                  if ((payment['transaction_id'] ??
                          payment['razorpay_payment_id'] ??
                          '')
                      .toString()
                      .isNotEmpty)
                    InfoRow(
                      label: 'Transaction',
                      value:
                          (payment['transaction_id'] ??
                                  payment['razorpay_payment_id'])
                              .toString(),
                    ),
                  if (fmtDate(payment['paid_at'] ?? payment['created_at'])
                      .isNotEmpty)
                    InfoRow(
                      label: 'Paid at',
                      value: fmtDate(
                        payment['paid_at'] ?? payment['created_at'],
                        withTime: true,
                      ),
                    ),
                  if ((payment['refund_status'] ?? '').toString().isNotEmpty)
                    InfoRow(
                      label: 'Refund',
                      value: payment['refund_status'].toString(),
                    ),
                  if (_canRefund) ...[
                    const SizedBox(height: 8),
                    AppButton(
                      label: 'Request refund',
                      icon: Icons.undo_rounded,
                      outline: true,
                      loading: _refundBusy,
                      onPressed: _refundBusy ? null : _doRefund,
                    ),
                  ],
                ],
              ),
            ),
          ],
          const SizedBox(height: 24),
        ],
      ),
    );
  }

  String _billToLabel(Map<String, dynamic> inv) {
    final party = asMap(
      inv['bill_to'] ?? inv['customer'] ?? inv['user'] ?? inv['company'],
    );
    if (party.isEmpty) {
      final raw = inv['bill_to'] ?? inv['customer'] ?? inv['user'];
      return raw?.toString() ?? '';
    }
    return (party['name'] ?? party['company_name'] ?? party['email'] ?? '')
        .toString();
  }

  Widget _itemRow(Map<String, dynamic> item, String currency) {
    final name =
        (item['description'] ?? item['name'] ?? item['title'] ?? 'Item')
            .toString();
    final qty = item['quantity'] ?? item['qty'];
    final price = item['unit_price'] ?? item['price'];
    final amount = item['amount'] ?? item['total'] ?? item['line_total'];
    final sub = <String>[
      if (qty != null) 'Qty: $qty',
      if (price != null) 'Rate: $currency $price',
    ].join('  ·  ');

    return Padding(
      padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 12),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  name,
                  style: const TextStyle(
                    fontSize: 14,
                    fontWeight: FontWeight.w600,
                  ),
                ),
                if (sub.isNotEmpty)
                  Text(
                    sub,
                    style: const TextStyle(
                      fontSize: 12,
                      color: AppColors.textSecondary,
                    ),
                  ),
              ],
            ),
          ),
          const SizedBox(width: 12),
          Text(
            amount == null ? '—' : '$currency $amount',
            style: const TextStyle(fontSize: 14, fontWeight: FontWeight.w700),
          ),
        ],
      ),
    );
  }

  Widget _totalRow(
    String label,
    dynamic value,
    String currency, {
    bool bold = false,
  }) {
    final style = TextStyle(
      fontSize: bold ? 15 : 13,
      fontWeight: bold ? FontWeight.w800 : FontWeight.w500,
      color: bold ? AppColors.primary : AppColors.textSecondary,
    );
    return Padding(
      padding: const EdgeInsets.symmetric(vertical: 4),
      child: Row(
        mainAxisAlignment: MainAxisAlignment.spaceBetween,
        children: [
          Text(label, style: style),
          Text(value == null ? '—' : '$currency $value'.trim(), style: style),
        ],
      ),
    );
  }
}
