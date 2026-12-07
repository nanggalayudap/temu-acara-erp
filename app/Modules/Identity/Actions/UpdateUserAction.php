<?php

namespace App\Modules\Identity\Actions;

use App\Models\User;
use App\Shared\Support\AuditLogger;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class UpdateUserAction
{
    /**
     * @param  array{name: string, email: string, phone?: ?string, password?: ?string, role?: ?string, is_active?: bool}  $data
     */
    public function execute(User $user, array $data): User
    {
        return DB::transaction(function () use ($user, $data): User {
            $old = [
                'name' => $user->name,
                'email' => $user->email,
                'phone' => $user->phone,
                'is_active' => $user->is_active,
                'roles' => $user->getRoleNames()->all(),
            ];

            $payload = [
                'name' => $data['name'],
                'email' => $data['email'],
                'phone' => $data['phone'] ?? $user->phone,
            ];

            if (array_key_exists('is_active', $data)) {
                $payload['is_active'] = (bool) $data['is_active'];
            }

            if (! empty($data['password'])) {
                $payload['password'] = Hash::make($data['password']);
            }

            $user->update($payload);

            if (! empty($data['role'])) {
                $user->syncRoles([$data['role']]);
            }

            AuditLogger::log('user.updated', $user, $old, [
                'name' => $user->name,
                'email' => $user->email,
                'phone' => $user->phone,
                'is_active' => $user->is_active,
                'roles' => $user->getRoleNames()->all(),
            ]);

            return $user->fresh();
        });
    }
}
