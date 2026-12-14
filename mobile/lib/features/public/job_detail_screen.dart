import 'package:flutter/material.dart';
import 'package:provider/provider.dart';
import 'package:share_plus/share_plus.dart';

import '../../core/auth/auth_state.dart';
import '../../core/network/api_client.dart';
import '../../core/theme/app_theme.dart';
import '../../core/widgets/app_widgets.dart';
import '../auth/login_screen.dart';
import 'company_detail_screen.dart';
import 'jobs_screen.dart';

/// Public job detail. Pass [slug] (preferred — fetches `jobs/{slug}`) or a
/// [job] card map (its `slug` is used for the detail fetch).
class JobDetailScreen extends StatefulWidget {
  const JobDetailScreen({super.key, this.slug, this.job});

  final String? slug;
  final Map<String, dynamic>? job;

  @override
  State<JobDetailScreen> createState() => _JobDetailScreenState();
}

class _JobDetailScreenState extends State<JobDetailScreen> {
  final _api = ApiClient();

  Map<String, dynamic>? _job;
  List<dynamic> _similar = [];
  bool _loading = true;
  Object? _error;
  bool _applying = false;
  bool _saving = false;

  String? get _slug => widget.slug ?? widget.job?['slug']?.toString();

  @override
  void initState() {
    super.initState();
    // Seed header from the card map for a faster first paint.
    if (widget.job != null) {
      _job = Map<String, dynamic>.from(widget.job!);
    }
    _load();
  }

  Future<void> _load() async {
    final slug = _slug;
    if (slug == null) {
      setState(() {
        _loading = false;
        _error = ApiException('Missing job identifier.');
      });
      return;
    }
    try {
      final token = context.read<AuthState>().token;
      final data = await _api.get('jobs/$slug', token: token);
      if (!mounted) return;
      setState(() {
        _job = (data['job'] as Map?)?.cast<String, dynamic>() ?? _job;
        _loading = false;
      });
      _loadSimilar();
    } catch (e) {
      if (!mounted) return;
      setState(() {
        _error = e;
        _loading = false;
      });
    }
  }

  /// Fetches look-alike listings. The job payload has no category id, so we
  /// pull other active jobs from the same company and exclude this one.
  Future<void> _loadSimilar() async {
    final job = _job;
    final companyId = (job?['company'] as Map?)?['id'];
    if (companyId == null) return;
    try {
      final data = await _api.get(
        'jobs',
        query: {'company_id': companyId, 'per_page': 6},
      );
      if (!mounted) return;
      final currentId = job?['id'];
      final items = ((data['items'] as List?) ?? [])
          .where((j) => (j as Map)['id'] != currentId)
          .take(5)
          .toList();
      setState(() => _similar = items);
    } catch (_) {
      /* similar jobs are best-effort */
    }
  }

  void _shareJob() {
    final job = _job;
    if (job == null) return;
    final company = (job['company'] as Map?)?['name']?.toString() ?? '';
    final parts = [
      job['title']?.toString() ?? 'Job opening',
      if (company.isNotEmpty) 'at $company',
      if ((job['location']?.toString() ?? '').isNotEmpty)
        '— ${job['location']}',
      if ((job['salary']?.toString() ?? '').isNotEmpty) '• ${job['salary']}',
    ];
    SharePlus.instance.share(ShareParams(text: parts.join(' ')));
  }

  /// Loads the candidate's resumes, then opens the apply sheet which
  /// collects resume choice, cover letter and screening answers.
  Future<void> _apply() async {
    final job = _job;
    final auth = context.read<AuthState>();
    final jobId = job?['id'];
    if (jobId == null || _applying) return;

    List<Map<String, dynamic>> resumes = [];
    try {
      final data = await _api.get('candidate/resumes', token: auth.token);
      final raw = data is Map ? data['resumes'] : null;
      if (raw is List) {
        resumes = raw
            .whereType<Map>()
            .map((r) => Map<String, dynamic>.from(r))
            .toList();
      }
    } catch (_) {
      /* resume picker is optional — user can still apply */
    }
    if (!mounted) return;

    final questions = ((job?['screening_questions'] as List?) ?? [])
        .whereType<Map>()
        .map((q) => Map<String, dynamic>.from(q))
        .toList();

    final result = await showDialog<Map<String, dynamic>>(
      context: context,
      builder: (_) => _ApplySheet(questions: questions, resumes: resumes),
    );
    if (result == null || !mounted) return; // cancelled

    setState(() => _applying = true);
    try {
      final body = <String, dynamic>{
        if (result['resume_id'] != null) 'resume_id': result['resume_id'],
        if ((result['cover_letter']?.toString() ?? '').isNotEmpty)
          'cover_letter': result['cover_letter'],
        if ((result['answers'] as Map?)?.isNotEmpty == true)
          'answers': result['answers'],
      };
      await _api.post('jobs/$jobId/apply', body, token: auth.token);
      if (!mounted) return;
      setState(() {
        _job?['has_applied'] = true;
        _applying = false;
      });
      showSuccess(context, 'Application submitted.');
    } catch (e) {
      if (!mounted) return;
      setState(() => _applying = false);
      showApiError(context, e);
    }
  }

  Future<void> _toggleSave() async {
    final job = _job;
    final auth = context.read<AuthState>();
    final jobId = job?['id'];
    if (jobId == null || _saving) return;
    final currentlySaved = job?['is_saved'] == true;
    setState(() => _saving = true);
    try {
      if (currentlySaved) {
        await _api.delete('jobs/$jobId/save', token: auth.token);
      } else {
        await _api.post('jobs/$jobId/save', const {}, token: auth.token);
      }
      if (!mounted) return;
      setState(() {
        _job?['is_saved'] = !currentlySaved;
        _saving = false;
      });
      showSuccess(
        context,
        currentlySaved ? 'Removed from saved jobs.' : 'Job saved.',
      );
    } catch (e) {
      if (!mounted) return;
      setState(() => _saving = false);
      showApiError(context, e);
    }
  }

  @override
  Widget build(BuildContext context) {
    final auth = context.watch<AuthState>();
    final job = _job;
    final hasApplied = job?['has_applied'] == true;
    final isSaved = job?['is_saved'] == true;
    final company = (job?['company'] as Map?)?.cast<String, dynamic>() ?? {};

    return Scaffold(
      appBar: AppBar(
        title: Text(job?['title']?.toString() ?? 'Job details'),
        actions: [
          if (auth.isLoggedIn)
            IconButton(
              tooltip: isSaved ? 'Unsave job' : 'Save job',
              icon: _saving
                  ? const SizedBox(
                      width: 18,
                      height: 18,
                      child: CircularProgressIndicator(strokeWidth: 2),
                    )
                  : Icon(
                      isSaved
                          ? Icons.bookmark_rounded
                          : Icons.bookmark_border_rounded,
                      color: isSaved ? AppColors.primary : null,
                    ),
              onPressed: _toggleSave,
            ),
          IconButton(
            tooltip: 'Share job',
            icon: const Icon(Icons.share_rounded),
            onPressed: _shareJob,
          ),
        ],
      ),
      body: _buildBody(job, company),
      bottomNavigationBar: _buildActionBar(auth, hasApplied),
    );
  }

  Widget _buildBody(Map<String, dynamic>? job, Map<String, dynamic> company) {
    if (_loading && job == null) {
      return const LoadingView(message: 'Loading job…');
    }
    if (_error != null && job == null) {
      return ErrorView(error: _error!, onRetry: _load);
    }
    if (job == null) {
      return const EmptyState(
        icon: Icons.work_off_outlined,
        title: 'Job not found',
      );
    }

    final skills = (job['skills'] as List?) ?? [];
    final benefits = (job['benefits'] as List?) ?? [];
    final questions = (job['screening_questions'] as List?) ?? [];

    return RefreshIndicator(
      onRefresh: _load,
      child: ListView(
        padding: const EdgeInsets.all(16),
        children: [
          // ── Header card ─────────────────────────────────────────
          AppCard(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Row(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    AppAvatar(
                      name: company['name']?.toString(),
                      imageUrl: company['logo']?.toString(),
                      radius: 28,
                    ),
                    const SizedBox(width: 14),
                    Expanded(
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Text(
                            job['title']?.toString() ?? '',
                            style: const TextStyle(
                              fontSize: 19,
                              fontWeight: FontWeight.w800,
                            ),
                          ),
                          const SizedBox(height: 4),
                          Row(
                            children: [
                              Flexible(
                                child: Text(
                                  company['name']?.toString() ?? '',
                                  style: const TextStyle(
                                    fontSize: 14,
                                    color: AppColors.textSecondary,
                                  ),
                                  overflow: TextOverflow.ellipsis,
                                ),
                              ),
                              if (company['verified'] == true) ...[
                                const SizedBox(width: 4),
                                const Icon(
                                  Icons.verified_rounded,
                                  size: 16,
                                  color: AppColors.secondary,
                                ),
                              ],
                            ],
                          ),
                        ],
                      ),
                    ),
                    if (job['is_featured'] == true)
                      const Icon(
                        Icons.star_rounded,
                        color: AppColors.warning,
                        size: 22,
                      ),
                  ],
                ),
                const SizedBox(height: 14),
                Wrap(
                  spacing: 8,
                  runSpacing: 8,
                  children: [
                    if (job['salary'] != null &&
                        job['salary'].toString().isNotEmpty)
                      _badge(
                        Icons.payments_outlined,
                        job['salary'].toString(),
                        AppColors.success,
                      ),
                    if (job['location'] != null &&
                        job['location'].toString().isNotEmpty)
                      _badge(
                        Icons.place_outlined,
                        job['location'].toString(),
                        AppColors.info,
                      ),
                    if (job['job_type'] != null)
                      _badge(
                        Icons.work_outline_rounded,
                        job['job_type'].toString(),
                        AppColors.primary,
                      ),
                    if (job['work_mode'] != null)
                      _badge(
                        Icons.laptop_outlined,
                        job['work_mode'].toString(),
                        AppColors.secondary,
                      ),
                    if (job['is_remote'] == true)
                      _badge(
                        Icons.wifi_tethering_rounded,
                        'Remote',
                        AppColors.accent,
                      ),
                    if (job['is_fresher_friendly'] == true)
                      _badge(
                        Icons.eco_outlined,
                        'Fresher friendly',
                        AppColors.success,
                      ),
                    if (job['is_internship'] == true)
                      _badge(
                        Icons.school_outlined,
                        'Internship',
                        AppColors.warning,
                      ),
                  ],
                ),
                const SizedBox(height: 12),
                Wrap(
                  spacing: 14,
                  runSpacing: 6,
                  children: [
                    if (job['experience'] != null)
                      _meta(
                        Icons.timelapse_rounded,
                        job['experience'].toString(),
                      ),
                    if (job['posted_at'] != null)
                      _meta(
                        Icons.schedule_rounded,
                        job['posted_at'].toString(),
                      ),
                    if (job['deadline'] != null)
                      _meta(
                        Icons.event_busy_rounded,
                        'Apply by ${job['deadline']}',
                      ),
                  ],
                ),
              ],
            ),
          ),
          const SizedBox(height: 16),

          // ── About / description ─────────────────────────────────
          if ((job['description']?.toString() ?? '').isNotEmpty) ...[
            const SectionHeader(title: 'About this role'),
            AppCard(
              child: Text(
                job['description'].toString(),
                style: const TextStyle(
                  fontSize: 14,
                  height: 1.55,
                  color: AppColors.textPrimary,
                ),
              ),
            ),
            const SizedBox(height: 16),
          ],

          // ── Responsibilities ────────────────────────────────────
          if ((job['responsibilities']?.toString() ?? '').isNotEmpty) ...[
            const SectionHeader(title: 'Responsibilities'),
            AppCard(
              child: Text(
                job['responsibilities'].toString(),
                style: const TextStyle(
                  fontSize: 14,
                  height: 1.55,
                  color: AppColors.textPrimary,
                ),
              ),
            ),
            const SizedBox(height: 16),
          ],

          // ── Eligibility ─────────────────────────────────────────
          if ((job['eligibility_criteria']?.toString() ?? '').isNotEmpty) ...[
            const SectionHeader(title: 'Eligibility'),
            AppCard(
              child: Text(
                job['eligibility_criteria'].toString(),
                style: const TextStyle(
                  fontSize: 14,
                  height: 1.55,
                  color: AppColors.textPrimary,
                ),
              ),
            ),
            const SizedBox(height: 16),
          ],

          // ── Benefits ────────────────────────────────────────────
          if (benefits.isNotEmpty) ...[
            const SectionHeader(title: 'Benefits'),
            AppCard(
              child: Wrap(
                spacing: 8,
                runSpacing: 8,
                children: benefits
                    .map(
                      (b) => _chip(Icons.card_giftcard_rounded, b.toString()),
                    )
                    .toList(),
              ),
            ),
            const SizedBox(height: 16),
          ],

          // ── Skills ──────────────────────────────────────────────
          if (skills.isNotEmpty) ...[
            const SectionHeader(title: 'Skills'),
            AppCard(
              child: Wrap(
                spacing: 8,
                runSpacing: 8,
                children: skills
                    .map(
                      (s) => Container(
                        padding: const EdgeInsets.symmetric(
                          horizontal: 12,
                          vertical: 6,
                        ),
                        decoration: BoxDecoration(
                          color: AppColors.primary.withValues(alpha: 0.08),
                          borderRadius: BorderRadius.circular(20),
                        ),
                        child: Text(
                          s.toString(),
                          style: const TextStyle(
                            fontSize: 12,
                            color: AppColors.primary,
                            fontWeight: FontWeight.w600,
                          ),
                        ),
                      ),
                    )
                    .toList(),
              ),
            ),
            const SizedBox(height: 16),
          ],

          // ── Screening questions (informational) ─────────────────
          if (questions.isNotEmpty) ...[
            const SectionHeader(title: 'Screening questions'),
            AppCard(
              child: Column(
                children: questions
                    .asMap()
                    .entries
                    .map(
                      (e) => Padding(
                        padding: EdgeInsets.only(
                          bottom: e.key == questions.length - 1 ? 0 : 10,
                        ),
                        child: Row(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            Text(
                              '${e.key + 1}. ',
                              style: const TextStyle(
                                fontWeight: FontWeight.w700,
                              ),
                            ),
                            Expanded(
                              child: Text(
                                e.value['question']?.toString() ?? '',
                                style: const TextStyle(
                                  fontSize: 13,
                                  color: AppColors.textSecondary,
                                ),
                              ),
                            ),
                          ],
                        ),
                      ),
                    )
                    .toList(),
              ),
            ),
            const SizedBox(height: 16),
          ],

          // ── Company card ────────────────────────────────────────
          if (company.isNotEmpty) ...[
            const SectionHeader(title: 'Company'),
            AppCard(
              onTap: company['slug'] != null
                  ? () => Navigator.of(context).push(
                      MaterialPageRoute(
                        builder: (_) => CompanyDetailScreen(
                          slug: company['slug'].toString(),
                        ),
                      ),
                    )
                  : null,
              child: Row(
                children: [
                  AppAvatar(
                    name: company['name']?.toString(),
                    imageUrl: company['logo']?.toString(),
                    radius: 26,
                  ),
                  const SizedBox(width: 14),
                  Expanded(
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Row(
                          children: [
                            Flexible(
                              child: Text(
                                company['name']?.toString() ?? '',
                                style: const TextStyle(
                                  fontSize: 15,
                                  fontWeight: FontWeight.w700,
                                ),
                                overflow: TextOverflow.ellipsis,
                              ),
                            ),
                            if (company['verified'] == true) ...[
                              const SizedBox(width: 4),
                              const Icon(
                                Icons.verified_rounded,
                                size: 15,
                                color: AppColors.secondary,
                              ),
                            ],
                          ],
                        ),
                        if (company['industry'] != null ||
                            company['headquarters'] != null)
                          Text(
                            [company['industry'], company['headquarters']]
                                .whereType<String>()
                                .where((s) => s.isNotEmpty)
                                .join(' · '),
                            style: const TextStyle(
                              fontSize: 12,
                              color: AppColors.textSecondary,
                            ),
                          ),
                      ],
                    ),
                  ),
                  const Icon(
                    Icons.chevron_right_rounded,
                    color: AppColors.textMuted,
                  ),
                ],
              ),
            ),
          ],

          // ── Similar jobs ───────────────────────────────────────
          if (_similar.isNotEmpty) ...[
            const SizedBox(height: 16),
            const SectionHeader(title: 'Similar jobs'),
            ..._similar.map((j) {
              final similar = Map<String, dynamic>.from(j as Map);
              return Padding(
                padding: const EdgeInsets.only(bottom: 12),
                child: JobCard(
                  job: similar,
                  onTap: () => Navigator.of(context).pushReplacement(
                    MaterialPageRoute(
                      builder: (_) =>
                          JobDetailScreen(slug: similar['slug']?.toString()),
                    ),
                  ),
                ),
              );
            }),
          ],
          const SizedBox(height: 24),
        ],
      ),
    );
  }

  Widget _buildActionBar(AuthState auth, bool hasApplied) {
    // Employers/admins don't apply or save.
    if (auth.isLoggedIn && !auth.isCandidate) {
      return const SizedBox.shrink();
    }

    if (!auth.isLoggedIn) {
      return SafeArea(
        child: Padding(
          padding: const EdgeInsets.all(16),
          child: AppButton(
            label: 'Sign in to apply',
            icon: Icons.login_rounded,
            onPressed: () => Navigator.of(context)
                .push(MaterialPageRoute(builder: (_) => const LoginScreen())),
          ),
        ),
      );
    }

    return SafeArea(
      child: Padding(
        padding: const EdgeInsets.all(16),
        child: Row(
          children: [
            IconButton.filledTonal(
              onPressed: _toggleSave,
              icon: Icon(
                _job?['is_saved'] == true
                    ? Icons.bookmark_rounded
                    : Icons.bookmark_border_rounded,
              ),
            ),
            const SizedBox(width: 12),
            Expanded(
              child: AppButton(
                label: hasApplied ? 'Applied' : 'Apply Now',
                icon: hasApplied
                    ? Icons.check_circle_outline
                    : Icons.send_rounded,
                loading: _applying,
                onPressed: hasApplied ? null : _apply,
              ),
            ),
          ],
        ),
      ),
    );
  }

  Widget _badge(IconData icon, String text, Color color) {
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 5),
      decoration: BoxDecoration(
        color: color.withValues(alpha: 0.1),
        borderRadius: BorderRadius.circular(20),
        border: Border.all(color: color.withValues(alpha: 0.3)),
      ),
      child: Row(
        mainAxisSize: MainAxisSize.min,
        children: [
          Icon(icon, size: 13, color: color),
          const SizedBox(width: 4),
          Text(
            text,
            style: TextStyle(
              fontSize: 11,
              fontWeight: FontWeight.w600,
              color: color,
            ),
          ),
        ],
      ),
    );
  }

  Widget _meta(IconData icon, String text) {
    return Row(
      mainAxisSize: MainAxisSize.min,
      children: [
        Icon(icon, size: 14, color: AppColors.textMuted),
        const SizedBox(width: 4),
        Text(
          text,
          style: const TextStyle(fontSize: 12, color: AppColors.textSecondary),
        ),
      ],
    );
  }

  Widget _chip(IconData icon, String text) {
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 6),
      decoration: BoxDecoration(
        color: AppColors.accent.withValues(alpha: 0.1),
        borderRadius: BorderRadius.circular(20),
      ),
      child: Row(
        mainAxisSize: MainAxisSize.min,
        children: [
          Icon(icon, size: 13, color: AppColors.accent),
          const SizedBox(width: 4),
          Text(text, style: const TextStyle(fontSize: 12)),
        ],
      ),
    );
  }
}

/// Apply bottom-sheet: resume picker, cover letter and screening answers.
/// Pops `{ resume_id?, cover_letter, answers }` or null when cancelled.
class _ApplySheet extends StatefulWidget {
  const _ApplySheet({required this.questions, required this.resumes});

  final List<Map<String, dynamic>> questions;
  final List<Map<String, dynamic>> resumes;

  @override
  State<_ApplySheet> createState() => _ApplySheetState();
}

class _ApplySheetState extends State<_ApplySheet> {
  final _coverCtrl = TextEditingController();
  int? _resumeId;
  final Map<int, dynamic> _answers = {};
  final Map<int, TextEditingController> _textCtrls = {};
  String? _validationError;

  @override
  void dispose() {
    _coverCtrl.dispose();
    for (final c in _textCtrls.values) {
      c.dispose();
    }
    super.dispose();
  }

  TextEditingController _ctrlFor(int id) =>
      _textCtrls.putIfAbsent(id, TextEditingController.new);

  List<dynamic> _options(Map<String, dynamic> q) {
    final raw = q['options'];
    if (raw is List) return raw;
    return const [];
  }

  bool _isEmpty(dynamic v) =>
      v == null ||
      (v is String && v.trim().isEmpty) ||
      (v is List && v.isEmpty);

  void _submit() {
    // Validate required screening questions.
    for (final q in widget.questions) {
      final required = q['required'] == true || q['is_required'] == true;
      if (!required) continue;
      final id = (q['id'] as num?)?.toInt();
      if (id == null) continue;
      if (_isEmpty(_answers[id])) {
        setState(
          () => _validationError =
              'Please answer: ${q['question'] ?? 'required question'}',
        );
        return;
      }
    }
    Navigator.of(context).pop({
      'resume_id': _resumeId,
      'cover_letter': _coverCtrl.text.trim(),
      // JSON keys must be strings; the API matches them to question ids.
      'answers': _answers.map((k, v) => MapEntry('$k', v)),
    });
  }

  @override
  Widget build(BuildContext context) {
    final bottom = MediaQuery.of(context).viewInsets.bottom;
    return Material(
      color: Colors.transparent,
      borderRadius: BorderRadius.circular(20),
      clipBehavior: Clip.antiAlias,
      child: Padding(
        padding: EdgeInsets.only(bottom: bottom),
        child: DraggableScrollableSheet(
        expand: false,
        initialChildSize: 0.7,
        maxChildSize: 0.92,
        builder: (context, scroll) => ListView(
          controller: scroll,
          padding: const EdgeInsets.fromLTRB(20, 0, 20, 20),
          children: [
            const Text(
              'Apply for this job',
              style: TextStyle(fontSize: 18, fontWeight: FontWeight.w800),
            ),
            const SizedBox(height: 16),

            // ── Resume picker ────────────────────────────────────
            if (widget.resumes.isNotEmpty) ...[
              const Text(
                'Resume',
                style: TextStyle(fontSize: 14, fontWeight: FontWeight.w700),
              ),
              const SizedBox(height: 8),
              Wrap(
                spacing: 8,
                runSpacing: 8,
                children: widget.resumes.map((r) {
                  final id = (r['id'] as num?)?.toInt();
                  final title =
                      r['title']?.toString() ??
                      r['name']?.toString() ??
                      'Resume $id';
                  return ChoiceChip(
                    label: Text(title),
                    selected: _resumeId == id,
                    onSelected: (_) => setState(() => _resumeId = id),
                  );
                }).toList(),
              ),
              const SizedBox(height: 16),
            ],

            // ── Cover letter ─────────────────────────────────────
            AppTextField(
              controller: _coverCtrl,
              label: 'Cover letter (optional)',
              hint: 'Why are you a great fit?',
              maxLines: 4,
            ),
            const SizedBox(height: 16),

            // ── Screening questions ──────────────────────────────
            if (widget.questions.isNotEmpty) ...[
              const Text(
                'Screening questions',
                style: TextStyle(fontSize: 14, fontWeight: FontWeight.w700),
              ),
              const SizedBox(height: 8),
              ...widget.questions.map(_questionField),
            ],

            if (_validationError != null) ...[
              const SizedBox(height: 8),
              Text(
                _validationError!,
                style: const TextStyle(color: AppColors.danger, fontSize: 12),
              ),
            ],
            const SizedBox(height: 20),
            AppButton(label: 'Submit application', onPressed: _submit),
          ],
        ),
      ),
      ),
    );
  }

  Widget _questionField(Map<String, dynamic> q) {
    final id = (q['id'] as num?)?.toInt();
    if (id == null) return const SizedBox.shrink();
    final type = q['type']?.toString() ?? 'text';
    final required = q['required'] == true || q['is_required'] == true;
    final label = '${q['question']?.toString() ?? ''}${required ? ' *' : ''}';
    final options = _options(q);

    Widget field;
    switch (type) {
      case 'yes_no':
        field = Wrap(
          spacing: 8,
          children: [
            ChoiceChip(
              label: const Text('Yes'),
              selected: _answers[id] == 'yes',
              onSelected: (_) => setState(() => _answers[id] = 'yes'),
            ),
            ChoiceChip(
              label: const Text('No'),
              selected: _answers[id] == 'no',
              onSelected: (_) => setState(() => _answers[id] = 'no'),
            ),
          ],
        );
      case 'multiple_choice':
        if (options.isEmpty) {
          field = _textAnswer(id, label, multiline: false);
        } else {
          field = Wrap(
            spacing: 8,
            runSpacing: 8,
            children: options.map((o) {
              final v = o.toString();
              return ChoiceChip(
                label: Text(v),
                selected: _answers[id] == v,
                onSelected: (_) => setState(() => _answers[id] = v),
              );
            }).toList(),
          );
        }
      case 'number':
        field = AppTextField(
          controller: _ctrlFor(id),
          label: label,
          hint: 'Enter a number',
          keyboardType: TextInputType.number,
          onChanged: (v) => _answers[id] = v.trim(),
        );
      case 'textarea':
        field = AppTextField(
          controller: _ctrlFor(id),
          label: label,
          maxLines: 3,
          onChanged: (v) => _answers[id] = v.trim(),
        );
      default:
        field = _textAnswer(id, label, multiline: false);
    }

    return Padding(padding: const EdgeInsets.only(bottom: 14), child: field);
  }

  Widget _textAnswer(int id, String label, {required bool multiline}) {
    return AppTextField(
      controller: _ctrlFor(id),
      label: label,
      maxLines: multiline ? 3 : 1,
      onChanged: (v) => _answers[id] = v.trim(),
    );
  }
}
