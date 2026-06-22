<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Company extends Model
{
    protected $fillable = [
        'name', 'type', 'plan', 'gst_no', 'phone',
        'email', 'address', 'logo',
        'subscription_status', 'trial_ends_at',
        'sms_enabled', 'msg91_auth_key', 'msg91_sender_id',
        'allowed_modules',
    ];

    protected $casts = [
        'trial_ends_at' => 'datetime',
        'allowed_modules' => 'array',
    ];

    /**
     * Accessor to return default allowed modules if none is set in database.
     */
    public function getAllowedModulesAttribute($value)
    {
        if (is_null($value)) {
            return [
                'dashboard',
                'customers',
                'products',
                'invoices',
                'payments',
                'expenses',
                'reports',
                'subscription',
                'settings/sms',
                'audit-logs'
            ];
        }
        return is_string($value) ? json_decode($value, true) : $value;
    }

    // Relationships
    public function users()      { return $this->hasMany(User::class); }
    public function customers()  { return $this->hasMany(Customer::class); }
    public function products()   { return $this->hasMany(Product::class); }
    public function invoices()   { return $this->hasMany(Invoice::class); }
    public function payments()   { return $this->hasMany(Payment::class); }
    public function expenses()   { return $this->hasMany(Expense::class); }
    public function goldLoans()  { return $this->hasMany(GoldLoan::class); }
    public function chitGroups() { return $this->hasMany(ChitGroup::class); }
    public function subscriptions() { return $this->hasMany(Subscription::class); }
    public function subscriptionPayments() { return $this->hasMany(SubscriptionPayment::class); }
    public function smsLogs() { return $this->hasMany(SmsLog::class); }

    // Helper: check if company has a module
    public function hasPremiumModule(): bool
    {
        return $this->plan === 'premium'
            && $this->subscription_status === 'active';
    }

    public function isTrialActive(): bool
    {
        return $this->subscription_status === 'trial'
            && $this->trial_ends_at?->isFuture();
    }
}