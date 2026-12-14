import 'package:flutter/material.dart';
import 'package:provider/provider.dart';

import '../../core/auth/auth_state.dart';
import '../../core/theme/app_theme.dart';
import '../../core/widgets/app_widgets.dart';
import 'applicant_detail_screen.dart';

/// Employer offer list: `GET employer/offers` (paginated JobOffer models with
/// `application.job` / `application.candidate`).
class EmployerOffersScreen extends StatefulWidget {
  const EmployerOffersScreen({super.key});

  @override
  State<EmployerOffersScreen> createState() => _EmployerOffersScreenState();
}

class _EmployerOffersScreenState extends State<EmployerOffersScreen> {
  List<dynamic> _items = [];
  List<dynamic> _applications = [];
  Map<String, dynamic>? _pagination;
  bool _loading = true;
  bool _loadingMore = false;
  Object? _error;

  @override
  void initState() {
    super.initState();
    _load();
    _loadApplications();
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
        'employer/offers',
        token: auth.token,
        query: {'page': page},
      );
      if (!mounted) return;
      final map = Map<String, dynamic>.from(data as Map);
      final items = map['items'] is List ? map['items'] as List : const [];
      setState(() {
        _items = page == 1 ? items : [..._items, ...items];
        _pagination = map['pagination'] is Map
            ? Map<String, dynamic>.from(map['pagination'] as Map)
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

  Future<void> _loadApplications() async {
    try {
      final auth = context.read<AuthState>();
      final data = await auth.api.get(
        'employer/applicants',
        token: auth.token,
        query: {'per_page': 50},
      );
      if (!mounted) return;
      final map = Map<String, dynamic>.from(data as Map);
      setState(() {
        _applications = map['items'] is List ? map['items'] as List : const [];
      });
    } catch (_) {
      /* picker will be empty */
    }
  }

  Future<void> _sendOffer() async {
    final created = await showModalBottomSheet<bool>(
      context: context,
      isScrollControlled: true,
      builder: (_) => _SendOfferSheet(applications: _applications),
    );
    if (created == true) _load();
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(title: const Text('Offers')),
      floatingActionButton: FloatingActionButton.extended(
        onPressed: _sendOffer,
        icon: const Icon(Icons.send_outlined),
        label: const Text('Send Offer'),
      ),
      body: _loading
          ? const LoadingView()
          : _error != null
          ? ErrorView(error: _error!, onRetry: _load)
          : _items.isEmpty
          ? const EmptyState(
              icon: Icons.workspace_premium_outlined,
              title: 'No offers yet',
              message: 'Offers you send to candidates will appear here.',
            )
          : RefreshIndicator(
              onRefresh: _load,
              child: ListView.separated(
                padding: const EdgeInsets.fromLTRB(16, 8, 16, 90),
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
                  final o = Map<String, dynamic>.from(_items[i] as Map);
                  return _OfferCard(offer: o);
                },
              ),
            ),
    );
  }
}

class _OfferCard extends StatelessWidget {
  const _OfferCard({required this.offer});

  final Map<String, dynamic> offer;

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
    final app = offer['application'] is Map
        ? Map<String, dynamic>.from(offer['application'] as Map)
        : const <String, dynamic>{};
    final candidate = app['candidate'] is Map
        ? Map<String, dynamic>.from(app['candidate'] as Map)
        : const <String, dynamic>{};
    final job = app['job'] is Map
        ? Map<String, dynamic>.from(app['job'] as Map)
        : const <String, dynamic>{};

    final name = candidate['name']?.toString() ?? 'Candidate';
    final designation = offer['designation']?.toString() ?? 'Offer';
    final salary = offer['salary'];
    final currency = offer['salary_currency']?.toString() ?? '';

    return AppCard(
      padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 12),
      onTap: app['id'] != null
          ? () => Navigator.of(context).push(
              MaterialPageRoute(
                builder: (_) => ApplicantDetailScreen(applicationId: app['id']),
              ),
            )
          : null,
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          AppAvatar(
            name: name,
            imageUrl: candidate['avatar']?.toString(),
            radius: 22,
          ),
          const SizedBox(width: 12),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  '$name — $designation',
                  style: const TextStyle(
                    fontWeight: FontWeight.w700,
                    fontSize: 14,
                  ),
                ),
                Text(
                  job['title']?.toString() ?? '',
                  style: const TextStyle(
                    fontSize: 12,
                    color: AppColors.textSecondary,
                  ),
                ),
                const SizedBox(height: 4),
                Text(
                  [
                    if (salary != null) '$currency $salary',
                    if ((offer['joining_date']?.toString() ?? '').isNotEmpty)
                      'Joining ${_fmtDate(offer['joining_date']?.toString())}',
                    if ((offer['offer_number']?.toString() ?? '').isNotEmpty)
                      offer['offer_number'].toString(),
                  ].where((e) => e.isNotEmpty).join('  •  '),
                  style: const TextStyle(
                    fontSize: 12,
                    color: AppColors.textSecondary,
                  ),
                ),
              ],
            ),
          ),
          Column(
            crossAxisAlignment: CrossAxisAlignment.end,
            children: [
              StatusBadge(status: offer['status']?.toString() ?? 'sent'),
              const SizedBox(height: 4),
              Text(
                'Sent ${_fmtDate(offer['sent_at']?.toString())}',
                style: const TextStyle(
                  fontSize: 11,
                  color: AppColors.textMuted,
                ),
              ),
            ],
          ),
        ],
      ),
    );
  }
}

/// Bottom sheet to send an offer for a chosen application.
class _SendOfferSheet extends StatefulWidget {
  const _SendOfferSheet({required this.applications});

  final List<dynamic> applications;

  @override
  State<_SendOfferSheet> createState() => _SendOfferSheetState();
}

class _SendOfferSheetState extends State<_SendOfferSheet> {
  final _formKey = GlobalKey<FormState>();
  dynamic _applicationId;
  final _designation = TextEditingController();
  final _salary = TextEditingController();
  final _workLocation = TextEditingController();
  DateTime? _joiningDate;
  bool _saving = false;

  @override
  void dispose() {
    for (final c in [_designation, _salary, _workLocation]) {
      c.dispose();
    }
    super.dispose();
  }

  Future<void> _pickJoining() async {
    final picked = await showDatePicker(
      context: context,
      initialDate: DateTime.now().add(const Duration(days: 30)),
      firstDate: DateTime.now(),
      lastDate: DateTime.now().add(const Duration(days: 365)),
    );
    if (picked != null) setState(() => _joiningDate = picked);
  }

  Future<void> _submit() async {
    if (_applicationId == null) {
      showApiError(context, 'Please select an applicant.');
      return;
    }
    if (!(_formKey.currentState?.validate() ?? false)) return;
    setState(() => _saving = true);
    try {
      final auth = context.read<AuthState>();
      await auth.api.post('employer/offers', {
        'application_id': _applicationId,
        'designation': _designation.text.trim(),
        'salary': double.tryParse(_salary.text.trim()) ?? 0,
        if (_joiningDate != null)
          'joining_date':
              '${_joiningDate!.year.toString().padLeft(4, '0')}-${_joiningDate!.month.toString().padLeft(2, '0')}-${_joiningDate!.day.toString().padLeft(2, '0')}',
        if (_workLocation.text.trim().isNotEmpty)
          'work_location': _workLocation.text.trim(),
      }, token: auth.token);
      if (!mounted) return;
      showSuccess(context, 'Offer sent.');
      Navigator.of(context).pop(true);
    } catch (e) {
      if (mounted) showApiError(context, e);
    } finally {
      if (mounted) setState(() => _saving = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    return Padding(
      padding: EdgeInsets.only(
        left: 20,
        right: 20,
        top: 20,
        bottom: MediaQuery.of(context).viewInsets.bottom + 24,
      ),
      child: Form(
        key: _formKey,
        child: SingleChildScrollView(
          child: Column(
            mainAxisSize: MainAxisSize.min,
            crossAxisAlignment: CrossAxisAlignment.stretch,
            children: [
              const Text(
                'Send offer',
                style: TextStyle(fontSize: 18, fontWeight: FontWeight.w800),
              ),
              const SizedBox(height: 16),
              DropdownButtonFormField<dynamic>(
                initialValue: _applicationId,
                isExpanded: true,
                decoration: const InputDecoration(labelText: 'Applicant *'),
                items: widget.applications.whereType<Map>().map((raw) {
                  final a = Map<String, dynamic>.from(raw);
                  final c = a['candidate'] is Map
                      ? Map<String, dynamic>.from(a['candidate'] as Map)
                      : const <String, dynamic>{};
                  return DropdownMenuItem<dynamic>(
                    value: a['id'],
                    child: Text(
                      '${c['name'] ?? 'Candidate'} — ${a['job_title'] ?? ''}',
                      overflow: TextOverflow.ellipsis,
                    ),
                  );
                }).toList(),
                onChanged: (v) => setState(() => _applicationId = v),
              ),
              const SizedBox(height: 12),
              AppTextField(
                controller: _designation,
                label: 'Designation *',
                validator: (v) =>
                    (v == null || v.trim().isEmpty) ? 'Required' : null,
              ),
              const SizedBox(height: 12),
              AppTextField(
                controller: _salary,
                label: 'Salary *',
                keyboardType: TextInputType.number,
                validator: (v) {
                  final n = double.tryParse(v ?? '');
                  if (n == null || n < 0) return 'Enter a valid amount';
                  return null;
                },
              ),
              const SizedBox(height: 12),
              AppTextField(controller: _workLocation, label: 'Work location'),
              const SizedBox(height: 12),
              InkWell(
                onTap: _pickJoining,
                borderRadius: BorderRadius.circular(10),
                child: InputDecorator(
                  decoration: const InputDecoration(
                    labelText: 'Joining date',
                    suffixIcon: Icon(Icons.calendar_today_outlined, size: 18),
                  ),
                  child: Text(
                    _joiningDate == null
                        ? 'Select date'
                        : '${_joiningDate!.day}/${_joiningDate!.month}/${_joiningDate!.year}',
                  ),
                ),
              ),
              const SizedBox(height: 20),
              AppButton(
                label: 'Send offer',
                icon: Icons.send_outlined,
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
