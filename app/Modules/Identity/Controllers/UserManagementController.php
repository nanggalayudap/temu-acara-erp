<?php

namespace App\Modules\Identity\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Identity\Actions\CreateUserAction;
use App\Modules\Identity\Actions\ToggleUserActiveAction;
use App\Modules\Identity\Actions\UpdateUserAction;
use App\Shared\Enums\UserRole;
use App\Shared\Exceptions\DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class UserManagementController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', User::class);

        $search = trim((string) $request->query('q', ''));

        $users = User::query()
            ->with('roles')
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($sub) use ($search) {
                    $sub->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                });
            })
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        return view('identity.users.index', [
            'users' => $users,
            'roles' => UserRole::cases(),
            'search' => $search,
        ]);
    }

    public function store(Request $request, CreateUserAction $createUser): RedirectResponse
    {
        $this->authorize('manage', User::class);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:160', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:30'],
            'password' => ['required', 'string', 'min:8'],
            'role' => ['required', Rule::in(UserRole::values())],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $createUser->execute([
            'name' => $data['name'],
            'email' => $data['email'],
            'phone' => $data['phone'] ?? null,
            'password' => $data['password'],
            'role' => $data['role'],
            'is_active' => $request->boolean('is_active', true),
        ]);

        return back()->with('success', 'Pengguna baru berhasil ditambahkan.');
    }

    public function update(Request $request, User $user, UpdateUserAction $updateUser): RedirectResponse
    {
        $this->authorize('manage', User::class);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:160', Rule::unique('users', 'email')->ignore($user->id)],
            'phone' => ['nullable', 'string', 'max:30'],
            'role' => ['required', Rule::in(UserRole::values())],
            'password' => ['nullable', 'string', 'min:8'],
        ]);

        $updateUser->execute($user, $data);

        return back()->with('success', "Data pengguna {$user->name} berhasil diperbarui.");
    }

    public function toggleActive(Request $request, User $user, ToggleUserActiveAction $toggleUser): RedirectResponse
    {
        $this->authorize('manage', User::class);

        try {
            $toggleUser->execute($user, $request->user());
        } catch (DomainException $e) {
            return back()->withErrors(['user' => $e->getMessage()]);
        }

        return back()->with('success', "Status aktif pengguna {$user->name} diperbarui.");
    }
}
