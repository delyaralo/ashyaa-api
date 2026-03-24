<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Listing extends Model
{
    protected $fillable = [
        'user_id',
        'category_id',
        'title',
        'description',
        'ai_analysis',
        'sell_type',
        'price',
        'price_usd',
        'ai_estimated_price',
        'bid_start_price',
        'bid_end_at',
        'bid_duration_hours',
        'current_bid',
        'current_bidder_id',
        'bid_count',
        'is_negotiable',
        'condition',
        'weight',
        'length',
        'city_id',
        'neighborhood',
        'lat',
        'lng',
        'status',
        'is_featured',
        'view_count',
        'sold_to_user_id',
        'sold_at',
    ];

    protected function casts(): array
    {
        return [
            'ai_analysis' => 'array',
            'price' => 'decimal:2',
            'price_usd' => 'decimal:2',
            'ai_estimated_price' => 'decimal:2',
            'bid_start_price' => 'decimal:2',
            'current_bid' => 'decimal:2',
            'lat' => 'decimal:7',
            'lng' => 'decimal:7',
            'bid_end_at' => 'datetime',
            'sold_at' => 'datetime',
            'weight' => 'decimal:2',
            'length' => 'decimal:2',
            'is_negotiable' => 'boolean',
            'is_featured' => 'boolean',
        ];
    }

    // Relationships

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function city(): BelongsTo
    {
        return $this->belongsTo(City::class);
    }

    public function currentBidder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'current_bidder_id');
    }

    public function soldToUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sold_to_user_id');
    }

    public function images(): HasMany
    {
        return $this->hasMany(ListingImage::class)->orderBy('sort_order');
    }

    public function videos(): HasMany
    {
        return $this->hasMany(ListingVideo::class);
    }

    public function bids(): HasMany
    {
        return $this->hasMany(Bid::class)->orderByDesc('amount');
    }

    public function conversations(): HasMany
    {
        return $this->hasMany(Conversation::class);
    }

    public function favorites(): HasMany
    {
        return $this->hasMany(Favorite::class);
    }

    public function reports(): HasMany
    {
        return $this->hasMany(Report::class);
    }

    // Scopes

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', 'active');
    }

    public function scopeBidding(Builder $query): Builder
    {
        return $query->whereIn('sell_type', ['bid', 'both'])
            ->where('status', 'active')
            ->where('bid_end_at', '>', now());
    }

    public function scopeDirectBuy(Builder $query): Builder
    {
        return $query->whereIn('sell_type', ['direct_buy', 'both'])
            ->where('status', 'active');
    }

    public function scopeFeatured(Builder $query): Builder
    {
        return $query->where('is_featured', true)->where('status', 'active');
    }

    public function scopeEndingSoon(Builder $query): Builder
    {
        return $query->bidding()
            ->where('bid_end_at', '<=', now()->addHours(6))
            ->orderBy('bid_end_at');
    }

    public function scopeByCity(Builder $query, int $cityId): Builder
    {
        return $query->where('city_id', $cityId);
    }

    public function scopeByCategory(Builder $query, int $categoryId): Builder
    {
        return $query->where('category_id', $categoryId);
    }

    public function scopeSearch(Builder $query, string $term): Builder
    {
        return $query->whereFullText(['title', 'description'], $term);
    }
}
