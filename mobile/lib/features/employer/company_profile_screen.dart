import 'package:flutter/material.dart';
import 'package:provider/provider.dart';

import '../../core/auth/auth_state.dart';
import '../../core/theme/app_theme.dart';
import '../../core/widgets/app_widgets.dart';

/// Company profile: `GET employer/company` / `PATCH employer/company`.
class EmployerCompanyProfileScreen extends StatefulWidget {
  const EmployerCompanyProfileScreen({super.key});

  @override
  State<EmployerCompanyProfileScreen> createState() =>
      _EmployerCompanyProfileScreenState();
}

class _EmployerCompanyProfileScreenState
    extends State<EmployerCompanyProfileScreen> {
  Map<String, dynamic>? _company;
  List<dynamic> _industries = [];
  bool _loading = true;
  Object? _error;

  final _formKey = GlobalKey<FormState>();
  late final TextEditingController _name;
  late final TextEditingController _description;
  late final TextEditingController _website;
  late final TextEditingController _email;
  late final TextEditingController _phone;
  late final TextEditingController _companySize;
  late final TextEditingController _establishedYear;
  late final TextEditingController _headquarters;
  late final TextEditingController _linkedin;
  int? _industryId;
  bool _saving = false;
  bool _editMode = false;

  @override
  void initState() {
    super.initState();
    _name = TextEditingController();
    _description = TextEditingController();
    _website = TextEditingController();
    _email = TextEditingController();
    _phone = TextEditingController();
    _companySize = TextEditingController();
    _establishedYear = TextEditingController();
    _headquarters = TextEditingController();
    _linkedin = TextEditingController();
    _load();
  }

  @override
  void dispose() {
    for (final c in [
      _name,
      _description,
      _website,
      _email,
      _phone,
      _companySize,
      _establishedYear,
      _headquarters,
      _linkedin,
    ]) {
      c.dispose();
    }
    super.dispose();
  }

  Future<void> _load() async {
    setState(() {
      _loading = true;
      _error = null;
    });
    try {
      final auth = context.read<AuthState>();
      final results = await Future.wait([
        auth.api.get('employer/company', token: auth.token),
        auth.api.get('master-data'),
      ]);
      if (!mounted) return;
      final companyData =
          results[0] is Map && (results[0] as Map)['company'] is Map
          ? Map<String, dynamic>.from((results[0] as Map)['company'] as Map)
          : <String, dynamic>{};
      final master = results[1] is Map
          ? Map<String, dynamic>.from(results[1] as Map)
          : const {};
      setState(() {
        _company = companyData;
        _industries = master['industries'] is List
            ? master['industries'] as List
            : const [];
        _fill(companyData);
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

  void _fill(Map<String, dynamic> c) {
    _name.text = c['name']?.toString() ?? '';
    _description.text = c['description']?.toString() ?? '';
    _website.text = c['website']?.toString() ?? '';
    _email.text = c['email']?.toString() ?? '';
    _phone.text = c['phone']?.toString() ?? '';
    _companySize.text = c['company_size']?.toString() ?? '';
    _establishedYear.text = c['established_year']?.toString() ?? '';
    _headquarters.text = c['headquarters']?.toString() ?? '';
    _linkedin.text = c['linkedin_url']?.toString() ?? '';
    _industryId = c['industry_id'] is int
        ? c['industry_id'] as int
        : int.tryParse('${c['industry_id']}');
  }

  Future<void> _save() async {
    if (!(_formKey.currentState?.validate() ?? false)) return;
    setState(() => _saving = true);
    try {
      final auth = context.read<AuthState>();
      await auth.api.patch('employer/company', {
        'name': _name.text.trim(),
        if (_industryId != null) 'industry_id': _industryId,
        if (_description.text.trim().isNotEmpty)
          'description': _description.text.trim(),
        if (_website.text.trim().isNotEmpty) 'website': _website.text.trim(),
        if (_email.text.trim().isNotEmpty) 'email': _email.text.trim(),
        if (_phone.text.trim().isNotEmpty) 'phone': _phone.text.trim(),
        if (_companySize.text.trim().isNotEmpty)
          'company_size': _companySize.text.trim(),
        if (_establishedYear.text.trim().isNotEmpty)
          'established_year': int.tryParse(_establishedYear.text.trim()),
        if (_headquarters.text.trim().isNotEmpty)
          'headquarters': _headquarters.text.trim(),
        if (_linkedin.text.trim().isNotEmpty)
          'linkedin_url': _linkedin.text.trim(),
      }, token: auth.token);
      if (!mounted) return;
      showSuccess(context, 'Company profile updated.');
      setState(() => _editMode = false);
      _load();
    } catch (e) {
      if (mounted) showApiError(context, e);
    } finally {
      if (mounted) setState(() => _saving = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(
        title: const Text('Company Profile'),
        actions: [
          if (!_editMode && _company != null)
            IconButton(
              icon: const Icon(Icons.edit_outlined),
              onPressed: () => setState(() => _editMode = true),
            ),
        ],
      ),
      body: _loading
          ? const LoadingView()
          : _error != null
          ? ErrorView(error: _error!, onRetry: _load)
          : _company == null
          ? const EmptyState(
              icon: Icons.business_outlined,
              title: 'No company found',
              message: 'Your account is not linked to a company.',
            )
          : _editMode
          ? _buildForm()
          : _buildView(),
    );
  }

  Widget _buildView() {
    final c = _company!;
    final industry = c['industry'] is Map
        ? (c['industry'] as Map)['name']?.toString()
        : null;
    return ListView(
      padding: const EdgeInsets.all(16),
      children: [
        AppCard(
          child: Column(
            children: [
              Row(
                children: [
                  if ((c['logo']?.toString() ?? '').isNotEmpty)
                    ClipRRect(
                      borderRadius: BorderRadius.circular(10),
                      child: Image.network(
                        c['logo'].toString(),
                        width: 52,
                        height: 52,
                        errorBuilder: (_, _, _) =>
                            _logoFallback(c['name']?.toString()),
                      ),
                    )
                  else
                    _logoFallback(c['name']?.toString()),
                  const SizedBox(width: 14),
                  Expanded(
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Text(
                          c['name']?.toString() ?? '',
                          style: const TextStyle(
                            fontSize: 18,
                            fontWeight: FontWeight.w800,
                          ),
                        ),
                        if (industry != null)
                          Text(
                            industry,
                            style: const TextStyle(
                              fontSize: 13,
                              color: AppColors.textSecondary,
                            ),
                          ),
                      ],
                    ),
                  ),
                  StatusBadge(
                    status:
                        c['verification_status']?.toString() ?? 'unverified',
                  ),
                ],
              ),
              const Divider(height: 24),
              InfoRow(label: 'Email', value: c['email']?.toString() ?? ''),
              InfoRow(label: 'Phone', value: c['phone']?.toString() ?? ''),
              InfoRow(label: 'Website', value: c['website']?.toString() ?? ''),
              InfoRow(
                label: 'LinkedIn',
                value: c['linkedin_url']?.toString() ?? '',
              ),
              InfoRow(
                label: 'Headquarters',
                value: c['headquarters']?.toString() ?? '',
              ),
              InfoRow(
                label: 'Company size',
                value: c['company_size']?.toString() ?? '',
              ),
              InfoRow(
                label: 'Established',
                value: c['established_year']?.toString() ?? '',
              ),
            ],
          ),
        ),
        if ((c['description']?.toString() ?? '').isNotEmpty) ...[
          const SizedBox(height: 16),
          const SectionHeader(title: 'About'),
          AppCard(
            child: Text(
              c['description'].toString(),
              style: const TextStyle(fontSize: 13, height: 1.5),
            ),
          ),
        ],
      ],
    );
  }

  Widget _logoFallback(String? name) {
    final initial = (name ?? '?').trim().isEmpty
        ? '?'
        : name!.trim()[0].toUpperCase();
    return Container(
      width: 52,
      height: 52,
      decoration: BoxDecoration(
        color: AppColors.primary.withValues(alpha: 0.12),
        borderRadius: BorderRadius.circular(10),
      ),
      child: Center(
        child: Text(
          initial,
          style: const TextStyle(
            color: AppColors.primary,
            fontWeight: FontWeight.w800,
            fontSize: 22,
          ),
        ),
      ),
    );
  }

  Widget _buildForm() {
    return Form(
      key: _formKey,
      child: ListView(
        padding: const EdgeInsets.all(16),
        children: [
          AppTextField(
            controller: _name,
            label: 'Company name *',
            validator: (v) =>
                (v == null || v.trim().isEmpty) ? 'Required' : null,
          ),
          const SizedBox(height: 14),
          DropdownButtonFormField<int>(
            initialValue:
                _industries.any(
                  (it) =>
                      it is Map &&
                      (it['id'] is int
                          ? it['id'] == _industryId
                          : '${it['id']}' == '$_industryId'),
                )
                ? _industryId
                : null,
            isExpanded: true,
            decoration: const InputDecoration(labelText: 'Industry'),
            items: _industries.whereType<Map>().map((it) {
              final id = it['id'] is int
                  ? it['id'] as int
                  : int.tryParse('${it['id']}');
              return DropdownMenuItem<int>(
                value: id,
                child: Text(it['name']?.toString() ?? ''),
              );
            }).toList(),
            onChanged: (v) => setState(() => _industryId = v),
          ),
          const SizedBox(height: 14),
          AppTextField(
            controller: _description,
            label: 'Description',
            maxLines: 4,
          ),
          const SizedBox(height: 14),
          AppTextField(
            controller: _website,
            label: 'Website',
            keyboardType: TextInputType.url,
            hint: 'https://',
          ),
          const SizedBox(height: 14),
          AppTextField(
            controller: _email,
            label: 'Email',
            keyboardType: TextInputType.emailAddress,
          ),
          const SizedBox(height: 14),
          AppTextField(
            controller: _phone,
            label: 'Phone',
            keyboardType: TextInputType.phone,
          ),
          const SizedBox(height: 14),
          AppTextField(
            controller: _companySize,
            label: 'Company size',
            hint: 'e.g. 11-50',
          ),
          const SizedBox(height: 14),
          AppTextField(
            controller: _establishedYear,
            label: 'Established year',
            keyboardType: TextInputType.number,
          ),
          const SizedBox(height: 14),
          AppTextField(controller: _headquarters, label: 'Headquarters'),
          const SizedBox(height: 14),
          AppTextField(
            controller: _linkedin,
            label: 'LinkedIn URL',
            keyboardType: TextInputType.url,
            hint: 'https://linkedin.com/company/...',
          ),
          const SizedBox(height: 24),
          AppButton(
            label: 'Save changes',
            icon: Icons.save_outlined,
            loading: _saving,
            onPressed: _save,
          ),
          const SizedBox(height: 12),
          OutlinedButton(
            onPressed: () => setState(() => _editMode = false),
            child: const Text('Cancel'),
          ),
          const SizedBox(height: 24),
        ],
      ),
    );
  }
}
