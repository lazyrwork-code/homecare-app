<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Rating extends Model
{
    protected $fillable = [
        'order_id',
        'rating_category_id',
        'reviewer_id',
        'reviewee_id',
        'rating',
        'review',
    ];

    protected $casts = [
        'rating'             => 'integer',
        'rating_category_id' => 'integer',
    ];

    const MIN_RATING = 1;
    const MAX_RATING = 5;

    public function order()
    {
        return $this->belongsTo(Order::class);
    }

    public function reviewer()
    {
        return $this->belongsTo(User::class, 'reviewer_id');
    }

    public function reviewee()
    {
        return $this->belongsTo(User::class, 'reviewee_id');
    }

    public function ratingCategory()
    {
        return $this->belongsTo(RatingCategory::class, 'rating_category_id');
    }

    public static function isValidRating($rating)
    {
        return $rating >= self::MIN_RATING && $rating <= self::MAX_RATING;
    }

    public static function getAverageRating($userId)
    {
        return self::where('reviewee_id', $userId)->avg('rating');
    }

    public static function getTotalRatings($userId)
    {
        return self::where('reviewee_id', $userId)->count();
    }
}