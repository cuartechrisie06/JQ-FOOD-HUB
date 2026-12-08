<?php

namespace App\Http\Controllers;

use App\Models\Role;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class UserManagementController extends Controller
{
    public function index(Request $request): View
    {
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'role' => ['nullable', 'in:Customer,Admin,Owner'],
            'status' => ['nullable', 'in:Active,Inactive'],
        ]);

        $users = User::with('role')
            ->when($request->filled('search'), function ($query) use ($validated) {
                $search = trim($validated['search']);
                $query->where(function ($sub) use ($search) {
                    $sub->where('full_name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhere('phone', 'like', "%{$search}%");
                });
            })
            ->when($request->filled('role'), fn ($query) => $query->whereHas(
                'role',
                fn ($role) => $role->where('role_name', $validated['role'])
            ))
            ->when($request->filled('status'), fn ($query) => $query->where('status', $validated['status']))
            ->orderBy('full_name')
            ->paginate(20)
            ->withQueryString();

        return view('admin.users', [
            'users' => $users,
            'roles' => Role::whereIn('role_name', ['Customer', 'Admin'])->orderBy('role_name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $request->merge([
            'email' => Str::lower(trim((string) $request->input('email'))),
        ]);

        $validated = $request->validate([
            'full_name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:100', 'unique:users,email'],
            'phone' => ['required', 'string', 'max:20'],
            'password' => ['required', 'string', 'min:12', 'confirmed'],
        ]);

        $adminRole = Role::where('role_name', 'Admin')->firstOrFail();

        User::create([
            'role_id' => $adminRole->role_id,
            'full_name' => $validated['full_name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'],
            'password_hash' => Hash::make($validated['password']),
            'address' => null,
            'customer_type' => null,
            'business_name' => null,
            'status' => 'Active',
            'created_at' => now(),
        ]);

        return back()->with('status', 'Admin account created.');
    }

    public function updateStatus(Request $request, User $user): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', Rule::in(['Active', 'Inactive'])],
        ]);

        if ($user->role->role_name === 'Owner' || $user->user_id === $request->user()->user_id) {
            return back()->withErrors(['status' => 'This account cannot be deactivated.']);
        }

        $user->update(['status' => $validated['status']]);

        if ($validated['status'] === 'Inactive') {
            $user->setRememberToken(Str::random(60));
            $user->save();

            if (Schema::hasTable('sessions')) {
                DB::table('sessions')->where('user_id', $user->user_id)->delete();
            }
        }

        return back()->with('status', 'Account status updated.');
    }

    public function updateRole(Request $request, User $user): RedirectResponse
    {
        $validated = $request->validate([
            'role_id' => ['required', 'integer', Rule::exists('roles', 'role_id')],
        ]);

        $role = Role::findOrFail($validated['role_id']);

        if ($user->role->role_name === 'Owner' || $role->role_name === 'Owner') {
            return back()->withErrors(['role_id' => 'The Owner account and Owner role cannot be changed here.']);
        }

        if (! in_array($role->role_name, ['Customer', 'Admin'], true)) {
            return back()->withErrors(['role_id' => 'Only Customer and Admin roles are available.']);
        }

        $user->update(['role_id' => $role->role_id]);

        return back()->with('status', 'User role updated.');
    }
}
