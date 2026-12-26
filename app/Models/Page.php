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
