<?php

use App\Models\Dispute;
use App\Models\Order;
use App\Models\Payment;
use App\Models\User;
use Database\Seeders\RoleSeeder;

/*
|--------------------------------------------------------------------------
| Dispute refunds (D21) — resolving a dispute actually moves money:
| full refund, partial refund, or rejection, recorded on the payment.
|--------------------------------------------------------------------------
*/

beforeEach(function () {
    $this->seed(RoleSeeder::class);
});

function sellerWithRole(): User
{
    $seller = User::factory()->role('seller')->create();
    $seller->assignRole('seller');

    return $seller;
}

function disputedOrder(float $total = 500): array
{
    $order = Order::factory()->create([
        'status' => 'paid',
        'subtotal' => $total,
        'shipping' => 0,
        'total' => $total,
    ]);

    $payment = Payment::factory()->for($order)->create([
        'amount' => $total,
        'status' => 'paid',
        'stripe_id' => 'mock_cs_'.$order->id,
    ]);

    $dispute = Dispute::factory()->create([
        'order_id' => $order->id,
        'customer_id' => $order->customer_id,
        'status' => 'review',
    ]);

    return [$order, $payment, $dispute];
}

test('a seller resolves a dispute with a full refund', function () {
    [$order, $payment, $dispute] = disputedOrder(500);

    $this->actingAs(sellerWithRole())
        ->patchJson("/api/disputes/{$dispute->id}", [
            'status' => 'resolved',
            'resolution' => 'refund',
        ])
        ->assertOk();

    $dispute->refresh();
    $payment->refresh();

    expect($dispute->status)->toBe('resolved')
        ->and($dispute->resolution)->toBe('refund')
        ->and((float) $dispute->refund_amount)->toBe(500.0)
        ->and($dispute->refund_reference)->toStartWith('mock_re_')
        ->and($dispute->resolved_at)->not->toBeNull()
        ->and($payment->status)->toBe('refunded')
        ->and((float) $payment->refunded_amount)->toBe(500.0);
});

test('a partial refund records only the requested amount', function () {
    [$order, $payment, $dispute] = disputedOrder(500);

    $this->actingAs(sellerWithRole())
        ->patchJson("/api/disputes/{$dispute->id}", [
            'status' => 'resolved',
            'resolution' => 'partial',
            'refund_amount' => 125,
            'note' => 'Return shipping deducted.',
        ])
        ->assertOk();

    $dispute->refresh();
    $payment->refresh();

    expect($dispute->resolution)->toBe('partial')
        ->and((float) $dispute->refund_amount)->toBe(125.0)
        ->and($dispute->resolution_note)->toBe('Return shipping deducted.')
        ->and($payment->status)->toBe('partially_refunded')
        ->and((float) $payment->refunded_amount)->toBe(125.0);
});

test('rejecting a dispute resolves it without moving money', function () {
    [$order, $payment, $dispute] = disputedOrder(500);

    $this->actingAs(sellerWithRole())
        ->patchJson("/api/disputes/{$dispute->id}", [
            'status' => 'resolved',
            'resolution' => 'reject',
            'note' => 'Item matches the listing.',
        ])
        ->assertOk();

    $dispute->refresh();
    $payment->refresh();

    expect($dispute->status)->toBe('resolved')
        ->and($dispute->resolution)->toBe('reject')
        ->and($dispute->refund_amount)->toBeNull()
        ->and($payment->status)->toBe('paid')
        ->and((float) $payment->refunded_amount)->toBe(0.0);
});

test('a refund cannot exceed the remaining order total', function () {
    [$order, $payment, $dispute] = disputedOrder(500);

    $this->actingAs(sellerWithRole())
        ->patchJson("/api/disputes/{$dispute->id}", [
            'status' => 'resolved',
            'resolution' => 'partial',
            'refund_amount' => 600,
        ])
        ->assertUnprocessable();

    expect($dispute->fresh()->status)->toBe('review')
        ->and($payment->fresh()->status)->toBe('paid')
        ->and((float) $payment->fresh()->refunded_amount)->toBe(0.0);
});

test('a supervisor cannot resolve a dispute', function () {
    [$order, $payment, $dispute] = disputedOrder(500);
    $supervisor = User::factory()->role('supervisor')->create();
    $supervisor->assignRole('supervisor');

    $this->actingAs($supervisor)
        ->patchJson("/api/disputes/{$dispute->id}", [
            'status' => 'resolved',
            'resolution' => 'refund',
        ])
        ->assertForbidden();

    expect($dispute->fresh()->status)->toBe('review');
});
