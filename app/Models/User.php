<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Hash;
use App\Models\CaregiverProfile;

class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable, SoftDeletes;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'username',
        'email',
        'role',
        'role_id',
        'status',
        'region_id',
        'password',
        'phone',
        'birth_place',
        'birth_date',
        'gender',
        'profile_photo_path',
        'email_verified_at',
        'phone_verified_at',
        'auth_provider',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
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
            'phone_verified_at' => 'datetime',
            'deleted_at'        => 'datetime',
            'password'          => 'hashed',
        ];
    }

    // Di User model — tambahkan relasi region
    public function region()
    {
        return $this->belongsTo(Region::class, 'region_id');
    }

    /**
     * Get all addresses for this user.
     */
    public function addresses(): MorphMany
    {
        return $this->morphMany(Address::class, 'addressable');
    }

    // Layanan yang dikuasai caregiver
    public function services()
    {
        return $this->belongsToMany(Service::class, 'caregiver_services', 'caregiver_id', 'service_id')
                    ->withPivot('is_active')
                    ->withTimestamps();
    }

    public function caregiverProfile()
    {
        return $this->hasOne(CaregiverProfile::class, 'user_id');
    }

    // Harga khusus caregiver
    public function caregiverPrices()
    {
        return $this->hasMany(CaregiverServicePrice::class, 'caregiver_id');
    }

    public function scopeSuperAdmin($query)
    {
        return $query->where('role_id', 1);
    }

    public function scopeAdmins($query)
    {
        return $query->where('role_id', 2);
    }

    public function scopeCs($query)
    {
        return $query->where('role_id', 2)->where('role', 'cs');
    }

    public function scopePengguna($query)
    {
        return $query->where('role_id', 3);
    }

    public function scopeCaregiver($query)
    {
        return $query->where('role_id', 4);
    }

    public function userShifts()
    {
        return $this->hasMany(UserShift::class);
    }

    public function regions()
    {
        return $this->belongsToMany(Region::class, 'user_regions');
    }

    public function todayShift()
    {
        return $this->hasOne(UserShift::class)
                    ->whereDate('date', today())
                    ->with('shift');
    }

    public function scopeAssignable($query)
    {
        return $query->where(function ($q) {
            $q->where(fn($q) => $q->where('role_id', 2)->where('role', 'cs'))
            ->orWhere('role_id', 4);
        });
    }

    public function setPasswordAttribute($value): void
    {
        if ($value === null || $value === '') {
            return;
        }
        $this->attributes['password'] = Hash::needsRehash($value) ? Hash::make($value) : $value;
    }

    public function getRoleNameAttribute(): string
    {
        return match($this->role_id) {
            1 => 'Super Admin',
            2 => $this->role === 'cs' ? 'Customer Service' : 'Admin',
            3 => 'Pengguna',
            4 => 'Caregiver',
            default => 'Unknown',
        };
    }

    public function getProfilePhotoUrlAttribute(): ?string
    {
        if (!$this->profile_photo_path) {
            return asset('images/user/default.png');
        }

        if (str_starts_with($this->profile_photo_path, 'http')) {
            return $this->profile_photo_path;
        }

        return asset($this->profile_photo_path);
    }

    public function caregiverSchedules()
    {
        return $this->hasMany(CaregiverSchedule::class);
    }

    public function activeCaregiverSchedules()
    {
        return $this->hasMany(CaregiverSchedule::class)->where('is_active', true);
    }
}
