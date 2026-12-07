<?php

namespace App\Models;

use App\Contracts\MpesaPayable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;

class Booking extends Model implements MpesaPayable
{
    use HasFactory;

    protected $fillable = [
        'booking_reference',
        'event_id',
        'user_id',
        'contact_name',
        'contact_email',
        'contact_phone',
        'emergency_contact_name',
        'emergency_contact_phone',
        'quantity',
        'event_price_tier_id',
        'tier_name',
        'unit_price',
        'total_price',
        'payment_status',
        'payment_reference',
        'terms_accepted_at',
        'follow_up_status',
        'follow_up_notes',
        'followed_up_at',
    ];

    /**
     * Admin follow-up states, in the order they are shown.
     *
     * @var list<string>
     */
    public const FOLLOW_UP_STATUSES = ['new', 'contacted', 'follow_up', 'resolved'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
            'unit_price' => 'decimal:2',
            'total_price' => 'decimal:2',
            'terms_accepted_at' => 'datetime',
            'followed_up_at' => 'datetime',
        ];
    }

    /**
     * Auto-generate reference on creation
     */
    protected static function booted(): void
    {
        static::creating(function ($booking) {
            if (empty($booking->booking_reference)) {
                $booking->booking_reference = 'BK-'.strtoupper(Str::random(8));
            }
        });
    }

    /**
     * Unguessable link to download this booking's trip pass.
     *
     * Signed against the path only (validated with signed:relative) so it keeps
     * working across www/non-www and http/https variants of the site.
     */
    public function passUrl(): string
    {
        return url(URL::signedRoute('bookings.pass', $this, absolute: false));
    }

    /**
     * Unguessable link the customer uses to cancel this booking.
     */
    public function cancelUrl(): string
    {
        return url(URL::signedRoute('bookings.cancel', $this, absolute: false));
    }

    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }

    public function priceTier(): BelongsTo
    {
        return $this->belongsTo(EventPriceTier::class, 'event_price_tier_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function responses(): HasMany
    {
        return $this->hasMany(BookingResponse::class);
    }

    public function consent(): HasOne
    {
        return $this->hasOne(Consent::class);
    }

    public function mpesaTransactions(): MorphMany
    {
        return $this->morphMany(MpesaTransaction::class, 'payable');
    }

    public function paymentAmountInKes(): int
    {
        return (int) round((float) $this->total_price);
    }

    public function isPaid(): bool
    {
        return $this->payment_status === 'paid';
    }

    public function markPaymentCompleted(string $receiptNumber): void
    {
        DB::transaction(function () use ($receiptNumber): void {
            /** @var Booking $booking */
            $booking = static::query()->lockForUpdate()->findOrFail($this->id);

            if ($booking->payment_status === 'paid') {
                if ($booking->payment_reference === null || $booking->payment_reference !== $receiptNumber) {
                    $booking->payment_reference = $receiptNumber;
                    $booking->save();
                }

                return;
            }

            $wasFailed = $booking->payment_status === 'failed';

            $booking->payment_status = 'paid';
            $booking->payment_reference = $receiptNumber;
            $booking->save();

            if ($wasFailed) {
                Event::query()
                    ->whereKey($booking->event_id)
                    ->lockForUpdate()
                    ->increment('booked_slots', $booking->quantity);
            }
        });
    }

    public function markPaymentFailed(): void
    {
        DB::transaction(function (): void {
            /** @var Booking $booking */
            $booking = static::query()->lockForUpdate()->findOrFail($this->id);

            if ($booking->payment_status !== 'pending') {
                return;
            }

            $booking->payment_status = 'failed';
            $booking->save();

            Event::query()
                ->where('id', $booking->event_id)
                ->where('booked_slots', '>=', $booking->quantity)
                ->decrement('booked_slots', $booking->quantity);
        });
    }
}
