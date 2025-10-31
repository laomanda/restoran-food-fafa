<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Menu extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'category',
        'price',
        'photo_path',
        'halal',
        'allergens',
        'calories',
        'is_active',
    ];

    // Penting: supaya allergens tersimpan sebagai JSON valid dan checkbox jadi boolean
    protected $casts = [
        'allergens' => 'array',
        'halal'     => 'boolean',
        'is_active' => 'boolean',
        'calories'  => 'integer',
    ];

    public function orderItems()
    {
        return $this->hasMany(OrderItem::class);
    }

    public function stations()
    {
        return $this->belongsToMany(KitchenStation::class, 'menu_station');
    }

    public function priceRules()
    {
        return $this->hasMany(PriceRule::class);
    }

    // Dipakai di index untuk tampilkan gambar, fallback ke placeholder bila null
    public function getPhotoUrlAttribute(): string
    {
        return $this->photo_path
            ? asset('storage/' . $this->photo_path)
            : asset('assets/placeholder-menu.jpg');
    }
}
