<?php

namespace App\Http\Controllers;

use App\Http\Requests\UserRequest;
use App\Models\Branch;
use App\Models\User;
use App\Services\AccountService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', User::class);
        $f = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', 'in:active,inactive,locked'],
        ]);

        $users = User::query()->with('branch')
            ->where('role', User::ROLE_PIC)
            ->when($f['q'] ?? null, fn ($q, $t) => $q->where(fn ($q) => $q->where('name', 'like', "%{$t}%")->orWhere('username', 'like', "%{$t}%")))
            ->when($f['status'] ?? null, fn ($q, $s) => match ($s) {
                'active' => $q->where('is_active', true),
                'inactive' => $q->where('is_active', false),
                'locked' => $q->where('locked_until', '>', now()),
            })
            ->orderBy('name')
            ->paginate(config('stock.per_page'))->withQueryString();

        return view('users.index', ['users' => $users, 'filters' => $f]);
    }

    public function create(): View
    {
        Gate::authorize('manage-users');

        return view('users.form', ['target' => new User(['role' => User::ROLE_PIC]), ...$this->options()]);
    }

    public function store(UserRequest $request, AccountService $accounts): RedirectResponse
    {
        [$user, $password] = $accounts->create($request->user(), $request->validated());

        return redirect()->route('users.edit', $user)
            ->with('success', 'Akun PIC dibuat.')
            ->with('temp_password', $password);
    }

    public function edit(User $user): View
    {
        Gate::authorize('manage', $user);

        return view('users.form', ['target' => $user, ...$this->options()]);
    }

    public function update(UserRequest $request, User $user, AccountService $accounts): RedirectResponse
    {
        $accounts->update($request->user(), $user, $request->validated());

        return redirect()->route('users.index')->with('success', 'Akun PIC diperbarui.');
    }

    private function options(): array
    {
        return ['branches' => Branch::where('is_active', true)->orderBy('name')->get()];
    }
}
