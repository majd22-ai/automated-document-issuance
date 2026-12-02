<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\Oversight\AccountSearchSuggestions;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AdminUserController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate(['search' => ['nullable', 'string', 'max:100'], 'role' => ['nullable', Rule::in(User::ROLES)], 'state' => ['nullable', Rule::in(['active', 'disabled'])]]);
        $search = $filters['search'] ?? '';
        $users = $this->filteredQuery($filters)
            ->when($search !== '', fn ($query) => $query->where(function ($query) use ($search) {
                $query->where('name', 'like', '%'.$search.'%')->orWhere('email', 'like', '%'.$search.'%')
                    ->orWhere('username', 'like', '%'.$search.'%');
            }))->latest('id')->paginate(15)->withQueryString();

        return view('admin.users.index', compact('users', 'search', 'filters'));
    }

    public function suggestions(Request $request, AccountSearchSuggestions $suggestions): JsonResponse
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'role' => ['nullable', Rule::in(User::ROLES)],
            'state' => ['nullable', Rule::in(['active', 'disabled'])],
        ]);
        $roles = ['citizen' => 'مواطن', 'employee' => 'موظف', 'admin' => 'مدير'];

        $matches = $suggestions->forQuery(
            $this->filteredQuery($filters),
            $filters['search'] ?? '',
            ['name', 'username', 'email'],
            fn (User $user) => [
                'id' => $user->id,
                'name' => $user->name,
                'meta' => implode(' — ', array_filter([$user->username, $roles[$user->role] ?? $user->role])),
            ]
        );

        return response()->json($matches)->header('Cache-Control', 'no-store, private');
    }

    private function filteredQuery(array $filters): Builder
    {
        return User::query()->select(['id', 'name', 'username', 'email', 'role', 'is_active'])
            ->when($filters['role'] ?? null, fn ($q, $role) => $q->where('role', $role))
            ->when($filters['state'] ?? null, fn ($q, $state) => $q->where('is_active', $state === 'active'));
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $data = $request->validate([
            'role' => ['required', Rule::in(User::ROLES)], 'is_active' => ['required', 'boolean'],
        ], ['role.in' => 'الدور المحدد غير صالح.', 'is_active.boolean' => 'حالة الحساب غير صالحة.']);
        DB::transaction(function () use ($request, $user, $data) {
            $actor = User::whereKey($request->user()->id)->lockForUpdate()->firstOrFail();
            abort_unless($actor->role === 'admin' && $actor->is_active, 403);
            $user = User::whereKey($user->id)->lockForUpdate()->firstOrFail();
            if ($user->is($actor) && ($data['role'] !== 'admin' || ! $request->boolean('is_active'))) {
                throw ValidationException::withMessages(['role' => 'لا يمكنك تعطيل حسابك الإداري أو إزالة دور المدير منه.']);
            }
            $user->forceFill(['role' => $data['role'], 'is_active' => $request->boolean('is_active')])->save();
        }, 3);

        return redirect()->route('admin.users.index')->with('status', 'تم تحديث دور المستخدم وحالة حسابه.');
    }
}
