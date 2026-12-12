<?php

namespace App\Services\Disputes;

use App\Models\Dispute;
use App\Models\User;
use App\Services\Payments\GatewayManager;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Dispute resolution (D21). A resolution is not just a label: refund and
 * partial refund ask the payment gateway to move money, then record the
 * result on both the dispute and the order payment.
 */
class DisputeService
{
    public function __construct(private readonly GatewayManager $gateways) {}

    public function review(Dispute $dispute, ?string $note = null): Dispute
    {
        if ($dispute->status === 'resolved') {
            throw ValidationException::withMessages(['status' => 'This dispute is already resolved.']);
        }

        $dispute->update([
            'status' => 'review',
            'resolution_note' => $note,
        ]);

        return $dispute->fresh();
    }

    public function resolve(
        Dispute $dispute,
        User $actor,
        string $resolution,
        ?float $amount = null,
        ?string $note = null,
    ): Dispute {
        if ($dispute->status === 'resolved') {
            throw ValidationException::withMessages(['status' => 'This dispute is already resolved.']);
        }

        if ($resolution === 'reject') {
            $dispute->update([
                'status' => 'resolved',
                'resolution' => 'reject',
                'resolution_note' => $note,
                'resolved_by' => $actor->id,
                'resolved_at' => now(),
            ]);

            return $dispute->fresh();
        }

        $payment = $dispute->order?->payment;

        if (! $payment) {
            throw ValidationException::withMessages(['order' => 'This order has no payment to refund.']);
        }

        $alreadyRefunded = (float) $payment->refunded_amount;
        $remaining = (float) $payment->amount - $alreadyRefunded;
        $amount ??= $remaining;

        if ($amount <= 0) {
            throw ValidationException::withMessages(['refund_amount' => 'The refund amount must be greater than zero.']);
        }

        if ($amount > $remaining + 0.001) {
            throw ValidationException::withMessages([
                'refund_amount' => 'The refund exceeds the remaining paid amount of R '.number_format($remaining, 2).'.',
            ]);
        }

        // External side effect first; only record it once the gateway accepts.
        $result = $this->gateways->gateway()->refund($payment, $amount);

        if (! $result->successful) {
            throw ValidationException::withMessages([
                'refund_amount' => $result->message ?? 'The refund was rejected by the payment gateway.',
            ]);
        }

        DB::transaction(function () use ($dispute, $payment, $actor, $resolution, $amount, $note, $result, $alreadyRefunded) {
            $refunded = $alreadyRefunded + $amount;

            $payment->update([
                'refunded_amount' => $refunded,
                'refund_reference' => $result->reference,
                'status' => $refunded + 0.001 >= (float) $payment->amount
                    ? 'refunded'
                    : 'partially_refunded',
            ]);

            $dispute->update([
                'status' => 'resolved',
                'resolution' => $resolution,
                'refund_amount' => $amount,
                'refund_reference' => $result->reference,
                'resolution_note' => $note,
                'resolved_by' => $actor->id,
                'resolved_at' => now(),
            ]);
        });

        return $dispute->fresh();
    }
}
