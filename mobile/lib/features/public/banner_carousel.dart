import 'dart:async';

import 'package:flutter/material.dart';
import 'package:url_launcher/url_launcher.dart';

import '../../core/theme/app_theme.dart';
import 'blogs_screen.dart';
import 'companies_screen.dart';
import 'jobs_screen.dart';
import 'pricing_screen.dart';

/// Auto-advancing banner carousel fed by the `banners` API payload.
/// Used on the guest home tab and the role dashboards.
class BannerCarousel extends StatefulWidget {
  const BannerCarousel({super.key, required this.banners});

  final List<dynamic> banners;

  @override
  State<BannerCarousel> createState() => _BannerCarouselState();
}

class _BannerCarouselState extends State<BannerCarousel> {
  final _ctrl = PageController(viewportFraction: 0.9);
  int _index = 0;
  Timer? _timer;

  @override
  void initState() {
    super.initState();
    if (widget.banners.length > 1) {
      _timer = Timer.periodic(const Duration(seconds: 5), (_) {
        if (!mounted || !_ctrl.hasClients) return;
        final next = (_index + 1) % widget.banners.length;
        _ctrl.animateToPage(
          next,
          duration: const Duration(milliseconds: 350),
          curve: Curves.easeInOut,
        );
      });
    }
  }

  @override
  void dispose() {
    _timer?.cancel();
    _ctrl.dispose();
    super.dispose();
  }

  void _openBanner(Map<String, dynamic> b) {
    final link = b['link_url']?.toString() ?? '';
    if (link.isEmpty) return;
    final ctx = context;
    if (link.startsWith('http')) {
      launchUrl(Uri.parse(link), mode: LaunchMode.externalApplication);
      return;
    }
    if (link.contains('/jobs') || link.contains('jobs')) {
      Navigator.of(ctx)
          .push(MaterialPageRoute(builder: (_) => const JobsScreen()));
    } else if (link.contains('compan')) {
      Navigator.of(ctx)
          .push(MaterialPageRoute(builder: (_) => const CompaniesScreen()));
    } else if (link.contains('blog')) {
      Navigator.of(ctx)
          .push(MaterialPageRoute(builder: (_) => const BlogsScreen()));
    } else if (link.contains('pricing') || link.contains('plan')) {
      Navigator.of(ctx).push(
        MaterialPageRoute(builder: (_) => const PricingScreen()),
      );
    }
  }

  /// Branded gradient backdrop used when a banner has no image.
  Widget _bannerBackdrop() {
    return Container(
      decoration: const BoxDecoration(
        gradient: LinearGradient(
          colors: [AppColors.gradientStart, AppColors.gradientEnd],
          begin: Alignment.topLeft,
          end: Alignment.bottomRight,
        ),
      ),
      child: Stack(
        children: [
          Positioned(top: -40, right: -30, child: _decorCircle(140, 0.10)),
          Positioned(bottom: -50, left: -30, child: _decorCircle(120, 0.08)),
          Positioned(top: 30, left: 40, child: _decorCircle(56, 0.07)),
        ],
      ),
    );
  }

  Widget _decorCircle(double size, double opacity) {
    return Container(
      width: size,
      height: size,
      decoration: BoxDecoration(
        shape: BoxShape.circle,
        color: Colors.white.withValues(alpha: opacity),
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    return Column(
      children: [
        SizedBox(
          height: 188,
          child: PageView.builder(
            controller: _ctrl,
            itemCount: widget.banners.length,
            onPageChanged: (i) => setState(() => _index = i),
            itemBuilder: (_, i) {
              final b = Map<String, dynamic>.from(widget.banners[i] as Map);
              final image = b['image']?.toString();
              final hasImage = image != null && image.isNotEmpty;
              final linkText = b['link_text']?.toString() ?? '';
              return Padding(
                padding: const EdgeInsets.symmetric(horizontal: 5),
                child: Container(
                  decoration: BoxDecoration(
                    borderRadius: BorderRadius.circular(20),
                    boxShadow: [
                      BoxShadow(
                        color: Colors.black.withValues(alpha: 0.14),
                        blurRadius: 18,
                        offset: const Offset(0, 8),
                      ),
                    ],
                  ),
                  child: ClipRRect(
                    borderRadius: BorderRadius.circular(20),
                    child: Material(
                      color: AppColors.primary.withValues(alpha: 0.08),
                      child: InkWell(
                        onTap: () => _openBanner(b),
                        child: Stack(
                          fit: StackFit.expand,
                          children: [
                            if (hasImage)
                              Image.network(
                                image,
                                fit: BoxFit.cover,
                                errorBuilder: (_, _, _) => _bannerBackdrop(),
                              )
                            else
                              _bannerBackdrop(),
                            // Cinematic overlay — top vignette, deep bottom
                            // gradient for text legibility, radial edge shade.
                            if (hasImage) ...[
                              // 1) Vertical cinematic gradient (letterbox feel)
                              DecoratedBox(
                                decoration: BoxDecoration(
                                  gradient: LinearGradient(
                                    begin: Alignment.topCenter,
                                    end: Alignment.bottomCenter,
                                    stops: const [
                                      0.0,
                                      0.22,
                                      0.45,
                                      0.75,
                                      1.0,
                                    ],
                                    colors: [
                                      Colors.black.withValues(alpha: 0.42),
                                      Colors.black.withValues(alpha: 0.10),
                                      Colors.transparent,
                                      const Color(0xFF0B1026).withValues(
                                        alpha: 0.55,
                                      ),
                                      const Color(0xFF0B1026).withValues(
                                        alpha: 0.88,
                                      ),
                                    ],
                                  ),
                                ),
                              ),
                              // 2) Radial vignette — darkened corners/edges
                              DecoratedBox(
                                decoration: BoxDecoration(
                                  gradient: RadialGradient(
                                    center: Alignment.center,
                                    radius: 1.15,
                                    colors: [
                                      Colors.transparent,
                                      Colors.black.withValues(alpha: 0.28),
                                    ],
                                    stops: const [0.55, 1.0],
                                  ),
                                ),
                              ),
                              // 3) Subtle brand tint on the left for cohesion
                              DecoratedBox(
                                decoration: BoxDecoration(
                                  gradient: LinearGradient(
                                    begin: Alignment.centerLeft,
                                    end: Alignment.centerRight,
                                    colors: [
                                      AppColors.primaryDark.withValues(
                                        alpha: 0.28,
                                      ),
                                      Colors.transparent,
                                    ],
                                    stops: const [0.0, 0.65],
                                  ),
                                ),
                              ),
                            ] else
                              // Soft bottom shade over the branded fallback.
                              DecoratedBox(
                                decoration: BoxDecoration(
                                  gradient: LinearGradient(
                                    begin: Alignment.topCenter,
                                    end: Alignment.bottomCenter,
                                    colors: [
                                      Colors.transparent,
                                      Colors.black.withValues(alpha: 0.45),
                                    ],
                                  ),
                                ),
                              ),
                            Padding(
                              padding: const EdgeInsets.fromLTRB(
                                18,
                                16,
                                18,
                                16,
                              ),
                              child: Column(
                                mainAxisAlignment: MainAxisAlignment.center,
                                crossAxisAlignment: CrossAxisAlignment.start,
                                children: [
                                  Text(
                                    b['title']?.toString() ?? '',
                                    style: const TextStyle(
                                      color: Colors.white,
                                      fontSize: 18,
                                      fontWeight: FontWeight.w800,
                                      height: 1.2,
                                    ),
                                    maxLines: 2,
                                    overflow: TextOverflow.ellipsis,
                                  ),
                                  if ((b['subtitle']?.toString() ?? '')
                                      .isNotEmpty) ...[
                                    const SizedBox(height: 5),
                                    Text(
                                      b['subtitle'].toString(),
                                      style: TextStyle(
                                        color: Colors.white.withValues(
                                          alpha: 0.85,
                                        ),
                                        fontSize: 12,
                                        height: 1.35,
                                      ),
                                      maxLines: 2,
                                      overflow: TextOverflow.ellipsis,
                                    ),
                                  ],
                                  if (linkText.isNotEmpty) ...[
                                    const SizedBox(height: 12),
                                    Container(
                                      padding: const EdgeInsets.symmetric(
                                        horizontal: 13,
                                        vertical: 7,
                                      ),
                                      decoration: BoxDecoration(
                                        color: Colors.white,
                                        borderRadius: BorderRadius.circular(20),
                                      ),
                                      child: Text(
                                        linkText,
                                        style: const TextStyle(
                                          color: AppColors.primary,
                                          fontSize: 11,
                                          fontWeight: FontWeight.w800,
                                        ),
                                      ),
                                    ),
                                  ],
                                ],
                              ),
                            ),
                          ],
                        ),
                      ),
                    ),
                  ),
                ),
              );
            },
          ),
        ),
        if (widget.banners.length > 1) ...[
          const SizedBox(height: 10),
          Row(
            mainAxisAlignment: MainAxisAlignment.center,
            children: List.generate(
              widget.banners.length,
              (i) => AnimatedContainer(
                duration: const Duration(milliseconds: 200),
                margin: const EdgeInsets.symmetric(horizontal: 3),
                width: _index == i ? 20 : 6,
                height: 6,
                decoration: BoxDecoration(
                  color: _index == i ? AppColors.primary : AppColors.border,
                  borderRadius: BorderRadius.circular(3),
                ),
              ),
            ),
          ),
        ],
      ],
    );
  }
}
