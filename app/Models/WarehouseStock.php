<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WarehouseStock extends Model
{
    // A stock record belongs to one warehouse
    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class);
    }

    // A stock record belongs to one product
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
