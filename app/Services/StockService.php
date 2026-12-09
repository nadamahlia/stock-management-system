<?php

namespace App\Services;

use App\Enums\ProductType;
use App\Models\AppSetting;
use App\Models\Product;
use App\Models\ProductLot;
use App\Models\ProductSerial;
use App\Models\StockBalance;
use App\Models\StockMovement;
use App\Models\User;
use App\Models\Warehouse;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class StockService
{
    public function recordEntry(
        Warehouse $warehouse,
        Product $product,
        float $quantity,
        ?User $user = null,
        ?float $unitCost = null,
        ?string $reference = null,
        ?string $reason = null,
        ?string $lotNumber = null,
        ?string $expirationDate = null,
        ?string $serialNumber = null,
        ?string $imei = null,
    ): StockMovement {
        $this->ensurePhysicalProduct($product);
        $this->ensurePositiveQuantity($quantity);

        return DB::transaction(function () use (
            $warehouse,
            $product,
            $quantity,
            $user,
            $unitCost,
            $reference,
            $reason,
            $lotNumber,
            $expirationDate,
            $serialNumber,
            $imei
        ) {
            $lotId = null;
            $serialId = null;

            if ($product->product_type === ProductType::Batch) {
                $resolvedLot = trim((string) $lotNumber) !== ''
                    ? trim((string) $lotNumber)
                    : 'LOT-'.now()->format('Ymd-His');

                $lot = ProductLot::where('warehouse_id', $warehouse->id)
                    ->where('product_id', $product->id)
                    ->where('lot_number', $resolvedLot)
                    ->lockForUpdate()
                    ->first();

                if ($lot) {
                    $lot->update([
                        'quantity' => round((float) $lot->quantity + $quantity, 4),
                        'expiration_date' => $expirationDate ?: $lot->expiration_date,
                        'unit_cost' => $unitCost ?? $lot->unit_cost,
                    ]);
                } else {
                    $lot = ProductLot::create([
                        'warehouse_id' => $warehouse->id,
                        'product_id' => $product->id,
                        'lot_number' => $resolvedLot,
                        'expiration_date' => $expirationDate ?: null,
                        'quantity' => $quantity,
                        'reserved_quantity' => 0,
                        'unit_cost' => $unitCost,
                    ]);
                }

                $lotId = $lot->id;
            }

            if ($product->product_type === ProductType::Serialized) {
                $trimmedSerial = trim((string) $serialNumber);

                if ($trimmedSerial === '') {
                    throw ValidationException::withMessages([
                        'serial_number' => 'Un numéro de série est requis pour un produit sérialisé.',
                    ]);
                }

                if ((int) $quantity !== 1 || $quantity != 1.0) {
                    throw ValidationException::withMessages([
                        'quantity' => 'Une entrée avec numéro de série doit avoir une quantité de 1.',
                    ]);
                }

                $trimmedImei = trim((string) $imei) !== '' ? trim((string) $imei) : null;

                if (ProductSerial::where('serial_number', $trimmedSerial)->exists()) {
                    throw ValidationException::withMessages([
                        'serial_number' => 'Ce numéro de série existe déjà.',
                    ]);
                }

                if ($trimmedImei !== null && ProductSerial::where('imei', $trimmedImei)->exists()) {
                    throw ValidationException::withMessages([
                        'imei' => 'Cet IMEI existe déjà.',
                    ]);
                }

                $serial = ProductSerial::create([
                    'warehouse_id' => $warehouse->id,
                    'product_id' => $product->id,
                    'serial_number' => $trimmedSerial,
                    'imei' => $trimmedImei,
                    'status' => 'in_stock',
                    'purchase_cost' => $unitCost,
                ]);

                $serialId = $serial->id;
            }

            $balance = $this->lockOrCreateBalance($warehouse->id, $product->id);
            $before = (float) $balance->quantity;
            $after = round($before + $quantity, 4);

            $balance->update(['quantity' => $after]);

            return StockMovement::create([
                'warehouse_id' => $warehouse->id,
                'product_id' => $product->id,
                'product_lot_id' => $lotId,
                'product_serial_id' => $serialId,
                'user_id' => $user?->id,
                'type' => 'entry',
                'quantity' => $quantity,
                'quantity_before' => $before,
                'quantity_after' => $after,
                'unit_cost' => $unitCost,
                'reference' => $reference,
                'reason' => $reason,
            ]);
        });
    }

    public function recordExit(
        Warehouse $warehouse,
        Product $product,
        float $quantity,
        ?User $user = null,
        bool $allowNegative = false,
        ?string $reference = null,
        ?string $reason = null,
        ?int $serialId = null,
    ): StockMovement {
        $this->ensurePhysicalProduct($product);
        $this->ensurePositiveQuantity($quantity);
        $allowNegative = $allowNegative || AppSetting::getValue('allow_negative_stock', '0') === '1';

        return DB::transaction(function () use (
            $warehouse,
            $product,
            $quantity,
            $user,
            $allowNegative,
            $reference,
            $reason,
            $serialId
        ) {
            $balance = $this->lockOrCreateBalance($warehouse->id, $product->id);
            $before = (float) $balance->quantity;
            $available = round($before - (float) $balance->reserved_quantity, 4);

            if (! $allowNegative && $available < $quantity) {
                throw ValidationException::withMessages([
                    'quantity' => "Stock insuffisant dans {$warehouse->name} (disponible : {$available}).",
                ]);
            }

            if ($product->product_type === ProductType::Serialized) {
                if (! $serialId) {
                    throw ValidationException::withMessages([
                        'product_serial_id' => 'Sélectionnez le numéro de série / IMEI à sortir.',
                    ]);
                }

                $serial = ProductSerial::where('id', $serialId)
                    ->where('product_id', $product->id)
                    ->where('warehouse_id', $warehouse->id)
                    ->where('status', 'in_stock')
                    ->lockForUpdate()
                    ->first();

                if (! $serial) {
                    throw ValidationException::withMessages([
                        'product_serial_id' => 'Numéro de série introuvable ou non disponible dans cet entrepôt.',
                    ]);
                }

                $serial->update(['status' => 'sold']);

                $after = round($before - 1, 4);
                $balance->update(['quantity' => $after]);

                return StockMovement::create([
                    'warehouse_id' => $warehouse->id,
                    'product_id' => $product->id,
                    'product_serial_id' => $serial->id,
                    'user_id' => $user?->id,
                    'type' => 'exit',
                    'quantity' => -1,
                    'quantity_before' => $before,
                    'quantity_after' => $after,
                    'reference' => $reference,
                    'reason' => $reason,
                    'allow_negative' => $allowNegative,
                ]);
            }

            if ($product->product_type === ProductType::Batch) {
                $remaining = $quantity;
                $lots = ProductLot::where('warehouse_id', $warehouse->id)
                    ->where('product_id', $product->id)
                    ->whereRaw('(quantity - reserved_quantity) > 0')
                    ->orderByRaw('expiration_date asc nulls last')
                    ->orderBy('id')
                    ->lockForUpdate()
                    ->get();

                $runningBalance = $before;
                $lastMovement = null;

                foreach ($lots as $lot) {
                    if ($remaining <= 0) {
                        break;
                    }

                    $lotAvailable = round((float) $lot->quantity - (float) $lot->reserved_quantity, 4);
                    if ($lotAvailable <= 0) {
                        continue;
                    }

                    $take = min($remaining, $lotAvailable);
                    $lot->update(['quantity' => round((float) $lot->quantity - $take, 4)]);

                    $nextBalance = round($runningBalance - $take, 4);
                    $lastMovement = StockMovement::create([
                        'warehouse_id' => $warehouse->id,
                        'product_id' => $product->id,
                        'product_lot_id' => $lot->id,
                        'user_id' => $user?->id,
                        'type' => 'exit',
                        'quantity' => -$take,
                        'quantity_before' => $runningBalance,
                        'quantity_after' => $nextBalance,
                        'reference' => $reference,
                        'reason' => $reason ? "{$reason} (FEFO {$lot->lot_number})" : "FEFO {$lot->lot_number}",
                        'allow_negative' => $allowNegative,
                    ]);

                    $runningBalance = $nextBalance;
                    $remaining = round($remaining - $take, 4);
                }

                if ($remaining > 0 && ! $allowNegative) {
                    throw ValidationException::withMessages([
                        'quantity' => "Quantité insuffisante dans les lots disponibles (manque : {$remaining}).",
                    ]);
                }

                $after = round($before - $quantity, 4);
                $balance->update(['quantity' => $after]);

                if ($remaining > 0) {
                    $lastMovement = StockMovement::create([
                        'warehouse_id' => $warehouse->id,
                        'product_id' => $product->id,
                        'user_id' => $user?->id,
                        'type' => 'exit',
                        'quantity' => -$remaining,
                        'quantity_before' => $runningBalance,
                        'quantity_after' => $after,
                        'reference' => $reference,
                        'reason' => $reason,
                        'allow_negative' => true,
                    ]);
                }

                return $lastMovement;
            }

            $after = round($before - $quantity, 4);
            $balance->update(['quantity' => $after]);

            return StockMovement::create([
                'warehouse_id' => $warehouse->id,
                'product_id' => $product->id,
                'user_id' => $user?->id,
                'type' => 'exit',
                'quantity' => -$quantity,
                'quantity_before' => $before,
                'quantity_after' => $after,
                'reference' => $reference,
                'reason' => $reason,
                'allow_negative' => $allowNegative,
            ]);
        });
    }

    public function recordAdjustment(
        Warehouse $warehouse,
        Product $product,
        float $newQuantity,
        ?User $user = null,
        bool $allowNegative = false,
        ?string $reference = null,
        ?string $reason = null,
    ): StockMovement {
        $this->ensurePhysicalProduct($product);

        if (! $allowNegative && $newQuantity < 0) {
            throw ValidationException::withMessages([
                'quantity' => 'Le stock ajusté ne peut pas être négatif sans autorisation explicite.',
            ]);
        }

        return DB::transaction(function () use ($warehouse, $product, $newQuantity, $user, $allowNegative, $reference, $reason) {
            $balance = $this->lockOrCreateBalance($warehouse->id, $product->id);
            $before = (float) $balance->quantity;
            $after = round($newQuantity, 4);
            $delta = round($after - $before, 4);

            $balance->update(['quantity' => $after]);

            return StockMovement::create([
                'warehouse_id' => $warehouse->id,
                'product_id' => $product->id,
                'user_id' => $user?->id,
                'type' => 'adjustment',
                'quantity' => $delta,
                'quantity_before' => $before,
                'quantity_after' => $after,
                'reference' => $reference,
                'reason' => $reason,
                'allow_negative' => $allowNegative,
            ]);
        });
    }

    /**
     * @return array{out: StockMovement, in: StockMovement}
     */
    public function recordTransfer(
        Warehouse $source,
        Warehouse $target,
        Product $product,
        float $quantity,
        ?User $user = null,
        bool $allowNegative = false,
        ?string $reference = null,
        ?string $reason = null,
        ?int $serialId = null,
    ): array {
        $this->ensurePhysicalProduct($product);
        $this->ensurePositiveQuantity($quantity);
        $allowNegative = $allowNegative || AppSetting::getValue('allow_negative_stock', '0') === '1';

        if ($source->id === $target->id) {
            throw ValidationException::withMessages([
                'target_warehouse_id' => 'L\'entrepôt de destination doit être différent de l\'entrepôt source.',
            ]);
        }

        return DB::transaction(function () use ($source, $target, $product, $quantity, $user, $allowNegative, $reference, $reason, $serialId) {
            $firstId = min($source->id, $target->id);
            $secondId = max($source->id, $target->id);
            $firstLock = $this->lockOrCreateBalance($firstId, $product->id);
            $secondLock = $this->lockOrCreateBalance($secondId, $product->id);

            $sourceBalance = $source->id === $firstId ? $firstLock : $secondLock;
            $targetBalance = $target->id === $firstId ? $firstLock : $secondLock;

            $sourceBefore = (float) $sourceBalance->quantity;
            $available = round($sourceBefore - (float) $sourceBalance->reserved_quantity, 4);

            if (! $allowNegative && $available < $quantity) {
                throw ValidationException::withMessages([
                    'quantity' => "Stock insuffisant dans {$source->name} pour le transfert (disponible : {$available}).",
                ]);
            }

            $resolvedSerialId = null;

            if ($product->product_type === ProductType::Serialized) {
                if (! $serialId) {
                    throw ValidationException::withMessages([
                        'product_serial_id' => 'Sélectionnez le numéro de série à transférer.',
                    ]);
                }

                $serial = ProductSerial::where('id', $serialId)
                    ->where('product_id', $product->id)
                    ->where('warehouse_id', $source->id)
                    ->where('status', 'in_stock')
                    ->lockForUpdate()
                    ->first();

                if (! $serial) {
                    throw ValidationException::withMessages([
                        'product_serial_id' => 'Numéro de série introuvable ou non disponible dans l\'entrepôt source.',
                    ]);
                }

                $serial->update(['warehouse_id' => $target->id]);
                $resolvedSerialId = $serial->id;
                $quantity = 1;
            }

            $sourceAfter = round($sourceBefore - $quantity, 4);
            $sourceBalance->update(['quantity' => $sourceAfter]);

            $targetBefore = (float) $targetBalance->quantity;
            $targetAfter = round($targetBefore + $quantity, 4);
            $targetBalance->update(['quantity' => $targetAfter]);

            $out = StockMovement::create([
                'warehouse_id' => $source->id,
                'target_warehouse_id' => $target->id,
                'product_id' => $product->id,
                'product_serial_id' => $resolvedSerialId,
                'user_id' => $user?->id,
                'type' => 'transfer_out',
                'quantity' => -$quantity,
                'quantity_before' => $sourceBefore,
                'quantity_after' => $sourceAfter,
                'reference' => $reference,
                'reason' => $reason,
                'allow_negative' => $allowNegative,
            ]);

            $in = StockMovement::create([
                'warehouse_id' => $target->id,
                'target_warehouse_id' => $source->id,
                'product_id' => $product->id,
                'product_serial_id' => $resolvedSerialId,
                'user_id' => $user?->id,
                'type' => 'transfer_in',
                'quantity' => $quantity,
                'quantity_before' => $targetBefore,
                'quantity_after' => $targetAfter,
                'reference' => $reference,
                'reason' => $reason,
                'allow_negative' => $allowNegative,
            ]);

            return ['out' => $out, 'in' => $in];
        });
    }

    public function recordReservation(
        Warehouse $warehouse,
        Product $product,
        float $quantity,
        ?User $user = null,
        ?string $reference = null,
        ?string $reason = null,
    ): StockMovement {
        $this->ensurePhysicalProduct($product);
        $this->ensurePositiveQuantity($quantity);

        return DB::transaction(function () use ($warehouse, $product, $quantity, $user, $reference, $reason) {
            $balance = $this->lockOrCreateBalance($warehouse->id, $product->id);
            $available = round((float) $balance->quantity - (float) $balance->reserved_quantity, 4);

            if ($available < $quantity) {
                throw ValidationException::withMessages([
                    'quantity' => "Stock disponible insuffisant pour réserver dans {$warehouse->name} (disponible : {$available}).",
                ]);
            }

            $beforeReserved = (float) $balance->reserved_quantity;
            $afterReserved = round($beforeReserved + $quantity, 4);
            $balance->update(['reserved_quantity' => $afterReserved]);

            return StockMovement::create([
                'warehouse_id' => $warehouse->id,
                'product_id' => $product->id,
                'user_id' => $user?->id,
                'type' => 'reserve',
                'quantity' => $quantity,
                'quantity_before' => $beforeReserved,
                'quantity_after' => $afterReserved,
                'reference' => $reference,
                'reason' => $reason ?? 'Réservation de stock',
            ]);
        });
    }

    public function recordRelease(
        Warehouse $warehouse,
        Product $product,
        float $quantity,
        ?User $user = null,
        ?string $reference = null,
        ?string $reason = null,
    ): StockMovement {
        $this->ensurePhysicalProduct($product);
        $this->ensurePositiveQuantity($quantity);

        return DB::transaction(function () use ($warehouse, $product, $quantity, $user, $reference, $reason) {
            $balance = $this->lockOrCreateBalance($warehouse->id, $product->id);
            $beforeReserved = (float) $balance->reserved_quantity;

            if ($beforeReserved < $quantity) {
                throw ValidationException::withMessages([
                    'quantity' => "Quantité réservée insuffisante à libérer (réservé : {$beforeReserved}).",
                ]);
            }

            $afterReserved = round($beforeReserved - $quantity, 4);
            $balance->update(['reserved_quantity' => $afterReserved]);

            return StockMovement::create([
                'warehouse_id' => $warehouse->id,
                'product_id' => $product->id,
                'user_id' => $user?->id,
                'type' => 'release',
                'quantity' => -$quantity,
                'quantity_before' => $beforeReserved,
                'quantity_after' => $afterReserved,
                'reference' => $reference,
                'reason' => $reason ?? 'Libération de réservation',
            ]);
        });
    }

    private function lockOrCreateBalance(int $warehouseId, int $productId): StockBalance
    {
        $balance = StockBalance::where('warehouse_id', $warehouseId)
            ->where('product_id', $productId)
            ->lockForUpdate()
            ->first();

        if (! $balance) {
            $balance = StockBalance::create([
                'warehouse_id' => $warehouseId,
                'product_id' => $productId,
                'quantity' => 0,
                'reserved_quantity' => 0,
            ]);
        }

        return $balance;
    }

    private function ensurePhysicalProduct(Product $product): void
    {
        if ($product->product_type === ProductType::Service) {
            throw ValidationException::withMessages([
                'product_id' => 'Les services / produits virtuels ne gèrent pas de stock physique.',
            ]);
        }
    }

    private function ensurePositiveQuantity(float $quantity): void
    {
        if ($quantity <= 0) {
            throw ValidationException::withMessages([
                'quantity' => 'La quantité doit être strictement positive.',
            ]);
        }
    }
}
