<?php

namespace App\Services;

use App\Enums\LotStatus;
use App\Enums\SaleStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\Lot;
use App\Models\Sale;
use App\Models\SaleLine;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

class SalesService
{
    public function __construct(
        private SequenceService $sequences,
        private ProductionCostService $costs,
        private ActivityLogger $logger,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function createDraft(array $data): Sale
    {
        return DB::transaction(function () use ($data) {
            $sale = new Sale(Arr::except($data, 'lines'));
            $sale->status = SaleStatus::Draft;
            $this->saveWithLines($sale, $data['lines']);
            $this->logger->log('sale.created', $sale);

            return $sale;
        }, attempts: 3);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function updateDraft(Sale $sale, array $data): Sale
    {
        return DB::transaction(function () use ($sale, $data) {
            $sale = $this->lockDraft($sale);
            $sale->fill(Arr::except($data, 'lines'));
            $sale->lines()->delete();
            $this->saveWithLines($sale, $data['lines']);
            $this->logger->log('sale.updated', $sale, ['amount' => $sale->total]);

            return $sale;
        }, attempts: 3);
    }

    public function deleteDraft(Sale $sale): void
    {
        DB::transaction(function () use ($sale) {
            $sale = $this->lockDraft($sale);
            $this->logger->log('sale.draft_deleted', $sale);
            $sale->delete();
        }, attempts: 3);
    }

    /**
     * Gives the invoice its number and freezes the unit costs, the product names and the client.
     */
    public function validate(Sale $sale): Sale
    {
        return DB::transaction(function () use ($sale) {
            $sale = $this->lockDraft($sale);

            // Locking reads only until the lots are held, so the costs read afterwards are current.
            // Lots are locked in a fixed order: two simultaneous sales cannot deadlock.
            $lines = $sale->lines()->lockForUpdate()->get();
            $lots = Lot::query()->whereIn('id', $lines->pluck('lot_id')->unique())->orderBy('id')->lockForUpdate()->get()->keyBy('id');

            foreach ($lots as $lot) {
                if ($lot->status !== LotStatus::Finished) {
                    throw new BusinessRuleException("Le lot {$lot->number} n’est pas terminé : il ne peut pas être vendu.");
                }
            }

            $costs = $lots->map(fn (Lot $lot) => $this->costs->forLot($lot)['unit']);

            foreach ($lines as $line) {
                $lot = $lots[$line->lot_id];
                $line->forceFill([
                    'product_id' => $lot->product_id,
                    'description' => "{$lot->product->reference} · {$lot->product->name}",
                    'unit_cost' => $costs[$lot->id],
                ])->save();
            }

            $sale->forceFill([
                'number' => $this->sequences->next('FAC', $sale->sale_date->year),
                'status' => SaleStatus::Validated,
                'validated_at' => now(),
                'client_name' => $sale->client?->name,
                'client_phone' => $sale->client?->phone,
                'client_address' => $sale->client?->address,
            ])->save();

            $this->logger->log('sale.validated', $sale, ['amount' => $sale->total]);

            return $sale;
        }, attempts: 3);
    }

    /**
     * The invoice and its number stay; its quantities are no longer counted as sold.
     */
    public function cancel(Sale $sale, string $reason): Sale
    {
        return DB::transaction(function () use ($sale, $reason) {
            $sale = Sale::query()->lockForUpdate()->findOrFail($sale->id);

            if (! $sale->isValidated()) {
                throw new BusinessRuleException('Seule une facture validée peut être annulée.');
            }

            if ($sale->isPartlyPaid()) {
                throw new BusinessRuleException('Annulez d’abord les règlements de cette facture.');
            }

            $sale->forceFill(['status' => SaleStatus::Cancelled, 'cancelled_at' => now(), 'cancel_reason' => $reason])->save();
            $this->logger->log('sale.cancelled', $sale, ['reason' => $reason]);

            return $sale;
        }, attempts: 3);
    }

    /**
     * Lots of the sale sold beyond what was produced. Informative: there is no stock control.
     *
     * @return array<int, array{lot: Lot, remaining: int, asked: int}>
     */
    public function overselling(Sale $sale): array
    {
        return $sale->lines->groupBy('lot_id')
            ->map(fn ($lines) => ['lot' => $lines[0]->lot, 'remaining' => $lines[0]->lot->remainingQuantity(), 'asked' => (int) $lines->sum('quantity')])
            ->filter(fn ($row) => $row['asked'] > $row['remaining'])
            ->values()->all();
    }

    public static function lineSubtotal(string $quantity, string $unitPrice): string
    {
        return bcmul($quantity, $unitPrice, 3);
    }

    private function saveWithLines(Sale $sale, array $lines): void
    {
        $subtotal = $discounts = '0.000';
        $rows = [];

        foreach ($lines as $line) {
            $amount = self::lineSubtotal((string) $line['quantity'], (string) $line['unit_price']);
            $discount = bcadd((string) ($line['discount'] ?? '0'), '0', 3);
            $subtotal = bcadd($subtotal, $amount, 3);
            $discounts = bcadd($discounts, $discount, 3);
            $rows[] = new SaleLine([
                'lot_id' => $line['lot_id'],
                'quantity' => $line['quantity'],
                'unit_price' => $line['unit_price'],
                'discount' => $discount,
                'total' => bcsub($amount, $discount, 3),
            ]);
        }

        $sale->subtotal = $subtotal;
        $sale->discount_total = $discounts;
        $sale->total = bcsub($subtotal, $discounts, 3);
        $sale->save();
        $sale->lines()->saveMany($rows);
    }

    private function lockDraft(Sale $sale): Sale
    {
        $sale = Sale::query()->lockForUpdate()->findOrFail($sale->id);

        return $sale->isDraft() ? $sale : throw new BusinessRuleException("La facture {$sale->title()} n’est plus un brouillon.");
    }
}
