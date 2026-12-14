import 'package:flutter/material.dart';
import 'package:provider/provider.dart';

import '../../core/auth/auth_state.dart';
import '../../core/theme/app_theme.dart';
import '../../core/widgets/app_widgets.dart';
import '../shared/subscription_checkout.dart';

/// Subscription info: `GET subscriptions` → {subscriptions:[...]} and
/// `GET plans?target=employer` for available plans.
class EmployerSubscriptionScreen extends StatefulWidget {
  const EmployerSubscriptionScreen({super.key});

  @override
  State<EmployerSubscriptionScreen> createState() =>
      _EmployerSubscriptionScreenState();
}

class _EmployerSubscriptionScreenState
    extends State<EmployerSubscriptionScreen> {
  List<dynamic> _subscriptions = [];
  List<dynamic> _plans = [];
  bool _loading = true;
  Object? _error;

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
      final results = await Future.wait([
        auth.api.get('subscriptions', token: auth.token),
        auth.api.get('plans', query: {'target': 'employer'}),
      ]);
      if (!mounted) return;
      final subsData = results[0] is Map
          ? Map<String, dynamic>.from(results[0] as Map)
          : const {};
      setState(() {
        _subscriptions = subsData['subscriptions'] is List
            ? subsData['subscriptions'] as List
            : const [];
        _plans = results[1] is List ? results[1] as List : const [];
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

  static String _fmtDate(String? iso) {
    if (iso == null || iso.isEmpty) return '';
    final dt = DateTime.tryParse(iso);
    if (dt == null) return iso;
    const months = [
      'Jan',
      'Feb',
      'Mar',
      'Apr',
      'May',
      'Jun',
      'Jul',
      'Aug',
      'Sep',
      'Oct',
      'Nov',
      'Dec',
    ];
    return '${dt.day} ${months[dt.month - 1]} ${dt.year}';
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(title: const Text('Subscription')),
      body: _loading
          ? const LoadingView()
          : _error != null
          ? ErrorView(error: _error!, onRetry: _load)
          : RefreshIndicator(
              onRefresh: _load,
              child: ListView(
                padding: const EdgeInsets.all(16),
                children: [
                  const SectionHeader(title: 'Current plan'),
                  if (_subscriptions.isEmpty)
                    const AppCard(
                      child: Text(
                        'No active subscription. Browse plans below to upgrade.',
                        style: TextStyle(color: AppColors.textSecondary),
                      ),
                    )
                  else
                    ..._subscriptions.map((raw) {
                      final s = Map<String, dynamic>.from(raw as Map);
                      final plan = s['plan'] is Map
                          ? Map<String, dynamic>.from(s['plan'] as Map)
                          : const <String, dynamic>{};
                      return Padding(
                        padding: const EdgeInsets.only(bottom: 10),
                        child: _subCard(s, plan),
                      );
                    }),
                  const SizedBox(height: 12),
                  const SectionHeader(title: 'Available plans'),
                  if (_plans.isEmpty)
                    const AppCard(
                      child: Text(
                        'No plans available.',
                        style: TextStyle(color: AppColors.textSecondary),
                      ),
                    )
                  else
                    ..._plans.map((raw) {
                      final p = Map<String, dynamic>.from(raw as Map);
                      return Padding(
                        padding: const EdgeInsets.only(bottom: 10),
                        child: _planCard(p),
                      );
                    }),
                  const SizedBox(height: 24),
                ],
              ),
            ),
    );
  }

  Widget _subCard(Map<String, dynamic> s, Map<String, dynamic> plan) {
    final price = plan['price'];
    final currency = plan['currency']?.toString() ?? '';
    final duration = plan['duration']?.toString() ?? '';
    return AppCard(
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
          if (price != null)
            Text(
              '$currency $price / $duration',
              style: const TextStyle(
                fontSize: 13,
                color: AppColors.textSecondary,
              ),
            ),
          if ((s['starts_at']?.toString() ?? '').isNotEmpty)
            InfoRow(
              label: 'Started',
              value: _fmtDate(s['starts_at']?.toString()),
            ),
          if ((s['ends_at']?.toString() ?? '').isNotEmpty)
            InfoRow(label: 'Ends', value: _fmtDate(s['ends_at']?.toString())),
          if (s['amount_paid'] != null)
            InfoRow(
              label: 'Amount paid',
              value:
                  '${s['amount_paid']}${currency.isNotEmpty ? ' $currency' : ''}',
            ),
        ],
      ),
    );
  }

  Widget _planCard(Map<String, dynamic> p) {
    final price = p['price'];
    final currency = p['currency']?.toString() ?? '';
    final duration = p['duration']?.toString() ?? '';
    final features = p['features'] is List ? p['features'] as List : const [];
    return AppCard(
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              Expanded(
                child: Text(
                  p['name']?.toString() ?? 'Plan',
                  style: const TextStyle(
                    fontSize: 15,
                    fontWeight: FontWeight.w800,
                  ),
                ),
              ),
              if (p['is_featured'] == true)
                const StatusBadge(status: 'featured'),
            ],
          ),
          const SizedBox(height: 4),
          Text(
            '$currency ${price ?? '—'} / $duration',
            style: const TextStyle(
              fontSize: 14,
              fontWeight: FontWeight.w700,
              color: AppColors.primary,
            ),
          ),
          if (features.isNotEmpty) ...[
            const SizedBox(height: 8),
            ...features.take(6).map((f) {
              final label = f is Map
                  ? (f['label']?.toString() ?? '${f['key']}: ${f['value']}')
                  : f.toString();
              return Padding(
                padding: const EdgeInsets.symmetric(vertical: 2),
                child: Row(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    const Icon(
                      Icons.check_circle_outline,
                      size: 15,
                      color: AppColors.success,
                    ),
                    const SizedBox(width: 6),
                    Expanded(
                      child: Text(
                        label,
                        style: const TextStyle(
                          fontSize: 12,
                          color: AppColors.textSecondary,
                        ),
                      ),
                    ),
                  ],
                ),
              );
            }),
          ],
          const SizedBox(height: 10),
          AppButton(
            label: 'Subscribe',
            icon: Icons.arrow_forward_rounded,
            onPressed: () async {
              final activated = await Navigator.of(context).push<bool>(
                MaterialPageRoute(
                  builder: (_) =>
                      SubscriptionCheckoutScreen(target: 'employer', plan: p),
                ),
              );
              if (activated == true && mounted) _load();
            },
          ),
        ],
      ),
    );
  }
}
