<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Book extends Model
{
    protected $fillable = ['slug', 'title', 'author', 'description', 'cover_path', 'pdf_id', 'pdf_access', 'shipping_paise', 'status', 'published_at', 'page_content'];

    protected $casts = ['published_at' => 'datetime', 'page_content' => 'array'];

    // Book page text used until the admin changes it (Admin → Books → Book page text).
    public const DEFAULT_INCLUDED = [
        ['title' => 'Printed book', 'body' => 'Delivered to your door anywhere in India.'],
        ['title' => 'Study PDFs', 'body' => 'Buyer-only study material, unlocked after your order.'],
        ['title' => 'Solved previous papers', 'body' => 'Worked answers you can check yourself against.'],
        ['title' => 'Latest syllabus', 'body' => 'Every topic of the current written exam, with model answers.'],
    ];

    public const DEFAULT_WHY = [
        ['title' => 'Written for TA candidates', 'body' => 'Explanations pitched at the TA exam, not generic competitive-exam prep.'],
        ['title' => 'Follows the official syllabus', 'body' => 'Each section maps to the Territorial Army written paper.'],
        ['title' => 'Checked every edition', 'body' => 'Mistakes reported by readers are fixed before each reprint.'],
    ];

    /** The book page's editable text, with defaults filled in. */
    public function pageText(): array
    {
        $c = (array) ($this->page_content ?? []);

        return [
            'included' => isset($c['included']) ? array_values(array_filter((array) $c['included'], fn ($r) => filled($r['title'] ?? null))) : self::DEFAULT_INCLUDED,
            'why'      => isset($c['why']) ? array_values(array_filter((array) $c['why'], fn ($r) => filled($r['title'] ?? null))) : self::DEFAULT_WHY,
            'format'   => filled($c['format'] ?? null) ? $c['format'] : 'Paperback',
            'language' => filled($c['language'] ?? null) ? $c['language'] : 'English',
        ];
    }

    public const STATUS_DRAFT     = 'draft';
    public const STATUS_PUBLISHED = 'published';
    public const STATUS_WITHDRAWN = 'withdrawn';

    public function editions(): HasMany { return $this->hasMany(BookEdition::class); }
    public function pdf(): \Illuminate\Database\Eloquent\Relations\BelongsTo { return $this->belongsTo(Pdf::class); }
    public function reviews(): HasMany { return $this->hasMany(Review::class); }

    public function defaultEdition(): ?BookEdition
    {
        return $this->editions()->where('is_default', true)->first()
            ?? $this->editions()->orderByDesc('id')->first();
    }

    public function scopePublished(Builder $q): Builder
    {
        return $q->where('status', self::STATUS_PUBLISHED);
    }
}
