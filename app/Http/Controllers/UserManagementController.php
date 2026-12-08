<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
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
                $search = addcslashes(trim($validated['search']), '%_\\');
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
        ]);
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
}
