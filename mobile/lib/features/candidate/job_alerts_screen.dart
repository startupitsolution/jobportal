import 'package:flutter/material.dart';
import 'package:provider/provider.dart';

import '../../core/auth/auth_state.dart';
import '../../core/theme/app_theme.dart';
import '../../core/widgets/app_widgets.dart';
import 'candidate_widgets.dart';

/// Job alerts: list, create form, delete.
///
/// Endpoints: GET/POST `candidate/job-alerts`, DELETE `candidate/job-alerts/{id}`.
/// storeJobAlert validation: name (required), keywords, job_category_id,
/// location, frequency (daily|weekly|instant, required), min_salary.
class JobAlertsScreen extends StatefulWidget {
  const JobAlertsScreen({super.key});

  @override
  State<JobAlertsScreen> createState() => _JobAlertsScreenState();
}

class _JobAlertsScreenState extends State<JobAlertsScreen> {
  List<Map<String, dynamic>> _alerts = [];
  Object? _error;
  bool _loading = true;

  @override
  void initState() {
    super.initState();
    _load();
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
      // jobAlerts returns a plain list (ok() of a collection).
      final data = await auth.api.get('candidate/job-alerts', token: token);
      if (!mounted) return;
      setState(() {
        _alerts = asMapList(data);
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

  Future<void> _delete(Map<String, dynamic> alert) async {
    final id = alert['id'];
    if (id == null) return;
    final confirmed = await showDialog<bool>(
      context: context,
      builder: (ctx) => AlertDialog(
        title: const Text('Delete alert?'),
        content: Text(
          '"${alert['name'] ?? 'This alert'}" will stop sending notifications.',
        ),
        actions: [
          TextButton(
            onPressed: () => Navigator.pop(ctx, false),
            child: const Text('Cancel'),
          ),
          TextButton(
            onPressed: () => Navigator.pop(ctx, true),
            child: const Text(
              'Delete',
              style: TextStyle(color: AppColors.danger),
            ),
          ),
        ],
      ),
    );
    if (confirmed != true || !mounted) return;
    try {
      await context.read<AuthState>().api.delete(
        'candidate/job-alerts/$id',
        token: context.read<AuthState>().token,
      );
      if (!mounted) return;
      showSuccess(context, 'Alert deleted.');
      _load();
    } catch (e) {
      if (mounted) showApiError(context, e);
    }
  }

  Future<void> _openCreate() async {
    final created = await showModalBottomSheet<bool>(
      context: context,
      isScrollControlled: true,
      builder: (_) => const _JobAlertForm(),
    );
    if (created == true) _load();
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(title: const Text('Job alerts')),
      floatingActionButton: FloatingActionButton.extended(
        onPressed: _openCreate,
        icon: const Icon(Icons.add),
        label: const Text('New alert'),
      ),
      body: _loading
          ? const LoadingView(message: 'Loading alerts…')
          : _error != null
          ? ErrorView(error: _error!, onRetry: _load)
          : RefreshIndicator(
              onRefresh: _load,
              child: _alerts.isEmpty
                  ? ListView(
                      children: const [
                        SizedBox(height: 120),
                        EmptyState(
                          icon: Icons.notifications_none,
                          title: 'No job alerts',
                          message: 'Create an alert to get notified about matching jobs.',
                          actionLabel: 'Create alert',
                        ),
                      ],
                    )
                  : ListView.separated(
                      padding: const EdgeInsets.all(16),
                      itemCount: _alerts.length,
                      separatorBuilder: (_, _) => const SizedBox(height: 10),
                      itemBuilder: (_, i) => _alertCard(_alerts[i]),
                    ),
            ),
    );
  }

  Widget _alertCard(Map<String, dynamic> alert) {
    final keywords = alert['keywords']?.toString() ?? '';
    final location = alert['location']?.toString() ?? '';
    final frequency = alert['frequency']?.toString() ?? '';
    final minSalary = alert['min_salary'];
    final isActive = alert['is_active'] == true || alert['is_active'] == 1;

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
            child: const Icon(
              Icons.notifications_active_outlined,
              color: AppColors.primary,
              size: 20,
            ),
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
                        alert['name']?.toString() ?? 'Alert',
                        style: const TextStyle(
                          fontWeight: FontWeight.w700,
                          fontSize: 14,
                        ),
                      ),
                    ),
                    StatusBadge(status: isActive ? 'active' : 'draft'),
                  ],
                ),
                const SizedBox(height: 6),
                Wrap(
                  spacing: 12,
                  runSpacing: 4,
                  children: [
                    if (keywords.isNotEmpty) _chip(Icons.search, keywords),
                    if (location.isNotEmpty)
                      _chip(Icons.place_outlined, location),
                    if (frequency.isNotEmpty) _chip(Icons.schedule, frequency),
                    if (minSalary != null)
                      _chip(Icons.payments_outlined, 'Min $minSalary'),
                  ],
                ),
              ],
            ),
          ),
          IconButton(
            icon: const Icon(
              Icons.delete_outline,
              color: AppColors.danger,
              size: 20,
            ),
            onPressed: () => _delete(alert),
          ),
        ],
      ),
    );
  }

  Widget _chip(IconData icon, String text) {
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

/// Bottom-sheet form for POST candidate/job-alerts.
class _JobAlertForm extends StatefulWidget {
  const _JobAlertForm();

  @override
  State<_JobAlertForm> createState() => _JobAlertFormState();
}

class _JobAlertFormState extends State<_JobAlertForm> {
  final _formKey = GlobalKey<FormState>();
  final _name = TextEditingController();
  final _keywords = TextEditingController();
  final _location = TextEditingController();
  final _minSalary = TextEditingController();
  String _frequency = 'daily';
  bool _saving = false;

  static const _frequencies = ['daily', 'weekly', 'instant'];

  @override
  void dispose() {
    _name.dispose();
    _keywords.dispose();
    _location.dispose();
    _minSalary.dispose();
    super.dispose();
  }

  Future<void> _submit() async {
    if (!(_formKey.currentState?.validate() ?? false)) return;
    setState(() => _saving = true);
    try {
      await context.read<AuthState>().api.post('candidate/job-alerts', {
        'name': _name.text.trim(),
        if (_keywords.text.trim().isNotEmpty) 'keywords': _keywords.text.trim(),
        if (_location.text.trim().isNotEmpty) 'location': _location.text.trim(),
        'frequency': _frequency,
        if (_minSalary.text.trim().isNotEmpty)
          'min_salary': double.tryParse(_minSalary.text.trim()),
      }, token: context.read<AuthState>().token);
      if (!mounted) return;
      Navigator.pop(context, true);
    } catch (e) {
      if (mounted) {
        setState(() => _saving = false);
        showApiError(context, e);
      }
    }
  }

  @override
  Widget build(BuildContext context) {
    return Padding(
      padding: EdgeInsets.only(
        left: 16,
        right: 16,
        top: 16,
        bottom: MediaQuery.of(context).viewInsets.bottom + 16,
      ),
      child: Form(
        key: _formKey,
        child: SingleChildScrollView(
          child: Column(
            mainAxisSize: MainAxisSize.min,
            crossAxisAlignment: CrossAxisAlignment.stretch,
            children: [
              const Text(
                'New job alert',
                style: TextStyle(fontSize: 18, fontWeight: FontWeight.w800),
              ),
              const SizedBox(height: 16),
              AppTextField(
                controller: _name,
                label: 'Alert name',
                hint: 'e.g. Flutter jobs in Bangalore',
                validator: (v) =>
                    (v == null || v.trim().isEmpty) ? 'Required' : null,
              ),
              const SizedBox(height: 12),
              AppTextField(
                controller: _keywords,
                label: 'Keywords',
                hint: 'e.g. flutter, dart',
              ),
              const SizedBox(height: 12),
              AppTextField(
                controller: _location,
                label: 'Location',
                hint: 'e.g. Bangalore',
              ),
              const SizedBox(height: 12),
              AppTextField(
                controller: _minSalary,
                label: 'Minimum salary',
                keyboardType: const TextInputType.numberWithOptions(
                  decimal: true,
                ),
              ),
              const SizedBox(height: 12),
              DropdownButtonFormField<String>(
                initialValue: _frequency,
                decoration: const InputDecoration(labelText: 'Frequency'),
                items: _frequencies
                    .map(
                      (f) => DropdownMenuItem(
                        value: f,
                        child: Text(f[0].toUpperCase() + f.substring(1)),
                      ),
                    )
                    .toList(),
                onChanged: (v) => setState(() => _frequency = v ?? 'daily'),
              ),
              const SizedBox(height: 20),
              AppButton(
                label: 'Create alert',
                loading: _saving,
                onPressed: _submit,
              ),
            ],
          ),
        ),
      ),
    );
  }
}
