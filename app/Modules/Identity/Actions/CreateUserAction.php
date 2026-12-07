<?php

namespace App\Modules\Identity\Actions;

use App\Models\User;
use App\Shared\Support\AuditLogger;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class CreateUserAction
{
    /**
     * @param  array{name: string, email: string, phone?: ?string, password: string, role: string, is_active?: bool}  $data
     */
    public function execute(array $data): User
    {
        return DB::transaction(function () use ($data): User {
            $user = User::query()->create([
                'name' => $data['name'],
                'email' => $data['email'],
                'phone' => $data['phone'] ?? null,
                'password' => Hash::make($data['password']),
                'is_active' => $data['is_active'] ?? true,
            ]);

            $user->syncRoles([$data['role']]);

            AuditLogger::log('user.created', $user, null, [
                'email' => $user->email,
                'role' => $data['role'],
                'is_active' => $user->is_active,
            ]);

            return $user;
        });
    }
}
