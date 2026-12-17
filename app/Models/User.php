<?php

namespace App\Models;

use App\Models\Concerns\HasPublicationWorkflow;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasPublicationWorkflow;
    use Notifiable;

    public const ROLE_ADMINISTRATOR = 'administrator';
    public const ROLE_EDITOR = 'editor';

    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected $casts = [
        'password' => 'hashed',
    ];

    public function isAdmin(): bool
    {
        return $this->role === self::ROLE_ADMINISTRATOR;
    }

    public function roleLabel(): string
    {
        return $this->isAdmin() ? 'Administrator' : 'Editor';
    }
}
