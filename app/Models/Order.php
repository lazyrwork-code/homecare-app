<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Order extends Model
{
    protected $fillable = [
        'user_id',
        'caregiver_id',
        'service_id',
        'service_option_id',
        'patient_data_id',
        'address_id',
        'order_number',
        'status',
        'scheduled_date',
        'scheduled_time',
        'notes',
        'total_price',
        'payment_method',
        'payment_status',
        'cancellation_reason',
        'completed_at',
    ];

    protected $casts = [
        'scheduled_date' => 'date',
        'completed_at' => 'datetime',
        'total_price' => 'decimal:2',
    ];

    // Status constants
    const STATUS_PENDING = 'pending';
    const STATUS_CONFIRMED = 'confirmed';
    const STATUS_ON_PROGRESS = 'on_progress';
    const STATUS_COMPLETED = 'completed';
    const STATUS_CANCELLED = 'cancelled';

    // Payment status constants
    const PAYMENT_PENDING = 'pending';
    const PAYMENT_PAID = 'paid';
    const PAYMENT_FAILED = 'failed';
    const PAYMENT_REFUNDED = 'refunded';

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function caregiver()
    {
        return $this->belongsTo(User::class, 'caregiver_id');
    }

    public function service()
    {
        return $this->belongsTo(Service::class);
    }

    public function serviceOption()
    {
        return $this->belongsTo(ServiceOption::class);
    }

    public function patientData()
    {
        return $this->belongsTo(PatientData::class);
    }

    public function address()
    {
        return $this->belongsTo(Address::class);
    }

    public function scopePending($query)
    {
        return $query->where('status', self::STATUS_PENDING);
    }

    public function scopeConfirmed($query)
    {
        return $query->where('status', self::STATUS_CONFIRMED);
    }

    public function scopeOnProgress($query)
    {
        return $query->where('status', self::STATUS_ON_PROGRESS);
    }

    public function scopeCompleted($query)
    {
        return $query->where('status', self::STATUS_COMPLETED);
    }

    public function scopeCancelled($query)
    {
        return $query->where('status', self::STATUS_CANCELLED);
    }

    public static function generateOrderNumber()
    {
        $prefix = 'ORD';
        $date = now()->format('Ymd');
        $random = str_pad((string) random_int(1000, 9999), 4, '0', STR_PAD_LEFT);
        return $prefix . $date . $random;
    }
}
