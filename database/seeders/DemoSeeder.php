<?php

namespace Database\Seeders;

use App\Models\CashMovement;
use App\Models\Charge;
use App\Models\Client;
use App\Models\Lot;
use App\Models\Payment;
use App\Models\Product;
use App\Models\Sale;
use App\Models\Supplier;
use App\Models\User;
use App\Services\CashService;
use App\Services\ChargeService;
use App\Services\LotService;
use App\Services\PaymentService;
use App\Services\SalesService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Fictitious data of the last six months, to try the application:
 * php artisan db:seed --class=DemoSeeder
 *
 * Everything goes through the services, in chronological order, so numbers, costs, cash and
 * history are what the application itself would have produced.
 */
class DemoSeeder extends Seeder
{
    private Carbon $today;

    public function __construct(
        private LotService $lots,
        private ChargeService $charges,
        private SalesService $sales,
        private PaymentService $payments,
        private CashService $cash,
    ) {}

    public function run(): void
    {
        if (app()->isProduction()) {
            throw new RuntimeException('Les données de démonstration sont interdites en production.');
        }

        foreach ([Product::class, Lot::class, Supplier::class, Charge::class, Client::class, Sale::class, CashMovement::class] as $model) {
            if ($model::query()->exists()) {
                throw new RuntimeException('La base contient déjà des données : rien n’a été ajouté.');
            }
        }

        $admin = User::query()->oldest('id')->firstOrFail();
        $previousUser = Auth::user();
        $previousNow = Carbon::getTestNow();
        $this->today = now()->startOfDay();

        try {
            Auth::setUser($admin);
            DB::transaction(fn () => $this->story());
        } finally {
            Carbon::setTestNow($previousNow);
            $previousUser ? Auth::setUser($previousUser) : Auth::forgetUser();
        }
    }

    private function story(): void
    {
        // Start
        $this->day(180);
        $this->manual('initial', 'Solde de départ', '3000');
        [$small, $medium, $large, $old] = [
            Product::create(['reference' => 'CV001', 'name' => 'Cache-valise petit', 'dimensions' => '55 × 40 × 20 cm', 'suggested_price' => '35']),
            Product::create(['reference' => 'CV002', 'name' => 'Cache-valise moyen', 'dimensions' => '65 × 45 × 25 cm', 'suggested_price' => '45']),
            Product::create(['reference' => 'CV003', 'name' => 'Cache-valise grand', 'dimensions' => '75 × 50 × 30 cm', 'suggested_price' => '55']),
            Product::create(['reference' => 'CV000', 'name' => 'Ancien modèle uni', 'suggested_price' => '28', 'is_active' => false]),
        ];
        $textiles = Supplier::create(['name' => 'Textiles El Wafa', 'type' => 'fabric', 'contact' => 'Service commercial', 'phone' => '+216 74 000 001', 'city' => 'Sfax']);
        $sewing = Supplier::create(['name' => 'Atelier Couture du Sahel', 'type' => 'sewing', 'phone' => '+216 73 000 002', 'city' => 'Monastir']);
        $printer = Supplier::create(['name' => 'Impression Carthage', 'type' => 'printing', 'phone' => '+216 71 000 003', 'city' => 'Ben Arous']);
        Supplier::create(['name' => 'Transport Express', 'type' => 'other', 'phone' => '+216 70 000 004', 'city' => 'Tunis']);
        $voyage = Client::create(['name' => 'Maison du Voyage', 'phone' => '+216 71 000 010', 'email' => 'contact@example.com', 'address' => '12 rue de Marseille, Tunis']);
        $azur = Client::create(['name' => 'Comptoir Azur', 'phone' => '+216 73 000 011', 'address' => 'Avenue de la Corniche, Sousse']);
        $boutique = Client::create(['name' => 'Boutique Le Passage', 'phone' => '+216 74 000 012', 'address' => 'Centre-ville, Sfax']);
        Client::create(['name' => 'Bagages Médina', 'phone' => '+216 70 000 013']);

        // Lot 1: the example of the specification, 100 units at 12,500 DT
        $this->day(175);
        $lot1 = $this->lot($medium, 100, 'Premier lot');
        $c1 = $this->charge($lot1, $textiles, 'fabric', 'Tissu gris', '100', 'mètres', '8');
        $c2 = $this->charge($lot1, $sewing, 'sewing', 'Couture', '100', 'pièces', '2.5');
        $c3 = $this->charge($lot1, $printer, 'printing', 'Impression logo', '1', 'forfait', '150');
        $c4 = $this->charge($lot1, null, 'other', 'Transport', '1', 'forfait', '50');
        $this->pay($c1, '800', 'cash');
        $this->pay($c4, '50', 'cash');
        $this->day(160);
        $this->lots->finish($lot1, now()->format('Y-m-d'));
        $this->pay($c2, '250', 'cash');
        $this->pay($c3, '150', 'transfer', 'VIR-0101');

        $this->day(150);
        $s = $this->invoice($voyage, [[$lot1, 40, '45']]);
        $this->pay($s, '1000', 'cash');
        $this->day(135);
        $this->pay($s, '800', 'cheque', 'CHQ-55012');
        $this->day(130);
        $this->pay($this->invoice(null, [[$lot1, 6, '45']]), '270', 'cash');

        // Lots 2 and 3
        $this->day(125);
        $lot2 = $this->lot($small, 120);
        $c5 = $this->charge($lot2, $textiles, 'fabric', 'Tissu bleu', '95', 'mètres', '7.800');
        $this->charge($lot2, $sewing, 'sewing', 'Couture', '120', 'pièces', '2');
        $this->charge($lot2, $printer, 'printing', 'Impression', '1', 'forfait', '140');
        $this->pay($c5, '741', 'cash');
        $this->day(112);
        $this->lots->finish($lot2, now()->format('Y-m-d'));
        $this->pay($lot2->charges()->where('category', 'sewing')->sole(), '240', 'cash');
        $this->pay($lot2->charges()->where('category', 'printing')->sole(), '140', 'transfer', 'VIR-0117');
        $this->day(105);
        $this->pay($this->invoice($azur, [[$lot2, 35, '35', '25'], [$lot1, 15, '45']]), '1245', 'cash');
        $this->day(100);
        $this->manual('bank_deposit', 'Dépôt à la banque', '1500');
        $this->day(92);
        $this->pay($this->invoice($boutique, [[$lot2, 26, '35', '20']]), '890', 'transfer', 'VIR-7781');

        $this->day(88);
        $lot3 = $this->lot($large, 80, 'Tissu renforcé');
        $c6 = $this->charge($lot3, $textiles, 'fabric', 'Tissu renforcé', '90', 'mètres', '9.500');
        $c7 = $this->charge($lot3, $sewing, 'sewing', 'Couture', '80', 'pièces', '3');
        $this->charge($lot3, $printer, 'printing', 'Impression', '1', 'forfait', '160');
        $this->pay($c6, '500', 'cash');
        $this->day(74);
        $this->lots->finish($lot3, now()->format('Y-m-d'));
        $this->pay($c7, '240', 'cash');
        $this->day(70);
        $s = $this->invoice($voyage, [[$lot3, 25, '55', '50'], [$lot2, 20, '35']]);
        $this->pay($s, '1500', 'cash');
        $this->day(64);
        $this->manual('withdrawal', 'Retrait personnel', '400');

        // A cancelled lot
        $this->day(60);
        $bad = $this->lot($small, 50);
        $this->lots->cancel($bad, 'Tissu défectueux, retourné au fournisseur');

        // Corrections: a wrong charge, a wrong payment, a cancelled invoice
        $this->day(52);
        $wrong = $this->charge($lot3, $printer, 'printing', 'Impression (saisie en double)', '1', 'forfait', '160');
        $this->charges->cancel($wrong, 'Saisie en double');
        $s = $this->invoice($azur, [[$lot3, 10, '55']]);
        $mistake = $this->pay($s, '500', 'cash');
        $this->day(51);
        $this->payments->cancel($mistake, 'Montant erroné');
        $this->pay($s, '550', 'cash');
        $this->day(45);
        $this->sales->cancel($this->invoice($boutique, [[$lot1, 5, '45']]), 'Commande annulée par le client');
        $this->day(41);
        $this->manual('correction', 'Écart de caisse', '2.500', 'out', 'Comptage du soir : il manque 2,500 DT');

        // Recent activity
        $this->day(34);
        $lot4 = $this->lot($medium, 60);
        $c8 = $this->charge($lot4, $textiles, 'fabric', 'Tissu noir', '62', 'mètres', '8.200');
        $this->charge($lot4, $sewing, 'sewing', 'Couture', '60', 'pièces', '2.600');
        $this->pay($c8, '300', 'cash');
        $this->day(24);
        $this->lots->finish($lot4, now()->format('Y-m-d'));
        $this->day(21);
        $this->pay($this->invoice($voyage, [[$lot4, 30, '46']]), '600', 'cheque', 'CHQ-55047');
        $this->day(17);
        $this->manual('supply', 'Apport personnel', '500');
        $this->day(13);
        $this->pay($this->invoice(null, [[$lot3, 4, '55'], [$lot2, 3, '35']]), '325', 'cash');
        $this->day(9);
        // More sold than produced on this lot: allowed, shown in red
        $this->invoice($azur, [[$lot4, 34, '45', '30']]);
        $this->day(6);
        $lot5 = $this->lot($large, 70, 'Commande de fin d’année');
        $c9 = $this->charge($lot5, $textiles, 'fabric', 'Tissu renforcé', '80', 'mètres', '9.600');
        $this->charge($lot5, $sewing, 'sewing', 'Couture (acompte)', '1', 'forfait', '100');
        $this->pay($c9, '350', 'cash');
        $this->day(3);
        $this->lot($small, 150, 'Prévu pour la semaine prochaine');
        $this->invoice($boutique, [[$lot2, 18, '35']]);
        $this->day(1);
        $this->pay($this->invoice(null, [[$lot2, 2, '35']]), '70', 'cash');
        $this->day(0);
        $this->draft($voyage, [[$lot3, 12, '55', '10']]);
    }

    private function day(int $ago): void
    {
        // Never later than now, so that nothing is dated in the future.
        $moment = $this->today->copy()->subDays($ago)->setTime(10, 0);
        Carbon::setTestNow($ago === 0 ? $this->today->copy() : $moment);
    }

    private function date(): string
    {
        return now()->format('Y-m-d');
    }

    private function lot(Product $product, int $quantity, ?string $notes = null): Lot
    {
        return $this->lots->create(['product_id' => $product->id, 'quantity' => $quantity, 'production_date' => $this->date(), 'started_at' => $this->date(), 'notes' => $notes]);
    }

    private function charge(Lot $lot, ?Supplier $supplier, string $category, string $label, string $quantity, string $unit, string $price): Charge
    {
        return $this->charges->create([
            'lot_id' => $lot->id, 'supplier_id' => $supplier?->id, 'category' => $category, 'charge_date' => $this->date(),
            'label' => $label, 'quantity' => $quantity, 'unit' => $unit, 'unit_price' => $price,
        ]);
    }

    /**
     * @param  list<array{0: Lot, 1: int, 2: string, 3?: string}>  $lines
     */
    private function draft(?Client $client, array $lines): Sale
    {
        return $this->sales->createDraft([
            'client_id' => $client?->id, 'sale_date' => $this->date(),
            'lines' => array_map(fn ($l) => ['lot_id' => $l[0]->id, 'quantity' => $l[1], 'unit_price' => $l[2], 'discount' => $l[3] ?? '0'], $lines),
        ]);
    }

    private function invoice(?Client $client, array $lines): Sale
    {
        return $this->sales->validate($this->draft($client, $lines));
    }

    private function pay(Charge|Sale $payable, string $amount, string $method, ?string $reference = null): Payment
    {
        return $this->payments->pay($payable, [
            'payment_date' => $this->date(), 'amount' => $amount, 'method' => $method, 'reference' => $reference, 'idempotency_key' => (string) Str::uuid(),
        ]);
    }

    private function manual(string $type, string $label, string $amount, ?string $direction = null, ?string $notes = null): void
    {
        $this->cash->recordManual(array_filter(['direction' => $direction]) + [
            'type' => $type, 'label' => $label, 'amount' => $amount, 'notes' => $notes, 'movement_date' => $this->date(), 'idempotency_key' => (string) Str::uuid(),
        ]);
    }
}
