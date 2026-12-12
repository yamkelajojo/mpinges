<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Product extends Model
{
    use HasFactory;

    protected $fillable = [
        'title', 'slug', 'description', 'category', 'subcategory',
        'base_price', 'images', 'rating_rate', 'rating_count',
        'material', 'brand', 'season', 'attributes', 'status',
    ];

    protected $casts = [
        'base_price' => 'decimal:2',
        'rating_rate' => 'decimal:2',
        'rating_count' => 'integer',
        'images' => 'json',
        'attributes' => 'json',
    ];

    public function variants()
    {
        return $this->hasMany(ProductVariant::class);
    }

    public function orderItems()
    {
        return $this->hasManyThrough(OrderItem::class, ProductVariant::class);
    }
}
