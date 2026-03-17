<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;
use App\Notifications\BarAdminResetPasswordNotification;

class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable, HasRoles;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'bar_id',
        'role',
        'phone',
        'address',
        'avatar',
        'is_active',
        'created_by',
        'updated_by',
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
            'password' => 'hashed',
            'is_active' => 'boolean',
            'last_login_at' => 'datetime',
        ];
    }

    // Relationships
    public function bar()
    {
        return $this->belongsTo(Bar::class);
    }

    public function createdBy()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updatedBy()
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function orders()
    {
        return $this->hasMany(Order::class, 'waiter_id');
    }

    public function assignedTables()
    {
        return $this->hasMany(Table::class, 'waiter_id');
    }

    public function notifications()
    {
        return $this->hasMany(Notification::class);
    }

    public function activityLogs()
    {
        return $this->hasMany(ActivityLog::class);
    }

    public function supportTickets()
    {
        return $this->hasMany(SupportTicket::class, 'created_by');
    }

    // Scopes
    public function scopeSuperAdmin($query)
    {
        return $query->where('role', 'super_admin');
    }

    public function scopeBarAdmin($query)
    {
        return $query->where('role', 'bar_admin');
    }

    public function scopeWaiters($query)
    {
        return $query->where('role', 'waiter');
    }

    public function scopeCooks($query)
    {
        return $query->where('role', 'cook');
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    // Methods
    public function isSuperAdmin()
    {
        return $this->role === 'super_admin';
    }

    public function isBarAdmin()
    {
        return $this->role === 'bar_admin';
    }

    public function isWaiter()
    {
        return $this->role === 'waiter';
    }

    public function isCook()
    {
        return $this->role === 'cook';
    }

    public function sendPasswordResetNotification($token)
    {
        if ($this->isBarAdmin()) {
            $this->notify(new BarAdminResetPasswordNotification($token));
            return;
        }

        parent::sendPasswordResetNotification($token);
    }
}
