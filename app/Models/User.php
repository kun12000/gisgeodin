<?php

namespace App\Models;

use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable implements FilamentUser
{
    use HasRoles, Notifiable;

    // Tambahkan kolom login ke fillable
    protected $fillable = [
        'name', 
        'email', 
        'password',
        'avatar',        // Penting jika Anda menggunakan FileUpload
        'phone',         // Penting jika input tel digunakan
        'organization',  // Sesuai field di UserResource
        'position',      // Sesuai field di UserResource
        'status',        // Sesuai field di UserResource
        'last_login_at', // WAJIB untuk UpdateLastLogin listener
        'last_login_ip', // WAJIB untuk UpdateLastLogin listener
    ];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'allowed_columns' => 'array',
            'email_verified_at' => 'datetime',
            'password'          => 'hashed',
            // Tambahkan cast agar Filament bisa menggunakan method ->diffForHumans()
            'last_login_at'     => 'datetime', 
        ];
    }

    public function canAccessPanel(Panel $panel): bool
    {
        return $this->hasAnyRole(['super_admin', 'admin', 'viewer']);
    }

   public function layers()
{
    return $this->belongsToMany(Layer::class, 'layer_user')
        ->withPivot('allowed_columns')
        ->withTimestamps();
}

}