<?php

namespace App\Services;

use App\Enums\LotStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\Lot;
use Closure;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class LotService
{
    public function __construct(
        private SequenceService $sequences,
        private ActivityLogger $logger,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data): Lot
    {
        return DB::transaction(function () use ($data) {
            $lot = new Lot($data);
            $lot->number = $this->sequences->next('LOT', Carbon::parse($data['production_date'])->year);
            $lot->status = LotStatus::Preparation;
            $lot->save();

            $this->logger->log('lot.created', $lot);

            return $lot;
        }, attempts: 3);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(Lot $lot, array $data): Lot
    {
        return $this->locked($lot, function (Lot $lot) use ($data) {
            if ($lot->status === LotStatus::Cancelled) {
                throw new BusinessRuleException('Un lot annulé ne peut plus être modifié.');
            }

            // The end date belongs to the "finished" status.
            if ($lot->status !== LotStatus::Finished) {
                unset($data['finished_at']);
            }

            if ((int) $data['product_id'] !== $lot->product_id && $lot->saleLines()->sold()->exists()) {
                throw new BusinessRuleException('Le modèle d’un lot déjà vendu ne peut pas être changé.');
            }

            $before = $lot->attributesToArray();
            $lot->update($data);

            if ($changed = array_keys(Arr::except($lot->getChanges(), 'updated_at'))) {
                $this->logger->log('lot.updated', $lot, [
                    'before' => Arr::only($before, $changed),
                    'after' => Arr::only($lot->attributesToArray(), $changed),
                ]);
            }
        });
    }

    public function finish(Lot $lot, string $date): Lot
    {
        return $this->locked($lot, function (Lot $lot) use ($date) {
            $this->requireStatus($lot, LotStatus::Preparation);

            if ($lot->started_at && $lot->started_at->gt(Carbon::parse($date))) {
                throw new BusinessRuleException('La date de fin ne peut pas précéder la date de début du lot.');
            }

            $lot->forceFill(['status' => LotStatus::Finished, 'finished_at' => $date])->save();
            $this->logger->log('lot.finished', $lot, ['finished_at' => $date]);
        });
    }

    public function reopen(Lot $lot): Lot
    {
        return $this->locked($lot, function (Lot $lot) {
            $this->requireStatus($lot, LotStatus::Finished);
            $this->requireUnsold($lot);

            $lot->forceFill(['status' => LotStatus::Preparation, 'finished_at' => null])->save();
            $this->logger->log('lot.reopened', $lot);
        });
    }

    public function cancel(Lot $lot, string $reason): Lot
    {
        return $this->locked($lot, function (Lot $lot) use ($reason) {
            $this->requireStatus($lot, LotStatus::Preparation, LotStatus::Finished);
            $this->requireUnsold($lot);

            $lot->forceFill(['status' => LotStatus::Cancelled])->save();
            $this->logger->log('lot.cancelled', $lot, ['reason' => $reason]);
        });
    }

    /**
     * Runs on a fresh, locked row so that two simultaneous requests cannot both change the lot.
     */
    private function locked(Lot $lot, Closure $change): Lot
    {
        return DB::transaction(function () use ($lot, $change) {
            $fresh = Lot::query()->lockForUpdate()->findOrFail($lot->id);
            $change($fresh);

            return $fresh;
        });
    }

    private function requireUnsold(Lot $lot): void
    {
        if ($lot->saleLines()->sold()->exists()) {
            throw new BusinessRuleException("Opération impossible : le lot {$lot->number} a déjà été vendu.");
        }
    }

    private function requireStatus(Lot $lot, LotStatus ...$allowed): void
    {
        if (! in_array($lot->status, $allowed, true)) {
            throw new BusinessRuleException("Opération impossible : le lot {$lot->number} est « {$lot->status->label()} ».");
        }
    }
}
