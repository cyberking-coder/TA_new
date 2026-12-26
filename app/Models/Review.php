<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Review extends Model
{
    protected $fillable = ['book_id', 'author_name', 'city', 'district', 'state', 'rating', 'body', 'moderation_state', 'moderated_by', 'moderated_at'];

    protected $casts = ['moderated_at' => 'datetime'];

    public const STATE_PENDING  = 'pending';
    public const STATE_APPROVED = 'approved';
    public const STATE_REJECTED = 'rejected';

    public const STATES = [
        'Andhra Pradesh', 'Arunachal Pradesh', 'Assam', 'Bihar', 'Chhattisgarh', 'Goa', 'Gujarat', 'Haryana',
        'Himachal Pradesh', 'Jharkhand', 'Karnataka', 'Kerala', 'Madhya Pradesh', 'Maharashtra', 'Manipur',
        'Meghalaya', 'Mizoram', 'Nagaland', 'Odisha', 'Punjab', 'Rajasthan', 'Sikkim', 'Tamil Nadu', 'Telangana',
        'Tripura', 'Uttar Pradesh', 'Uttarakhand', 'West Bengal',
        'Andaman and Nicobar Islands', 'Chandigarh', 'Dadra and Nagar Haveli and Daman and Diu', 'Delhi',
        'Jammu and Kashmir', 'Ladakh', 'Lakshadweep', 'Puducherry',
    ];

    // "City, District, State" without repeats (e.g. city and district both "Pune").
    public function locationLabel(): string
    {
        $parts = [];
        foreach ([$this->city, $this->district, $this->state] as $part) {
            $part = trim((string) $part);
            if ($part !== '' && ! in_array(mb_strtolower($part), array_map('mb_strtolower', $parts), true)) {
                $parts[] = $part;
            }
        }

        return implode(', ', $parts);
    }

    public function book(): BelongsTo { return $this->belongsTo(Book::class); }
    public function moderator(): BelongsTo { return $this->belongsTo(User::class, 'moderated_by'); }

    public function scopeApproved(Builder $q): Builder
    {
        return $q->where('moderation_state', self::STATE_APPROVED);
    }
}
