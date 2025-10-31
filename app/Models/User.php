<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable, HasRoles;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
    ];

    public function orders() {
        return $this->hasMany(Order::class, 'waiter_id');
    }

    public function transactions() {
        return $this->hasMany(Transaction::class, 'cashier_id');
    }

    public function auditLogs() {
        return $this->hasMany(AuditLog::class);
    }
}
