<?php

namespace App\Support;

/**
 * Deterministic "card art" — maps a name/label to a gradient + icon
 * so cards look designed without needing licensed stock imagery.
 */
class CardArt
{
    /** keyword => [icon, gradient] */
    private const MAP = [
        'software|it |information technology|developer|tech' => ['bi-code-slash', 'linear-gradient(135deg,#7138E8,#3155EF)'],
        'marketing|seo|social media|content|brand'          => ['bi-megaphone', 'linear-gradient(135deg,#EC4899,#8B5CF6)'],
        'design|ui|ux|graphic|creative'                    => ['bi-palette', 'linear-gradient(135deg,#F59E0B,#EF4444)'],
        'sales|business development|bd '                   => ['bi-graph-up-arrow', 'linear-gradient(135deg,#22C55E,#0EA5E9)'],
        'finance|account|bank|audit'                       => ['bi-cash-stack', 'linear-gradient(135deg,#0EA5E9,#6366F1)'],
        'health|medical|nurse|pharma|clinic'               => ['bi-heart-pulse', 'linear-gradient(135deg,#EF4444,#F97316)'],
        'education|teach|trainer|academic'                 => ['bi-mortarboard', 'linear-gradient(135deg,#8B5CF6,#EC4899)'],
        'hr|human resource|recruit|talent'                 => ['bi-people', 'linear-gradient(135deg,#13B8A6,#0EA5E9)'],
        'engineering|mechanical|civil|electrical'          => ['bi-gear', 'linear-gradient(135deg,#64748B,#334155)'],
        'data|analytics|scientist|ai|machine'              => ['bi-bar-chart', 'linear-gradient(135deg,#06B6D4,#3B82F6)'],
        'customer|support|service|success'                 => ['bi-headset', 'linear-gradient(135deg,#F97316,#F59E0B)'],
        'legal|law|compliance'                             => ['bi-bank', 'linear-gradient(135deg,#475569,#1E293B)'],
        'remote|work from home'                            => ['bi-house-laptop', 'linear-gradient(135deg,#13B8A6,#3155EF)'],
        'intern|fresher|entry'                             => ['bi-rocket-takeoff', 'linear-gradient(135deg,#F59E0B,#EF4444)'],
        'management|executive|director|lead'               => ['bi-trophy', 'linear-gradient(135deg,#7138E8,#13B8A6)'],
        'security|cyber|infosec'                           => ['bi-shield-lock', 'linear-gradient(135deg,#1E293B,#475569)'],
        'consulting|advisor'                               => ['bi-briefcase', 'linear-gradient(135deg,#3155EF,#7138E8)'],
        'logistics|supply|warehouse|transport'             => ['bi-truck', 'linear-gradient(135deg,#F97316,#DC2626)'],
        'retail|ecommerce|shop'                            => ['bi-cart3', 'linear-gradient(135deg,#EC4899,#F97316)'],
        'media|journalism|news|editor'                     => ['bi-newspaper', 'linear-gradient(135deg,#0EA5E9,#8B5CF6)'],
        'real estate|property'                             => ['bi-building', 'linear-gradient(135deg,#14B8A6,#0D9488)'],
        'manufacturing|production'                         => ['bi-factory', 'linear-gradient(135deg,#78716C,#44403C)'],
        'startup|entrepreneur'                             => ['bi-lightbulb', 'linear-gradient(135deg,#FBBF24,#F59E0B)'],
        'nonprofit|ngo|social'                             => ['bi-hand-heart', 'linear-gradient(135deg,#22C55E,#13B8A6)'],
        'travel|hospitality|hotel'                         => ['bi-airplane', 'linear-gradient(135deg,#38BDF8,#6366F1)'],
        'food|restaurant|culinary'                         => ['bi-cup-hot', 'linear-gradient(135deg,#F97316,#DC2626)'],
    ];

    private const FALLBACKS = [
        'linear-gradient(135deg,#7138E8,#3155EF)',
        'linear-gradient(135deg,#3155EF,#13B8A6)',
        'linear-gradient(135deg,#8B5CF6,#EC4899)',
        'linear-gradient(135deg,#0EA5E9,#6366F1)',
        'linear-gradient(135deg,#F59E0B,#EF4444)',
        'linear-gradient(135deg,#22C55E,#0EA5E9)',
        'linear-gradient(135deg,#19143D,#3155EF)',
        'linear-gradient(135deg,#EC4899,#8B5CF6)',
    ];

    private const FALLBACK_ICONS = ['bi-briefcase','bi-bag','bi-building','bi-grid','bi-stars','bi-globe'];

    /**
     * @return array{gradient:string, icon:string}
     */
    public static function for(?string $name, ?string $icon = null): array
    {
        $name = mb_strtolower((string) $name);
        foreach (self::MAP as $pattern => [$mapIcon, $gradient]) {
            if (preg_match('/' . $pattern . '/u', $name)) {
                return ['gradient' => $gradient, 'icon' => $icon ?: $mapIcon];
            }
        }
        $hash = abs(crc32($name));
        return [
            'gradient' => self::FALLBACKS[$hash % count(self::FALLBACKS)],
            'icon' => $icon ?: self::FALLBACK_ICONS[$hash % count(self::FALLBACK_ICONS)],
        ];
    }

    /** keyword => local image filename (public/img/companies/) */
    private const IMAGES = [
        'ecommerce|e-commerce|retail|shop|fashion|apparel' => 'retail.jpg',
        'media|entertainment|film|design|creative|studio' => 'media.jpg',
        'data|analytic'                          => 'programmer.jpg',
        'cloud'                                  => 'it-team.jpg',
        'financ|bank|capital|insur|invest'       => 'finance.jpg',
        'health|medical|pharma|clinic|hospital'  => 'health.jpg',
        'edu|learn|academy|school|training'      => 'edu.jpg',
        'technolog|software|information|\bit\b|tech|digital' => 'it-office.jpg',
    ];

    /**
     * Local cover image for a name/industry, or null when none matches.
     */
    public static function image(?string $name): ?string
    {
        $name = mb_strtolower((string) $name);
        foreach (self::IMAGES as $pattern => $file) {
            if (preg_match('/' . $pattern . '/u', $name)) {
                return 'img/companies/' . $file;
            }
        }
        return null;
    }

    /** Just the gradient (for inline style backgrounds). */
    public static function bg(?string $name): string
    {
        return self::for($name)['gradient'];
    }

    /** Just the icon class. */
    public static function icon(?string $name, ?string $icon = null): string
    {
        return self::for($name, $icon)['icon'];
    }
}
