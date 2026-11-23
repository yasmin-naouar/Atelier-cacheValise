<?php

namespace App\Services;

use App\Enums\LotStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\Charge;
use App\Models\Lot;
use App\Support\Money;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class ChargeService
{
    public function __construct(
        private SequenceService $sequences,
        private ActivityLogger $logger,
    ) {}

    public static function amount(string $quantity, string $unitPrice): string
    {
        return bcround(bcmul($quantity, $unitPrice, 6), 3);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data): Charge
    {
        return DB::transaction(function () use ($data) {
            $this->lockUsableLot($data['lot_id']);

            $charge = new Charge($data);
            $charge->number = $this->sequences->next('CHG', Carbon::parse($data['charge_date'])->year);
            $charge->amount = self::amount($data['quantity'], $data['unit_price']);
            $charge->save();

            $this->logger->log('charge.created', $charge, ['amount' => $charge->amount]);

            return $charge;
        }, attempts: 3);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(Charge $charge, array $data): Charge
    {
        return DB::transaction(function () use ($charge, $data) {
            $charge = $this->lockActive($charge);

            if ((int) $data['lot_id'] !== $charge->lot_id) {
                $this->lockUsableLot($data['lot_id']);
            }

            $before = $charge->attributesToArray();
            $charge->fill($data);
            $charge->amount = self::amount($charge->quantity, $charge->unit_price);

            if (bccomp($charge->amount, $charge->paid(), 3) < 0) {
                throw new BusinessRuleException('Le montant ne peut pas être inférieur à ce qui est déjà payé ('.Money::format($charge->paid()).').');
            }

            $charge->save();

            if ($changed = array_keys(Arr::except($charge->getChanges(), 'updated_at'))) {
                $this->logger->log('charge.updated', $charge, [
                    'before' => Arr::only($before, $changed),
                    'after' => Arr::only($charge->attributesToArray(), $changed),
                ]);
            }

            return $charge;
        }, attempts: 3);
    }

    public function cancel(Charge $charge, string $reason): Charge
    {
        return DB::transaction(function () use ($charge, $reason) {
            $charge = $this->lockActive($charge);

            if ($charge->isPartlyPaid()) {
                throw new BusinessRuleException('Annulez d’abord les paiements de cette charge.');
            }

            $charge->forceFill(['cancelled_at' => now(), 'cancel_reason' => $reason])->save();
            $this->logger->log('charge.cancelled', $charge, ['reason' => $reason]);

            return $charge;
        }, attempts: 3);
    }

    private function lockActive(Charge $charge): Charge
    {
        $charge = Charge::query()->lockForUpdate()->findOrFail($charge->id);

        return $charge->isCancelled() ? throw new BusinessRuleException('Cette charge est annulée.') : $charge;
    }

    private function lockUsableLot(int|string $id): void
    {
        if (Lot::query()->lockForUpdate()->findOrFail($id)->status === LotStatus::Cancelled) {
            throw new BusinessRuleException('Ce lot est annulé : il ne peut pas recevoir de charge.');
        }
    }
}
