<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Transaction extends Model
{
    protected $fillable = [
        'order_id',
        'cashier_id',
        'subtotal',
        'discount',
        'tax',
        'service_charge',
        'gratuity',
        'total',
        'paid_at',
        'payment_method',
    ];

    protected $casts = [
        'paid_at' => 'datetime',
    ];

    // --- RELASI YANG HILANG DAN MENYEBABKAN ERROR ---

    /**
     * Relasi ke Order induk dari transaksi ini.
     */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    /**
     * Relasi ke User yang bertindak sebagai kasir.
     */
    public function cashier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cashier_id');
    }

    /**
     * Relasi ke detail pembayaran (jika mendukung split payment).
     */
    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    // --- BATAS PENAMBAHAN ---

    public const PAYMENT_METHODS = [
        'cash'          => 'Cash',
        'qris'          => 'QRIS',
        'ewallet'       => 'E-Wallet',
        'bank_transfer' => 'Transfer Bank',
    ];

    public function getPaymentMethodLabelAttribute(): string
    {
        $code = (string) $this->payment_method;
        return self::PAYMENT_METHODS[$code] ?? ($code !== '' ? strtoupper($code) : '-');
    }
}
