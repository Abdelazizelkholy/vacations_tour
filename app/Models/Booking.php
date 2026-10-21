<?php


namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Booking extends Model
{
    use HasFactory;

    /**
     * Seats a booking takes on its departure: adults + children, or 1 for a
     * booking that didn't specify any travellers.
     */
    public const TRAVELLERS_SQL = 'CASE WHEN COALESCE(adults_count, 0) + COALESCE(children_count, 0) > 0 THEN COALESCE(adults_count, 0) + COALESCE(children_count, 0) ELSE 1 END';

    protected $fillable = [
        'package_id',
        'package_hotel_id',
        'package_departure_id',
        'customer_name',
        'phone_number',
        'email',
        'room_type',
        'trip_date',
        'rooms_count',
        'adults_count',
        'children_count',
        'children_ages',
        'extras',
        'estimated_total',
        'payment_status',
        'paymob_order_id',
        'paid_at',
        'notes',
        'status',
        'admin_notes',
    ];

    protected $casts = [
        'trip_date' => 'date',
        'children_ages' => 'array',
        'extras' => 'array',
        'estimated_total' => 'decimal:2',
        'paid_at' => 'datetime',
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

    public function hotel(): BelongsTo
    {
        return $this->belongsTo(PackageHotel::class, 'package_hotel_id');
    }

    public function departure(): BelongsTo
    {
        return $this->belongsTo(PackageDeparture::class, 'package_departure_id');
    }

    /**
     * Seats this booking takes (mirrors TRAVELLERS_SQL).
     */
    public static function travellersCount(?int $adults, ?int $children): int
    {
        return max(1, (int) $adults + (int) $children);
    }

    /**
     * Scope for pending leads.
     */
    public function scopePending($query)
    {
        return $query->where('status', 'pending');
    }
}
