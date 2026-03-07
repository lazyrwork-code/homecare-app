<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CustomerService extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'whatsapp_number',
        'email',
        'is_active',
        'order',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'is_active' => 'boolean',
        'order' => 'integer',
    ];

    /**
     * Generate WhatsApp redirect URL with pre-filled message.
     *
     * @param string|null $customMessage
     * @return string
     */
    public function getWhatsAppRedirectUrl(?string $customMessage = null): string
    {
        $phoneNumber = $this->formatWhatsAppNumber();
        
        $defaultMessage = config('app.cs_default_message', 'Halo {name}, saya butuh bantuan terkait layanan homecare.');
        $message = $customMessage ?? str_replace('{name}', $this->name, $defaultMessage);
        
        return "https://wa.me/{$phoneNumber}?text=" . urlencode($message);
    }

    /**
     * Format WhatsApp number to international format (without +).
     *
     * @return string
     */
    private function formatWhatsAppNumber(): string
    {
        $number = $this->whatsapp_number;
        
        // Remove any non-digit characters
        $number = preg_replace('/\D/', '', $number);
        
        // If starts with 0, replace with 62 (Indonesia country code)
        if (str_starts_with($number, '0')) {
            $number = '62' . substr($number, 1);
        }
        
        // If doesn't start with 62, add it
        if (!str_starts_with($number, '62')) {
            $number = '62' . $number;
        }
        
        return $number;
    }

    /**
     * Get formatted WhatsApp display number.
     *
     * @return string
     */
    public function getFormattedWhatsAppAttribute(): string
    {
        return $this->formatWhatsAppNumber();
    }

    /**
     * Scope to get only active CS.
     *
     * @param \Illuminate\Database\Eloquent\Builder $query
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true)->orderBy('order');
    }
}
