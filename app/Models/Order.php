<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Order extends Model
{
    protected $fillable = [
        'order_no',
        'table_id',
        'customer_id',
        'waiter_id',
        'status',
        'spilit_group',
        'service_percent',
        'tax_percent',
        'gratuity_percent',
        'ordered_at'
    ];

    protected $casts = [
        'ordered_at' => 'datetime',
    ];

    public function table() {
        return $this->belongsTo(Table::class);
    }

    public function customer() {
        return $this->belongsTo(Customer::class);
    }

    public function waiter() {
        return $this->belongsTo(User::class, 'waiter_id');
    }

    public function items() {
        return $this->hasMany(OrderItem::class);
    }

    public function transaction() {
        return $this->hasOne(Transaction::class);
    }

    public function promos() {
        return $this->hasMany(PromoUsage::class);
    }
}
