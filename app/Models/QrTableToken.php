<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class QrTableToken extends Model
{
    protected $fillable = ['table_id','token','expires_at'];

    public function table()
    {
        return $this->belongsTo(Table::class);
    }
}
