<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Casts\Attribute;

class Promo extends Model
{
    protected $fillable = [
        'name',              // ← TAMBAHKAN INI
        'code',
        'type',
        'value',
        'min_amount',
        'max_uses',
        'used_count',
        'starts_at',
        'ends_at',
        'is_active',
        'show_on_landing',   // ← TAMBAHKAN INI
        'banner_text',       // ← TAMBAHKAN INI
        'banner_color',      // ← TAMBAHKAN INI
        'priority',          // ← TAMBAHKAN INI
    ];

    protected $casts = [
        'is_active'        => 'bool',
        'show_on_landing'  => 'bool',
        'starts_at'        => 'datetime',
        'ends_at'          => 'datetime',
        'value'            => 'float',
        'min_amount'       => 'float',
        'used_count'       => 'int',
        'max_uses'         => 'int',
        'priority'         => 'int',
    ];

    /* Nilai cantik: "10%" / "Rp 20.000" */
    protected function prettyValue(): Attribute
    {
        return Attribute::get(function () {
            if ($this->type === 'percentage') {
                return rtrim(rtrim(number_format($this->value, 2, ',', '.'), '0'), ',') . '%';
            }
            return 'Rp ' . number_format($this->value ?? 0, 0, ',', '.');
        });
    }

    /* Status: active / upcoming / expired */
    protected function status(): Attribute
    {
        return Attribute::get(function () {
            if (! $this->is_active) {
                return 'inactive';
            }

            $now = now();
            if ($this->starts_at && $now->lt($this->starts_at)) {
                return 'upcoming';
            }
            if ($this->ends_at && $now->gt($this->ends_at)) {
                return 'expired';
            }
            return 'active';
        });
    }

    public function usages()
    {
        return $this->hasMany(PromoUsage::class);
    }
}
