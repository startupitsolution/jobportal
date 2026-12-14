import 'package:flutter/material.dart';
import 'package:provider/provider.dart';

import '../../core/auth/auth_state.dart';
import '../../core/network/api_client.dart';
import '../../core/theme/app_theme.dart';
import '../../core/widgets/app_widgets.dart';
import '../auth/login_screen.dart';

/// Public pricing page. `GET plans?target=candidate|employer` →
/// `[{ id, name, slug, price, currency, duration, target, is_featured,
///     features: [{key,label,value}] }]`.
class PricingScreen extends StatefulWidget {
  const PricingScreen({super.key, this.target});

  /// Optional initial audience: 'candidate' or 'employer'.
  final String? target;

  @override
  State<PricingScreen> createState() => _PricingScreenState();
}

class _PricingScreenState extends State<PricingScreen> {
  final _api = ApiClient();

  late String _target = (widget.target == 'employer')
      ? 'employer'
      : 'candidate';
  List<dynamic> _plans = [];
  bool _loading = true;
  Object? _error;
  final Set<String> _busySlugs = {};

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
      final data = await _api.get('plans', query: {'target': _target});
      if (!mounted) return;
      setState(() {
        _plans = data is List ? data : const [];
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

  void _switchTarget(String t) {
    if (t == _target) return;
    setState(() => _target = t);
    _load();
  }

  Future<void> _choose(Map<String, dynamic> plan) async {
    final auth = context.read<AuthState>();
    final slug = plan['slug']?.toString();
    if (slug == null || slug.isEmpty) return;

    if (!auth.isLoggedIn) {
      await Navigator.of(context)
          .push(MaterialPageRoute(builder: (_) => const LoginScreen()));
      return;
    }

    if (_busySlugs.contains(slug)) return;
    setState(() => _busySlugs.add(slug));
    try {
      final data = await _api.post('payments/create-order', {
        'plan_slug': slug,
      }, token: auth.token);
      if (!mounted) return;
      setState(() => _busySlugs.remove(slug));

      final order = data is Map ? data : const {};
      final orderId = order['order_id'] ?? order['id'] ?? order['reference'];
      await showDialog<void>(
        context: context,
        builder: (ctx) => AlertDialog(
          icon: const Icon(
            Icons.lock_clock_outlined,
            size: 40,
            color: AppColors.warning,
          ),
          title: const Text('Order created'),
          content: Text(
            'Your order${orderId != null ? ' #$orderId' : ''} was created '
            'successfully.\n\nComplete payment on the web portal to activate '
            'your plan.',
          ),
          actions: [
            TextButton(
              onPressed: () => Navigator.of(ctx).pop(),
              child: const Text('OK'),
            ),
          ],
        ),
      );
    } catch (e) {
      if (!mounted) return;
      setState(() => _busySlugs.remove(slug));
      showApiError(context, e);
    }
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(title: const Text('Pricing')),
      body: Column(
        children: [
          Padding(
            padding: const EdgeInsets.fromLTRB(16, 12, 16, 4),
            child: SegmentedButton<String>(
              segments: const [
                ButtonSegment(
                  value: 'candidate',
                  label: Text('For Candidates'),
                  icon: Icon(Icons.person_outline_rounded),
                ),
                ButtonSegment(
                  value: 'employer',
                  label: Text('For Employers'),
                  icon: Icon(Icons.business_outlined),
                ),
              ],
              selected: {_target},
              onSelectionChanged: (s) => _switchTarget(s.first),
            ),
          ),
          Expanded(child: _buildBody()),
        ],
      ),
    );
  }

  Widget _buildBody() {
    if (_loading) {
      return ListView.separated(
        padding: const EdgeInsets.all(16),
        itemCount: 3,
        separatorBuilder: (_, _) => const SizedBox(height: 14),
        itemBuilder: (_, _) => const _PlanSkeleton(),
      );
    }
    if (_error != null) {
      return ErrorView(error: _error!, onRetry: _load);
    }
    if (_plans.isEmpty) {
      return RefreshIndicator(
        onRefresh: _load,
        child: ListView(
          children: [
            SizedBox(
              height: MediaQuery.of(context).size.height * 0.6,
              child: EmptyState(
                icon: Icons.sell_outlined,
                title: 'No plans available',
                message: _target == 'employer'
                    ? 'Employer plans are coming soon.'
                    : 'Check back later for subscription plans.',
              ),
            ),
          ],
        ),
      );
    }
    return RefreshIndicator(
      onRefresh: _load,
      child: ListView.separated(
        padding: const EdgeInsets.all(16),
        itemCount: _plans.length,
        separatorBuilder: (_, _) => const SizedBox(height: 14),
        itemBuilder: (context, i) {
          final plan = Map<String, dynamic>.from(_plans[i] as Map);
          return _PlanCard(
            plan: plan,
            busy: _busySlugs.contains(plan['slug']?.toString()),
            onChoose: () => _choose(plan),
          );
        },
      ),
    );
  }
}

class _PlanCard extends StatelessWidget {
  const _PlanCard({
    required this.plan,
    required this.busy,
    required this.onChoose,
  });

  final Map<String, dynamic> plan;
  final bool busy;
  final VoidCallback onChoose;

  @override
  Widget build(BuildContext context) {
    final featured = plan['is_featured'] == true;
    final price = plan['price'];
    final currency = plan['currency']?.toString() ?? '';
    final duration = plan['duration']?.toString() ?? '';
    final features = (plan['features'] as List?) ?? [];

    return AppCard(
      padding: EdgeInsets.zero,
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          if (featured)
            Container(
              width: double.infinity,
              padding: const EdgeInsets.symmetric(vertical: 6),
              decoration: const BoxDecoration(
                color: AppColors.warning,
                borderRadius: BorderRadius.vertical(top: Radius.circular(14)),
              ),
              child: const Text(
                'Most popular',
                textAlign: TextAlign.center,
                style: TextStyle(
                  color: Colors.white,
                  fontSize: 11,
                  fontWeight: FontWeight.w700,
                  letterSpacing: 0.4,
                ),
              ),
            ),
          Padding(
            padding: const EdgeInsets.all(16),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Row(
                  children: [
                    Expanded(
                      child: Text(
                        plan['name']?.toString() ?? 'Plan',
                        style: const TextStyle(
                          fontSize: 17,
                          fontWeight: FontWeight.w800,
                        ),
                      ),
                    ),
                    if (featured)
                      const Icon(
                        Icons.star_rounded,
                        size: 18,
                        color: AppColors.warning,
                      ),
                  ],
                ),
                const SizedBox(height: 8),
                Row(
                  crossAxisAlignment: CrossAxisAlignment.end,
                  children: [
                    Text(
                      price == null || '$price'.isEmpty
                          ? 'Free'
                          : '$currency$price',
                      style: const TextStyle(
                        fontSize: 26,
                        fontWeight: FontWeight.w800,
                      ),
                    ),
                    if (duration.isNotEmpty) ...[
                      const SizedBox(width: 6),
                      Padding(
                        padding: const EdgeInsets.only(bottom: 4),
                        child: Text(
                          '/ $duration',
                          style: const TextStyle(
                            fontSize: 12,
                            color: AppColors.textSecondary,
                          ),
                        ),
                      ),
                    ],
                  ],
                ),
                const SizedBox(height: 14),
                if (features.isEmpty)
                  const Text(
                    'Contact us for details.',
                    style: TextStyle(
                      fontSize: 13,
                      color: AppColors.textSecondary,
                    ),
                  )
                else
                  ...features.map((f) {
                    final feat = f is Map
                        ? Map<String, dynamic>.from(f)
                        : <String, dynamic>{};
                    final label =
                        feat['label']?.toString() ??
                        feat['key']?.toString() ??
                        '';
                    final value = feat['value']?.toString() ?? '';
                    final suffix = (value.isNotEmpty && value != 'true')
                        ? ' — $value'
                        : '';
                    return Padding(
                      padding: const EdgeInsets.only(bottom: 8),
                      child: Row(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          const Icon(
                            Icons.check_circle_rounded,
                            size: 16,
                            color: AppColors.success,
                          ),
                          const SizedBox(width: 8),
                          Expanded(
                            child: Text(
                              '$label$suffix',
                              style: const TextStyle(fontSize: 13),
                            ),
                          ),
                        ],
                      ),
                    );
                  }),
                const SizedBox(height: 8),
                AppButton(
                  label: 'Choose plan',
                  icon: Icons.arrow_forward_rounded,
                  loading: busy,
                  onPressed: onChoose,
                ),
              ],
            ),
          ),
        ],
      ),
    );
  }
}

class _PlanSkeleton extends StatelessWidget {
  const _PlanSkeleton();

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
          bar(140, 18),
          const SizedBox(height: 10),
          bar(90, 28),
          const SizedBox(height: 14),
          bar(double.infinity, 12),
          const SizedBox(height: 8),
          bar(double.infinity, 12),
          const SizedBox(height: 8),
          bar(200, 12),
          const SizedBox(height: 14),
          bar(double.infinity, 42, r: 10),
        ],
      ),
    );
  }
}
