<?php

namespace App\Models;

use App\Enums\UserRole;
use BezhanSalleh\FilamentShield\Traits\HasPanelShield;
use Database\Factories\UserFactory;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable implements FilamentUser
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, HasRoles, HasPanelShield, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'department_id',
        'faculty_id',
        'student_id',
        'phone',
        'avatar',
        'is_active',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'role' => UserRole::class,
            'is_active' => 'boolean',
        ];
    }

    // ── Relationships ──

    public function faculty(): BelongsTo
    {
        return $this->belongsTo(Faculty::class);
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function uploadedTheses(): HasMany
    {
        return $this->hasMany(Thesis::class, 'uploaded_by');
    }

    public function searchLogs(): HasMany
    {
        return $this->hasMany(SearchLog::class);
    }

    public function activityLogs(): HasMany
    {
        return $this->hasMany(ActivityLog::class);
    }

    public function bookmarks(): HasMany
    {
        return $this->hasMany(Bookmark::class);
    }

    public function downloadLogs(): HasMany
    {
        return $this->hasMany(DownloadLog::class);
    }

    // ── Role Helpers ──

    public function isAdmin(): bool
    {
        return $this->role === UserRole::ADMIN;
    }

    public function isFaculty(): bool
    {
        return $this->role === UserRole::FACULTY;
    }

    public function isStudent(): bool
    {
        return $this->role === UserRole::STUDENT;
    }

    public function isRector(): bool
    {
        return $this->role === UserRole::RECTOR;
    }

    public function canUpload(): bool
    {
        return $this->role !== UserRole::STUDENT;
    }

    public function canManageUsers(): bool
    {
        return $this->role === UserRole::ADMIN;
    }

    // ── Filament ──

    public function canAccessPanel(Panel $panel): bool
    {
        if (! $this->is_active) {
            return false;
        }

        // The rector has a dedicated executive panel — and only that panel.
        if ($panel->getId() === 'rector') {
            return $this->role === UserRole::RECTOR;
        }

        // Every other panel (admin) stays open to active staff, but the rector
        // is intentionally kept out: their whole experience is the rector page.
        return $this->role !== UserRole::RECTOR;
    }

    // ── Scopes ──

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeRole($query, string $role)
    {
        return $query->where('role', $role);
    }
}
