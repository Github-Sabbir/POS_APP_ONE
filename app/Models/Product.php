<?php

namespace App\Models;

use App\Services\ProductSkuGenerator;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Product extends Model
{
    /**
     * Fields that can be filled during product creation.
     *
     * SKU and Barcode are excluded because
     * they are generated automatically.
     */
    protected $fillable = [
        'name',
        'category_id',
        'brand_id',
        'unit_id',
        'purchase_price',
        'selling_price',
        'description',
        'is_active',
    ];

    /**
     * Automatically generate SKU and Barcode
     * before creating a new Product.
     */
    protected static function booted(): void
    {
        static::creating(function (Product $product) {

            // Generate a unique global SKU
            $product->sku = app(ProductSkuGenerator::class)->generate();

            // Use SKU as the Barcode value
            $product->barcode = $product->sku;
        });
    }

    // A product belongs to one category
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    // A product belongs to one brand
    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class);
    }

    // A product belongs to one unit
    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }

    // A product can have stock in many warehouses
    public function warehouseStocks(): HasMany
    {
        return $this->hasMany(WarehouseStock::class);
    }
}
