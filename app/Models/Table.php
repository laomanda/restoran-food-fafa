<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Table extends Model
{
    use HasFactory;

    protected $fillable = [
        'code',
        'name',
        'capacity',
        'status',
        'marged_parent_id'
    ];

    public function orders() {
        return $this->hasMany(Order::class);
    }

    public function parent() {
        return $this->belongsTo(Table::class, 'marged_parent_id');
    }
}
