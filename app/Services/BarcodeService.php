<?php

namespace App\Services;

use App\Models\Product;
use App\Models\ProductBarcode;

class BarcodeService
{
    /**
     * Validate an EAN-13 code (13 digits with valid GS1 modulo-10 check digit).
     */
    public function isValidEan13(string $code): bool
    {
        if (! preg_match('/^\d{13}$/', $code)) {
            return false;
        }

        $expected = $this->calculateEan13CheckDigit(substr($code, 0, 12));

        return (int) $code[12] === $expected;
    }

    /**
     * Compute the 13th check digit for a 12-digit EAN-13 payload.
     */
    public function calculateEan13CheckDigit(string $twelveDigits): int
    {
        $sum = 0;

        for ($i = 0; $i < 12; $i++) {
            $digit = (int) $twelveDigits[$i];
            $sum += ($i % 2 === 0) ? $digit : $digit * 3;
        }

        return (10 - ($sum % 10)) % 10;
    }

    /**
     * Generate a unique internal Code-128-compatible barcode.
     * Note: Uses an internal "INT-" prefix so it is never represented as a GS1 commercial EAN.
     */
    public function generateInternalCode(Product $product): string
    {
        $base = sprintf('INT-%06d', $product->id);
        $candidate = $base;
        $suffix = 1;

        while (ProductBarcode::where('code', $candidate)->exists()) {
            $candidate = sprintf('%s-%d', $base, $suffix);
            $suffix++;
        }

        return $candidate;
    }
}
