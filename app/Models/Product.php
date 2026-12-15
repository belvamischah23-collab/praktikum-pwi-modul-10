<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Product extends Model
{
    protected $table = 'products';
    protected $primaryKey = 'id_product';
    protected $fillable = [
        'name_product',
        'stock_product',
        'price_product',
        'desc_product',
        'id_category',
    ];

    /**
     * Relasi Many-to-One: Setiap produk dimiliki oleh satu kategori produk.
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(CategoryProduct::class, 'id_category', 'id_category');
    }
}
