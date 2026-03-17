<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Bar extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'name',
        'slug',
        'email',
        'phone',
        'address',
        'city',
        'state',
        'country',
        'postal_code',
        'description',
        'logo_path',
        'status',
        'trial_ends_at',
        'subscription_expires_at',
        'subscription_status',
        'is_locked',
        'lock_reason',
        'owner_id',
        'monthly_revenue',
        'created_by',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'trial_ends_at' => 'datetime',
            'subscription_expires_at' => 'datetime',
            'is_locked' => 'boolean',
            'monthly_revenue' => 'decimal:2',
        ];
    }

    // Relationships
    public function owner()
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function users()
    {
        return $this->hasMany(User::class);
    }

    public function subscriptions()
    {
        return $this->hasMany(Subscription::class);
    }

    public function categories()
    {
        return $this->hasMany(Category::class);
    }

    public function menuItems()
    {
        return $this->hasMany(MenuItem::class);
    }

    public function tables()
    {
        return $this->hasMany(Table::class);
    }

    public function orders()
    {
        return $this->hasMany(Order::class);
    }

    public function bills()
    {
        return $this->hasMany(Bill::class);
    }

    public function notifications()
    {
        return $this->hasMany(Notification::class);
    }

    public function activityLogs()
    {
        return $this->hasMany(ActivityLog::class);
    }

    public function paymentTransactions()
    {
        return $this->hasMany(PaymentTransaction::class);
    }

    public function liquorInventories()
    {
        return $this->hasMany(LiquorInventory::class);
    }

    public function supportTickets()
    {
        return $this->hasMany(SupportTicket::class);
    }

    // Scopes
    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }

    public function scopeExpired($query)
    {
        return $query->where('subscription_status', 'expired');
    }

    public function scopeLocked($query)
    {
        return $query->where('is_locked', true);
    }

    public function scopeOnTrial($query)
    {
        return $query->where('subscription_status', 'trial');
    }

    // Methods
    public function isTrialExpired()
    {
        return $this->trial_ends_at && $this->trial_ends_at->isPast();
    }

    public function isSubscriptionExpired()
    {
        return $this->subscription_expires_at && $this->subscription_expires_at->isPast();
    }

    public function daysUntilTrialExpiry()
    {
        if (!$this->trial_ends_at) {
            return null;
        }
        return now()->diffInDays($this->trial_ends_at);
    }

    public function canAccess()
    {
        if ($this->is_locked) {
            return false;
        }

        if ($this->subscription_status === 'trial') {
            return !$this->isTrialExpired();
        }

        if ($this->subscription_status === 'active') {
            return !$this->isSubscriptionExpired();
        }

        return false;
    }
}
