<?php

declare(strict_types=1);

namespace App\Http\Controllers\Workspace;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Http\Requests\Workspace\StoreUserRequest;
use App\Http\Requests\Workspace\UpdateUserRequest;
use App\Models\User;
use App\Services\AccountInvitationService;
use App\Services\UserService;
use App\Services\VerificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Throwable;

class UserController extends Controller
{
    public function __construct(private readonly UserService $users) {}

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', User::class);

        $role = Role::tryFrom((string) $request->query('role'));

        return view('workspace.users.index', [
            'users' => User::query()
                ->staff()
                ->when($role, fn ($q) => $q->where('role', $role))
                ->search($request->query('search'), ['name', 'email', 'department'])
                ->orderByDesc('is_active')
                ->orderBy('name')
                ->paginate(20)
                ->withQueryString(),
            'roles' => Role::staff(),
            'filters' => ['role' => $role?->value, 'search' => $request->query('search')],
        ]);
    }

    public function create(): View
    {
        Gate::authorize('create', User::class);

        return view('workspace.users.create', ['user' => new User, 'roles' => Role::staff()]);
    }

    public function store(StoreUserRequest $request, AccountInvitationService $invitations): RedirectResponse
    {
        Gate::authorize('create', User::class);

        $user = $this->users->create($request->validated());
        $typedPassword = filled($request->validated('password'));

        try {
            $invitations->send($user, $request->user());
        } catch (Throwable $e) {
            // The account exists either way; say so, and how to retry.
            report($e);

            return redirect()->route('workspace.users.index')->withErrors(['user' => "Account created for {$user->name}, but the invitation e-mail could not be sent. Check the mail settings, then use Send invitation on their row."]);
        }

        return redirect()->route('workspace.users.index')->with('status', "Account created for {$user->name}. An invitation was sent to {$user->email} with a button to choose a password (valid ".VerificationService::INVITATION_HOURS.' hours).'
            .($typedPassword ? ' They can also sign in with the password you set and will be asked to change it.' : ''));
    }

    public function edit(User $user): View
    {
        Gate::authorize('update', $user);

        return view('workspace.users.edit', ['user' => $user, 'roles' => Role::staff()]);
    }

    public function update(UpdateUserRequest $request, User $user): RedirectResponse
    {
        Gate::authorize('update', $user);

        $this->users->update($user, $request->validated(), $request->user());

        return redirect()->route('workspace.users.index')->with('status', "{$user->name}'s account was updated.");
    }

    public function toggle(User $user): RedirectResponse
    {
        Gate::authorize('deactivate', $user);

        $this->users->toggleActive($user);

        return back()->with('status', $user->is_active ? "{$user->name} can sign in again." : "{$user->name} has been deactivated and signed out.");
    }

    public function destroy(User $user): RedirectResponse
    {
        Gate::authorize('delete', $user);

        $this->users->delete($user);

        return redirect()->route('workspace.users.index')->with('status', "{$user->name}'s account was deleted.");
    }
}
