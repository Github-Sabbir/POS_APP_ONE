<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Warehouse extends Model
{
    // A warehouse belongs to one branch
    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    // A warehouse can have many stock records
    public function stocks(): HasMany
    {
        return $this->hasMany(WarehouseStock::class);
    }
}
