<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;

class User extends Authenticatable
{
    protected $fillable = ['name', 'username', 'email', 'password', 'role'];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return ['password' => 'hashed'];
    }

    /** Membuat/memperbarui akun admin & staf dari .env (lihat config/accounts.php). @return array<string,string> */
    public static function syncFromConfig(): array
    {
        $done = [];

        foreach (['admin', 'staf'] as $role) {
            $c = config("accounts.{$role}");
            if (blank($c['username'] ?? null) || blank($c['password'] ?? null)) {
                continue;
            }

            static::updateOrCreate(
                ['username' => $c['username']],
                ['name' => $c['name'], 'password' => $c['password'], 'role' => $role],
            );
            $done[$role] = $c['username'];
        }

        return $done;
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }
}
