<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProductReview extends Model
{
    protected $table = 'product_reviews';

    protected $fillable = [
        'order_id', 'order_item_id', 'product_id',
        'buyer_id', 'seller_id',
        'rating', 'komentar',
        'balasan_seller', 'dibalas_at',
    ];

    protected $casts = [
        'dibalas_at' => 'datetime',
        'rating'     => 'integer',
    ];

    // ── Relasi ──
    public function order()     { return $this->belongsTo(Order::class); }
    public function orderItem() { return $this->belongsTo(OrderItem::class); }
    public function product()   { return $this->belongsTo(Product::class); }
    public function buyer()     { return $this->belongsTo(User::class, 'buyer_id'); }
    public function seller()    { return $this->belongsTo(User::class, 'seller_id'); }

    // ── Helper ──
    public function sudahDibalas(): bool
    {
        return !is_null($this->balasan_seller);
    }
}
