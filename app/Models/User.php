<?php

namespace App\Models;

use App\Enums\RegistrationChannel;
use App\Enums\Role;
use Carbon\CarbonImmutable;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Str;
use Laravel\Fortify\Contracts\PasskeyUser;
use Laravel\Fortify\PasskeyAuthenticatable;
use Laravel\Fortify\TwoFactorAuthenticatable;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;
use Spatie\Permission\Traits\HasRoles;

/**
 * @property int $id
 * @property int|null $school_id
 * @property string $name
 * @property string|null $username
 * @property string|null $nisn
 * @property string|null $email
 * @property string|null $phone
 * @property CarbonImmutable|null $birth_date
 * @property CarbonImmutable|null $email_verified_at
 * @property string $password
 * @property bool $is_active
 * @property string|null $two_factor_secret
 * @property string|null $two_factor_recovery_codes
 * @property CarbonImmutable|null $two_factor_confirmed_at
 * @property string|null $remember_token
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read School|null $school
 */
#[Fillable(['school_id', 'name', 'username', 'nisn', 'email', 'phone', 'birth_date', 'password', 'is_active'])]
#[Hidden(['password', 'two_factor_secret', 'two_factor_recovery_codes', 'remember_token'])]
class User extends Authenticatable implements PasskeyUser
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, HasRoles, LogsActivity, Notifiable, PasskeyAuthenticatable, TwoFactorAuthenticatable;

    /**
     * Default attribute values, matching the database defaults.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'is_active' => true,
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'birth_date' => 'date',
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('pengguna')
            ->logOnly(['school_id', 'name', 'username', 'email', 'phone', 'is_active'])
            ->logOnlyDirty()
            ->dontLogEmptyChanges();
    }

    /**
     * Get the user's initials
     */
    public function initials(): string
    {
        $initials = Str::initials($this->name, true);

        return Str::length($initials) > 1
            ? Str::substr($initials, 0, 1).Str::substr($initials, -1)
            : $initials;
    }

    /**
     * The school a staff member works for; null for regency (Dinas) staff.
     *
     * @return BelongsTo<School, $this>
     */
    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    /**
     * Whether the staff member works for the whole regency rather than one school.
     */
    public function isRegencyStaff(): bool
    {
        return $this->isStaff() && $this->school_id === null;
    }

    /**
     * Whether the staff member may see data of the given school.
     */
    public function canAccessSchool(int $schoolId): bool
    {
        return $this->school_id === null || $this->school_id === $schoolId;
    }

    /**
     * @return HasMany<Registration, $this>
     */
    public function registrations(): HasMany
    {
        return $this->hasMany(Registration::class);
    }

    /**
     * The applicant's registration for the active academic year, if started.
     */
    public function currentRegistration(): ?Registration
    {
        $academicYear = AcademicYear::active();

        return $academicYear === null
            ? null
            : $this->registrations()->where('academic_year_id', $academicYear->id)->first();
    }

    /**
     * Start (or resume) the applicant's registration for the active year,
     * copying the identity given at sign-up into the biodata.
     */
    public function startRegistration(AcademicYear $academicYear, RegistrationChannel $channel = RegistrationChannel::Online): Registration
    {
        $registration = $this->registrations()->firstOrCreate(
            ['academic_year_id' => $academicYear->id],
            ['channel' => $channel],
        );

        if ($registration->wasRecentlyCreated) {
            $registration->applicant()->create([
                'nisn' => (string) $this->nisn,
                'name' => $this->name,
                'birth_date' => $this->birth_date,
                'phone' => $this->phone,
                'email' => $this->email,
            ]);
        }

        return $registration;
    }

    /**
     * Find the account for a sign-in identifier: NISN (applicants),
     * username (staff) or email. Accounts are not verified by email or phone.
     */
    public static function findForLogin(string $login): ?self
    {
        $login = trim($login);

        if ($login === '') {
            return null;
        }

        return static::query()
            ->where(fn (Builder $query) => $query
                ->where('nisn', $login)
                ->orWhere('username', $login)
                ->orWhere('email', $login))
            ->first();
    }

    /**
     * Whether the user signs in to the admin panel.
     */
    public function isStaff(): bool
    {
        return $this->hasAnyRole(Role::staffValues());
    }

    public function isSuperAdmin(): bool
    {
        return $this->hasRole(Role::SuperAdmin->value);
    }

    /**
     * The route the user lands on after signing in.
     */
    public function homeRoute(): string
    {
        return $this->isStaff() ? 'admin.dashboard' : 'pendaftar.beranda';
    }

    /**
     * Limit the query to admin panel users.
     *
     * @param  Builder<User>  $query
     */
    public function scopeStaff(Builder $query): void
    {
        $query->role(Role::staffValues());
    }
}
