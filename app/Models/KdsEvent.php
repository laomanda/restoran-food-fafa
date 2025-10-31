<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class KdsEvent extends Model
{
    protected $fillable = [
        'order_item_id','kitchen_station_id','status','status_changed_at'
    ];

    protected $casts = [
        'status_changed_at' => 'datetime',
    ];

    public function orderItem()
    {
        return $this->belongsTo(OrderItem::class);
    }

    public function station()
    {
        return $this->belongsTo(KitchenStation::class, 'kitchen_station_id');
    }
}
