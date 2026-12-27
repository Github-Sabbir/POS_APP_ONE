<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Branch extends Model
{
    // A branch belongs to one company
    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    // A branch can have many warehouses
    public function warehouses(): HasMany
    {
        return $this->hasMany(Warehouse::class);
    }
}
