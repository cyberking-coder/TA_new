<?php

namespace App\Support;

use App\Models\AppSetting;

// Editable content of the Contact Us page (command boxes, topic tabs, support links).
// Stored as JSON in app_settings.contact_page; edited in Admin → Pages → Contact Us.
class ContactPage
{
    public const DEFAULTS = [
        'commands' => [
            ['name' => 'Western Command',  'city' => 'Chandigarh', 'address' => 'Building No. 750, Sector 8-B, Chandigarh — 160018', 'phones' => ['0172-2547864', '0172-258798'], 'email' => ''],
            ['name' => 'Central Command',  'city' => 'Lucknow',    'address' => 'Lucknow — 226002, Uttar Pradesh',                    'phones' => ['0522-2482278'], 'email' => ''],
            ['name' => 'Eastern Command',  'city' => 'Kolkata',    'address' => 'Fort William, Kolkata — 21, West Bengal',            'phones' => ['033-22313227'], 'email' => ''],
            ['name' => 'Southern Command', 'city' => 'Pune',       'address' => 'Pune — 411001, Maharashtra',                         'phones' => ['020-26880231', '020-26880123', '7768002503'], 'email' => ''],
            ['name' => 'Northern Command', 'city' => 'Udhampur',   'address' => 'Udhampur (J&K) — 182101',                            'phones' => ['01992-243592'], 'email' => ''],
        ],
        'topic_recruit' => 'Ask about current vacancies, age and education cut-offs, documents to carry, state-wise notification windows, and whether a particular rally applies to you. Every command below handles recruitment queries for its states.',
        'topic_exams'   => 'Ask about the TA Officer written exam date, admit-card issues, exam-centre allocation, result status, SSB call-up letters and interview dates. Direct the query to the command whose state you applied from.',
        'topic_service' => 'Ask about joining instructions after selection, reporting dates, kit lists, training schedules, pay & allowances, leave rules and release / discharge queries. Serving JCOs/ORs should route through their unit first.',
        'support_heading'  => 'Book & study-material support',
        'support_text'     => 'For queries regarding the Territorial Army Officer Commission (TAC) examination book and study material:',
        'support_email'    => 'taexambook@gmail.com',
        'support_whatsapp' => '9017516001',
    ];

    public static function get(): array
    {
        $saved = json_decode((string) AppSetting::get('contact_page', ''), true);

        return is_array($saved) ? array_merge(self::DEFAULTS, $saved) : self::DEFAULTS;
    }

    // Form state for the admin (phones are a simple repeater of strings).
    public static function toForm(): array
    {
        $d = self::get();
        $d['commands'] = array_map(fn ($c) => [
            'name' => $c['name'] ?? '', 'city' => $c['city'] ?? '', 'address' => $c['address'] ?? '',
            'email' => $c['email'] ?? '',
            'phones' => array_map('strval', array_values((array) ($c['phones'] ?? []))),
        ], array_values($d['commands']));

        return $d;
    }

    public static function saveFromForm(array $state, ?int $userId): void
    {
        $clean = [];
        foreach (array_keys(self::DEFAULTS) as $key) {
            if ($key === 'commands') {
                $clean['commands'] = [];
                foreach (array_values((array) ($state['commands'] ?? [])) as $c) {
                    if (blank($c['name'] ?? null)) {
                        continue;
                    }
                    $clean['commands'][] = [
                        'name'    => trim((string) $c['name']),
                        'city'    => trim((string) ($c['city'] ?? '')),
                        'address' => trim((string) ($c['address'] ?? '')),
                        'email'   => trim((string) ($c['email'] ?? '')),
                        'phones'  => array_values(array_filter(array_map(
                            fn ($p) => is_scalar($p) ? trim((string) $p) : '',
                            \Illuminate\Support\Arr::flatten((array) ($c['phones'] ?? []))
                        ))),
                    ];
                }
            } else {
                $clean[$key] = trim((string) ($state[$key] ?? ''));
            }
        }
        AppSetting::set('contact_page', json_encode($clean, JSON_UNESCAPED_UNICODE), $userId);
    }
}
