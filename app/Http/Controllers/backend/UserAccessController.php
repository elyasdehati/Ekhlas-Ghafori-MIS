<?php

namespace App\Http\Controllers\backend;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class UserAccessController extends Controller
{
    public const MODULES = [
        'dashboard' => 'داشبورد', 'suppliers' => 'تامین‌کننده‌ها', 'products' => 'محصولات',
        'purchases' => 'خریدها', 'sales' => 'فروش‌ها', 'customers' => 'مشتریان', 'dues' => 'قرضی‌ها',
        'expenses' => 'مصارف', 'employees' => 'کارمندان', 'salaries' => 'معاش‌ها', 'accounts' => 'حساب‌ها',
        'reports' => 'گزارشات', 'warehouses' => 'گدام‌ها', 'stocks' => 'موجودی', 'branches' => 'شعبه‌ها',
    ];

    public function index(Request $request): View
    {
        $this->ensureAdmin($request);
        return view('user.backend.access.index', ['users' => User::query()->orderBy('name')->get(), 'modules' => self::MODULES]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->ensureAdmin($request);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'], 'lastname' => ['nullable', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:40'], 'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'], 'access_permissions' => ['nullable', 'array'],
            'access_permissions.*' => ['string', Rule::in(array_keys(self::MODULES))],
        ]);
        $data['password'] = Hash::make($data['password']);
        $data['access_permissions'] = array_values($data['access_permissions'] ?? []);
        User::create($data);
        return back()->with('success', 'کاربر و دسترسی‌هایش ساخته شد.');
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $this->ensureAdmin($request);
        abort_if($user->is_admin, 403, 'دسترسی مدیر اصلی از این صفحه تغییر داده نمی‌شود.');
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'], 'lastname' => ['nullable', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:40'], 'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'password' => ['nullable', 'string', 'min:8', 'confirmed'], 'access_permissions' => ['nullable', 'array'],
            'access_permissions.*' => ['string', Rule::in(array_keys(self::MODULES))],
        ]);
        $user->fill(collect($data)->except('password', 'access_permissions')->all());
        $user->access_permissions = array_values($data['access_permissions'] ?? []);
        if (! empty($data['password'])) $user->password = Hash::make($data['password']);
        $user->save();
        return back()->with('success', 'کاربر و دسترسی‌هایش به‌روز شد.');
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        $this->ensureAdmin($request);
        abort_if($user->is_admin || $user->is($request->user()), 403);
        $user->delete();
        return back()->with('success', 'کاربر حذف شد.');
    }

    private function ensureAdmin(Request $request): void
    {
        abort_unless($request->user()?->is_admin, 403);
    }
}
