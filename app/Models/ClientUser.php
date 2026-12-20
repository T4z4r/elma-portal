<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Auth\Notifications\ResetPassword;

class ClientUser extends Authenticatable
{
    use Notifiable;

    protected $fillable = ['client_id', 'name', 'email', 'phone', 'title', 'is_active', 'login_enabled', 'client_role', 'password', 'password_change_required', 'created_by'];

    protected $hidden = ['password', 'remember_token'];

    public function sendPasswordResetNotification($token): void
    {
        $this->notify(new ResetPassword($token));
    }

    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'login_enabled' => 'boolean', 'password_change_required' => 'boolean', 'password' => 'hashed'];
    }
}
