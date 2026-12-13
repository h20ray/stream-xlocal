<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\UserRole;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;
use Laravel\Fortify\Contracts\PasskeyUser;
use Laravel\Fortify\PasskeyAuthenticatable;
use Laravel\Fortify\TwoFactorAuthenticatable;
use Modules\Profile\Models\XLocalUserProfile;
use Modules\Radio\Models\RadioStation;
use Modules\Reward\Models\XLocalListeningSession;

/**
 * @property int $id
 * @property string $name
 * @property string $email
 * @property Carbon|null $email_verified_at
 * @property string|null $password
 * @property string|null $google_id
 * @property string|null $avatar
 * @property string|null $two_factor_secret
 * @property string|null $two_factor_recovery_codes
 * @property Carbon|null $two_factor_confirmed_at
 * @property string|null $remember_token
 * @property UserRole $role
 * @property Carbon|null $password_changed_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['name', 'email', 'password', 'role', 'password_changed_at', 'google_id', 'avatar'])]
#[Hidden(['password', 'two_factor_secret', 'two_factor_recovery_codes', 'remember_token'])]
class User extends Authenticatable implements PasskeyUser
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, PasskeyAuthenticatable, TwoFactorAuthenticatable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'two_factor_confirmed_at' => 'datetime',
            'role' => UserRole::class,
            'password_changed_at' => 'datetime',
        ];
    }

    /**
     * @return HasMany<XLocalListeningSession, $this>
     */
    public function listeningSessions(): HasMany
    {
        return $this->hasMany(XLocalListeningSession::class);
    }

    /**
     * @return HasOne<XLocalUserProfile, $this>
     */
    public function profile(): HasOne
    {
        return $this->hasOne(XLocalUserProfile::class, 'user_id');
    }

    /**
     * @return BelongsToMany<RadioStation, $this>
     */
    public function followedStations(): BelongsToMany
    {
        return $this->belongsToMany(RadioStation::class, 'radio_station_follows', 'user_id', 'station_id')
            ->withTimestamps();
    }

    /**
     * Stations whose newsroom this user can open: a newsroom role
     * (radio_station_user.newsroom_role) or manager access (newsroom Owner).
     *
     * @return BelongsToMany<RadioStation, $this>
     */
    public function newsroomStations(): BelongsToMany
    {
        return $this->belongsToMany(RadioStation::class, 'radio_station_user', 'user_id', 'station_id')
            ->where(function ($query): void {
                $query->whereNotNull('radio_station_user.newsroom_role')
                    ->orWhere('radio_station_user.role', 'manager');
            })
            ->withPivot('role', 'newsroom_role')
            ->withTimestamps();
    }

    /**
     * The station this user runs from the partner dashboard: the one they
     * own, else the first one they manage. Null for accounts without a
     * station (e.g. global admins), which the partner dashboard rejects.
     */
    public function partnerStation(): ?RadioStation
    {
        return RadioStation::query()->where('user_id', $this->id)->first()
            ?? RadioStation::query()
                ->whereHas('managers', fn ($query) => $query->whereKey($this->id))
                ->first();
    }

    /**
     * Whether this user may manage radio analytics (re-categorization, merging).
     *
     * Single source of truth shared by the radio-manager middleware and the
     * Inertia shared props so the client gate can never drift from the server.
     */
    public function isRadioManager(): bool
    {
        return in_array($this->role, [
            UserRole::SuperAdmin,
            UserRole::Admin,
            UserRole::RadioManager,
            UserRole::Editor,
        ], true);
    }

    /**
     * Whether this user may access the staff dashboard.
     */
    public function canAccessDashboard(): bool
    {
        return in_array($this->role, [
            UserRole::SuperAdmin,
            UserRole::Admin,
            UserRole::RadioManager,
            UserRole::Editor,
        ], true);
    }

    /**
     * Determine if the user has a password set.
     */
    public function hasPassword(): bool
    {
        return ! empty($this->password);
    }

    /**
     * Determine if the user has linked a Google account.
     */
    public function hasGoogleAccount(): bool
    {
        return ! empty($this->google_id);
    }
}
