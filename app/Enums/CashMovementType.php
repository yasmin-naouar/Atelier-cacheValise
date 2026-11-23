<?php

namespace App\Enums;

enum CashMovementType: string
{
    case Initial = 'initial';
    case Supply = 'supply';
    case SalePayment = 'sale_payment';
    case ChargePayment = 'charge_payment';
    case Withdrawal = 'withdrawal';
    case BankDeposit = 'bank_deposit';
    case Correction = 'correction';

    public function label(): string
    {
        return match ($this) {
            self::Initial => 'Solde initial',
            self::Supply => 'Alimentation',
            self::SalePayment => 'Règlement client',
            self::ChargePayment => 'Paiement de charge',
            self::Withdrawal => 'Retrait',
            self::BankDeposit => 'Dépôt bancaire',
            self::Correction => 'Correction',
        };
    }

    /**
     * Direction of the movement; null when the administrator chooses it.
     */
    public function direction(): ?string
    {
        return match ($this) {
            self::Initial, self::Supply, self::SalePayment => 'in',
            self::ChargePayment, self::Withdrawal, self::BankDeposit => 'out',
            self::Correction => null,
        };
    }

    /**
     * Movements typed by the administrator; the others follow a payment.
     */
    public function isManual(): bool
    {
        return ! in_array($this, [self::SalePayment, self::ChargePayment], true);
    }

    /**
     * @return array<string, string>
     */
    public static function options(bool $manualOnly = false): array
    {
        $types = array_filter(self::cases(), fn (self $type) => ! $manualOnly || $type->isManual());

        return array_column(array_map(fn (self $type) => [$type->value, $type->label()], $types), 1, 0);
    }
}
