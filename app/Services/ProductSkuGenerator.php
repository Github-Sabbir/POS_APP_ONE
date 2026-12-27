<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use RuntimeException;

class ProductSkuGenerator
{
    /**
     * Generate the next globally sequential Product SKU.
     *
     * Examples:
     * PRD-001
     * PRD-002
     * PRD-003
     */
    public function generate(): string
    {
        return DB::transaction(function () {

            // Step 1: Initialize the global sequence safely.
            // The unique sequence_name prevents duplicate records.
            DB::table('product_sku_sequences')->insertOrIgnore([
                'sequence_name' => 'product',
                'last_number' => 0,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            // Step 2: Lock the sequence row.
            // Other requests must wait until this transaction finishes.
            $sequence = DB::table('product_sku_sequences')
                ->where('sequence_name', 'product')
                ->lockForUpdate()
                ->first();

            // Step 3: Verify that the sequence exists.
            if (!$sequence) {
                throw new RuntimeException(
                    'Unable to retrieve Product SKU sequence.'
                );
            }

            // Step 4: Generate the next number.
            $nextNumber = (int) $sequence->last_number + 1;

            // Step 5: Update the sequence counter.
            DB::table('product_sku_sequences')
                ->where('id', $sequence->id)
                ->update([
                    'last_number' => $nextNumber,
                    'updated_at' => now(),
                ]);

            // Step 6: Return the formatted SKU.
            return 'PRD-' . str_pad(
                (string) $nextNumber,
                3,
                '0',
                STR_PAD_LEFT
            );

        }, 5);
    }
}
