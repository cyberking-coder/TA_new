<?php

namespace App\Models;

use App\Models\Concerns\HasNewBadge;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Page extends Model
{
    use HasNewBadge;

    protected $fillable = [
        'legacy_id', 'slug', 'parent_id', 'menu_label', 'title', 'body', 'content_source', 'designed_html',
        'seo_title', 'seo_description', 'pdf_id', 'status', 'published_at', 'author_id', 'new_until',
    ];

    protected static function booted(): void
    {
        $flush = function () {
            foreach ([\App\Support\NavChildren::CACHE_KEY, 'nav.pages.new_until'] as $key) {
                \Illuminate\Support\Facades\Cache::forget($key);
            }
        };
        static::saving(function (Page $page) {
            if (blank($page->slug)) {
                $page->slug = \App\Support\Seo::uniqueSlug((string) $page->title, $page->id);
            }
            // Keep the Google description in step with the content, unless someone wrote their own.
            $previousAuto = $page->exists
                ? \App\Support\Seo::description((new Page)->forceFill($page->getOriginal()))
                : null;
            if (blank($page->seo_description) || $page->seo_description === $previousAuto) {
                $page->seo_description = \App\Support\Seo::description($page);
            }
            // Google title = page title (the site name is added on the page itself).
            if (filled($page->seo_title) && $page->exists && $page->seo_title === $page->getOriginal('title')) {
                $page->seo_title = null;
            }
        });
                static::saved($flush);
        static::deleted($flush);
    }

    protected $casts = ['published_at' => 'datetime', 'new_until' => 'datetime'];

    public const STATUS_DRAFT     = 'draft';
    public const STATUS_PUBLISHED = 'published';
    public const STATUS_WITHDRAWN = 'withdrawn';

    public function parent(): BelongsTo { return $this->belongsTo(self::class, 'parent_id'); }
    public function author(): BelongsTo { return $this->belongsTo(User::class, 'author_id'); }
    public function pdf(): BelongsTo    { return $this->belongsTo(Pdf::class); }

    public function scopePublished(Builder $q): Builder
    {
        return $q->where('status', self::STATUS_PUBLISHED)->whereNotNull('published_at');
    }
}
