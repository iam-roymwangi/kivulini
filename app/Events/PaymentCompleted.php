<?php

namespace App\Events;

use App\Contracts\MpesaPayable;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * A booking or merchandise order has just been paid for the first time.
 * Dispatched only after the payment's database transaction commits.
 */
class PaymentCompleted implements ShouldDispatchAfterCommit
{
    use Dispatchable, SerializesModels;

    /**
     * @param  Model&MpesaPayable  $payable
     */
    public function __construct(public Model $payable) {}
}
