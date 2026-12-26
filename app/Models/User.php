<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    /** Mirrors the column defaults so a freshly created model is complete. */
    protected $attributes = ['is_active' => true, 'is_staff' => false];

    /** @use HasFactory<UserFactory> */
    use HasFactory, HasRoles, Notifiable, SoftDeletes;

    // is_staff, is_active and roles are deliberately not mass assignable.
    protected $fillable = ['name', 'email', 'mobile', 'password', 'avatar', 'gotra', 'city', 'state', 'notification_prefs', 'two_factor'];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime', 'mobile_verified_at' => 'datetime', 'last_login_at' => 'datetime', 'password' => 'hashed',
            'is_staff' => 'boolean', 'is_active' => 'boolean', 'two_factor' => 'boolean', 'notification_prefs' => 'array',
        ];
    }

    public function addresses()
    {
        return $this->hasMany(UserAddress::class);
    }

    public function familyMembers()
    {
        return $this->hasMany(FamilyMember::class);
    }

    public function bookings()
    {
        return $this->hasMany(Booking::class);
    }

    public function donations()
    {
        return $this->hasMany(Donation::class);
    }

    public function payments()
    {
        return $this->hasMany(Payment::class);
    }

    public function favorites()
    {
        return $this->hasMany(Favorite::class);
    }
}
