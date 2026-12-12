<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Delivery extends Model
{
    use HasFactory;

    protected $fillable = [
        'order_id', 'adapter', 'reference', 'status', 'status_updates', 'label_url', 'estimated_delivery',
    ];

    protected $casts = [
        'status_updates' => 'json',
        'estimated_delivery' => 'datetime',
    ];

    public function order()
    {
        return $this->belongsTo(Order::class);
    }
}
