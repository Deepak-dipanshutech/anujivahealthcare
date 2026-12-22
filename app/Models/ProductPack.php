<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProductPack extends Model
{
    public $timestamps = false;

    protected $guarded = ['id'];

    protected $casts = [
        'units' => 'integer',
        'regular_price' => 'decimal:2',
        'price' => 'decimal:2',
        'is_active' => 'boolean',
    ];

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    public function savings(): float
    {
        return max(0, (float) $this->regular_price - (float) $this->price);
    }
}
