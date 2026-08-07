<?php


namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Booking extends Model
{
    use HasFactory;

    protected $fillable = [
        'package_id',
        'customer_name',
        'phone_number',
        'room_type',
        'trip_date',
        'rooms_count',
        'adults_count',
        'children_count',
        'children_ages',
        'estimated_total',
        'notes',
        'status',
        'admin_notes',
    ];

    protected $casts = [
        'trip_date' => 'date',
        'children_ages' => 'array',
        'estimated_total' => 'decimal:2',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    /**
     * Get the package associated with the booking.
     */
    public function package(): BelongsTo
    {
        return $this->belongsTo(Package::class);
    }

    /**
     * Scope for pending leads.
     */
    public function scopePending($query)
    {
        return $query->where('status', 'pending');
    }
}
