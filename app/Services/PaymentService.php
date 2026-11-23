<?php

namespace App\Services;

use App\Contracts\Payable;
use App\Enums\PaymentMethod;
use App\Exceptions\BusinessRuleException;
use App\Models\CashMovement;
use App\Models\Payment;
use App\Support\Money;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

/**
 * Payments of charges and sales. Only cash ones move the caisse.
 */
class PaymentService
{
    public function __construct(
        private CashService $cash,
        private ActivityLogger $logger,
    ) {}

    /**
     * Sending the same form twice returns the first payment.
     *
     * @param  array<string, mixed>  $data
     */
    public function pay(Payable&Model $payable, array $data): Payment
    {
        try {
            return DB::transaction(function () use ($payable, $data) {
                // Locked first: a second copy of the same form waits here, then finds the payment.
                $payable = $payable->newQuery()->lockForUpdate()->findOrFail($payable->getKey());

                if ($existing = $payable->payments()->firstWhere('idempotency_key', $data['idempotency_key'])) {
                    return $this->sameOrFail($existing, $data);
                }

                if ($reason = $payable->notPayableReason()) {
                    throw new BusinessRuleException($reason);
                }

                if (bccomp($data['amount'], $payable->remaining(), 3) > 0) {
                    throw new BusinessRuleException('Le paiement dépasse le reste à payer ('.Money::format($payable->remaining()).').');
                }

                $payment = $payable->payments()->create($data);

                if ($payment->method === PaymentMethod::Cash) {
                    $this->cash->record(
                        $payable->cashType(),
                        $payable->cashDirection(),
                        $payment->amount,
                        $payment->payment_date->format('Y-m-d'),
                        $payable->paymentLabel(),
                        $payment->cashKey(),
                        $payment,
                    );
                }

                $this->logger->log($payable->activityPrefix().'.paid', $payable, [
                    'amount' => $payment->amount, 'method' => $payment->method->value, 'payment_id' => $payment->id,
                ]);

                return $payment;
            }, attempts: 3);
        } catch (UniqueConstraintViolationException) {
            throw new BusinessRuleException('Ce formulaire a déjà été enregistré. Rechargez la page.');
        }
    }

    public function cancel(Payment $payment, string $reason): Payment
    {
        return DB::transaction(function () use ($payment, $reason) {
            [$class, $id] = $payment->payableKey();
            $payable = $class::query()->lockForUpdate()->findOrFail($id);
            $payment = $payment->newQuery()->lockForUpdate()->findOrFail($payment->id);

            if ($payment->cancelled_at) {
                throw new BusinessRuleException('Ce paiement est déjà annulé.');
            }

            $payment->forceFill(['cancelled_at' => now(), 'cancel_reason' => $reason])->save();

            if ($payment->method === PaymentMethod::Cash) {
                $this->cash->reverse(CashMovement::where('dedupe_key', $payment->cashKey())->sole(), $reason);
            }

            $this->logger->log($payable->activityPrefix().'.payment_cancelled', $payable, [
                'amount' => $payment->amount, 'payment_id' => $payment->id, 'reason' => $reason,
            ]);

            return $payment;
        }, attempts: 3);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function sameOrFail(Payment $existing, array $data): Payment
    {
        $same = bccomp($existing->amount, $data['amount'], 3) === 0
            && $existing->method->value === $data['method']
            && $existing->payment_date->format('Y-m-d') === $data['payment_date'];

        return $same ? $existing : throw new BusinessRuleException('Ce formulaire a déjà été enregistré. Rechargez la page avant d’ajouter un autre paiement.');
    }
}
