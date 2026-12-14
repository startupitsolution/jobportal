import 'package:flutter/material.dart';
import 'package:provider/provider.dart';

import '../../core/auth/auth_state.dart';
import '../../core/network/api_client.dart';
import '../../core/theme/app_theme.dart';
import '../../core/widgets/app_widgets.dart';
import 'job_detail_screen.dart';
import 'jobs_screen.dart';

/// Public company profile + its open jobs.
/// `GET companies/{slug}` → `{ company: {...}, jobs: [...] }`.
/// Follow uses `companies/{id}/follow` (route-model binding by id).
class CompanyDetailScreen extends StatefulWidget {
  const CompanyDetailScreen({super.key, required this.slug});

  final String slug;

  @override
  State<CompanyDetailScreen> createState() => _CompanyDetailScreenState();
}

class _CompanyDetailScreenState extends State<CompanyDetailScreen> {
  final _api = ApiClient();

  Map<String, dynamic>? _company;
  List<dynamic> _jobs = [];
  bool _loading = true;
  Object? _error;
  bool _followBusy = false;

  @override
  void initState() {
    super.initState();
    _load();
  }

  Future<void> _load() async {
    try {
      final token = context.read<AuthState>().token;
      final data = await _api.get('companies/${widget.slug}', token: token);
      if (!mounted) return;
      setState(() {
        _company = (data['company'] as Map?)?.cast<String, dynamic>();
        _jobs = (data['jobs'] as List?) ?? [];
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

  Future<void> _toggleFollow() async {
    final company = _company;
    final auth = context.read<AuthState>();
    final companyId = company?['id'];
    if (companyId == null || _followBusy) return;
    final following = company?['is_following'] == true;
    setState(() => _followBusy = true);
    try {
      if (following) {
        await _api.delete('companies/$companyId/follow', token: auth.token);
      } else {
        await _api.post(
          'companies/$companyId/follow',
          const {},
          token: auth.token,
        );
      }
      if (!mounted) return;
      setState(() {
        _company?['is_following'] = !following;
        final count = (_company?['followers_count'] as num?)?.toInt() ?? 0;
        _company?['followers_count'] = following ? count - 1 : count + 1;
        _followBusy = false;
      });
      showSuccess(context, following ? 'Unfollowed.' : 'Following company.');
    } catch (e) {
      if (!mounted) return;
      setState(() => _followBusy = false);
      showApiError(context, e);
    }
  }

  @override
  Widget build(BuildContext context) {
    final company = _company;
    final logo = company?['logo']?.toString();

    return Scaffold(
      appBar: AppBar(title: Text(company?['name']?.toString() ?? 'Company')),
      body: _buildBody(company, logo),
    );
  }

  Widget _buildBody(Map<String, dynamic>? company, String? logo) {
    if (_loading) {
      return const LoadingView(message: 'Loading company…');
    }
    if (_error != null && company == null) {
      return ErrorView(error: _error!, onRetry: _load);
    }
    if (company == null) {
      return const EmptyState(
        icon: Icons.business_outlined,
        title: 'Company not found',
      );
    }

    final cover = company['cover_image']?.toString();
    final gallery = (company['gallery'] as List?) ?? const [];
    final locations = (company['locations'] as List?) ?? const [];
    final benefits = _asList(company['benefits']);
    final socialLinks = _asMap(company['social_links']);
    final reviews = (company['reviews'] as List?) ?? const [];
    final rating = (company['rating'] as num?)?.toDouble();
    final reviewsCount = (company['reviews_count'] as num?)?.toInt() ?? 0;

    return RefreshIndicator(
      onRefresh: _load,
      child: ListView(
        padding: const EdgeInsets.all(16),
        children: [
          // ── Cover image ────────────────────────────────────────
          ClipRRect(
            borderRadius: BorderRadius.circular(16),
            child: SizedBox(
              height: 140,
              width: double.infinity,
              child: cover != null && cover.isNotEmpty
                  ? Image.network(
                      cover,
                      fit: BoxFit.cover,
                      errorBuilder: (_, _, _) => _coverFallback(),
                    )
                  : _coverFallback(),
            ),
          ),
          const SizedBox(height: 16),

          // ── Company info card ───────────────────────────────────
          AppCard(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Row(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    logo != null && logo.isNotEmpty
                        ? ClipRRect(
                            borderRadius: BorderRadius.circular(14),
                            child: Image.network(
                              logo,
                              width: 64,
                              height: 64,
                              fit: BoxFit.cover,
                              errorBuilder: (_, _, _) => _logoFallback(company),
                            ),
                          )
                        : _logoFallback(company),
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
                                    fontSize: 18,
                                    fontWeight: FontWeight.w800,
                                  ),
                                  overflow: TextOverflow.ellipsis,
                                ),
                              ),
                              if (company['verified'] == true) ...[
                                const SizedBox(width: 5),
                                const Icon(
                                  Icons.verified_rounded,
                                  size: 18,
                                  color: AppColors.secondary,
                                ),
                              ],
                            ],
                          ),
                          const SizedBox(height: 4),
                          if (company['industry'] != null)
                            Text(
                              company['industry'].toString(),
                              style: const TextStyle(
                                fontSize: 13,
                                color: AppColors.textSecondary,
                              ),
                            ),
                        ],
                      ),
                    ),
                  ],
                ),
                const SizedBox(height: 14),
                Wrap(
                  spacing: 16,
                  runSpacing: 8,
                  children: [
                    if (company['headquarters'] != null &&
                        company['headquarters'].toString().isNotEmpty)
                      _meta(
                        Icons.place_outlined,
                        company['headquarters'].toString(),
                      ),
                    if (company['company_size'] != null &&
                        company['company_size'].toString().isNotEmpty)
                      _meta(
                        Icons.groups_outlined,
                        company['company_size'].toString(),
                      ),
                    if (company['established_year'] != null)
                      _meta(
                        Icons.calendar_month_outlined,
                        'Est. ${company['established_year']}',
                      ),
                    if (rating != null || reviewsCount > 0)
                      _meta(
                        Icons.star_rounded,
                        '${rating ?? '—'}/5 ($reviewsCount reviews)',
                      ),
                    _meta(
                      Icons.work_outline_rounded,
                      '${company['jobs_count'] ?? _jobs.length} open jobs',
                    ),
                    _meta(
                      Icons.people_outline_rounded,
                      '${company['followers_count'] ?? 0} followers',
                    ),
                  ],
                ),
                if ((company['description']?.toString() ?? '').isNotEmpty) ...[
                  const SizedBox(height: 12),
                  Text(
                    company['description'].toString(),
                    style: const TextStyle(
                      fontSize: 13,
                      height: 1.55,
                      color: AppColors.textSecondary,
                    ),
                  ),
                ],
                if (company['website'] != null &&
                    company['website'].toString().isNotEmpty) ...[
                  const SizedBox(height: 10),
                  Row(
                    children: [
                      const Icon(
                        Icons.language_rounded,
                        size: 14,
                        color: AppColors.primary,
                      ),
                      const SizedBox(width: 6),
                      Expanded(
                        child: Text(
                          company['website'].toString(),
                          style: const TextStyle(
                            fontSize: 13,
                            color: AppColors.primary,
                          ),
                          overflow: TextOverflow.ellipsis,
                        ),
                      ),
                    ],
                  ),
                ],
              ],
            ),
          ),
          const SizedBox(height: 16),

          // ── Follow button (any authenticated user) ─────────────
          if (context.watch<AuthState>().isLoggedIn)
            Padding(
              padding: const EdgeInsets.only(bottom: 16),
              child: AppButton(
                label: company['is_following'] == true
                    ? 'Following'
                    : 'Follow company',
                icon: company['is_following'] == true
                    ? Icons.check_rounded
                    : Icons.person_add_alt_rounded,
                outline: company['is_following'] == true,
                loading: _followBusy,
                onPressed: _toggleFollow,
              ),
            ),

          // ── Culture ────────────────────────────────────────────
          if ((company['culture']?.toString() ?? '').isNotEmpty) ...[
            const SectionHeader(title: 'Culture'),
            AppCard(
              child: Text(
                company['culture'].toString(),
                style: const TextStyle(
                  fontSize: 13,
                  height: 1.55,
                  color: AppColors.textSecondary,
                ),
              ),
            ),
            const SizedBox(height: 16),
          ],

          // ── Benefits ───────────────────────────────────────────
          if (benefits.isNotEmpty) ...[
            const SectionHeader(title: 'Benefits & perks'),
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

          // ── Locations ──────────────────────────────────────────
          if (locations.isNotEmpty) ...[
            const SectionHeader(title: 'Locations'),
            AppCard(
              child: Column(
                children: locations.map((l) {
                  final loc = Map<String, dynamic>.from(l as Map);
                  return Padding(
                    padding: const EdgeInsets.symmetric(vertical: 4),
                    child: Row(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        const Icon(
                          Icons.place_outlined,
                          size: 16,
                          color: AppColors.primary,
                        ),
                        const SizedBox(width: 8),
                        Expanded(
                          child: Column(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                              Text(
                                loc['name']?.toString() ?? '',
                                style: const TextStyle(
                                  fontSize: 13,
                                  fontWeight: FontWeight.w600,
                                ),
                              ),
                              if ((loc['address']?.toString() ?? '').isNotEmpty)
                                Text(
                                  loc['address'].toString(),
                                  style: const TextStyle(
                                    fontSize: 12,
                                    color: AppColors.textSecondary,
                                  ),
                                ),
                            ],
                          ),
                        ),
                      ],
                    ),
                  );
                }).toList(),
              ),
            ),
            const SizedBox(height: 16),
          ],

          // ── Gallery ────────────────────────────────────────────
          if (gallery.isNotEmpty) ...[
            const SectionHeader(title: 'Gallery'),
            SizedBox(
              height: 110,
              child: ListView.separated(
                scrollDirection: Axis.horizontal,
                itemCount: gallery.length,
                separatorBuilder: (_, _) => const SizedBox(width: 10),
                itemBuilder: (_, i) {
                  final g = Map<String, dynamic>.from(gallery[i] as Map);
                  final img = g['image']?.toString();
                  return ClipRRect(
                    borderRadius: BorderRadius.circular(12),
                    child: SizedBox(
                      width: 160,
                      child: img != null && img.isNotEmpty
                          ? Image.network(
                              img,
                              fit: BoxFit.cover,
                              errorBuilder: (_, _, _) => _galleryFallback(),
                            )
                          : _galleryFallback(),
                    ),
                  );
                },
              ),
            ),
            const SizedBox(height: 16),
          ],

          // ── Social links ───────────────────────────────────────
          if (socialLinks.isNotEmpty) ...[
            const SectionHeader(title: 'Connect'),
            AppCard(
              child: Wrap(
                spacing: 8,
                runSpacing: 8,
                children: socialLinks.entries.map((e) {
                  return Chip(
                    avatar: const Icon(
                      Icons.link_rounded,
                      size: 14,
                      color: AppColors.primary,
                    ),
                    label: Text(
                      e.key.toString(),
                      style: const TextStyle(fontSize: 12),
                    ),
                    visualDensity: VisualDensity.compact,
                  );
                }).toList(),
              ),
            ),
            const SizedBox(height: 16),
          ],

          // ── Reviews ────────────────────────────────────────────
          Row(
            children: [
              const Expanded(child: SectionHeader(title: 'Reviews')),
              if (context.watch<AuthState>().isLoggedIn)
                TextButton.icon(
                  onPressed: _showReviewDialog,
                  icon: const Icon(Icons.rate_review_outlined, size: 16),
                  label: const Text('Write a review'),
                  style: TextButton.styleFrom(
                    visualDensity: VisualDensity.compact,
                  ),
                ),
            ],
          ),
          if (reviews.isEmpty)
            const AppCard(
              child: Padding(
                padding: EdgeInsets.symmetric(vertical: 12),
                child: Center(
                  child: Text(
                    'No reviews yet. Be the first to review.',
                    style: TextStyle(color: AppColors.textSecondary),
                  ),
                ),
              ),
            )
          else
            ...reviews.map((r) {
              final review = Map<String, dynamic>.from(r as Map);
              return Padding(
                padding: const EdgeInsets.only(bottom: 12),
                child: _ReviewCard(review: review),
              );
            }),
          const SizedBox(height: 16),

          // ── Open jobs ───────────────────────────────────────────
          const SectionHeader(title: 'Open jobs'),
          if (_jobs.isEmpty)
            const AppCard(
              child: Padding(
                padding: EdgeInsets.symmetric(vertical: 12),
                child: Center(
                  child: Text(
                    'No open jobs right now.',
                    style: TextStyle(color: AppColors.textSecondary),
                  ),
                ),
              ),
            )
          else
            ..._jobs.map((j) {
              final job = Map<String, dynamic>.from(j as Map);
              return Padding(
                padding: const EdgeInsets.only(bottom: 12),
                child: JobCard(
                  job: job,
                  onTap: () => Navigator.of(context).push(
                    MaterialPageRoute(
                      builder: (_) =>
                          JobDetailScreen(slug: job['slug']?.toString()),
                    ),
                  ),
                ),
              );
            }),
        ],
      ),
    );
  }

  // ── Helpers ──────────────────────────────────────────────────────

  static List<dynamic> _asList(dynamic v) {
    if (v is List) return v;
    if (v is String && v.trim().isNotEmpty) return [v];
    return const [];
  }

  static Map<String, dynamic> _asMap(dynamic v) {
    if (v is Map) return Map<String, dynamic>.from(v);
    return const {};
  }

  Future<void> _showReviewDialog() async {
    final company = _company;
    final auth = context.read<AuthState>();
    if (company == null || !auth.isLoggedIn) {
      showApiError(context, Exception('Please sign in to review.'));
      return;
    }
    final result = await showDialog<Map<String, dynamic>>(
      context: context,
      builder: (_) => const _ReviewDialog(),
    );
    if (result == null || !mounted) return;
    try {
      await _api.post(
        'companies/${company['id']}/reviews',
        result,
        token: auth.token,
      );
      if (!mounted) return;
      showSuccess(context, 'Review submitted for moderation.');
      _load(); // refresh rating/reviews
    } catch (e) {
      if (mounted) showApiError(context, e);
    }
  }

  Widget _coverFallback() {
    return Container(
      decoration: const BoxDecoration(
        gradient: LinearGradient(
          colors: [AppColors.gradientStart, AppColors.gradientEnd],
          begin: Alignment.centerLeft,
          end: Alignment.centerRight,
        ),
      ),
      child: const Center(
        child: Icon(Icons.business_rounded, color: Colors.white70, size: 40),
      ),
    );
  }

  Widget _galleryFallback() {
    return Container(
      color: AppColors.primary.withValues(alpha: 0.08),
      child: const Icon(
        Icons.image_outlined,
        color: AppColors.textMuted,
        size: 30,
      ),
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

  Widget _logoFallback(Map<String, dynamic> company) {
    return Container(
      width: 64,
      height: 64,
      decoration: BoxDecoration(
        color: AppColors.primary.withValues(alpha: 0.1),
        borderRadius: BorderRadius.circular(14),
      ),
      child: Center(
        child: Text(
          (company['name']?.toString() ?? '?').characters.first.toUpperCase(),
          style: const TextStyle(
            fontSize: 26,
            fontWeight: FontWeight.w800,
            color: AppColors.primary,
          ),
        ),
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
}

/// Write-a-review dialog. Pops the payload for
/// `POST companies/{id}/reviews` or null when cancelled.
class _ReviewDialog extends StatefulWidget {
  const _ReviewDialog();

  @override
  State<_ReviewDialog> createState() => _ReviewDialogState();
}

class _ReviewDialogState extends State<_ReviewDialog> {
  final _titleCtrl = TextEditingController();
  final _reviewCtrl = TextEditingController();
  final _prosCtrl = TextEditingController();
  final _consCtrl = TextEditingController();
  int _rating = 5;
  bool _anonymous = false;
  String? _error;

  @override
  void dispose() {
    _titleCtrl.dispose();
    _reviewCtrl.dispose();
    _prosCtrl.dispose();
    _consCtrl.dispose();
    super.dispose();
  }

  void _submit() {
    final title = _titleCtrl.text.trim();
    final review = _reviewCtrl.text.trim();
    if (title.isEmpty || review.isEmpty) {
      setState(() => _error = 'Title and review are required.');
      return;
    }
    Navigator.of(context).pop({
      'rating': _rating,
      'title': title,
      'review': review,
      'pros': _prosCtrl.text.trim(),
      'cons': _consCtrl.text.trim(),
      'is_anonymous': _anonymous,
    });
  }

  @override
  Widget build(BuildContext context) {
    final bottom = MediaQuery.of(context).viewInsets.bottom;
    return Padding(
      padding: EdgeInsets.only(bottom: bottom),
      child: Dialog(
        insetPadding: const EdgeInsets.symmetric(horizontal: 20),
        child: ConstrainedBox(
          constraints: BoxConstraints(
            maxHeight: MediaQuery.of(context).size.height * 0.85,
          ),
          child: ListView(
            shrinkWrap: true,
            padding: const EdgeInsets.fromLTRB(20, 20, 20, 20),
            children: [
              const Text(
                'Write a review',
                style: TextStyle(fontSize: 17, fontWeight: FontWeight.w800),
              ),
              const SizedBox(height: 14),
              const Text(
                'Rating',
                style: TextStyle(fontSize: 13, fontWeight: FontWeight.w600),
              ),
              Row(
                children: List.generate(5, (i) {
                  final star = i + 1;
                  return IconButton(
                    visualDensity: VisualDensity.compact,
                    icon: Icon(
                      star <= _rating
                          ? Icons.star_rounded
                          : Icons.star_outline_rounded,
                      color: AppColors.warning,
                      size: 28,
                    ),
                    onPressed: () => setState(() => _rating = star),
                  );
                }),
              ),
              AppTextField(
                controller: _titleCtrl,
                label: 'Review title *',
                hint: 'Sum it up in a few words',
              ),
              const SizedBox(height: 12),
              AppTextField(
                controller: _reviewCtrl,
                label: 'Your review *',
                hint: 'Share your experience',
                maxLines: 4,
              ),
              const SizedBox(height: 12),
              AppTextField(
                controller: _prosCtrl,
                label: 'Pros (optional)',
                maxLines: 2,
              ),
              const SizedBox(height: 12),
              AppTextField(
                controller: _consCtrl,
                label: 'Cons (optional)',
                maxLines: 2,
              ),
              SwitchListTile(
                contentPadding: EdgeInsets.zero,
                title: const Text(
                  'Post anonymously',
                  style: TextStyle(fontSize: 14),
                ),
                value: _anonymous,
                onChanged: (v) => setState(() => _anonymous = v),
              ),
              if (_error != null)
                Padding(
                  padding: const EdgeInsets.only(bottom: 8),
                  child: Text(
                    _error!,
                    style: const TextStyle(
                      color: AppColors.danger,
                      fontSize: 12,
                    ),
                  ),
                ),
              const SizedBox(height: 8),
              AppButton(label: 'Submit review', onPressed: _submit),
              const SizedBox(height: 8),
              Center(
                child: TextButton(
                  onPressed: () => Navigator.of(context).pop(),
                  child: const Text('Cancel'),
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }
}

/// Single approved review rendered on the company profile.
class _ReviewCard extends StatelessWidget {
  const _ReviewCard({required this.review});

  final Map<String, dynamic> review;

  @override
  Widget build(BuildContext context) {
    final rating = (review['rating'] as num?)?.toInt() ?? 0;
    return AppCard(
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              AppAvatar(name: review['author']?.toString(), radius: 16),
              const SizedBox(width: 10),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      review['author']?.toString() ?? 'User',
                      style: const TextStyle(
                        fontSize: 13,
                        fontWeight: FontWeight.w700,
                      ),
                      maxLines: 1,
                      overflow: TextOverflow.ellipsis,
                    ),
                    if (review['created_at'] != null)
                      Text(
                        review['created_at'].toString(),
                        style: const TextStyle(
                          fontSize: 11,
                          color: AppColors.textMuted,
                        ),
                      ),
                  ],
                ),
              ),
              ...List.generate(
                5,
                (i) => Icon(
                  i < rating ? Icons.star_rounded : Icons.star_outline_rounded,
                  size: 14,
                  color: AppColors.warning,
                ),
              ),
            ],
          ),
          if ((review['title']?.toString() ?? '').isNotEmpty) ...[
            const SizedBox(height: 8),
            Text(
              review['title'].toString(),
              style: const TextStyle(fontSize: 13, fontWeight: FontWeight.w700),
            ),
          ],
          if ((review['review']?.toString() ?? '').isNotEmpty) ...[
            const SizedBox(height: 4),
            Text(
              review['review'].toString(),
              style: const TextStyle(
                fontSize: 13,
                color: AppColors.textSecondary,
                height: 1.5,
              ),
            ),
          ],
          if ((review['pros']?.toString() ?? '').isNotEmpty) ...[
            const SizedBox(height: 6),
            Text(
              'Pros: ${review['pros']}',
              style: const TextStyle(fontSize: 12, color: AppColors.success),
            ),
          ],
          if ((review['cons']?.toString() ?? '').isNotEmpty)
            Text(
              'Cons: ${review['cons']}',
              style: const TextStyle(fontSize: 12, color: AppColors.danger),
            ),
        ],
      ),
    );
  }
}
