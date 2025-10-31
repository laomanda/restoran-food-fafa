<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Reservation extends Model
{
    protected $fillable = [
        'name','phone','email',
        'slot_date','slot_time','people',
        'table_id','status','note','created_by',
    ];

    protected $casts = [
        'slot_date' => 'date',
        'slot_time' => 'string',
    ];

    public function table()
    {
        return $this->belongsTo(Table::class);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
