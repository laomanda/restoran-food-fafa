<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StoreSetting extends Model
{
    protected $fillable = ['is_open', 'closed_reason', 'open_time', 'close_time'];

    public static function current()
    {
        return static::firstOrCreate([], ['is_open' => true, 'closed_reason' => null]);
    }
}
