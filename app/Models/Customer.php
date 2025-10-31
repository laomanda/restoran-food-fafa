<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Customer extends Model
{
    use HasFactory;

    protected $fillable = [
        'name','phone','is_member','gender','address'
    ];

    protected $casts = ['is_member' => 'boolean'];

    public function orders()
    {
        return $this->hasMany(Order::class);
    }
}
