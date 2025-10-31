<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OrderItem extends Model
{
    protected $fillable = [
        'order_id',
        'menu_id',
        'qty',
        'price',
        'modifier_total',
        'note',
        'void_by',
        'void_reason'
    ];


    public function order() {
        return $this->belongsTo(Order::class);
    }

    public function menu() {
        return $this->belongsTo(Menu::class);
    }

    public function voidUser() {
        return $this->belongsTo(User::class, 'void_by');
    }

    public function kdsEvents() {
        return $this->hasMany(KdsEvent::class);
    }
}
