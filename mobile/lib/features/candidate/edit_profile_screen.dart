import 'package:flutter/material.dart';
import 'package:provider/provider.dart';

import '../../core/auth/auth_state.dart';
import '../../core/network/api_client.dart';
import '../../core/theme/app_theme.dart';
import '../../core/widgets/app_widgets.dart';
import 'candidate_widgets.dart';

/// Edit candidate profile (PATCH candidate/profile) + skills picker
/// (POST candidate/profile/skills).
class EditProfileScreen extends StatefulWidget {
  const EditProfileScreen({super.key});

  @override
  State<EditProfileScreen> createState() => _EditProfileScreenState();
}

class _EditProfileScreenState extends State<EditProfileScreen> {
  final _formKey = GlobalKey<FormState>();
  bool _loading = true;
  bool _saving = false;
  bool _savingSkills = false;
  Object? _error;

  // Controllers
  late final TextEditingController _headline;
  late final TextEditingController _about;
  late final TextEditingController _location;
  late final TextEditingController _expectedSalary;
  late final TextEditingController _experienceYears;
  late final TextEditingController _noticePeriod;
  late final TextEditingController _portfolioUrl;
  late final TextEditingController _linkedinUrl;
  late final TextEditingController _githubUrl;

  String? _workMode;
  static const _workModes = ['on-site', 'remote', 'hybrid'];

  List<Map<String, dynamic>> _allSkills = [];
  final Set<int> _selectedSkillIds = {};
  final Map<int, String> _skillProficiencies = {};

  static const _proficiencies = [
    'beginner',
    'intermediate',
    'advanced',
    'expert',
  ];

  @override
  void initState() {
    super.initState();
    _headline = TextEditingController();
    _about = TextEditingController();
    _location = TextEditingController();
    _expectedSalary = TextEditingController();
    _experienceYears = TextEditingController();
    _noticePeriod = TextEditingController();
    _portfolioUrl = TextEditingController();
    _linkedinUrl = TextEditingController();
    _githubUrl = TextEditingController();
    _load();
  }

  @override
  void dispose() {
    for (final c in [
      _headline,
      _about,
      _location,
      _expectedSalary,
      _experienceYears,
      _noticePeriod,
      _portfolioUrl,
      _linkedinUrl,
      _githubUrl,
    ]) {
      c.dispose();
    }
    super.dispose();
  }

  String _str(Map<String, dynamic> m, String key) => m[key]?.toString() ?? '';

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
      final results = await Future.wait([
        auth.api.get('candidate/profile', token: token),
        auth.api.get('skills', query: {'per_page': 100}),
      ]);
      if (!mounted) return;
      final profile = asMap(asMap(results[0])['profile']);
      final skillsData = results[1];
      final skillList = skillsData is List
          ? asMapList(skillsData)
          : asMapList(asMap(skillsData)['items']);

      _headline.text = _str(profile, 'headline');
      _about.text = _str(profile, 'about');
      _location.text = _str(profile, 'current_location');
      _expectedSalary.text = profile['expected_salary']?.toString() ?? '';
      _experienceYears.text =
          profile['total_experience_years']?.toString() ?? '';
      _noticePeriod.text = _str(profile, 'notice_period');
      _portfolioUrl.text = _str(profile, 'portfolio_url');
      _linkedinUrl.text = _str(profile, 'linkedin_url');
      _githubUrl.text = _str(profile, 'github_url');
      final wm = _str(profile, 'preferred_work_mode');
      _workMode = _workModes.contains(wm) ? wm : null;

      _allSkills = skillList;
      _selectedSkillIds
        ..clear()
        ..addAll(
          asMapList(profile['skills'])
              .map((s) {
                final id = s['id'];
                // Skill may be nested (pivot) or direct.
                final sid = id ?? asMap(s['skill'])['id'];
                return sid is num ? sid.toInt() : int.tryParse('$sid') ?? -1;
              })
              .where((id) => id >= 0),
        );
      _skillProficiencies
        ..clear()
        ..addEntries(
          asMapList(profile['skills'])
              .map((s) {
                final id = s['id'];
                final sid = id ?? asMap(s['skill'])['id'];
                final skillId = sid is num
                    ? sid.toInt()
                    : int.tryParse('$sid') ?? -1;
                final pivot = asMap(s['pivot']);
                var prof = pivot['proficiency']?.toString() ?? 'intermediate';
                if (!_proficiencies.contains(prof)) prof = 'intermediate';
                return MapEntry(skillId, prof);
              })
              .where((e) => e.key >= 0),
        );

      setState(() => _loading = false);
    } catch (e) {
      if (!mounted) return;
      setState(() {
        _error = e;
        _loading = false;
      });
    }
  }

  Future<void> _saveProfile() async {
    if (!(_formKey.currentState?.validate() ?? false)) return;
    final auth = context.read<AuthState>();
    final token = auth.token;
    if (token == null) return;

    setState(() => _saving = true);
    try {
      await auth.api.patch('candidate/profile', {
        'headline': _headline.text.trim(),
        'about': _about.text.trim(),
        'current_location': _location.text.trim(),
        if (_expectedSalary.text.trim().isNotEmpty)
          'expected_salary': double.tryParse(_expectedSalary.text.trim()),
        if (_experienceYears.text.trim().isNotEmpty)
          'total_experience_years': int.tryParse(_experienceYears.text.trim()),
        'notice_period': _noticePeriod.text.trim(),
        if (_workMode != null) 'preferred_work_mode': _workMode,
        'portfolio_url': _portfolioUrl.text.trim(),
        'linkedin_url': _linkedinUrl.text.trim(),
        'github_url': _githubUrl.text.trim(),
      }, token: token);
      if (!mounted) return;
      showSuccess(context, 'Profile updated.');
    } on ApiException catch (e) {
      if (mounted) showApiError(context, e);
    } catch (e) {
      if (mounted) showApiError(context, e);
    } finally {
      if (mounted) setState(() => _saving = false);
    }
  }

  Future<void> _saveSkills() async {
    final auth = context.read<AuthState>();
    final token = auth.token;
    if (token == null) return;

    setState(() => _savingSkills = true);
    try {
      await auth.api.post('candidate/profile/skills', {
        'skills': _selectedSkillIds
            .map(
              (id) => {
                'id': id,
                'proficiency': _skillProficiencies[id] ?? 'intermediate',
              },
            )
            .toList(),
      }, token: token);
      if (!mounted) return;
      showSuccess(context, 'Skills updated.');
    } catch (e) {
      if (mounted) showApiError(context, e);
    } finally {
      if (mounted) setState(() => _savingSkills = false);
    }
  }

  String? _urlValidator(String? v) {
    if (v == null || v.trim().isEmpty) return null;
    final uri = Uri.tryParse(v.trim());
    if (uri == null || !uri.hasScheme) return 'Enter a valid URL';
    return null;
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(title: const Text('Edit profile')),
      body: _loading
          ? const LoadingView(message: 'Loading profile…')
          : _error != null
          ? ErrorView(error: _error!, onRetry: _load)
          : Form(
              key: _formKey,
              child: ListView(
                padding: const EdgeInsets.all(16),
                children: [
                  AppTextField(
                    controller: _headline,
                    label: 'Headline',
                    hint: 'e.g. Senior Flutter Developer',
                    maxLines: 1,
                  ),
                  const SizedBox(height: 14),
                  AppTextField(
                    controller: _about,
                    label: 'About',
                    hint: 'Tell employers about yourself',
                    maxLines: 5,
                  ),
                  const SizedBox(height: 14),
                  AppTextField(
                    controller: _location,
                    label: 'Current location',
                    prefixIcon: Icons.place_outlined,
                  ),
                  const SizedBox(height: 14),
                  Row(
                    children: [
                      Expanded(
                        child: AppTextField(
                          controller: _experienceYears,
                          label: 'Experience (years)',
                          keyboardType: TextInputType.number,
                        ),
                      ),
                      const SizedBox(width: 12),
                      Expanded(
                        child: AppTextField(
                          controller: _expectedSalary,
                          label: 'Expected salary',
                          keyboardType: const TextInputType.numberWithOptions(
                            decimal: true,
                          ),
                        ),
                      ),
                    ],
                  ),
                  const SizedBox(height: 14),
                  AppTextField(
                    controller: _noticePeriod,
                    label: 'Notice period',
                    hint: 'e.g. 30 days',
                  ),
                  const SizedBox(height: 14),
                  DropdownButtonFormField<String>(
                    initialValue: _workMode,
                    decoration: const InputDecoration(
                      labelText: 'Preferred work mode',
                    ),
                    items: _workModes
                        .map(
                          (m) => DropdownMenuItem(
                            value: m,
                            child: Text(
                              m
                                  .replaceAll('-', ' ')
                                  .split(' ')
                                  .map(
                                    (w) => w.isEmpty
                                        ? ''
                                        : w[0].toUpperCase() + w.substring(1),
                                  )
                                  .join(' '),
                            ),
                          ),
                        )
                        .toList(),
                    onChanged: (v) => setState(() => _workMode = v),
                  ),
                  const SizedBox(height: 14),
                  AppTextField(
                    controller: _portfolioUrl,
                    label: 'Portfolio URL',
                    keyboardType: TextInputType.url,
                    validator: _urlValidator,
                  ),
                  const SizedBox(height: 14),
                  AppTextField(
                    controller: _linkedinUrl,
                    label: 'LinkedIn URL',
                    keyboardType: TextInputType.url,
                    validator: _urlValidator,
                  ),
                  const SizedBox(height: 14),
                  AppTextField(
                    controller: _githubUrl,
                    label: 'GitHub URL',
                    keyboardType: TextInputType.url,
                    validator: _urlValidator,
                  ),
                  const SizedBox(height: 20),
                  AppButton(
                    label: 'Save profile',
                    loading: _saving,
                    onPressed: _saveProfile,
                  ),
                  const SizedBox(height: 28),
                  const SectionHeader(title: 'Skills'),
                  if (_allSkills.isEmpty)
                    const Padding(
                      padding: EdgeInsets.symmetric(vertical: 12),
                      child: Text(
                        'No skills available.',
                        style: TextStyle(color: AppColors.textSecondary),
                      ),
                    )
                  else
                    Wrap(
                      spacing: 8,
                      runSpacing: 8,
                      children: _allSkills.map((s) {
                        final id = s['id'] is num
                            ? (s['id'] as num).toInt()
                            : int.tryParse('${s['id']}') ?? -1;
                        final name = s['name']?.toString() ?? '';
                        final selected = _selectedSkillIds.contains(id);
                        return FilterChip(
                          label: Text(name),
                          selected: selected,
                          onSelected: (v) => setState(() {
                            if (v) {
                              _selectedSkillIds.add(id);
                              _skillProficiencies.putIfAbsent(
                                id,
                                () => 'intermediate',
                              );
                            } else {
                              _selectedSkillIds.remove(id);
                              _skillProficiencies.remove(id);
                            }
                          }),
                        );
                      }).toList(),
                    ),
                  if (_selectedSkillIds.isNotEmpty) ...[
                    const SizedBox(height: 12),
                    const Text(
                      'Proficiency',
                      style: TextStyle(
                        fontSize: 13,
                        fontWeight: FontWeight.w600,
                      ),
                    ),
                    const SizedBox(height: 4),
                    ..._selectedSkillIds.map((id) {
                      final skill = _allSkills.firstWhere(
                        (s) =>
                            (s['id'] is num
                                ? (s['id'] as num).toInt()
                                : int.tryParse('${s['id']}') ?? -1) ==
                            id,
                        orElse: () => const <String, dynamic>{},
                      );
                      final name = skill['name']?.toString() ?? 'Skill';
                      return Padding(
                        padding: const EdgeInsets.symmetric(vertical: 4),
                        child: Row(
                          children: [
                            Expanded(
                              child: Text(
                                name,
                                style: const TextStyle(fontSize: 13),
                                maxLines: 1,
                                overflow: TextOverflow.ellipsis,
                              ),
                            ),
                            const SizedBox(width: 12),
                            DropdownButton<String>(
                              value:
                                  _proficiencies.contains(
                                    _skillProficiencies[id],
                                  )
                                  ? _skillProficiencies[id]
                                  : 'intermediate',
                              underline: const SizedBox.shrink(),
                              isDense: true,
                              items: _proficiencies
                                  .map(
                                    (p) => DropdownMenuItem(
                                      value: p,
                                      child: Text(
                                        p[0].toUpperCase() + p.substring(1),
                                      ),
                                    ),
                                  )
                                  .toList(),
                              onChanged: (v) => setState(() {
                                if (v != null) {
                                  _skillProficiencies[id] = v;
                                }
                              }),
                            ),
                          ],
                        ),
                      );
                    }),
                  ],
                  const SizedBox(height: 16),
                  AppButton(
                    label: 'Save skills',
                    outline: true,
                    loading: _savingSkills,
                    onPressed: _selectedSkillIds.isEmpty ? null : _saveSkills,
                  ),
                  const SizedBox(height: 24),
                ],
              ),
            ),
    );
  }
}
