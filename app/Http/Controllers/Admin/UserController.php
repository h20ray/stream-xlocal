<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UserStoreRequest;
use App\Http\Requests\Admin\UserUpdateRequest;
use App\Models\User;
use App\Services\Impersonation;
use App\Support\ListReturnUrl;
use App\UserRole;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Radio\Models\RadioStation;
use Modules\Radio\Services\StationTeam;

class UserController extends Controller
{
    /**
     * Display a paginated listing of users.
     */
    public function index(Request $request): Response
    {
        ListReturnUrl::remember($request, 'admin.users');

        $search = (string) $request->input('search', '');
        $role = (string) $request->input('role', '');
        $status = (string) $request->input('status', '');
        $sortBy = (string) $request->input('sort_by', 'created_at');
        $sortOrder = strtolower((string) $request->input('sort_order', 'desc')) === 'asc' ? 'asc' : 'desc';

        $allowedSorts = ['name', 'email', 'role', 'created_at'];
        if (! in_array($sortBy, $allowedSorts, true)) {
            $sortBy = 'created_at';
        }

        $query = User::query();

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            });
        }

        if ($role !== '' && in_array($role, array_column(UserRole::cases(), 'value'), true)) {
            $query->where('role', $role);
        }

        if ($status === 'verified') {
            $query->whereNotNull('email_verified_at');
        } elseif ($status === 'unverified') {
            $query->whereNull('email_verified_at');
        }

        $actor = $request->user();
        $impersonation = app(Impersonation::class);

        $users = $query->orderBy($sortBy, $sortOrder)
            ->paginate(10)
            ->withQueryString()
            ->through(fn (User $user) => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->role->value,
                'email_verified_at' => $user->email_verified_at?->toIso8601String(),
                'created_at' => $user->created_at?->toIso8601String(),
                'is_current_user' => $actor?->id === $user->id,
                'can_impersonate' => $actor !== null && $impersonation->canImpersonate($actor, $user),
            ]);

        return Inertia::render('admin/users/Index', [
            'users' => $users,
            'filters' => [
                'search' => $search,
                'role' => $role,
                'status' => $status,
                'sort_by' => $sortBy,
                'sort_order' => $sortOrder,
            ],
            'roles' => $this->getRoleOptions($request->user()),
        ]);
    }

    /**
     * Show the form for creating a new user.
     */
    public function create(Request $request): Response
    {
        return Inertia::render('admin/users/Create', [
            'roles' => $this->getRoleOptions($request->user()),
            'stations' => $this->stationOptions(),
        ]);
    }

    /**
     * Store a newly created user in storage.
     */
    public function store(UserStoreRequest $request): RedirectResponse
    {
        $authUser = $request->user();
        $data = $request->validated();
        $targetRole = UserRole::from($data['role']);

        // Prevent non-SuperAdmin from assigning SuperAdmin role
        if ($targetRole === UserRole::SuperAdmin && ($authUser && $authUser->role !== UserRole::SuperAdmin)) {
            return back()->withErrors(['role' => __('Only SuperAdmins can assign the SuperAdmin role.')]);
        }

        $user = new User;
        $user->name = $data['name'];
        $user->email = $data['email'];
        $user->password = $data['password']; // 'hashed' cast auto-hashes
        $user->role = $targetRole;

        if (! empty($data['email_verified'])) {
            $user->email_verified_at = Carbon::now();
        }

        $user->save();

        if ($targetRole === UserRole::RadioManager && ! empty($data['managed_station_ids'])) {
            app(StationTeam::class)->syncManagedStations($user, $data['managed_station_ids']);
        }

        return redirect()->route('admin.users.index')
            ->with('success', __('User created successfully.'));
    }

    /**
     * Show the form for editing the specified user.
     */
    public function edit(Request $request, User $user): Response
    {
        $authUser = $request->user();

        if ($user->role === UserRole::SuperAdmin && ($authUser && $authUser->role !== UserRole::SuperAdmin)) {
            abort(403, __('Only SuperAdmins can modify SuperAdmin accounts.'));
        }

        $managedStationIds = DB::table('radio_station_user')
            ->where('user_id', $user->id)
            ->where('role', StationTeam::MANAGER)
            ->pluck('station_id')
            ->map(fn ($id): int => (int) $id)
            ->values()
            ->all();

        $ownedStationIds = RadioStation::query()
            ->where('user_id', $user->id)
            ->pluck('id')
            ->map(fn ($id): int => (int) $id)
            ->values()
            ->all();

        return Inertia::render('admin/users/Edit', [
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->role->value,
                'email_verified' => $user->email_verified_at !== null,
                'created_at' => $user->created_at?->toIso8601String(),
                'is_current_user' => $authUser?->id === $user->id,
                'managed_station_ids' => $managedStationIds,
                'owned_station_ids' => $ownedStationIds,
            ],
            'roles' => $this->getRoleOptions($authUser),
            'stations' => $this->stationOptions(),
            'backUrl' => ListReturnUrl::resolve($request, 'admin.users', route('admin.users.index')),
        ]);
    }

    /**
     * Update the specified user in storage.
     */
    public function update(UserUpdateRequest $request, User $user): RedirectResponse
    {
        $authUser = $request->user();
        $data = $request->validated();
        $newRole = UserRole::from($data['role']);

        // Prevent self-demotion
        if ($authUser && $authUser->id === $user->id && $newRole !== $authUser->role) {
            return back()->withErrors(['role' => __('You cannot change your own role.')]);
        }

        // Prevent non-SuperAdmin from altering a SuperAdmin
        if ($user->role === UserRole::SuperAdmin && ($authUser && $authUser->role !== UserRole::SuperAdmin)) {
            abort(403, __('Only SuperAdmins can modify SuperAdmin accounts.'));
        }

        // Prevent non-SuperAdmin from granting SuperAdmin role
        if ($newRole === UserRole::SuperAdmin && ($authUser && $authUser->role !== UserRole::SuperAdmin)) {
            return back()->withErrors(['role' => __('Only SuperAdmins can assign the SuperAdmin role.')]);
        }

        $wasRadioManager = $user->role === UserRole::RadioManager;

        $user->name = $data['name'];
        $user->email = $data['email'];
        $user->role = $newRole;

        if (! empty($data['password'])) {
            $user->password = $data['password']; // 'hashed' cast auto-hashes
            $user->password_changed_at = Carbon::now();
        }

        if (array_key_exists('email_verified', $data)) {
            if ($data['email_verified'] && $user->email_verified_at === null) {
                $user->email_verified_at = Carbon::now();
            } elseif (! $data['email_verified'] && $user->email_verified_at !== null) {
                $user->email_verified_at = null;
            }
        }

        $user->save();

        if ($newRole === UserRole::RadioManager && $request->has('managed_station_ids')) {
            app(StationTeam::class)->syncManagedStations($user, $data['managed_station_ids'] ?? []);
        } elseif ($wasRadioManager && $newRole !== UserRole::RadioManager) {
            // Manager rows carry newsroom Owner access, so they must not outlive the role.
            app(StationTeam::class)->syncManagedStations($user, []);
        }

        return redirect(ListReturnUrl::resolve($request, 'admin.users', route('admin.users.index')))
            ->with('success', __('User updated successfully.'));
    }

    /**
     * Remove the specified user from storage.
     */
    public function destroy(Request $request, User $user): RedirectResponse
    {
        $authUser = $request->user();

        // Prevent self-deletion
        if ($authUser && $authUser->id === $user->id) {
            return back()->withErrors(['user' => __('You cannot delete your own account.')]);
        }

        // Prevent non-SuperAdmin from deleting a SuperAdmin
        if ($user->role === UserRole::SuperAdmin && ($authUser && $authUser->role !== UserRole::SuperAdmin)) {
            abort(403, __('Only SuperAdmins can delete SuperAdmin accounts.'));
        }

        $user->delete();

        return redirect(ListReturnUrl::resolve($request, 'admin.users', route('admin.users.index')))
            ->with('success', __('User deleted successfully.'));
    }

    /**
     * Get all radio stations formatted for manager assignment pickers.
     *
     * @return array<int, array{id: int, name: string, logo_url: string|null}>
     */
    private function stationOptions(): array
    {
        return RadioStation::query()
            ->orderBy('name')
            ->get(['id', 'name', 'logo_url'])
            ->map(fn (RadioStation $station): array => [
                'id' => $station->id,
                'name' => $station->name,
                'logo_url' => $station->logo_url,
            ])
            ->values()
            ->all();
    }

    /**
     * Get array of formatted role options.
     *
     * @return array<int, array{value: string, label: string}>
     */
    private function getRoleOptions(?User $authUser = null): array
    {
        $cases = $authUser?->role === UserRole::SuperAdmin
            ? UserRole::cases()
            : array_values(array_filter(UserRole::cases(), fn (UserRole $r): bool => $r !== UserRole::SuperAdmin));

        return array_map(fn (UserRole $r) => [
            'value' => $r->value,
            'label' => ucfirst(str_replace('_', ' ', $r->value)),
        ], $cases);
    }
}
