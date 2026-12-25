<?php

namespace App\Support;

use App\Models\AppSetting;

class FooterLinks
{
    public const DEFAULT_COLUMNS = [
        ['heading' => 'Help', 'links' => [
            ['label' => 'Contact Us', 'url' => '/pages/contact-us'],
            ['label' => 'Disclaimer', 'url' => '/pages/disclaimer'],
            ['label' => 'Privacy Policy', 'url' => '/pages/privacy'],
            ['label' => 'Terms & Conditions', 'url' => '/pages/terms'],
        ]],
        ['heading' => 'Orders', 'links' => [
            ['label' => 'Shipping & Delivery', 'url' => '/pages/shipping-and-delivery'],
            ['label' => 'About Us', 'url' => '/pages/about-us'],
            ['label' => 'Refund & Cancellation Policy', 'url' => '/pages/refund-and-cancellation'],
        ]],
    ];

    public const DEFAULT_COPYRIGHT = 'TERRITORIALARMY.IN INDIA. All rights reserved.';
    public const DEFAULT_NOTE = 'Independent exam information & preparation guide.';

    public static function columns(): array
    {
        $raw = AppSetting::get('footer_columns');
        $cols = is_string($raw) ? json_decode($raw, true) : null;

        return is_array($cols) ? $cols : self::DEFAULT_COLUMNS;
    }

    // Only site-relative paths and http(s) URLs are emitted, never javascript: etc.
    public static function href(?string $url): ?string
    {
        $url = trim((string) $url);
        if ($url === '') return null;
        if (str_starts_with($url, '/') && !str_starts_with($url, '//')) return url($url);
        if (preg_match('#^https?://#i', $url)) return $url;
        if (preg_match('#^(mailto|tel):#i', $url)) return $url;
        return null;
    }

    public static function isExternal(string $href): bool
    {
        return preg_match('#^https?://#i', $href) && !str_starts_with($href, url('/'));
    }
}
