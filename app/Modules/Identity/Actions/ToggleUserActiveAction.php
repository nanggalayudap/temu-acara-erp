<?php

namespace App\Modules\Identity\Actions;

use App\Models\User;
use App\Shared\Exceptions\DomainException;
use App\Shared\Support\AuditLogger;
use Illuminate\Support\Facades\DB;

class ToggleUserActiveAction
{
    public function execute(User $targetUser, User $actor): User
    {
        if ($targetUser->id === $actor->id) {
            throw new DomainException('Anda tidak dapat menonaktifkan akun Anda sendiri.');
        }

        return DB::transaction(function () use ($targetUser, $actor): User {
            $oldStatus = $targetUser->is_active;
            $targetUser->update(['is_active' => ! $oldStatus]);

            AuditLogger::log('user.toggled_active', $targetUser, ['is_active' => $oldStatus], ['is_active' => $targetUser->is_active], $actor->id);

            return $targetUser;
        });
    }
}
