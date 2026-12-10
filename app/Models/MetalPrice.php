<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MetalPrice extends Model
{
    protected $fillable = ['metal_type', 'purity', 'price_per_gram', 'effective_date', 'updated_by'];

    protected $casts = [
        'price_per_gram' => 'float',
        'effective_date' => 'date',
    ];

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function metalLabel(): string
    {
        return $this->metal_type === 'gold' ? 'Emas (Gold)' : 'Perak (Silver)';
    }
}
