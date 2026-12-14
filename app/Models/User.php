<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\UserRole;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Collection;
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
     * All stations this user owns or manages via the station team pivot.
     *
     * @return Collection<int, RadioStation>
     */
    public function partnerStations(): Collection
    {
        return RadioStation::query()
            ->where(function ($query): void {
                $query->where('user_id', $this->id)
                    ->orWhereHas('managers', fn ($q) => $q->whereKey($this->id));
            })
            ->orderBy('name')
            ->get();
    }

    /**
     * The station this user runs from the partner dashboard: the preferred
     * station if accessible, else the one they own, else the first one they
     * manage. Null for accounts without a station.
     */
    public function partnerStation(?int $preferredId = null): ?RadioStation
    {
        if ($preferredId !== null) {
            $preferred = RadioStation::query()
                ->whereKey($preferredId)
                ->where(function ($query): void {
                    $query->where('user_id', $this->id)
                        ->orWhereHas('managers', fn ($q) => $q->whereKey($this->id));
                })
                ->first();

            if ($preferred !== null) {
                return $preferred;
            }
        }

        return RadioStation::query()->where('user_id', $this->id)->first()
            ?? RadioStation::query()
                ->whereHas('managers', fn ($query) => $query->whereKey($this->id))
                ->first();
    }

    /**
     * Whether this user belongs to internal platform staff (excluding external
     * station-scoped RadioManager accounts).
     */
    public function isStaff(): bool
    {
        return in_array($this->role, [
            UserRole::SuperAdmin,
            UserRole::Admin,
            UserRole::Editor,
        ], true);
    }

    /**
     * Whether this user may open the station-scoped Partner Portal.
     */
    public function canAccessPartnerPortal(): bool
    {
        return $this->isRadioManager() && $this->partnerStation() !== null;
    }

    /**
     * Whether this user may access the Partner Portal (station managers plus
     * staff roles).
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
     * Whether this user may access the internal staff dashboard.
     */
    public function canAccessDashboard(): bool
    {
        return $this->isStaff();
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
