<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class KitchenStation extends Model
{
    protected $fillable = ['name'];

    public function menus()
    {
        return $this->belongsToMany(Menu::class, 'menu_station');
    }

    public function events()
    {
        return $this->hasMany(KdsEvent::class);
    }
}
