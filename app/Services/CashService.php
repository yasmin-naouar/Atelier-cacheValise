<?php

namespace App\Services;

use App\Enums\CashMovementType;
use App\Exceptions\BusinessRuleException;
use App\Models\CashMovement;
use App\Support\Money;
use App\Support\Period;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use LogicException;

/**
 * The only place that writes to the cash journal.
 */
class CashService
{
    public function __construct(private ActivityLogger $logger) {}

    public function balance(): string
    {
        return bcadd((string) DB::table('cash_registers')->where('id', 1)->value('balance'), '0', 3);
    }

    /**
     * Opening balance, money in, money out and closing balance of a period, reversals included.
     *
     * @return array{opening: string, in: string, out: string, closing: string}
     */
    public function summary(Period $period): array
    {
        $opening = $period->from
            ? (string) DB::table('cash_movements')->where('movement_date', '<', $period->from)->sum(DB::raw("case direction when 'in' then amount else -amount end"))
            : '0';
        $sum = fn (string $direction) => bcadd((string) $period->apply(DB::table('cash_movements'), 'movement_date')->where('direction', $direction)->sum('amount'), '0', 3);
        [$in, $out] = [$sum('in'), $sum('out')];

        return [
            'opening' => bcadd($opening, '0', 3),
            'in' => $in,
            'out' => $out,
            'closing' => bcsub(bcadd($opening, $in, 3), $out, 3),
        ];
    }

    /**
     * Must run inside the transaction that saves the operation causing the movement.
     */
    public function record(
        CashMovementType $type,
        string $direction,
        string $amount,
        string $date,
        string $label,
        string $dedupeKey,
        ?Model $source = null,
        ?CashMovement $reversalOf = null,
        ?string $notes = null,
    ): CashMovement {
        if (DB::transactionLevel() === 0) {
            throw new LogicException('A cash movement must be recorded inside a transaction.');
        }

        if (! in_array($direction, ['in', 'out'], true) || bccomp($amount, '0', 3) <= 0) {
            throw new LogicException('Invalid cash movement.');
        }

        $balance = $this->lockedBalance();
        $new = $direction === 'in' ? bcadd($balance, $amount, 3) : bcsub($balance, $amount, 3);

        if ($direction === 'out' && bccomp($new, '0', 3) < 0 && ! config('cash.allow_negative')) {
            throw new BusinessRuleException('Solde de caisse insuffisant : '.Money::format($balance).' disponibles pour une sortie de '.Money::format($amount).'.');
        }

        $movement = CashMovement::create([
            'movement_date' => $date,
            'type' => $type,
            'direction' => $direction,
            'amount' => $amount,
            'label' => mb_substr($label, 0, 200),
            'notes' => $notes,
            'source_type' => $source?->getMorphClass(),
            'source_id' => $source?->getKey(),
            'reversal_of_id' => $reversalOf?->id,
            'dedupe_key' => $dedupeKey,
            'user_id' => Auth::id(),
        ]);

        DB::table('cash_registers')->where('id', 1)->update(['balance' => $new]);

        return $movement;
    }

    /**
     * Movement typed by the administrator.
     *
     * @param  array{type: string, direction?: string, amount: string, movement_date: string, label: string, notes?: ?string, idempotency_key: string}  $data
     */
    public function recordManual(array $data): CashMovement
    {
        $type = CashMovementType::from($data['type']);

        if (! $type->isManual()) {
            throw new LogicException('This type of movement follows a payment.');
        }

        $direction = $type->direction() ?? $data['direction'];
        $notes = $data['notes'] ?? null;

        return DB::transaction(function () use ($data, $type, $direction, $notes) {
            $this->lockedBalance();
            $key = 'manual:'.$data['idempotency_key'];

            if ($existing = CashMovement::firstWhere('dedupe_key', $key)) {
                $same = $existing->type === $type
                    && $existing->direction === $direction
                    && $existing->notes === $notes
                    && bccomp($existing->amount, $data['amount'], 3) === 0
                    && $existing->movement_date->format('Y-m-d') === $data['movement_date']
                    && $existing->label === $data['label'];

                return $same ? $existing : throw new BusinessRuleException('Ce formulaire a déjà été enregistré. Rechargez la page avant d’ajouter un autre mouvement.');
            }

            if ($type === CashMovementType::Initial && CashMovement::where('type', $type)->whereNull('reversal_of_id')->doesntHave('reversal')->exists()) {
                throw new BusinessRuleException('Le solde initial est déjà enregistré. Utilisez une alimentation, ou annulez-le d’abord.');
            }

            $movement = $this->record($type, $direction, $data['amount'], $data['movement_date'], $data['label'], $key, notes: $notes);
            $this->logger->log('cash.recorded', $movement, ['type' => $type->value, 'direction' => $direction, 'amount' => $movement->amount]);

            return $movement;
        }, attempts: 3);
    }

    public function cancelManual(CashMovement $movement, string $reason): CashMovement
    {
        return DB::transaction(function () use ($movement, $reason) {
            $this->lockedBalance();

            if (! $movement->fresh()->canBeCancelled()) {
                throw new BusinessRuleException('Ce mouvement ne peut pas être annulé ici.');
            }

            $reversal = $this->reverse($movement, $reason);
            $this->logger->log('cash.cancelled', $movement, ['reason' => $reason]);

            return $reversal;
        }, attempts: 3);
    }

    /**
     * Contre-écriture: the original stays in the journal.
     */
    public function reverse(CashMovement $movement, string $reason): CashMovement
    {
        return $this->record(
            $movement->type,
            $movement->isIn() ? 'out' : 'in',
            $movement->amount,
            now()->format('Y-m-d'),
            "Contre-écriture · {$movement->label} ({$reason})",
            "reversal:{$movement->id}",
            $movement->source,
            $movement,
        );
    }

    private function lockedBalance(): string
    {
        return bcadd((string) DB::table('cash_registers')->where('id', 1)->lockForUpdate()->value('balance'), '0', 3);
    }
}
