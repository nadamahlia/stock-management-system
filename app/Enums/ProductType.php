<?php

namespace App\Enums;

enum ProductType: string
{
    case Simple = 'simple';
    case Bulk = 'bulk';
    case Batch = 'batch';
    case Serialized = 'serialized';
    case Service = 'service';

    public function label(): string
    {
        return match ($this) {
            self::Simple => 'Produit simple (quantité)',
            self::Bulk => 'Vrac / mesuré (m, kg, L)',
            self::Batch => 'Suivi par lot / expiration (FEFO)',
            self::Serialized => 'Sérialisé (N° série / IMEI)',
            self::Service => 'Service / prestation virtuelle',
        };
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    public static function options(): array
    {
        return array_map(
            fn (self $type): array => [
                'value' => $type->value,
                'label' => $type->label(),
            ],
            self::cases(),
        );
    }
}
