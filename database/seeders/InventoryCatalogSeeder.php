<?php

namespace Database\Seeders;

use App\Enums\ProductType;
use App\Models\Brand;
use App\Models\Family;
use App\Models\Product;
use App\Models\SubFamily;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class InventoryCatalogSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(UnitSeeder::class);

        $admin = User::where('role', 'admin')->first() ?? User::first();

        if ($admin === null) {
            $admin = User::factory()->create([
                'name' => 'Admin Stock',
                'email' => 'admin@stock.dz',
            ]);
            $admin->forceFill(['role' => 'admin'])->save();
        }

        $ownerIds = User::pluck('id')->all();

        DB::transaction(function () use ($ownerIds) {
            // Clean existing catalog records (preserving users & sessions)
            DB::table('orders')->delete();
            DB::table('product_variants')->delete();
            DB::table('products')->delete();
            DB::table('sub_families')->delete();
            DB::table('families')->delete();
            DB::table('brands')->delete();

            // 1. Units lookup
            $units = Unit::pluck('id', 'symbol');

            // 2. Brands
            $brandNames = [
                'Apple', 'Samsung', 'Lenovo', 'HP', 'Dell', 'Asus', 'Acer',
                'Logitech', 'Xiaomi', 'Sony', 'Canon', 'Epson', 'TP-Link',
                'Hikvision', 'APC', 'Kingston', 'Seagate', 'Condor', 'Iris',
                'Schneider', 'Legrand', 'Bosch',
            ];

            $brands = [];
            foreach ($brandNames as $bName) {
                $brands[$bName] = Brand::create([
                    'name' => $bName,
                    'is_active' => true,
                ])->id;
            }

            // 3. Families & Sub-Families
            $taxonomy = [
                'Informatique' => [
                    'Ordinateurs portables',
                    'Ordinateurs de bureau',
                    'Écrans & Moniteurs',
                    'Périphériques',
                    'Composants & Stockage',
                ],
                'Téléphonie & Tablettes' => [
                    'Smartphones',
                    'Tablettes',
                    'Accessoires mobiles',
                ],
                'Réseau & Sécurité' => [
                    'Routeurs & Switchs',
                    'Vidéosurveillance',
                    'Onduleurs & Énergie',
                ],
                'Impression & Bureautique' => [
                    'Imprimantes & Scanners',
                    'Consommables & Toners',
                    'Papeterie & Lots',
                ],
                'Électricité & Câblage' => [
                    'Câbles au mètre',
                    'Appareillage électrique',
                    'Éclairage LED',
                ],
                'Électroménager' => [
                    'Gros électroménager',
                    'Petit électroménager',
                    'Climatisation & Chauffage',
                ],
                'Consommables & Fluides' => [
                    'Fluides & Bidons',
                    'Produits en vrac & Poids',
                ],
                'Prestations & Services' => [
                    'Maintenance informatique',
                    'Installation & Déploiement',
                ],
            ];

            $families = [];
            $subFamilies = [];

            foreach ($taxonomy as $famName => $subs) {
                $fam = Family::create(['name' => $famName]);
                $families[$famName] = $fam->id;

                foreach ($subs as $subName) {
                    $sub = SubFamily::create([
                        'name' => $subName,
                        'family_id' => $fam->id,
                    ]);
                    $subFamilies["{$famName}::{$subName}"] = $sub->id;
                }
            }

            // 4. General Products + Explicit Variants (109 products total)
            $catalog = $this->catalogDefinitions();

            foreach ($catalog as $idx => $item) {
                $ownerId = $ownerIds[$idx % count($ownerIds)];
                $familyId = $families[$item['family']];
                $subFamilyId = $subFamilies["{$item['family']}::{$item['sub']}"];
                $brandId = isset($item['brand']) ? ($brands[$item['brand']] ?? null) : null;
                $unitId = $units[$item['unit']];

                $isSold = ($idx % 17 === 16);
                $isActive = ($idx % 23 !== 22);

                $product = Product::create([
                    'name' => $item['name'],
                    'sku' => $item['sku'],
                    'family_id' => $familyId,
                    'sub_family_id' => $subFamilyId,
                    'brand_id' => $brandId,
                    'unit_id' => $unitId,
                    'product_type' => $item['type']->value,
                    'model' => $item['model'],
                    'color' => $item['color'] ?? null,
                    'purchase_cost' => $item['cost'],
                    'selling_price' => $item['price'],
                    'price' => $item['price'],
                    'description' => $item['desc'],
                    'status' => $isSold ? 'sold' : 'available',
                    'is_active' => $isActive,
                    'user_id' => $ownerId,
                ]);

                // Attach structured variants when applicable (non-service products)
                if (! empty($item['variants']) && $product->supportsVariants()) {
                    $defaultVariant = $product->defaultVariant()->first();

                    foreach ($item['variants'] as $vIdx => $vDef) {
                        if ($vIdx === 0 && $defaultVariant !== null) {
                            // Refine the auto-created default variant with real first-option details (keeping SKU synced with product).
                            $defaultVariant->update([
                                'name' => $vDef['name'],
                                'color' => $vDef['color'] ?? $product->color,
                                'size' => $vDef['size'] ?? null,
                                'purchase_cost' => $vDef['cost'] ?? null,
                                'selling_price' => $vDef['price'] ?? null,
                                'is_active' => $isActive,
                            ]);
                        } else {
                            $product->variants()->create([
                                'name' => $vDef['name'],
                                'sku' => $vDef['sku'],
                                'color' => $vDef['color'] ?? null,
                                'size' => $vDef['size'] ?? null,
                                'purchase_cost' => $vDef['cost'] ?? null,
                                'selling_price' => $vDef['price'] ?? null,
                                'is_active' => true,
                                'is_default' => false,
                            ]);
                        }
                    }
                }
            }
        });
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function catalogDefinitions(): array
    {
        return [
            // ── INFORMATIQUE : Ordinateurs portables (Serialized, pcs, multi-variants) ──
            [
                'name' => 'MacBook Air', 'sku' => 'APL-MBA', 'brand' => 'Apple',
                'family' => 'Informatique', 'sub' => 'Ordinateurs portables',
                'type' => ProductType::Serialized, 'unit' => 'pcs', 'model' => 'Série M', 'color' => 'Gris Sidéral',
                'cost' => 148000, 'price' => 175000,
                'desc' => 'Ordinateur portable Apple MacBook Air décliné par puce, RAM et stockage.',
                'variants' => [
                    ['name' => 'M1 / 8 Go / 256 Go · Gris Sidéral', 'color' => 'Gris Sidéral', 'size' => '8 Go / 256 Go', 'cost' => 148000, 'price' => 175000],
                    ['name' => 'M2 / 8 Go / 256 Go · Minuit', 'sku' => 'APL-MBA-M2-256', 'color' => 'Minuit', 'size' => '8 Go / 256 Go', 'cost' => 178000, 'price' => 210000],
                    ['name' => 'M2 / 16 Go / 512 Go · Lumière Stellaire', 'sku' => 'APL-MBA-M2-512', 'color' => 'Lumière Stellaire', 'size' => '16 Go / 512 Go', 'cost' => 215000, 'price' => 252000],
                    ['name' => 'M3 / 16 Go / 512 Go · Argent', 'sku' => 'APL-MBA-M3-512', 'color' => 'Argent', 'size' => '16 Go / 512 Go', 'cost' => 242000, 'price' => 285000],
                ],
            ],
            [
                'name' => 'MacBook Pro', 'sku' => 'APL-MBP', 'brand' => 'Apple',
                'family' => 'Informatique', 'sub' => 'Ordinateurs portables',
                'type' => ProductType::Serialized, 'unit' => 'pcs', 'model' => 'Pro Retina XDR', 'color' => 'Noir Sidéral',
                'cost' => 310000, 'price' => 365000,
                'desc' => 'Station portable professionnelle Apple MacBook Pro 14" et 16".',
                'variants' => [
                    ['name' => '14" M3 Pro / 18 Go / 512 Go · Noir Sidéral', 'color' => 'Noir Sidéral', 'size' => '14" · 18/512 Go', 'cost' => 310000, 'price' => 365000],
                    ['name' => '14" M3 Pro / 18 Go / 1 To · Argent', 'sku' => 'APL-MBP-14-1TB', 'color' => 'Argent', 'size' => '14" · 18 Go / 1 To', 'cost' => 355000, 'price' => 415000],
                    ['name' => '16" M3 Max / 36 Go / 1 To · Noir Sidéral', 'sku' => 'APL-MBP-16-MAX', 'color' => 'Noir Sidéral', 'size' => '16" · 36 Go / 1 To', 'cost' => 480000, 'price' => 555000],
                ],
            ],
            [
                'name' => 'ThinkPad T14', 'sku' => 'LEN-T14', 'brand' => 'Lenovo',
                'family' => 'Informatique', 'sub' => 'Ordinateurs portables',
                'type' => ProductType::Serialized, 'unit' => 'pcs', 'model' => 'Gen 4', 'color' => 'Noir',
                'cost' => 145000, 'price' => 172000,
                'desc' => 'Ultrabook professionnel robuste Lenovo ThinkPad T14.',
                'variants' => [
                    ['name' => 'Core i5 / 16 Go / 512 Go SSD', 'color' => 'Noir', 'size' => '16 Go / 512 Go', 'cost' => 145000, 'price' => 172000],
                    ['name' => 'Core i7 / 32 Go / 1 To SSD', 'sku' => 'LEN-T14-I7-32', 'color' => 'Noir', 'size' => '32 Go / 1 To', 'cost' => 189000, 'price' => 224000],
                ],
            ],
            [
                'name' => 'IdeaPad Slim 3', 'sku' => 'LEN-IPS3', 'brand' => 'Lenovo',
                'family' => 'Informatique', 'sub' => 'Ordinateurs portables',
                'type' => ProductType::Serialized, 'unit' => 'pcs', 'model' => '15IRU8', 'color' => 'Gris Arctique',
                'cost' => 76000, 'price' => 92000,
                'desc' => 'Portable bureautique et étudiant 15,6 pouces Full HD.',
                'variants' => [
                    ['name' => 'Core i3 / 8 Go / 256 Go · Gris', 'color' => 'Gris Arctique', 'size' => '8 Go / 256 Go', 'cost' => 76000, 'price' => 92000],
                    ['name' => 'Core i5 / 16 Go / 512 Go · Bleu', 'sku' => 'LEN-IPS3-I5-16', 'color' => 'Bleu Abysse', 'size' => '16 Go / 512 Go', 'cost' => 98000, 'price' => 118000],
                ],
            ],
            [
                'name' => 'HP ProBook 450', 'sku' => 'HP-PB450', 'brand' => 'HP',
                'family' => 'Informatique', 'sub' => 'Ordinateurs portables',
                'type' => ProductType::Serialized, 'unit' => 'pcs', 'model' => 'G10', 'color' => 'Argent',
                'cost' => 128000, 'price' => 154000,
                'desc' => 'Ordinateur professionnel HP ProBook 15,6" sécurité entreprise.',
                'variants' => [
                    ['name' => 'i5-1335U / 16 Go / 512 Go', 'color' => 'Argent', 'size' => '16 Go / 512 Go', 'cost' => 128000, 'price' => 154000],
                    ['name' => 'i7-1355U / 16 Go / 1 To', 'sku' => 'HP-PB450-I7-1T', 'color' => 'Argent', 'size' => '16 Go / 1 To', 'cost' => 162000, 'price' => 192000],
                ],
            ],
            [
                'name' => 'Dell Latitude 5540', 'sku' => 'DEL-LAT5540', 'brand' => 'Dell',
                'family' => 'Informatique', 'sub' => 'Ordinateurs portables',
                'type' => ProductType::Serialized, 'unit' => 'pcs', 'model' => 'Latitude 5000', 'color' => 'Gris',
                'cost' => 142000, 'price' => 169000,
                'desc' => 'Portable professionnel Dell 15,6" avec pavé numérique.',
                'variants' => [
                    ['name' => 'Core i5 / 16 Go / 512 Go', 'color' => 'Gris', 'size' => '16 Go / 512 Go'],
                    ['name' => 'Core i7 / 32 Go / 512 Go', 'sku' => 'DEL-LAT5540-I7', 'color' => 'Gris', 'size' => '32 Go / 512 Go', 'cost' => 176000, 'price' => 208000],
                ],
            ],
            [
                'name' => 'Asus VivoBook 15', 'sku' => 'ASU-VB15', 'brand' => 'Asus',
                'family' => 'Informatique', 'sub' => 'Ordinateurs portables',
                'type' => ProductType::Serialized, 'unit' => 'pcs', 'model' => 'X1504', 'color' => 'Bleu Calme',
                'cost' => 84000, 'price' => 102000,
                'desc' => 'Ordinateur polyvalent léger à charnière 180°.',
                'variants' => [
                    ['name' => 'Ryzen 5 / 8 Go / 512 Go · Bleu', 'color' => 'Bleu Calme', 'size' => '8 Go / 512 Go'],
                    ['name' => 'Ryzen 7 / 16 Go / 512 Go · Argent', 'sku' => 'ASU-VB15-R7', 'color' => 'Argent Froid', 'size' => '16 Go / 512 Go', 'cost' => 106000, 'price' => 127000],
                ],
            ],
            [
                'name' => 'Asus ROG Strix G16', 'sku' => 'ASU-ROG16', 'brand' => 'Asus',
                'family' => 'Informatique', 'sub' => 'Ordinateurs portables',
                'type' => ProductType::Serialized, 'unit' => 'pcs', 'model' => 'G614', 'color' => 'Gris Éclipse',
                'cost' => 255000, 'price' => 298000,
                'desc' => 'PC portable gaming et rendu 3D haute performance.',
                'variants' => [
                    ['name' => 'i7 / RTX 4060 / 16 Go / 1 To', 'color' => 'Gris Éclipse', 'size' => 'RTX 4060 · 16 Go'],
                    ['name' => 'i9 / RTX 4070 / 32 Go / 1 To', 'sku' => 'ASU-ROG16-4070', 'color' => 'Gris Éclipse', 'size' => 'RTX 4070 · 32 Go', 'cost' => 325000, 'price' => 379000],
                ],
            ],
            [
                'name' => 'Acer Aspire 5', 'sku' => 'ACR-ASP5', 'brand' => 'Acer',
                'family' => 'Informatique', 'sub' => 'Ordinateurs portables',
                'type' => ProductType::Serialized, 'unit' => 'pcs', 'model' => 'A515-58', 'color' => 'Gris Acier',
                'cost' => 79000, 'price' => 96000,
                'desc' => 'Portable familial et bureautique 15,6" IPS.',
            ],
            [
                'name' => 'HP Victus 15', 'sku' => 'HP-VIC15', 'brand' => 'HP',
                'family' => 'Informatique', 'sub' => 'Ordinateurs portables',
                'type' => ProductType::Serialized, 'unit' => 'pcs', 'model' => '15-fa1000', 'color' => 'Bleu Performance',
                'cost' => 152000, 'price' => 182000,
                'desc' => 'Portable gaming polyvalent écran 144 Hz.',
            ],

            // ── INFORMATIQUE : Ordinateurs de bureau ──
            [
                'name' => 'Dell OptiPlex 7010', 'sku' => 'DEL-OPT7010', 'brand' => 'Dell',
                'family' => 'Informatique', 'sub' => 'Ordinateurs de bureau',
                'type' => ProductType::Serialized, 'unit' => 'pcs', 'model' => 'SFF', 'color' => 'Noir',
                'cost' => 98000, 'price' => 119000,
                'desc' => 'Unité centrale compacte entreprise Dell OptiPlex.',
                'variants' => [
                    ['name' => 'Core i5 / 8 Go / 256 Go SSD', 'size' => '8 Go / 256 Go'],
                    ['name' => 'Core i5 / 16 Go / 512 Go SSD', 'sku' => 'DEL-OPT7010-16', 'size' => '16 Go / 512 Go', 'cost' => 112000, 'price' => 136000],
                ],
            ],
            [
                'name' => 'HP Pro Tower 290', 'sku' => 'HP-PT290', 'brand' => 'HP',
                'family' => 'Informatique', 'sub' => 'Ordinateurs de bureau',
                'type' => ProductType::Serialized, 'unit' => 'pcs', 'model' => 'G9', 'color' => 'Noir',
                'cost' => 86000, 'price' => 105000,
                'desc' => 'Tour bureautique évolutive pour PME et administrations.',
            ],
            [
                'name' => 'Apple iMac 24"', 'sku' => 'APL-IMAC24', 'brand' => 'Apple',
                'family' => 'Informatique', 'sub' => 'Ordinateurs de bureau',
                'type' => ProductType::Serialized, 'unit' => 'pcs', 'model' => 'M3 4.5K', 'color' => 'Bleu',
                'cost' => 265000, 'price' => 315000,
                'desc' => 'Ordinateur tout-en-un Apple écran Retina 4.5K.',
                'variants' => [
                    ['name' => 'M3 / 8 Go / 256 Go · Bleu', 'color' => 'Bleu', 'size' => '8 Go / 256 Go'],
                    ['name' => 'M3 / 16 Go / 512 Go · Argent', 'sku' => 'APL-IMAC24-16', 'color' => 'Argent', 'size' => '16 Go / 512 Go', 'cost' => 315000, 'price' => 369000],
                ],
            ],
            [
                'name' => 'Lenovo ThinkCentre Neo 50s', 'sku' => 'LEN-NEO50', 'brand' => 'Lenovo',
                'family' => 'Informatique', 'sub' => 'Ordinateurs de bureau',
                'type' => ProductType::Serialized, 'unit' => 'pcs', 'model' => 'Gen 4', 'color' => 'Noir',
                'cost' => 94000, 'price' => 114000,
                'desc' => 'PC de bureau professionnel format compact faible consommation.',
            ],

            // ── INFORMATIQUE : Écrans & Moniteurs ──
            [
                'name' => 'Moniteur Samsung Essential', 'sku' => 'SAM-MON-S3', 'brand' => 'Samsung',
                'family' => 'Informatique', 'sub' => 'Écrans & Moniteurs',
                'type' => ProductType::Serialized, 'unit' => 'pcs', 'model' => 'S33GC IPS', 'color' => 'Noir',
                'cost' => 24500, 'price' => 31000,
                'desc' => 'Écran bureautique IPS sans bords 100 Hz.',
                'variants' => [
                    ['name' => '24 pouces Full HD', 'size' => '24"'],
                    ['name' => '27 pouces Full HD', 'sku' => 'SAM-MON-S3-27', 'size' => '27"', 'cost' => 31500, 'price' => 39500],
                ],
            ],
            [
                'name' => 'Moniteur Dell UltraSharp', 'sku' => 'DEL-U2723', 'brand' => 'Dell',
                'family' => 'Informatique', 'sub' => 'Écrans & Moniteurs',
                'type' => ProductType::Serialized, 'unit' => 'pcs', 'model' => 'U2723QE 4K', 'color' => 'Argent Platine',
                'cost' => 92000, 'price' => 114000,
                'desc' => 'Moniteur 4K USB-C Hub IPS Black pour graphistes et développeurs.',
            ],
            [
                'name' => 'Moniteur Asus TUF Gaming', 'sku' => 'ASU-VG249', 'brand' => 'Asus',
                'family' => 'Informatique', 'sub' => 'Écrans & Moniteurs',
                'type' => ProductType::Serialized, 'unit' => 'pcs', 'model' => 'VG249Q1A', 'color' => 'Noir',
                'cost' => 36000, 'price' => 44500,
                'desc' => 'Moniteur gaming IPS 165 Hz 1 ms FreeSync Premium.',
            ],
            [
                'name' => 'Moniteur HP Série 5', 'sku' => 'HP-MON-524', 'brand' => 'HP',
                'family' => 'Informatique', 'sub' => 'Écrans & Moniteurs',
                'type' => ProductType::Serialized, 'unit' => 'pcs', 'model' => '524sf', 'color' => 'Argent',
                'cost' => 26000, 'price' => 33000,
                'desc' => 'Écran fin Full HD IPS anti-reflets.',
            ],

            // ── INFORMATIQUE : Périphériques (Simple, pcs) ──
            [
                'name' => 'Souris sans fil Logitech MX Master 3S', 'sku' => 'LOG-MXM3S', 'brand' => 'Logitech',
                'family' => 'Informatique', 'sub' => 'Périphériques',
                'type' => ProductType::Simple, 'unit' => 'pcs', 'model' => 'MX Master 3S', 'color' => 'Graphite',
                'cost' => 16500, 'price' => 21500,
                'desc' => 'Souris ergonomique sans fil haute précision silencieuse.',
                'variants' => [
                    ['name' => 'Graphite', 'color' => 'Graphite'],
                    ['name' => 'Gris Clair', 'sku' => 'LOG-MXM3S-GRY', 'color' => 'Gris Clair'],
                ],
            ],
            [
                'name' => 'Souris sans fil Logitech M185', 'sku' => 'LOG-M185', 'brand' => 'Logitech',
                'family' => 'Informatique', 'sub' => 'Périphériques',
                'type' => ProductType::Simple, 'unit' => 'pcs', 'model' => 'M185', 'color' => 'Gris',
                'cost' => 1850, 'price' => 2600,
                'desc' => 'Souris compacte sans fil nano-récepteur USB.',
                'variants' => [
                    ['name' => 'Gris / Noir', 'color' => 'Gris'],
                    ['name' => 'Bleu / Noir', 'sku' => 'LOG-M185-BLU', 'color' => 'Bleu'],
                    ['name' => 'Rouge / Noir', 'sku' => 'LOG-M185-RED', 'color' => 'Rouge'],
                ],
            ],
            [
                'name' => 'Clavier sans fil Logitech MX Keys S', 'sku' => 'LOG-MXKEYS', 'brand' => 'Logitech',
                'family' => 'Informatique', 'sub' => 'Périphériques',
                'type' => ProductType::Simple, 'unit' => 'pcs', 'model' => 'MX Keys S AZERTY', 'color' => 'Graphite',
                'cost' => 18000, 'price' => 23500,
                'desc' => 'Clavier rétroéclairé multi-dispositifs AZERTY.',
            ],
            [
                'name' => 'Pack Clavier + Souris Logitech MK270', 'sku' => 'LOG-MK270', 'brand' => 'Logitech',
                'family' => 'Informatique', 'sub' => 'Périphériques',
                'type' => ProductType::Simple, 'unit' => 'pcs', 'model' => 'MK270', 'color' => 'Noir',
                'cost' => 4200, 'price' => 5800,
                'desc' => 'Ensemble bureautique sans fil fiable longue autonomie.',
            ],
            [
                'name' => 'Webcam Logitech C920 HD Pro', 'sku' => 'LOG-C920', 'brand' => 'Logitech',
                'family' => 'Informatique', 'sub' => 'Périphériques',
                'type' => ProductType::Simple, 'unit' => 'pcs', 'model' => 'C920s', 'color' => 'Noir',
                'cost' => 11500, 'price' => 15200,
                'desc' => 'Webcam Full HD 1080p avec cache de confidentialité.',
            ],
            [
                'name' => 'Casque micro USB Logitech H390', 'sku' => 'LOG-H390', 'brand' => 'Logitech',
                'family' => 'Informatique', 'sub' => 'Périphériques',
                'type' => ProductType::Simple, 'unit' => 'pcs', 'model' => 'H390', 'color' => 'Noir',
                'cost' => 5400, 'price' => 7500,
                'desc' => 'Casque visioconférence USB antibruit.',
            ],
            [
                'name' => 'Hub USB-C Multiport', 'sku' => 'TP-UH700', 'brand' => 'TP-Link',
                'family' => 'Informatique', 'sub' => 'Périphériques',
                'type' => ProductType::Simple, 'unit' => 'pcs', 'model' => '7-en-1 HDMI PD', 'color' => 'Gris',
                'cost' => 5200, 'price' => 7400,
                'desc' => 'Adaptateur USB-C vers HDMI 4K, USB 3.0 et Power Delivery 100W.',
            ],
            [
                'name' => 'Sacoche ordinateur portable', 'sku' => 'LEN-BAG-T210', 'brand' => 'Lenovo',
                'family' => 'Informatique', 'sub' => 'Périphériques',
                'type' => ProductType::Simple, 'unit' => 'pcs', 'model' => 'T210 Toploader', 'color' => 'Noir',
                'cost' => 2800, 'price' => 4200,
                'desc' => 'Sacoche déperlante rembourrée pour ordinateur portable.',
                'variants' => [
                    ['name' => '15,6 pouces · Noir', 'color' => 'Noir', 'size' => '15,6"'],
                    ['name' => '15,6 pouces · Gris', 'sku' => 'LEN-BAG-T210-GRY', 'color' => 'Gris', 'size' => '15,6"'],
                    ['name' => '17 pouces · Noir', 'sku' => 'LEN-BAG-T210-17', 'color' => 'Noir', 'size' => '17"', 'cost' => 3400, 'price' => 4900],
                ],
            ],

            // ── INFORMATIQUE : Composants & Stockage ──
            [
                'name' => 'SSD NVMe Kingston NV2', 'sku' => 'KNG-NV2', 'brand' => 'Kingston',
                'family' => 'Informatique', 'sub' => 'Composants & Stockage',
                'type' => ProductType::Simple, 'unit' => 'pcs', 'model' => 'PCIe 4.0 M.2',
                'cost' => 6800, 'price' => 9200,
                'desc' => 'Disque SSD interne M.2 NVMe PCIe 4.0 haute vitesse.',
                'variants' => [
                    ['name' => '500 Go', 'size' => '500 Go', 'cost' => 6800, 'price' => 9200],
                    ['name' => '1 To', 'sku' => 'KNG-NV2-1TB', 'size' => '1 To', 'cost' => 10800, 'price' => 14200],
                    ['name' => '2 To', 'sku' => 'KNG-NV2-2TB', 'size' => '2 To', 'cost' => 19800, 'price' => 25500],
                ],
            ],
            [
                'name' => 'Mémoire RAM DDR4 Kingston Fury', 'sku' => 'KNG-FURY-D4', 'brand' => 'Kingston',
                'family' => 'Informatique', 'sub' => 'Composants & Stockage',
                'type' => ProductType::Simple, 'unit' => 'pcs', 'model' => 'Beast 3200 MHz', 'color' => 'Noir',
                'cost' => 4500, 'price' => 6400,
                'desc' => 'Barrette mémoire DDR4 3200 MHz avec dissipateur.',
                'variants' => [
                    ['name' => '8 Go DDR4 3200 MHz', 'size' => '8 Go', 'cost' => 4500, 'price' => 6400],
                    ['name' => '16 Go DDR4 3200 MHz', 'sku' => 'KNG-FURY-D4-16', 'size' => '16 Go', 'cost' => 7900, 'price' => 10800],
                    ['name' => '32 Go (2×16 Go) DDR4', 'sku' => 'KNG-FURY-D4-32', 'size' => '32 Go', 'cost' => 15200, 'price' => 19900],
                ],
            ],
            [
                'name' => 'Disque dur externe Seagate Expansion', 'sku' => 'SEA-EXP', 'brand' => 'Seagate',
                'family' => 'Informatique', 'sub' => 'Composants & Stockage',
                'type' => ProductType::Simple, 'unit' => 'pcs', 'model' => 'USB 3.0 2.5"', 'color' => 'Noir',
                'cost' => 11500, 'price' => 14900,
                'desc' => 'Disque dur portable USB 3.0 prêt à l’emploi.',
                'variants' => [
                    ['name' => '1 To', 'size' => '1 To', 'cost' => 11500, 'price' => 14900],
                    ['name' => '2 To', 'sku' => 'SEA-EXP-2TB', 'size' => '2 To', 'cost' => 15800, 'price' => 20500],
                    ['name' => '4 To', 'sku' => 'SEA-EXP-4TB', 'size' => '4 To', 'cost' => 23500, 'price' => 29900],
                ],
            ],
            [
                'name' => 'Disque dur vidéosurveillance Seagate SkyHawk', 'sku' => 'SEA-SKYHAWK', 'brand' => 'Seagate',
                'family' => 'Informatique', 'sub' => 'Composants & Stockage',
                'type' => ProductType::Serialized, 'unit' => 'pcs', 'model' => '3.5" SATA 24/7',
                'cost' => 16500, 'price' => 21000,
                'desc' => 'Disque interne conçu pour enregistreurs NVR/DVR 24h/24.',
                'variants' => [
                    ['name' => '2 To', 'size' => '2 To'],
                    ['name' => '4 To', 'sku' => 'SEA-SKYHAWK-4T', 'size' => '4 To', 'cost' => 22500, 'price' => 28500],
                    ['name' => '8 To', 'sku' => 'SEA-SKYHAWK-8T', 'size' => '8 To', 'cost' => 41000, 'price' => 51000],
                ],
            ],
            [
                'name' => 'Clé USB Kingston DataTraveler Exodia', 'sku' => 'KNG-DTX', 'brand' => 'Kingston',
                'family' => 'Informatique', 'sub' => 'Composants & Stockage',
                'type' => ProductType::Simple, 'unit' => 'pcs', 'model' => 'USB 3.2', 'color' => 'Noir',
                'cost' => 950, 'price' => 1500,
                'desc' => 'Clé USB 3.2 Gen 1 avec anneau porte-clés.',
                'variants' => [
                    ['name' => '32 Go', 'size' => '32 Go', 'cost' => 950, 'price' => 1500],
                    ['name' => '64 Go', 'sku' => 'KNG-DTX-64', 'size' => '64 Go', 'cost' => 1350, 'price' => 2100],
                    ['name' => '128 Go', 'sku' => 'KNG-DTX-128', 'size' => '128 Go', 'cost' => 2200, 'price' => 3300],
                ],
            ],
            [
                'name' => 'SSD Externe Samsung T7', 'sku' => 'SAM-SSD-T7', 'brand' => 'Samsung',
                'family' => 'Informatique', 'sub' => 'Composants & Stockage',
                'type' => ProductType::Simple, 'unit' => 'pcs', 'model' => 'MU-PC', 'color' => 'Gris Titane',
                'cost' => 18500, 'price' => 24000,
                'desc' => 'SSD portable antichoc USB 3.2 Gen 2 jusqu’à 1050 Mo/s.',
                'variants' => [
                    ['name' => '1 To · Gris Titane', 'color' => 'Gris Titane', 'size' => '1 To'],
                    ['name' => '2 To · Bleu Indigo', 'sku' => 'SAM-SSD-T7-2T', 'color' => 'Bleu Indigo', 'size' => '2 To', 'cost' => 31000, 'price' => 39500],
                ],
            ],

            // ── TÉLÉPHONIE & TABLETTES : Smartphones (Serialized, pcs, multi-variants) ──
            [
                'name' => 'iPhone 15', 'sku' => 'APL-IP15', 'brand' => 'Apple',
                'family' => 'Téléphonie & Tablettes', 'sub' => 'Smartphones',
                'type' => ProductType::Serialized, 'unit' => 'pcs', 'model' => 'A3090', 'color' => 'Noir',
                'cost' => 142000, 'price' => 168000,
                'desc' => 'Apple iPhone 15 Dynamic Island USB-C.',
                'variants' => [
                    ['name' => '128 Go · Noir', 'color' => 'Noir', 'size' => '128 Go', 'cost' => 142000, 'price' => 168000],
                    ['name' => '128 Go · Bleu', 'sku' => 'APL-IP15-128-BLU', 'color' => 'Bleu', 'size' => '128 Go', 'cost' => 142000, 'price' => 168000],
                    ['name' => '256 Go · Noir', 'sku' => 'APL-IP15-256-BLK', 'color' => 'Noir', 'size' => '256 Go', 'cost' => 165000, 'price' => 194000],
                    ['name' => '256 Go · Rose', 'sku' => 'APL-IP15-256-PNK', 'color' => 'Rose', 'size' => '256 Go', 'cost' => 165000, 'price' => 194000],
                ],
            ],
            [
                'name' => 'iPhone 15 Pro', 'sku' => 'APL-IP15P', 'brand' => 'Apple',
                'family' => 'Téléphonie & Tablettes', 'sub' => 'Smartphones',
                'type' => ProductType::Serialized, 'unit' => 'pcs', 'model' => 'A3102', 'color' => 'Titane Naturel',
                'cost' => 198000, 'price' => 232000,
                'desc' => 'Apple iPhone 15 Pro châssis titane puce A17 Pro.',
                'variants' => [
                    ['name' => '128 Go · Titane Naturel', 'color' => 'Titane Naturel', 'size' => '128 Go'],
                    ['name' => '256 Go · Titane Bleu', 'sku' => 'APL-IP15P-256-BLU', 'color' => 'Titane Bleu', 'size' => '256 Go', 'cost' => 218000, 'price' => 255000],
                    ['name' => '512 Go · Titane Noir', 'sku' => 'APL-IP15P-512-BLK', 'color' => 'Titane Noir', 'size' => '512 Go', 'cost' => 252000, 'price' => 295000],
                ],
            ],
            [
                'name' => 'iPhone 13', 'sku' => 'APL-IP13', 'brand' => 'Apple',
                'family' => 'Téléphonie & Tablettes', 'sub' => 'Smartphones',
                'type' => ProductType::Serialized, 'unit' => 'pcs', 'model' => 'A2633', 'color' => 'Minuit',
                'cost' => 96000, 'price' => 116000,
                'desc' => 'Apple iPhone 13 écran Super Retina XDR 6,1".',
                'variants' => [
                    ['name' => '128 Go · Minuit', 'color' => 'Minuit', 'size' => '128 Go'],
                    ['name' => '128 Go · Lumière Stellaire', 'sku' => 'APL-IP13-128-WHT', 'color' => 'Lumière Stellaire', 'size' => '128 Go'],
                    ['name' => '256 Go · Minuit', 'sku' => 'APL-IP13-256-BLK', 'color' => 'Minuit', 'size' => '256 Go', 'cost' => 112000, 'price' => 134000],
                ],
            ],
            [
                'name' => 'Samsung Galaxy S24', 'sku' => 'SAM-S24', 'brand' => 'Samsung',
                'family' => 'Téléphonie & Tablettes', 'sub' => 'Smartphones',
                'type' => ProductType::Serialized, 'unit' => 'pcs', 'model' => 'SM-S921B', 'color' => 'Noir Onyx',
                'cost' => 128000, 'price' => 154000,
                'desc' => 'Smartphone compact Galaxy AI Dynamic AMOLED 2X.',
                'variants' => [
                    ['name' => '8 Go / 128 Go · Noir Onyx', 'color' => 'Noir Onyx', 'size' => '128 Go'],
                    ['name' => '8 Go / 256 Go · Gris Marbre', 'sku' => 'SAM-S24-256-GRY', 'color' => 'Gris Marbre', 'size' => '256 Go', 'cost' => 142000, 'price' => 169000],
                ],
            ],
            [
                'name' => 'Samsung Galaxy S24 Ultra', 'sku' => 'SAM-S24U', 'brand' => 'Samsung',
                'family' => 'Téléphonie & Tablettes', 'sub' => 'Smartphones',
                'type' => ProductType::Serialized, 'unit' => 'pcs', 'model' => 'SM-S928B', 'color' => 'Gris Titane',
                'cost' => 195000, 'price' => 229000,
                'desc' => 'Flagship Samsung avec stylet S-Pen intégré et capteur 200 MP.',
                'variants' => [
                    ['name' => '12 Go / 256 Go · Gris Titane', 'color' => 'Gris Titane', 'size' => '256 Go'],
                    ['name' => '12 Go / 512 Go · Noir Titane', 'sku' => 'SAM-S24U-512', 'color' => 'Noir Titane', 'size' => '512 Go', 'cost' => 222000, 'price' => 259000],
                ],
            ],
            [
                'name' => 'Samsung Galaxy A55', 'sku' => 'SAM-A55', 'brand' => 'Samsung',
                'family' => 'Téléphonie & Tablettes', 'sub' => 'Smartphones',
                'type' => ProductType::Serialized, 'unit' => 'pcs', 'model' => 'SM-A556E', 'color' => 'Bleu Clair',
                'cost' => 68000, 'price' => 83500,
                'desc' => 'Milieu de gamme Samsung 5G étanche IP67 écran 120 Hz.',
                'variants' => [
                    ['name' => '8 Go / 128 Go · Bleu Clair', 'color' => 'Bleu Clair', 'size' => '128 Go'],
                    ['name' => '8 Go / 256 Go · Bleu Nuit', 'sku' => 'SAM-A55-256', 'color' => 'Bleu Nuit', 'size' => '256 Go', 'cost' => 76000, 'price' => 92500],
                ],
            ],
            [
                'name' => 'Samsung Galaxy A15', 'sku' => 'SAM-A15', 'brand' => 'Samsung',
                'family' => 'Téléphonie & Tablettes', 'sub' => 'Smartphones',
                'type' => ProductType::Serialized, 'unit' => 'pcs', 'model' => 'SM-A155F', 'color' => 'Noir',
                'cost' => 29500, 'price' => 36500,
                'desc' => 'Smartphone Super AMOLED 90 Hz batterie 5000 mAh.',
                'variants' => [
                    ['name' => '4 Go / 128 Go · Noir', 'color' => 'Noir', 'size' => '4/128 Go'],
                    ['name' => '6 Go / 128 Go · Bleu', 'sku' => 'SAM-A15-6-128', 'color' => 'Bleu', 'size' => '6/128 Go', 'cost' => 33000, 'price' => 40500],
                    ['name' => '8 Go / 256 Go · Jaune', 'sku' => 'SAM-A15-8-256', 'color' => 'Jaune', 'size' => '8/256 Go', 'cost' => 38500, 'price' => 46900],
                ],
            ],
            [
                'name' => 'Xiaomi Redmi Note 13', 'sku' => 'XIA-RN13', 'brand' => 'Xiaomi',
                'family' => 'Téléphonie & Tablettes', 'sub' => 'Smartphones',
                'type' => ProductType::Serialized, 'unit' => 'pcs', 'model' => '23129RAA4G', 'color' => 'Noir Minuit',
                'cost' => 34500, 'price' => 42500,
                'desc' => 'Smartphone AMOLED 120 Hz capteur 108 MP charge 33W.',
                'variants' => [
                    ['name' => '6 Go / 128 Go · Noir', 'color' => 'Noir Minuit', 'size' => '6/128 Go'],
                    ['name' => '8 Go / 256 Go · Vert Menthe', 'sku' => 'XIA-RN13-8-256', 'color' => 'Vert Menthe', 'size' => '8/256 Go', 'cost' => 39500, 'price' => 48500],
                ],
            ],
            [
                'name' => 'Xiaomi Redmi Note 13 Pro', 'sku' => 'XIA-RN13P', 'brand' => 'Xiaomi',
                'family' => 'Téléphonie & Tablettes', 'sub' => 'Smartphones',
                'type' => ProductType::Serialized, 'unit' => 'pcs', 'model' => '23117RA68G', 'color' => 'Violet Lavande',
                'cost' => 54000, 'price' => 66500,
                'desc' => 'Caméra 200 MP OIS et charge turbo 67W.',
                'variants' => [
                    ['name' => '8 Go / 256 Go · Violet', 'color' => 'Violet Lavande', 'size' => '8/256 Go'],
                    ['name' => '12 Go / 512 Go · Noir', 'sku' => 'XIA-RN13P-512', 'color' => 'Noir', 'size' => '12/512 Go', 'cost' => 64000, 'price' => 78000],
                ],
            ],
            [
                'name' => 'Xiaomi Redmi 13C', 'sku' => 'XIA-R13C', 'brand' => 'Xiaomi',
                'family' => 'Téléphonie & Tablettes', 'sub' => 'Smartphones',
                'type' => ProductType::Serialized, 'unit' => 'pcs', 'model' => '23108RN04Y', 'color' => 'Noir',
                'cost' => 23500, 'price' => 29500,
                'desc' => 'Entrée de gamme grand écran 6,74" 90 Hz.',
            ],

            // ── TÉLÉPHONIE & TABLETTES : Tablettes ──
            [
                'name' => 'Apple iPad 10e génération', 'sku' => 'APL-IPAD10', 'brand' => 'Apple',
                'family' => 'Téléphonie & Tablettes', 'sub' => 'Tablettes',
                'type' => ProductType::Serialized, 'unit' => 'pcs', 'model' => '10,9" Wi-Fi', 'color' => 'Argent',
                'cost' => 72000, 'price' => 88000,
                'desc' => 'Tablette iPad écran Liquid Retina 10,9 pouces USB-C.',
                'variants' => [
                    ['name' => '64 Go Wi-Fi · Argent', 'color' => 'Argent', 'size' => '64 Go'],
                    ['name' => '256 Go Wi-Fi · Bleu', 'sku' => 'APL-IPAD10-256', 'color' => 'Bleu', 'size' => '256 Go', 'cost' => 96000, 'price' => 116000],
                ],
            ],
            [
                'name' => 'Samsung Galaxy Tab A9+', 'sku' => 'SAM-TABA9P', 'brand' => 'Samsung',
                'family' => 'Téléphonie & Tablettes', 'sub' => 'Tablettes',
                'type' => ProductType::Serialized, 'unit' => 'pcs', 'model' => 'SM-X210 11"', 'color' => 'Graphite',
                'cost' => 38000, 'price' => 47500,
                'desc' => 'Tablette 11 pouces quad-speakers idéale entreprise et éducation.',
                'variants' => [
                    ['name' => '4 Go / 64 Go Wi-Fi', 'size' => '4/64 Go'],
                    ['name' => '8 Go / 128 Go Wi-Fi', 'sku' => 'SAM-TABA9P-128', 'size' => '8/128 Go', 'cost' => 46000, 'price' => 56500],
                ],
            ],
            [
                'name' => 'Xiaomi Redmi Pad SE', 'sku' => 'XIA-PADSE', 'brand' => 'Xiaomi',
                'family' => 'Téléphonie & Tablettes', 'sub' => 'Tablettes',
                'type' => ProductType::Serialized, 'unit' => 'pcs', 'model' => '11" FHD+', 'color' => 'Gris Graphite',
                'cost' => 33000, 'price' => 41500,
                'desc' => 'Tablette aluminium 11" batterie 8000 mAh.',
            ],

            // ── TÉLÉPHONIE & TABLETTES : Accessoires mobiles (Simple, pcs) ──
            [
                'name' => 'Apple AirPods Pro 2', 'sku' => 'APL-APP2', 'brand' => 'Apple',
                'family' => 'Téléphonie & Tablettes', 'sub' => 'Accessoires mobiles',
                'type' => ProductType::Serialized, 'unit' => 'pcs', 'model' => 'MTJV3 MagSafe USB-C', 'color' => 'Blanc',
                'cost' => 42000, 'price' => 52000,
                'desc' => 'Écouteurs sans fil réduction active du bruit boîtier USB-C.',
            ],
            [
                'name' => 'Samsung Galaxy Buds FE', 'sku' => 'SAM-BUDSFE', 'brand' => 'Samsung',
                'family' => 'Téléphonie & Tablettes', 'sub' => 'Accessoires mobiles',
                'type' => ProductType::Simple, 'unit' => 'pcs', 'model' => 'SM-R400N', 'color' => 'Graphite',
                'cost' => 13500, 'price' => 17900,
                'desc' => 'Écouteurs Bluetooth avec réduction active du bruit.',
                'variants' => [
                    ['name' => 'Graphite', 'color' => 'Graphite'],
                    ['name' => 'Blanc', 'sku' => 'SAM-BUDSFE-WHT', 'color' => 'Blanc'],
                ],
            ],
            [
                'name' => 'Chargeur rapide USB-C Apple 20W', 'sku' => 'APL-CHG20W', 'brand' => 'Apple',
                'family' => 'Téléphonie & Tablettes', 'sub' => 'Accessoires mobiles',
                'type' => ProductType::Simple, 'unit' => 'pcs', 'model' => 'MHJE3ZM/A', 'color' => 'Blanc',
                'cost' => 3600, 'price' => 5200,
                'desc' => 'Adaptateur secteur USB-C officiel 20W.',
            ],
            [
                'name' => 'Chargeur Super Fast Samsung', 'sku' => 'SAM-CHG', 'brand' => 'Samsung',
                'family' => 'Téléphonie & Tablettes', 'sub' => 'Accessoires mobiles',
                'type' => ProductType::Simple, 'unit' => 'pcs', 'model' => 'EP-T', 'color' => 'Noir',
                'cost' => 2800, 'price' => 4200,
                'desc' => 'Chargeur secteur Samsung USB-C Power Delivery PPS.',
                'variants' => [
                    ['name' => '25W USB-C · Noir', 'color' => 'Noir', 'size' => '25W', 'cost' => 2800, 'price' => 4200],
                    ['name' => '45W USB-C + Câble 5A · Noir', 'sku' => 'SAM-CHG-45W', 'color' => 'Noir', 'size' => '45W', 'cost' => 5800, 'price' => 8200],
                ],
            ],
            [
                'name' => 'Batterie externe Xiaomi Power Bank', 'sku' => 'XIA-PB', 'brand' => 'Xiaomi',
                'family' => 'Téléphonie & Tablettes', 'sub' => 'Accessoires mobiles',
                'type' => ProductType::Simple, 'unit' => 'pcs', 'model' => '22.5W Fast Charge', 'color' => 'Bleu Foncé',
                'cost' => 3800, 'price' => 5500,
                'desc' => 'Batterie externe aluminium charge bidirectionnelle USB-C.',
                'variants' => [
                    ['name' => '10 000 mAh · 22.5W', 'size' => '10 000 mAh', 'cost' => 3800, 'price' => 5500],
                    ['name' => '20 000 mAh · 33W', 'sku' => 'XIA-PB-20K', 'size' => '20 000 mAh', 'cost' => 6200, 'price' => 8800],
                ],
            ],
            [
                'name' => 'Casque audio Sony WH-CH520', 'sku' => 'SNY-CH520', 'brand' => 'Sony',
                'family' => 'Téléphonie & Tablettes', 'sub' => 'Accessoires mobiles',
                'type' => ProductType::Simple, 'unit' => 'pcs', 'model' => 'WH-CH520', 'color' => 'Noir',
                'cost' => 8900, 'price' => 12200,
                'desc' => 'Casque Bluetooth supra-auriculaire autonomie 50 heures.',
                'variants' => [
                    ['name' => 'Noir', 'color' => 'Noir'],
                    ['name' => 'Beige', 'sku' => 'SNY-CH520-BGE', 'color' => 'Beige'],
                    ['name' => 'Bleu', 'sku' => 'SNY-CH520-BLU', 'color' => 'Bleu'],
                ],
            ],
            [
                'name' => 'Câble de charge USB-C tressé', 'sku' => 'XIA-USBC-CBL', 'brand' => 'Xiaomi',
                'family' => 'Téléphonie & Tablettes', 'sub' => 'Accessoires mobiles',
                'type' => ProductType::Simple, 'unit' => 'pcs', 'model' => 'USB-C 60W', 'color' => 'Blanc',
                'cost' => 650, 'price' => 1200,
                'desc' => 'Câble USB-C vers USB-C charge rapide 60W.',
                'variants' => [
                    ['name' => '1 mètre · Blanc', 'color' => 'Blanc', 'size' => '1 m'],
                    ['name' => '2 mètres · Noir', 'sku' => 'XIA-USBC-2M', 'color' => 'Noir', 'size' => '2 m', 'cost' => 950, 'price' => 1650],
                ],
            ],

            // ── RÉSEAU & SÉCURITÉ ──
            [
                'name' => 'Routeur Wi-Fi 6 TP-Link Archer', 'sku' => 'TPL-AX', 'brand' => 'TP-Link',
                'family' => 'Réseau & Sécurité', 'sub' => 'Routeurs & Switchs',
                'type' => ProductType::Serialized, 'unit' => 'pcs', 'model' => 'Archer AX Series', 'color' => 'Noir',
                'cost' => 9200, 'price' => 12500,
                'desc' => 'Routeur Gigabit bi-bande Wi-Fi 6 MU-MIMO.',
                'variants' => [
                    ['name' => 'Archer AX12 · AX1500', 'size' => 'AX1500', 'cost' => 9200, 'price' => 12500],
                    ['name' => 'Archer AX53 · AX3000', 'sku' => 'TPL-AX53', 'size' => 'AX3000', 'cost' => 14500, 'price' => 18900],
                ],
            ],
            [
                'name' => 'Switch Gigabit métal TP-Link', 'sku' => 'TPL-SG', 'brand' => 'TP-Link',
                'family' => 'Réseau & Sécurité', 'sub' => 'Routeurs & Switchs',
                'type' => ProductType::Simple, 'unit' => 'pcs', 'model' => 'TL-SG10x', 'color' => 'Gris Acier',
                'cost' => 3400, 'price' => 4800,
                'desc' => 'Switch bureau boîtier métallique Gigabit Plug & Play.',
                'variants' => [
                    ['name' => '5 ports Gigabit (TL-SG105)', 'size' => '5 ports', 'cost' => 3400, 'price' => 4800],
                    ['name' => '8 ports Gigabit (TL-SG108)', 'sku' => 'TPL-SG108', 'size' => '8 ports', 'cost' => 4900, 'price' => 6800],
                    ['name' => '16 ports Gigabit (TL-SG1016D)', 'sku' => 'TPL-SG1016', 'size' => '16 ports', 'cost' => 12800, 'price' => 16900],
                ],
            ],
            [
                'name' => 'Point d’accès Wi-Fi Plafonnier Omada', 'sku' => 'TPL-EAP610', 'brand' => 'TP-Link',
                'family' => 'Réseau & Sécurité', 'sub' => 'Routeurs & Switchs',
                'type' => ProductType::Serialized, 'unit' => 'pcs', 'model' => 'EAP610 PoE+', 'color' => 'Blanc',
                'cost' => 17500, 'price' => 22900,
                'desc' => 'Borne Wi-Fi 6 professionnelle alimentation PoE+.',
            ],
            [
                'name' => 'Routeur 4G LTE Carte SIM TP-Link', 'sku' => 'TPL-MR6400', 'brand' => 'TP-Link',
                'family' => 'Réseau & Sécurité', 'sub' => 'Routeurs & Switchs',
                'type' => ProductType::Serialized, 'unit' => 'pcs', 'model' => 'TL-MR6400', 'color' => 'Noir',
                'cost' => 13200, 'price' => 17400,
                'desc' => 'Routeur 4G LTE 150 Mbps compatible tous opérateurs Algérie.',
            ],
            [
                'name' => 'Répéteur Wi-Fi Mesh TP-Link RE305', 'sku' => 'TPL-RE305', 'brand' => 'TP-Link',
                'family' => 'Réseau & Sécurité', 'sub' => 'Routeurs & Switchs',
                'type' => ProductType::Simple, 'unit' => 'pcs', 'model' => 'AC1200', 'color' => 'Blanc',
                'cost' => 5400, 'price' => 7600,
                'desc' => 'Amplificateur Wi-Fi bi-bande prise murale.',
            ],
            [
                'name' => 'Caméra IP Dôme Hikvision', 'sku' => 'HIK-DOME-IP', 'brand' => 'Hikvision',
                'family' => 'Réseau & Sécurité', 'sub' => 'Vidéosurveillance',
                'type' => ProductType::Serialized, 'unit' => 'pcs', 'model' => 'DS-2CD11x3G0E-I', 'color' => 'Blanc',
                'cost' => 8200, 'price' => 11400,
                'desc' => 'Caméra dôme IP PoE étanche IP67 vision nocturne IR 30m.',
                'variants' => [
                    ['name' => '2 MP (1080p) · Objectif 2.8 mm', 'size' => '2 MP', 'cost' => 8200, 'price' => 11400],
                    ['name' => '4 MP (2K) · Objectif 2.8 mm', 'sku' => 'HIK-DOME-4MP', 'size' => '4 MP', 'cost' => 11200, 'price' => 15200],
                ],
            ],
            [
                'name' => 'Caméra IP Tube Extérieure Hikvision', 'sku' => 'HIK-BULLET-IP', 'brand' => 'Hikvision',
                'family' => 'Réseau & Sécurité', 'sub' => 'Vidéosurveillance',
                'type' => ProductType::Serialized, 'unit' => 'pcs', 'model' => 'ColorVu PoE', 'color' => 'Blanc',
                'cost' => 11800, 'price' => 15900,
                'desc' => 'Caméra extérieure ColorVu vision couleur de nuit.',
                'variants' => [
                    ['name' => '4 MP ColorVu', 'size' => '4 MP'],
                    ['name' => '8 MP (4K) AcuSense', 'sku' => 'HIK-BULLET-8MP', 'size' => '8 MP', 'cost' => 21500, 'price' => 27900],
                ],
            ],
            [
                'name' => 'Enregistreur NVR PoE Hikvision', 'sku' => 'HIK-NVR', 'brand' => 'Hikvision',
                'family' => 'Réseau & Sécurité', 'sub' => 'Vidéosurveillance',
                'type' => ProductType::Serialized, 'unit' => 'pcs', 'model' => 'DS-76xxNI-Q1/P', 'color' => 'Noir',
                'cost' => 23500, 'price' => 30500,
                'desc' => 'Enregistreur vidéo réseau avec ports PoE intégrés.',
                'variants' => [
                    ['name' => '4 canaux PoE', 'size' => '4 canaux', 'cost' => 23500, 'price' => 30500],
                    ['name' => '8 canaux PoE', 'sku' => 'HIK-NVR-8CH', 'size' => '8 canaux', 'cost' => 31500, 'price' => 40500],
                    ['name' => '16 canaux PoE', 'sku' => 'HIK-NVR-16CH', 'size' => '16 canaux', 'cost' => 48000, 'price' => 61000],
                ],
            ],
            [
                'name' => 'Onduleur Line-Interactive APC Back-UPS', 'sku' => 'APC-BVX', 'brand' => 'APC',
                'family' => 'Réseau & Sécurité', 'sub' => 'Onduleurs & Énergie',
                'type' => ProductType::Serialized, 'unit' => 'pcs', 'model' => 'BVX AVR', 'color' => 'Noir',
                'cost' => 14500, 'price' => 19200,
                'desc' => 'Onduleur avec régulation automatique de tension (AVR).',
                'variants' => [
                    ['name' => '700 VA / 360 W', 'size' => '700 VA', 'cost' => 14500, 'price' => 19200],
                    ['name' => '1200 VA / 650 W', 'sku' => 'APC-BVX-1200', 'size' => '1200 VA', 'cost' => 24500, 'price' => 31900],
                    ['name' => '2200 VA / 1200 W', 'sku' => 'APC-BVX-2200', 'size' => '2200 VA', 'cost' => 43000, 'price' => 54900],
                ],
            ],
            [
                'name' => 'Multiprise parafoudre APC', 'sku' => 'APC-PM5', 'brand' => 'APC',
                'family' => 'Réseau & Sécurité', 'sub' => 'Onduleurs & Énergie',
                'type' => ProductType::Simple, 'unit' => 'pcs', 'model' => 'Essential SurgeArrest', 'color' => 'Blanc',
                'cost' => 3800, 'price' => 5400,
                'desc' => 'Bloc parafoudre 5 prises françaises protection surtension.',
            ],

            // ── IMPRESSION & BUREAUTIQUE ──
            [
                'name' => 'Imprimante Laser Monochrome Canon i-SENSYS', 'sku' => 'CAN-LBP6030', 'brand' => 'Canon',
                'family' => 'Impression & Bureautique', 'sub' => 'Imprimantes & Scanners',
                'type' => ProductType::Serialized, 'unit' => 'pcs', 'model' => 'LBP6030B', 'color' => 'Noir',
                'cost' => 28500, 'price' => 35900,
                'desc' => 'Imprimante laser compacte rapide pour comptoir et bureau.',
            ],
            [
                'name' => 'Multifonction Réservoir d’encre Epson EcoTank', 'sku' => 'EPS-L3250', 'brand' => 'Epson',
                'family' => 'Impression & Bureautique', 'sub' => 'Imprimantes & Scanners',
                'type' => ProductType::Serialized, 'unit' => 'pcs', 'model' => 'L3250 Wi-Fi', 'color' => 'Noir',
                'cost' => 39500, 'price' => 48500,
                'desc' => 'Multifonction 3-en-1 Wi-Fi à réservoirs rechargeables.',
            ],
            [
                'name' => 'Multifonction Laser HP LaserJet MFP', 'sku' => 'HP-M141W', 'brand' => 'HP',
                'family' => 'Impression & Bureautique', 'sub' => 'Imprimantes & Scanners',
                'type' => ProductType::Serialized, 'unit' => 'pcs', 'model' => 'M141w Wi-Fi', 'color' => 'Blanc',
                'cost' => 34000, 'price' => 42500,
                'desc' => 'Impression, copie et numérisation laser sans fil.',
            ],
            [
                'name' => 'Scanner de documents Canon CanoScan', 'sku' => 'CAN-LIDE300', 'brand' => 'Canon',
                'family' => 'Impression & Bureautique', 'sub' => 'Imprimantes & Scanners',
                'type' => ProductType::Serialized, 'unit' => 'pcs', 'model' => 'LiDE 300', 'color' => 'Noir',
                'cost' => 15500, 'price' => 20500,
                'desc' => 'Scanner à plat 2400 dpi auto-alimenté par USB.',
            ],
            [
                'name' => 'Bouteille d’encre Epson 103 EcoTank', 'sku' => 'EPS-INK103', 'brand' => 'Epson',
                'family' => 'Impression & Bureautique', 'sub' => 'Consommables & Toners',
                'type' => ProductType::Batch, 'unit' => 'pcs', 'model' => 'Série 103 65 ml', 'color' => 'Noir',
                'cost' => 1450, 'price' => 2200,
                'desc' => 'Flacon d’encre originale Epson 65 ml suivi par lot.',
                'variants' => [
                    ['name' => 'Noir (65 ml)', 'color' => 'Noir', 'size' => '65 ml'],
                    ['name' => 'Cyan (65 ml)', 'sku' => 'EPS-INK103-C', 'color' => 'Cyan', 'size' => '65 ml'],
                    ['name' => 'Magenta (65 ml)', 'sku' => 'EPS-INK103-M', 'color' => 'Magenta', 'size' => '65 ml'],
                    ['name' => 'Jaune (65 ml)', 'sku' => 'EPS-INK103-Y', 'color' => 'Jaune', 'size' => '65 ml'],
                ],
            ],
            [
                'name' => 'Toner Laser Canon 725', 'sku' => 'CAN-TON725', 'brand' => 'Canon',
                'family' => 'Impression & Bureautique', 'sub' => 'Consommables & Toners',
                'type' => ProductType::Batch, 'unit' => 'pcs', 'model' => 'CRG-725', 'color' => 'Noir',
                'cost' => 6800, 'price' => 9500,
                'desc' => 'Cartouche de toner noire 1600 pages pour LBP6030.',
            ],
            [
                'name' => 'Toner Laser HP 150A', 'sku' => 'HP-TON150A', 'brand' => 'HP',
                'family' => 'Impression & Bureautique', 'sub' => 'Consommables & Toners',
                'type' => ProductType::Batch, 'unit' => 'pcs', 'model' => 'W1500A', 'color' => 'Noir',
                'cost' => 8400, 'price' => 11500,
                'desc' => 'Toner original HP LaserJet noir.',
            ],
            [
                'name' => 'Carton de papier A4 (5 ramettes)', 'sku' => 'PAP-A4-BOX',
                'family' => 'Impression & Bureautique', 'sub' => 'Papeterie & Lots',
                'type' => ProductType::Batch, 'unit' => 'box', 'model' => '5 × 500 feuilles', 'color' => 'Blanc',
                'cost' => 3650, 'price' => 4600,
                'desc' => 'Carton de 5 ramettes A4 pour impression laser et jet d’encre.',
                'variants' => [
                    ['name' => '80 g/m² Standard (5×500)', 'size' => '80 g/m²', 'cost' => 3650, 'price' => 4600],
                    ['name' => '90 g/m² Extra Blanc (5×500)', 'sku' => 'PAP-A4-BOX-90G', 'size' => '90 g/m²', 'cost' => 4400, 'price' => 5600],
                ],
            ],
            [
                'name' => 'Boîte de rouleaux thermiques TPE / Caisse', 'sku' => 'PAP-THERM-BOX',
                'family' => 'Impression & Bureautique', 'sub' => 'Papeterie & Lots',
                'type' => ProductType::Batch, 'unit' => 'box', 'model' => 'Lot de 50 rouleaux', 'color' => 'Blanc',
                'cost' => 4200, 'price' => 5900,
                'desc' => 'Carton de bobines thermiques sans bisphénol A.',
                'variants' => [
                    ['name' => '57×40 mm (TPE bancaire · 50 rlx)', 'size' => '57×40 mm', 'cost' => 4200, 'price' => 5900],
                    ['name' => '80×80 mm (Imprimante ticket · 30 rlx)', 'sku' => 'PAP-THERM-80', 'size' => '80×80 mm', 'cost' => 6800, 'price' => 9200],
                ],
            ],
            [
                'name' => 'Boîte d’étiquettes autocollantes codes-barres', 'sku' => 'PAP-ETIQ-BOX',
                'family' => 'Impression & Bureautique', 'sub' => 'Papeterie & Lots',
                'type' => ProductType::Batch, 'unit' => 'box', 'model' => '10 rouleaux × 1000', 'color' => 'Blanc',
                'cost' => 3900, 'price' => 5500,
                'desc' => 'Étiquettes thermiques adhésives pour étiquetage stock.',
                'variants' => [
                    ['name' => '40 × 30 mm', 'size' => '40×30 mm'],
                    ['name' => '58 × 40 mm', 'sku' => 'PAP-ETIQ-58X40', 'size' => '58×40 mm', 'cost' => 4600, 'price' => 6500],
                ],
            ],
            [
                'name' => 'Boîte de stylos bille (50 pièces)', 'sku' => 'BUR-STYL-BOX',
                'family' => 'Impression & Bureautique', 'sub' => 'Papeterie & Lots',
                'type' => ProductType::Simple, 'unit' => 'box', 'model' => 'Pointe moyenne 1.0', 'color' => 'Bleu',
                'cost' => 950, 'price' => 1450,
                'desc' => 'Boîte économique de 50 stylos à bille.',
                'variants' => [
                    ['name' => 'Bleu (boîte de 50)', 'color' => 'Bleu'],
                    ['name' => 'Noir (boîte de 50)', 'sku' => 'BUR-STYL-BLK', 'color' => 'Noir'],
                ],
            ],
            [
                'name' => 'Lot de classeurs à levier A4 (10 pcs)', 'sku' => 'BUR-CLAS-BOX',
                'family' => 'Impression & Bureautique', 'sub' => 'Papeterie & Lots',
                'type' => ProductType::Simple, 'unit' => 'box', 'model' => 'Dos 8 cm', 'color' => 'Noir',
                'cost' => 2900, 'price' => 4100,
                'desc' => 'Carton de 10 classeurs d’archivage comptable.',
            ],

            // ── ÉLECTRICITÉ & CÂBLAGE : Câbles au mètre (Bulk, m, decimal!) ──
            [
                'name' => 'Câble électrique souple H07V-K', 'sku' => 'SCH-H07VK', 'brand' => 'Schneider',
                'family' => 'Électricité & Câblage', 'sub' => 'Câbles au mètre',
                'type' => ProductType::Bulk, 'unit' => 'm', 'model' => 'Cuivre monoconducteur', 'color' => 'Rouge',
                'cost' => 48, 'price' => 75,
                'desc' => 'Fil électrique souple vendu au mètre linéaire pour tableaux et gaines.',
                'variants' => [
                    ['name' => '1.5 mm² · Rouge', 'color' => 'Rouge', 'size' => '1.5 mm²', 'cost' => 48, 'price' => 75],
                    ['name' => '1.5 mm² · Bleu', 'sku' => 'SCH-H07VK-15-BLU', 'color' => 'Bleu', 'size' => '1.5 mm²', 'cost' => 48, 'price' => 75],
                    ['name' => '2.5 mm² · Rouge', 'sku' => 'SCH-H07VK-25-RED', 'color' => 'Rouge', 'size' => '2.5 mm²', 'cost' => 78, 'price' => 115],
                    ['name' => '2.5 mm² · Vert/Jaune (Terre)', 'sku' => 'SCH-H07VK-25-VJ', 'color' => 'Vert/Jaune', 'size' => '2.5 mm²', 'cost' => 78, 'price' => 115],
                ],
            ],
            [
                'name' => 'Câble électrique rigide U1000 R2V', 'sku' => 'LEG-R2V', 'brand' => 'Legrand',
                'family' => 'Électricité & Câblage', 'sub' => 'Câbles au mètre',
                'type' => ProductType::Bulk, 'unit' => 'm', 'model' => '3G Gainé Noir', 'color' => 'Noir',
                'cost' => 185, 'price' => 260,
                'desc' => 'Câble industriel double isolation vendu au mètre.',
                'variants' => [
                    ['name' => '3G 1.5 mm²', 'size' => '3G 1.5 mm²', 'cost' => 185, 'price' => 260],
                    ['name' => '3G 2.5 mm²', 'sku' => 'LEG-R2V-3G25', 'size' => '3G 2.5 mm²', 'cost' => 275, 'price' => 380],
                    ['name' => '3G 6 mm²', 'sku' => 'LEG-R2V-3G6', 'size' => '3G 6 mm²', 'cost' => 590, 'price' => 790],
                ],
            ],
            [
                'name' => 'Câble réseau Ethernet RJ45 Cat6 UTP', 'sku' => 'TPL-CAT6-M', 'brand' => 'TP-Link',
                'family' => 'Électricité & Câblage', 'sub' => 'Câbles au mètre',
                'type' => ProductType::Bulk, 'unit' => 'm', 'model' => 'Cat6 100% Cuivre', 'color' => 'Gris',
                'cost' => 65, 'price' => 100,
                'desc' => 'Câble réseau Catégorie 6 pur cuivre vendu à la coupe au mètre.',
            ],
            [
                'name' => 'Câble réseau Ethernet RJ45 Cat6A Blindé FTP', 'sku' => 'LEG-CAT6A-M', 'brand' => 'Legrand',
                'family' => 'Électricité & Câblage', 'sub' => 'Câbles au mètre',
                'type' => ProductType::Bulk, 'unit' => 'm', 'model' => 'Cat6A F/UTP 10G', 'color' => 'Bleu',
                'cost' => 115, 'price' => 170,
                'desc' => 'Câble réseau blindé 10 Gbps au mètre.',
            ],
            [
                'name' => 'Câble coaxial vidéosurveillance KX6 + Alim', 'sku' => 'HIK-KX6-M', 'brand' => 'Hikvision',
                'family' => 'Électricité & Câblage', 'sub' => 'Câbles au mètre',
                'type' => ProductType::Bulk, 'unit' => 'm', 'model' => 'KX6 + 2×0.75 mm²', 'color' => 'Vert',
                'cost' => 85, 'price' => 130,
                'desc' => 'Câble composite vidéo + alimentation pour caméras analogiques HD.',
            ],
            [
                'name' => 'Gaine annelée ICTA tire-fil', 'sku' => 'LEG-ICTA-M', 'brand' => 'Legrand',
                'family' => 'Électricité & Câblage', 'sub' => 'Câbles au mètre',
                'type' => ProductType::Bulk, 'unit' => 'm', 'model' => 'ICTA 3422', 'color' => 'Gris',
                'cost' => 35, 'price' => 60,
                'desc' => 'Conduit isolant cintrable vendu au mètre.',
                'variants' => [
                    ['name' => 'Diamètre 20 mm', 'size' => 'Ø 20 mm', 'cost' => 35, 'price' => 60],
                    ['name' => 'Diamètre 25 mm', 'sku' => 'LEG-ICTA-25', 'size' => 'Ø 25 mm', 'cost' => 48, 'price' => 80],
                ],
            ],
            [
                'name' => 'Goulotte de câblage PVC 2 mètres', 'sku' => 'LEG-DLP', 'brand' => 'Legrand',
                'family' => 'Électricité & Câblage', 'sub' => 'Câbles au mètre',
                'type' => ProductType::Bulk, 'unit' => 'm', 'model' => 'Moulure DLPlus', 'color' => 'Blanc',
                'cost' => 160, 'price' => 240,
                'desc' => 'Moulure et goulotte murale PVC avec couvercle.',
                'variants' => [
                    ['name' => '20 × 12.5 mm', 'size' => '20×12.5 mm', 'cost' => 160, 'price' => 240],
                    ['name' => '40 × 20 mm', 'sku' => 'LEG-DLP-40X20', 'size' => '40×20 mm', 'cost' => 280, 'price' => 410],
                ],
            ],
            [
                'name' => 'Ruban LED professionnel 24V', 'sku' => 'SCH-LED-STRIP', 'brand' => 'Schneider',
                'family' => 'Électricité & Câblage', 'sub' => 'Câbles au mètre',
                'type' => ProductType::Bulk, 'unit' => 'm', 'model' => 'COB IP20 12W/m', 'color' => 'Blanc Chaud',
                'cost' => 420, 'price' => 650,
                'desc' => 'Bandeau LED haute densité découpable au mètre.',
                'variants' => [
                    ['name' => 'Blanc Chaud (3000K)', 'color' => 'Blanc Chaud'],
                    ['name' => 'Blanc Neutre (4000K)', 'sku' => 'SCH-LED-4000K', 'color' => 'Blanc Neutre'],
                ],
            ],

            // ── ÉLECTRICITÉ & CÂBLAGE : Appareillage & Éclairage ──
            [
                'name' => 'Disjoncteur modulaire Schneider Acti9 iC60N', 'sku' => 'SCH-IC60N', 'brand' => 'Schneider',
                'family' => 'Électricité & Câblage', 'sub' => 'Appareillage électrique',
                'type' => ProductType::Simple, 'unit' => 'pcs', 'model' => 'Ph+N Courbe C', 'color' => 'Blanc',
                'cost' => 1150, 'price' => 1650,
                'desc' => 'Disjoncteur magnétothermique rail DIN.',
                'variants' => [
                    ['name' => '10A (Éclairage)', 'size' => '10A'],
                    ['name' => '16A (Prises)', 'sku' => 'SCH-IC60N-16A', 'size' => '16A'],
                    ['name' => '20A (Chauffage / Clim)', 'sku' => 'SCH-IC60N-20A', 'size' => '20A', 'cost' => 1250, 'price' => 1750],
                    ['name' => '32A (Plaque cuisson)', 'sku' => 'SCH-IC60N-32A', 'size' => '32A', 'cost' => 1450, 'price' => 2050],
                ],
            ],
            [
                'name' => 'Interrupteur différentiel Legrand DX3', 'sku' => 'LEG-DIFF-DX3', 'brand' => 'Legrand',
                'family' => 'Électricité & Câblage', 'sub' => 'Appareillage électrique',
                'type' => ProductType::Simple, 'unit' => 'pcs', 'model' => '30 mA Type AC', 'color' => 'Blanc',
                'cost' => 4800, 'price' => 6600,
                'desc' => 'Protection différentielle 30 mA bipolaire.',
                'variants' => [
                    ['name' => '40A · 30mA Type AC', 'size' => '40A'],
                    ['name' => '63A · 30mA Type A', 'sku' => 'LEG-DIFF-63A', 'size' => '63A', 'cost' => 6900, 'price' => 9400],
                ],
            ],
            [
                'name' => 'Prise murale 2P+T Legrand Niloé', 'sku' => 'LEG-NIL-PRISE', 'brand' => 'Legrand',
                'family' => 'Électricité & Câblage', 'sub' => 'Appareillage électrique',
                'type' => ProductType::Simple, 'unit' => 'pcs', 'model' => 'Niloé encastrable', 'color' => 'Blanc',
                'cost' => 480, 'price' => 750,
                'desc' => 'Prise de courant 16A affleurante avec plaque.',
                'variants' => [
                    ['name' => 'Blanc Pur', 'color' => 'Blanc'],
                    ['name' => 'Anthracite', 'sku' => 'LEG-NIL-PRISE-ANT', 'color' => 'Anthracite', 'cost' => 560, 'price' => 880],
                ],
            ],
            [
                'name' => 'Interrupteur Va-et-Vient Schneider Odace', 'sku' => 'SCH-ODA-VV', 'brand' => 'Schneider',
                'family' => 'Électricité & Câblage', 'sub' => 'Appareillage électrique',
                'type' => ProductType::Simple, 'unit' => 'pcs', 'model' => 'Odace 10A', 'color' => 'Blanc',
                'cost' => 450, 'price' => 720,
                'desc' => 'Interrupteur va-et-vient complet encastrable.',
            ],
            [
                'name' => 'Coffret électrique encastrable Legrand Practibox', 'sku' => 'LEG-COFFRET', 'brand' => 'Legrand',
                'family' => 'Électricité & Câblage', 'sub' => 'Appareillage électrique',
                'type' => ProductType::Simple, 'unit' => 'pcs', 'model' => 'Practibox S', 'color' => 'Blanc',
                'cost' => 3900, 'price' => 5400,
                'desc' => 'Tableau électrique avec porte blanche.',
                'variants' => [
                    ['name' => '1 rangée · 12 modules', 'size' => '12 modules', 'cost' => 3900, 'price' => 5400],
                    ['name' => '2 rangées · 24 modules', 'sku' => 'LEG-COFFRET-24', 'size' => '24 modules', 'cost' => 6200, 'price' => 8500],
                    ['name' => '3 rangées · 36 modules', 'sku' => 'LEG-COFFRET-36', 'size' => '36 modules', 'cost' => 8800, 'price' => 11900],
                ],
            ],
            [
                'name' => 'Boîte de 100 connecteurs RJ45 Cat6', 'sku' => 'LEG-RJ45-BOX', 'brand' => 'Legrand',
                'family' => 'Électricité & Câblage', 'sub' => 'Appareillage électrique',
                'type' => ProductType::Simple, 'unit' => 'box', 'model' => '8P8C Plaqué Or',
                'cost' => 1650, 'price' => 2500,
                'desc' => 'Boîte de 100 fiches RJ45 à sertir.',
            ],
            [
                'name' => 'Panneau LED faux-plafond 60×60', 'sku' => 'SCH-DALLE-60', 'brand' => 'Schneider',
                'family' => 'Électricité & Câblage', 'sub' => 'Éclairage LED',
                'type' => ProductType::Simple, 'unit' => 'pcs', 'model' => '40W 4000 lm', 'color' => 'Blanc Froid',
                'cost' => 2400, 'price' => 3500,
                'desc' => 'Dalle LED extra-plate pour bureaux et commerces.',
            ],
            [
                'name' => 'Projecteur LED extérieur étanche IP65', 'sku' => 'SCH-PROJ-LED', 'brand' => 'Schneider',
                'family' => 'Électricité & Câblage', 'sub' => 'Éclairage LED',
                'type' => ProductType::Simple, 'unit' => 'pcs', 'model' => 'Floodlight IP65', 'color' => 'Noir',
                'cost' => 2100, 'price' => 3200,
                'desc' => 'Projecteur extérieur aluminium verre trempé.',
                'variants' => [
                    ['name' => '50W · 6500K', 'size' => '50W', 'cost' => 2100, 'price' => 3200],
                    ['name' => '100W · 6500K', 'sku' => 'SCH-PROJ-100W', 'size' => '100W', 'cost' => 3800, 'price' => 5500],
                    ['name' => '200W · 6500K', 'sku' => 'SCH-PROJ-200W', 'size' => '200W', 'cost' => 6900, 'price' => 9600],
                ],
            ],
            [
                'name' => 'Pack de 10 ampoules LED E27', 'sku' => 'SCH-AMP-BOX', 'brand' => 'Schneider',
                'family' => 'Électricité & Câblage', 'sub' => 'Éclairage LED',
                'type' => ProductType::Simple, 'unit' => 'box', 'model' => '12W Culot E27', 'color' => 'Blanc Jour',
                'cost' => 1900, 'price' => 2900,
                'desc' => 'Boîte de 10 ampoules LED basse consommation.',
            ],

            // ── ÉLECTROMÉNAGER (Condor, Iris, Samsung, Bosch) ──
            [
                'name' => 'Réfrigérateur Combiné NoFrost Condor', 'sku' => 'CND-FRIGO', 'brand' => 'Condor',
                'family' => 'Électroménager', 'sub' => 'Gros électroménager',
                'type' => ProductType::Serialized, 'unit' => 'pcs', 'model' => 'CRF-NF', 'color' => 'Inox',
                'cost' => 86000, 'price' => 104000,
                'desc' => 'Réfrigérateur double porte NoFrost classe énergétique A++.',
                'variants' => [
                    ['name' => '360 Litres · Blanc', 'color' => 'Blanc', 'size' => '360 L', 'cost' => 79000, 'price' => 96000],
                    ['name' => '420 Litres · Inox', 'sku' => 'CND-FRIGO-420-INX', 'color' => 'Inox', 'size' => '420 L', 'cost' => 86000, 'price' => 104000],
                    ['name' => '510 Litres · Inox Noir', 'sku' => 'CND-FRIGO-510-BLK', 'color' => 'Noir Inox', 'size' => '510 L', 'cost' => 108000, 'price' => 129000],
                ],
            ],
            [
                'name' => 'Lave-linge Frontal Inverter Iris', 'sku' => 'IRS-LL-INV', 'brand' => 'Iris',
                'family' => 'Électroménager', 'sub' => 'Gros électroménager',
                'type' => ProductType::Serialized, 'unit' => 'pcs', 'model' => 'Direct Drive', 'color' => 'Gris Silver',
                'cost' => 58000, 'price' => 71500,
                'desc' => 'Machine à laver automatique moteur Inverter silencieux.',
                'variants' => [
                    ['name' => '7 kg · Blanc', 'color' => 'Blanc', 'size' => '7 kg', 'cost' => 52000, 'price' => 64000],
                    ['name' => '8 kg · Silver', 'sku' => 'IRS-LL-8KG', 'color' => 'Gris Silver', 'size' => '8 kg', 'cost' => 58000, 'price' => 71500],
                    ['name' => '10.5 kg · Anthracite', 'sku' => 'IRS-LL-10KG', 'color' => 'Anthracite', 'size' => '10.5 kg', 'cost' => 72000, 'price' => 88000],
                ],
            ],
            [
                'name' => 'Lave-vaisselle Bosch Série 4', 'sku' => 'BOS-LV-S4', 'brand' => 'Bosch',
                'family' => 'Électroménager', 'sub' => 'Gros électroménager',
                'type' => ProductType::Serialized, 'unit' => 'pcs', 'model' => 'SMS46', 'color' => 'Inox',
                'cost' => 98000, 'price' => 119000,
                'desc' => 'Lave-vaisselle 13 couverts EcoSilence Drive.',
            ],
            [
                'name' => 'Téléviseur Smart TV 4K Google TV Iris', 'sku' => 'IRS-TV-4K', 'brand' => 'Iris',
                'family' => 'Électroménager', 'sub' => 'Gros électroménager',
                'type' => ProductType::Serialized, 'unit' => 'pcs', 'model' => 'UHD Google TV', 'color' => 'Noir',
                'cost' => 48000, 'price' => 59500,
                'desc' => 'Téléviseur QLED/UHD Google TV officiel HDR10.',
                'variants' => [
                    ['name' => '43 pouces 4K', 'size' => '43"', 'cost' => 42000, 'price' => 52000],
                    ['name' => '50 pouces 4K', 'sku' => 'IRS-TV-50', 'size' => '50"', 'cost' => 48000, 'price' => 59500],
                    ['name' => '55 pouces QLED', 'sku' => 'IRS-TV-55Q', 'size' => '55"', 'cost' => 64000, 'price' => 78500],
                    ['name' => '65 pouces QLED', 'sku' => 'IRS-TV-65Q', 'size' => '65"', 'cost' => 86000, 'price' => 105000],
                ],
            ],
            [
                'name' => 'Cuisinière 5 feux Inox Condor', 'sku' => 'CND-CUIS-5F', 'brand' => 'Condor',
                'family' => 'Électroménager', 'sub' => 'Gros électroménager',
                'type' => ProductType::Serialized, 'unit' => 'pcs', 'model' => '90×60 Tournebroche', 'color' => 'Inox',
                'cost' => 59000, 'price' => 73000,
                'desc' => 'Cuisinière gaz 90 cm four ventilé et allumage automatique.',
            ],
            [
                'name' => 'Congélateur coffre horizontal Condor', 'sku' => 'CND-CONG-300', 'brand' => 'Condor',
                'family' => 'Électroménager', 'sub' => 'Gros électroménager',
                'type' => ProductType::Serialized, 'unit' => 'pcs', 'model' => 'CFH-300', 'color' => 'Blanc',
                'cost' => 44000, 'price' => 54500,
                'desc' => 'Congélateur coffre tropicalisé haute isolation.',
            ],
            [
                'name' => 'Four Micro-ondes Digital Condor', 'sku' => 'CND-MW25', 'brand' => 'Condor',
                'family' => 'Électroménager', 'sub' => 'Petit électroménager',
                'type' => ProductType::Simple, 'unit' => 'pcs', 'model' => 'CMW-25L Grill', 'color' => 'Noir Miroir',
                'cost' => 14500, 'price' => 18900,
                'desc' => 'Micro-ondes 25 litres avec fonction grill.',
            ],
            [
                'name' => 'Aspirateur sans sac Bosch Série 2', 'sku' => 'BOS-ASP-BGC', 'brand' => 'Bosch',
                'family' => 'Électroménager', 'sub' => 'Petit électroménager',
                'type' => ProductType::Simple, 'unit' => 'pcs', 'model' => 'BGC05AAA1', 'color' => 'Rouge',
                'cost' => 18500, 'price' => 23900,
                'desc' => 'Aspirateur traîneau filtre HEPA lavable.',
            ],
            [
                'name' => 'Machine à café Expresso Delonghi / Bosch', 'sku' => 'BOS-CAFE-TAS', 'brand' => 'Bosch',
                'family' => 'Électroménager', 'sub' => 'Petit électroménager',
                'type' => ProductType::Simple, 'unit' => 'pcs', 'model' => '15 Bars', 'color' => 'Noir',
                'cost' => 16000, 'price' => 21500,
                'desc' => 'Machine à café expresso pour salle de pause bureau.',
            ],
            [
                'name' => 'Fontaine à eau chaude / froide Condor', 'sku' => 'CND-FONT-EAU', 'brand' => 'Condor',
                'family' => 'Électroménager', 'sub' => 'Petit électroménager',
                'type' => ProductType::Simple, 'unit' => 'pcs', 'model' => ' Distributeur Bureau', 'color' => 'Blanc',
                'cost' => 19500, 'price' => 25000,
                'desc' => 'Distributeur d’eau fraîche et chaude avec compartiment rangement.',
            ],
            [
                'name' => 'Bouilloire électrique Inox 1,7 L', 'sku' => 'BOS-BOUIL', 'brand' => 'Bosch',
                'family' => 'Électroménager', 'sub' => 'Petit électroménager',
                'type' => ProductType::Simple, 'unit' => 'pcs', 'model' => 'TWK7203 2200W', 'color' => 'Inox',
                'cost' => 5800, 'price' => 8200,
                'desc' => 'Bouilloire sans fil arrêt automatique.',
            ],
            [
                'name' => 'Friteuse sans huile Air Fryer Xiaomi', 'sku' => 'XIA-AIRFRY', 'brand' => 'Xiaomi',
                'family' => 'Électroménager', 'sub' => 'Petit électroménager',
                'type' => ProductType::Simple, 'unit' => 'pcs', 'model' => 'Smart Air Fryer', 'color' => 'Blanc',
                'cost' => 15500, 'price' => 20500,
                'desc' => 'Friteuse à air chaud connectée OLED.',
                'variants' => [
                    ['name' => '4 Litres · Blanc', 'color' => 'Blanc', 'size' => '4 L'],
                    ['name' => '6,5 Litres · Noir', 'sku' => 'XIA-AIRFRY-65L', 'color' => 'Noir', 'size' => '6,5 L', 'cost' => 20500, 'price' => 26900],
                ],
            ],
            [
                'name' => 'Climatiseur Inverter Tropicalisé Condor', 'sku' => 'CND-CLIM', 'brand' => 'Condor',
                'family' => 'Électroménager', 'sub' => 'Climatisation & Chauffage',
                'type' => ProductType::Serialized, 'unit' => 'pcs', 'model' => 'Crown T3 R410A', 'color' => 'Blanc',
                'cost' => 64000, 'price' => 78500,
                'desc' => 'Climatiseur split Inverter compresseur T3 spécial grand sud & été.',
                'variants' => [
                    ['name' => '9 000 BTU Inverter', 'size' => '9 000 BTU', 'cost' => 56000, 'price' => 69000],
                    ['name' => '12 000 BTU Inverter', 'sku' => 'CND-CLIM-12K', 'size' => '12 000 BTU', 'cost' => 64000, 'price' => 78500],
                    ['name' => '18 000 BTU Inverter', 'sku' => 'CND-CLIM-18K', 'size' => '18 000 BTU', 'cost' => 92000, 'price' => 112000],
                    ['name' => '24 000 BTU Inverter', 'sku' => 'CND-CLIM-24K', 'size' => '24 000 BTU', 'cost' => 118000, 'price' => 142000],
                ],
            ],
            [
                'name' => 'Radiateur gaz butane / naturel Condor', 'sku' => 'CND-CHAUF-GAZ', 'brand' => 'Condor',
                'family' => 'Électroménager', 'sub' => 'Climatisation & Chauffage',
                'type' => ProductType::Serialized, 'unit' => 'pcs', 'model' => 'Ventouse Sécurité', 'color' => 'Beige',
                'cost' => 26000, 'price' => 33500,
                'desc' => 'Chauffage à gaz avec thermocouple et sécurité oxygène.',
                'variants' => [
                    ['name' => '9 kW', 'size' => '9 kW'],
                    ['name' => '12 kW', 'sku' => 'CND-CHAUF-12KW', 'size' => '12 kW', 'cost' => 31000, 'price' => 39500],
                ],
            ],
            [
                'name' => 'Chauffe-bain à gaz 11 Litres Bosch', 'sku' => 'BOS-CHAUFF-11L', 'brand' => 'Bosch',
                'family' => 'Électroménager', 'sub' => 'Climatisation & Chauffage',
                'type' => ProductType::Serialized, 'unit' => 'pcs', 'model' => 'Therm 4000 O', 'color' => 'Blanc',
                'cost' => 31500, 'price' => 39900,
                'desc' => 'Chauffe-eau gaz instantané allumage piézo/piles.',
            ],

            // ── CONSOMMABLES & FLUIDES (Bulk / Batch in L and kg!) ──
            [
                'name' => 'Alcool isopropylique nettoyage électronique', 'sku' => 'CHM-IPA-L',
                'family' => 'Consommables & Fluides', 'sub' => 'Fluides & Bidons',
                'type' => ProductType::Batch, 'unit' => 'L', 'model' => 'Pureté 99.9%',
                'cost' => 950, 'price' => 1500,
                'desc' => 'Alcool technique pur au litre pour nettoyage cartes mères et optiques.',
                'variants' => [
                    ['name' => 'Flacon 1 Litre', 'size' => '1 L', 'cost' => 950, 'price' => 1500],
                    ['name' => 'Bidon 5 Litres', 'sku' => 'CHM-IPA-5L', 'size' => '5 L', 'cost' => 4200, 'price' => 6200],
                ],
            ],
            [
                'name' => 'Eau déminéralisée batteries & onduleurs', 'sku' => 'CHM-EAUDEM-L',
                'family' => 'Consommables & Fluides', 'sub' => 'Fluides & Bidons',
                'type' => ProductType::Bulk, 'unit' => 'L', 'model' => 'Qualité Technique',
                'cost' => 60, 'price' => 110,
                'desc' => 'Eau distillée vendue au litre pour maintenance industrielle.',
            ],
            [
                'name' => 'Détergent neutre multi-surfaces professionnel', 'sku' => 'ENT-DET-L',
                'family' => 'Consommables & Fluides', 'sub' => 'Fluides & Bidons',
                'type' => ProductType::Batch, 'unit' => 'L', 'model' => 'Parfum Pin',
                'cost' => 190, 'price' => 320,
                'desc' => 'Liquide nettoyant concentré vendu au litre avec suivi de lot.',
            ],
            [
                'name' => 'Gel hydroalcoolique désinfectant', 'sku' => 'ENT-GEL-L',
                'family' => 'Consommables & Fluides', 'sub' => 'Fluides & Bidons',
                'type' => ProductType::Batch, 'unit' => 'L', 'model' => ' Norme EN 14476',
                'cost' => 480, 'price' => 780,
                'desc' => 'Solution hydroalcoolique avec date de péremption (FEFO).',
            ],
            [
                'name' => 'Huile lubrifiante groupe électrogène 15W40', 'sku' => 'FLU-HUILE-15W40',
                'family' => 'Consommables & Fluides', 'sub' => 'Fluides & Bidons',
                'type' => ProductType::Bulk, 'unit' => 'L', 'model' => 'Diesel / Essence',
                'cost' => 680, 'price' => 980,
                'desc' => 'Huile moteur vendue au litre pour groupes de secours.',
            ],
            [
                'name' => 'Liquide de refroidissement groupe électrogène', 'sku' => 'FLU-COOLANT-L',
                'family' => 'Consommables & Fluides', 'sub' => 'Fluides & Bidons',
                'type' => ProductType::Bulk, 'unit' => 'L', 'model' => 'Organique -25°C', 'color' => 'Rose',
                'cost' => 240, 'price' => 420,
                'desc' => 'Liquide antigel anticorrosion vendu au litre.',
            ],
            [
                'name' => 'Soudure étain électronique sans plomb', 'sku' => 'ATEL-ETAIN-KG',
                'family' => 'Consommables & Fluides', 'sub' => 'Produits en vrac & Poids',
                'type' => ProductType::Bulk, 'unit' => 'kg', 'model' => 'Fil 0.8 mm Flux 2%',
                'cost' => 6800, 'price' => 9500,
                'desc' => 'Fil de soudure atelier réparation vendu au kilogramme.',
            ],
            [
                'name' => 'Granulés absorbants industriels atelier', 'sku' => 'ATEL-ABSORB-KG',
                'family' => 'Consommables & Fluides', 'sub' => 'Produits en vrac & Poids',
                'type' => ProductType::Bulk, 'unit' => 'kg', 'model' => 'Minéral Sépiolite',
                'cost' => 140, 'price' => 240,
                'desc' => 'Absorbant huiles et hydrocarbures vendu au kg.',
            ],
            [
                'name' => 'Plâtre de scellement prise rapide électricien', 'sku' => 'ELEC-PLATRE-KG',
                'family' => 'Consommables & Fluides', 'sub' => 'Produits en vrac & Poids',
                'type' => ProductType::Bulk, 'unit' => 'kg', 'model' => 'Scellement boîtiers', 'color' => 'Blanc',
                'cost' => 45, 'price' => 85,
                'desc' => 'Plâtre rapide pour encastrement de boîtes électriques, au kg.',
            ],
            [
                'name' => 'Colliers de serrage Rilsan au poids', 'sku' => 'ELEC-COL-KG', 'brand' => 'Legrand',
                'family' => 'Consommables & Fluides', 'sub' => 'Produits en vrac & Poids',
                'type' => ProductType::Bulk, 'unit' => 'kg', 'model' => 'Polyamide UV Noir', 'color' => 'Noir',
                'cost' => 1600, 'price' => 2400,
                'desc' => 'Colliers de câblage nylon vendus en vrac au kg.',
            ],
            [
                'name' => 'Café en grains Arabica / Robusta Pause Bureau', 'sku' => 'CONS-CAFE-KG',
                'family' => 'Consommables & Fluides', 'sub' => 'Produits en vrac & Poids',
                'type' => ProductType::Batch, 'unit' => 'kg', 'model' => 'Torréfaction Artisanale',
                'cost' => 2100, 'price' => 2950,
                'desc' => 'Café en grains suivi par lot et date d’expiration (FEFO).',
            ],
            [
                'name' => 'Chiffons microfibres industriels au poids', 'sku' => 'ENT-MICRO-KG',
                'family' => 'Consommables & Fluides', 'sub' => 'Produits en vrac & Poids',
                'type' => ProductType::Bulk, 'unit' => 'kg', 'model' => 'Non pelucheux',
                'cost' => 1100, 'price' => 1750,
                'desc' => 'Lot de chiffons d’essuyage atelier au kilogramme.',
            ],

            // ── OUTILLAGE & COMPLÉMENTS (pour atteindre exactement 109 produits variés) ──
            [
                'name' => 'Perceuse-visseuse sans fil Bosch Professional', 'sku' => 'BOS-GSR18V', 'brand' => 'Bosch',
                'family' => 'Électricité & Câblage', 'sub' => 'Appareillage électrique',
                'type' => ProductType::Serialized, 'unit' => 'pcs', 'model' => 'GSR 18V-50 Brushless', 'color' => 'Bleu',
                'cost' => 29500, 'price' => 37900,
                'desc' => 'Perceuse 18V Brushless coffret L-BOXX avec 2 batteries.',
            ],
            [
                'name' => 'Perforateur burineur SDS-Plus Bosch', 'sku' => 'BOS-GBH226', 'brand' => 'Bosch',
                'family' => 'Électricité & Câblage', 'sub' => 'Appareillage électrique',
                'type' => ProductType::Serialized, 'unit' => 'pcs', 'model' => 'GBH 2-26 DRE 800W', 'color' => 'Bleu',
                'cost' => 27000, 'price' => 34500,
                'desc' => 'Perforateur filaire 2.7 Joules pour passage de câbles.',
            ],
            [
                'name' => 'Télémètre laser Bosch GLM 50-27', 'sku' => 'BOS-GLM50', 'brand' => 'Bosch',
                'family' => 'Électricité & Câblage', 'sub' => 'Appareillage électrique',
                'type' => ProductType::Serialized, 'unit' => 'pcs', 'model' => 'GLM 50-27 CG', 'color' => 'Bleu',
                'cost' => 21000, 'price' => 27500,
                'desc' => 'Télémètre laser vert portée 50m antichoc IP65.',
            ],
            [
                'name' => 'Pince à sertir RJ45 / RJ11 Pro', 'sku' => 'OUT-SERT-RJ45', 'brand' => 'Legrand',
                'family' => 'Électricité & Câblage', 'sub' => 'Appareillage électrique',
                'type' => ProductType::Simple, 'unit' => 'pcs', 'model' => 'Acier trempé à cliquet',
                'cost' => 2400, 'price' => 3600,
                'desc' => 'Pince de sertissage connecteurs réseau avec coupe-câble.',
            ],
            [
                'name' => 'Testeur de câbles réseau RJ45 / Coaxial', 'sku' => 'OUT-TEST-LAN', 'brand' => 'TP-Link',
                'family' => 'Réseau & Sécurité', 'sub' => 'Routeurs & Switchs',
                'type' => ProductType::Simple, 'unit' => 'pcs', 'model' => 'Master + Remote',
                'cost' => 1600, 'price' => 2600,
                'desc' => 'Testeur de continuité paires torsadées RJ45.',
            ],
            [
                'name' => 'Baie de brassage murale 19 pouces', 'sku' => 'NET-RACK-19', 'brand' => 'Legrand',
                'family' => 'Réseau & Sécurité', 'sub' => 'Routeurs & Switchs',
                'type' => ProductType::Simple, 'unit' => 'pcs', 'model' => 'Porte vitrée serrure', 'color' => 'Noir',
                'cost' => 16500, 'price' => 22500,
                'desc' => 'Coffret mural 19" pour switch, NVR et bandeau de brassage.',
                'variants' => [
                    ['name' => '6U · Profondeur 450 mm', 'size' => '6U', 'cost' => 16500, 'price' => 22500],
                    ['name' => '9U · Profondeur 450 mm', 'sku' => 'NET-RACK-9U', 'size' => '9U', 'cost' => 21500, 'price' => 28900],
                    ['name' => '12U · Profondeur 600 mm', 'sku' => 'NET-RACK-12U', 'size' => '12U', 'cost' => 28500, 'price' => 37500],
                ],
            ],
            [
                'name' => 'Panneau de brassage 24 ports Cat6', 'sku' => 'NET-PATCH-24', 'brand' => 'Legrand',
                'family' => 'Réseau & Sécurité', 'sub' => 'Routeurs & Switchs',
                'type' => ProductType::Simple, 'unit' => 'pcs', 'model' => '19" 1U UTP', 'color' => 'Noir',
                'cost' => 6800, 'price' => 9500,
                'desc' => 'Bandeau de brassage 1U équipé 24 ports RJ45 Cat6.',
            ],
            [
                'name' => 'Bandeau électrique PDU Rack 19"', 'sku' => 'APC-PDU-8P', 'brand' => 'APC',
                'family' => 'Réseau & Sécurité', 'sub' => 'Onduleurs & Énergie',
                'type' => ProductType::Simple, 'unit' => 'pcs', 'model' => '1U 8 prises 16A', 'color' => 'Noir',
                'cost' => 5400, 'price' => 7600,
                'desc' => 'Multiprise rackable aluminium avec interrupteur lumineux.',
            ],
            [
                'name' => 'Batterie plomb étanche Onduleur / Alarme 12V', 'sku' => 'APC-BAT-12V', 'brand' => 'APC',
                'family' => 'Réseau & Sécurité', 'sub' => 'Onduleurs & Énergie',
                'type' => ProductType::Batch, 'unit' => 'pcs', 'model' => 'AGM VRLA 12V', 'color' => 'Noir',
                'cost' => 3100, 'price' => 4500,
                'desc' => 'Batterie de remplacement AGM suivie par lot de fabrication.',
                'variants' => [
                    ['name' => '12V · 7 Ah', 'size' => '7 Ah', 'cost' => 3100, 'price' => 4500],
                    ['name' => '12V · 9 Ah', 'sku' => 'APC-BAT-9AH', 'size' => '9 Ah', 'cost' => 3900, 'price' => 5600],
                    ['name' => '12V · 18 Ah', 'sku' => 'APC-BAT-18AH', 'size' => '18 Ah', 'cost' => 7800, 'price' => 10800],
                ],
            ],
            [
                'name' => 'Cordon de brassage RJ45 Cat6 moulé', 'sku' => 'TPL-PATCH', 'brand' => 'TP-Link',
                'family' => 'Réseau & Sécurité', 'sub' => 'Routeurs & Switchs',
                'type' => ProductType::Simple, 'unit' => 'pcs', 'model' => 'UTP Souple', 'color' => 'Bleu',
                'cost' => 220, 'price' => 400,
                'desc' => 'Câble patch RJ45 prêt à brancher.',
                'variants' => [
                    ['name' => '0,5 mètre · Bleu', 'color' => 'Bleu', 'size' => '0.5 m', 'cost' => 180, 'price' => 350],
                    ['name' => '1 mètre · Bleu', 'sku' => 'TPL-PATCH-1M', 'color' => 'Bleu', 'size' => '1 m', 'cost' => 220, 'price' => 400],
                    ['name' => '3 mètres · Gris', 'sku' => 'TPL-PATCH-3M', 'color' => 'Gris', 'size' => '3 m', 'cost' => 380, 'price' => 650],
                ],
            ],
            [
                'name' => 'Lecteur code-barres laser USB sur pied', 'sku' => 'POS-SCAN-1D2D',
                'family' => 'Impression & Bureautique', 'sub' => 'Imprimantes & Scanners',
                'type' => ProductType::Serialized, 'unit' => 'pcs', 'model' => 'Imager 2D EAN13/QR', 'color' => 'Noir',
                'cost' => 6800, 'price' => 9800,
                'desc' => 'Douchette code-barres USB mode clavier automatique avec support.',
            ],
            [
                'name' => 'Imprimante tickets thermique 80 mm USB/LAN', 'sku' => 'POS-PRN-80', 'brand' => 'Epson',
                'family' => 'Impression & Bureautique', 'sub' => 'Imprimantes & Scanners',
                'type' => ProductType::Serialized, 'unit' => 'pcs', 'model' => 'TM-T20III', 'color' => 'Noir',
                'cost' => 24000, 'price' => 31500,
                'desc' => 'Imprimante caisse thermique massicot automatique.',
            ],
            [
                'name' => 'Imprimante étiquettes codes-barres thermique', 'sku' => 'POS-LBL-PRN',
                'family' => 'Impression & Bureautique', 'sub' => 'Imprimantes & Scanners',
                'type' => ProductType::Serialized, 'unit' => 'pcs', 'model' => 'Direct Thermal 203 dpi', 'color' => 'Noir',
                'cost' => 17500, 'price' => 23500,
                'desc' => 'Imprimante d’étiquettes EAN-13 et Code 128 pour gestion de stock.',
            ],
            [
                'name' => 'Tiroir-caisse métallique RJ11', 'sku' => 'POS-DRAWER-41',
                'family' => 'Impression & Bureautique', 'sub' => 'Imprimantes & Scanners',
                'type' => ProductType::Simple, 'unit' => 'pcs', 'model' => '41×42 cm 5 Billets', 'color' => 'Noir',
                'cost' => 7200, 'price' => 10200,
                'desc' => 'Tiroir-caisse robuste ouverture automatique RJ11 et clé.',
            ],
            [
                'name' => 'Compteuse de billets DZD détection UV/MG', 'sku' => 'POS-COUNT-DZD',
                'family' => 'Impression & Bureautique', 'sub' => 'Imprimantes & Scanners',
                'type' => ProductType::Serialized, 'unit' => 'pcs', 'model' => '1000 billets/min', 'color' => 'Blanc/Noir',
                'cost' => 18500, 'price' => 24900,
                'desc' => 'Compteuse de billets compatible coupures DZD 200 à 2000 DA.',
            ],
            [
                'name' => 'Carte mémoire MicroSDXC Kingston Canvas Select', 'sku' => 'KNG-MSD', 'brand' => 'Kingston',
                'family' => 'Informatique', 'sub' => 'Composants & Stockage',
                'type' => ProductType::Simple, 'unit' => 'pcs', 'model' => 'A1 Class 10', 'color' => 'Noir',
                'cost' => 1100, 'price' => 1750,
                'desc' => 'Carte MicroSD avec adaptateur SD pour smartphones et caméras.',
                'variants' => [
                    ['name' => '64 Go', 'size' => '64 Go', 'cost' => 1100, 'price' => 1750],
                    ['name' => '128 Go', 'sku' => 'KNG-MSD-128', 'size' => '128 Go', 'cost' => 1950, 'price' => 2900],
                ],
            ],
            [
                'name' => 'Support mural TV articulé acier', 'sku' => 'IRS-SUP-TV', 'brand' => 'Iris',
                'family' => 'Électroménager', 'sub' => 'Gros électroménager',
                'type' => ProductType::Simple, 'unit' => 'pcs', 'model' => 'VESA Orientable', 'color' => 'Noir',
                'cost' => 2200, 'price' => 3500,
                'desc' => 'Support mural double bras pour téléviseurs.',
                'variants' => [
                    ['name' => '32" à 55" (max 35 kg)', 'size' => '32-55"'],
                    ['name' => '43" à 75" (max 50 kg)', 'sku' => 'IRS-SUP-TV-75', 'size' => '43-75"', 'cost' => 3800, 'price' => 5600],
                ],
            ],
            [
                'name' => 'Stabilisateur de tension automatique 5000 VA', 'sku' => 'APC-AVR-5K', 'brand' => 'APC',
                'family' => 'Réseau & Sécurité', 'sub' => 'Onduleurs & Énergie',
                'type' => ProductType::Serialized, 'unit' => 'pcs', 'model' => 'Servo-Moteur 5 kVA', 'color' => 'Gris',
                'cost' => 21000, 'price' => 27500,
                'desc' => 'Régulateur de tension monophasé protection électroménager et IT.',
            ],
            [
                'name' => 'Câble HDMI 2.1 Ultra High Speed 8K', 'sku' => 'SNY-HDMI21', 'brand' => 'Sony',
                'family' => 'Informatique', 'sub' => 'Périphériques',
                'type' => ProductType::Simple, 'unit' => 'pcs', 'model' => '48 Gbps Tressé', 'color' => 'Noir',
                'cost' => 1200, 'price' => 1950,
                'desc' => 'Câble HDMI 4K 120Hz / 8K connecteurs plaqués or.',
                'variants' => [
                    ['name' => '1,5 mètre', 'size' => '1,5 m', 'cost' => 1200, 'price' => 1950],
                    ['name' => '3 mètres', 'sku' => 'SNY-HDMI21-3M', 'size' => '3 m', 'cost' => 1850, 'price' => 2800],
                    ['name' => '5 mètres', 'sku' => 'SNY-HDMI21-5M', 'size' => '5 m', 'cost' => 2700, 'price' => 3900],
                ],
            ],
            [
                'name' => 'Refroidisseur ventilé PC Portable', 'sku' => 'ASU-COOLPAD', 'brand' => 'Asus',
                'family' => 'Informatique', 'sub' => 'Périphériques',
                'type' => ProductType::Simple, 'unit' => 'pcs', 'model' => 'Dual Fan 17"', 'color' => 'Noir',
                'cost' => 2400, 'price' => 3600,
                'desc' => 'Support refroidisseur inclinable 2 ports USB.',
            ],
            [
                'name' => 'Pâte thermique processeur haute conductivité', 'sku' => 'ATEL-PATE-TH',
                'family' => 'Informatique', 'sub' => 'Composants & Stockage',
                'type' => ProductType::Batch, 'unit' => 'pcs', 'model' => 'Seringue 4g', 'color' => 'Gris',
                'cost' => 650, 'price' => 1200,
                'desc' => 'Pâte thermique atelier maintenance CPU/GPU.',
            ],
            [
                'name' => 'Bombe à air sec dépoussiérant 400 ml', 'sku' => 'ATEL-AIRSEC',
                'family' => 'Informatique', 'sub' => 'Composants & Stockage',
                'type' => ProductType::Batch, 'unit' => 'pcs', 'model' => 'Aérosol 400 ml',
                'cost' => 580, 'price' => 950,
                'desc' => 'Gaz dépoussiérant sec ininflammable pour claviers et PC.',
            ],
            [
                'name' => 'Alimentation PC ATX Certifiée 80+ Bronze', 'sku' => 'ASU-PSU-ATX', 'brand' => 'Asus',
                'family' => 'Informatique', 'sub' => 'Composants & Stockage',
                'type' => ProductType::Serialized, 'unit' => 'pcs', 'model' => 'TUF Gaming Bronze', 'color' => 'Noir',
                'cost' => 11200, 'price' => 14800,
                'desc' => 'Bloc d’alimentation ATX câbles gainés.',
                'variants' => [
                    ['name' => '550W 80+ Bronze', 'size' => '550W', 'cost' => 11200, 'price' => 14800],
                    ['name' => '650W 80+ Bronze', 'sku' => 'ASU-PSU-650W', 'size' => '650W', 'cost' => 13500, 'price' => 17600],
                    ['name' => '750W 80+ Gold', 'sku' => 'ASU-PSU-750G', 'size' => '750W', 'cost' => 18900, 'price' => 24200],
                ],
            ],
            [
                'name' => 'Carte réseau PCIe Wi-Fi 6 + Bluetooth 5.2', 'sku' => 'TPL-TX55E', 'brand' => 'TP-Link',
                'family' => 'Informatique', 'sub' => 'Composants & Stockage',
                'type' => ProductType::Simple, 'unit' => 'pcs', 'model' => 'Archer TX55E AX3000',
                'cost' => 6400, 'price' => 8900,
                'desc' => 'Carte PCI-Express Wi-Fi 6 avec antennes externes.',
            ],
            [
                'name' => 'Clé USB Wi-Fi Nano AC600', 'sku' => 'TPL-T2U-NANO', 'brand' => 'TP-Link',
                'family' => 'Informatique', 'sub' => 'Périphériques',
                'type' => ProductType::Simple, 'unit' => 'pcs', 'model' => 'Archer T2U Nano', 'color' => 'Noir',
                'cost' => 1950, 'price' => 2900,
                'desc' => 'Mini adaptateur USB Wi-Fi bi-bande.',
            ],
            [
                'name' => 'Téléphone IP Entreprise PoE', 'sku' => 'NET-VOIP-PRO',
                'family' => 'Réseau & Sécurité', 'sub' => 'Routeurs & Switchs',
                'type' => ProductType::Serialized, 'unit' => 'pcs', 'model' => 'SIP 4 Comptes HD', 'color' => 'Noir',
                'cost' => 11000, 'price' => 14900,
                'desc' => 'Poste téléphonique VoIP écran rétroéclairé double port Ethernet.',
            ],
            [
                'name' => 'Interphone vidéo couleur mains-libres', 'sku' => 'HIK-VISIO-KIT', 'brand' => 'Hikvision',
                'family' => 'Réseau & Sécurité', 'sub' => 'Vidéosurveillance',
                'type' => ProductType::Serialized, 'unit' => 'pcs', 'model' => 'Kit IP Écran 7"', 'color' => 'Argent/Noir',
                'cost' => 26500, 'price' => 34500,
                'desc' => 'Visiophone IP écran tactile 7 pouces + platine de rue étanche.',
            ],
            [
                'name' => 'Contrôleur d’accès biométrique & badge', 'sku' => 'HIK-BIO-TERM', 'brand' => 'Hikvision',
                'family' => 'Réseau & Sécurité', 'sub' => 'Vidéosurveillance',
                'type' => ProductType::Serialized, 'unit' => 'pcs', 'model' => 'Pointeuse Empreinte/RFID', 'color' => 'Noir',
                'cost' => 19800, 'price' => 26500,
                'desc' => 'Terminal de pointage et contrôle d’accès TCP/IP.',
            ],
            [
                'name' => 'Boîte de 50 badges RFID proximité 125 kHz', 'sku' => 'HIK-BADGE-BOX', 'brand' => 'Hikvision',
                'family' => 'Réseau & Sécurité', 'sub' => 'Vidéosurveillance',
                'type' => ProductType::Simple, 'unit' => 'box', 'model' => 'Porte-clés EM4100', 'color' => 'Bleu',
                'cost' => 3500, 'price' => 5500,
                'desc' => 'Lot de 50 badges porte-clés pour pointeuse et gâche électrique.',
            ],
            [
                'name' => 'Bloc d’alimentation stabilisée 12V Caméras', 'sku' => 'HIK-PSU-12V', 'brand' => 'Hikvision',
                'family' => 'Réseau & Sécurité', 'sub' => 'Onduleurs & Énergie',
                'type' => ProductType::Simple, 'unit' => 'pcs', 'model' => 'Coffret métal 12V DC', 'color' => 'Gris',
                'cost' => 3200, 'price' => 4800,
                'desc' => 'Alimentation centralisée protégée par fusibles.',
                'variants' => [
                    ['name' => '12V · 10A (9 sorties)', 'size' => '10A', 'cost' => 3200, 'price' => 4800],
                    ['name' => '12V · 20A (18 sorties)', 'sku' => 'HIK-PSU-12V-20A', 'size' => '20A', 'cost' => 4900, 'price' => 7200],
                ],
            ],
            [
                'name' => 'Verre trempé protection écran Smartphone (Boîte de 25)', 'sku' => 'MOB-GLASS-BOX',
                'family' => 'Téléphonie & Tablettes', 'sub' => 'Accessoires mobiles',
                'type' => ProductType::Simple, 'unit' => 'box', 'model' => '9H Anti-choc',
                'cost' => 2500, 'price' => 4500,
                'desc' => 'Boîte revendeur de 25 films verre trempé.',
                'variants' => [
                    ['name' => 'iPhone 15 / 15 Pro (×25)', 'size' => 'iPhone 15'],
                    ['name' => 'Galaxy A15 / A55 (×25)', 'sku' => 'MOB-GLASS-SAM', 'size' => 'Galaxy A15/A55'],
                ],
            ],
            [
                'name' => 'Support voiture magnétique MagSafe', 'sku' => 'MOB-CAR-MAG', 'brand' => 'Xiaomi',
                'family' => 'Téléphonie & Tablettes', 'sub' => 'Accessoires mobiles',
                'type' => ProductType::Simple, 'unit' => 'pcs', 'model' => 'Grille aération 360°', 'color' => 'Noir',
                'cost' => 1400, 'price' => 2300,
                'desc' => 'Support smartphone aimant néodyme puissant.',
            ],
            [
                'name' => 'Montre connectée Xiaomi Redmi Watch 4', 'sku' => 'XIA-RW4', 'brand' => 'Xiaomi',
                'family' => 'Téléphonie & Tablettes', 'sub' => 'Accessoires mobiles',
                'type' => ProductType::Serialized, 'unit' => 'pcs', 'model' => 'AMOLED 1.97" GPS', 'color' => 'Noir Obsidienne',
                'cost' => 14800, 'price' => 19500,
                'desc' => 'Smartwatch cadre aluminium appels Bluetooth autonomie 20j.',
                'variants' => [
                    ['name' => 'Noir Obsidienne', 'color' => 'Noir Obsidienne'],
                    ['name' => 'Gris Argent', 'sku' => 'XIA-RW4-SLV', 'color' => 'Gris Argent'],
                ],
            ],
            [
                'name' => 'Bracelet connecté Xiaomi Smart Band 8', 'sku' => 'XIA-BAND8', 'brand' => 'Xiaomi',
                'family' => 'Téléphonie & Tablettes', 'sub' => 'Accessoires mobiles',
                'type' => ProductType::Simple, 'unit' => 'pcs', 'model' => 'AMOLED 60 Hz', 'color' => 'Noir',
                'cost' => 6200, 'price' => 8600,
                'desc' => 'Bracelet d’activité étanche 5 ATM.',
            ],
            [
                'name' => 'Appareil photo numérique Canon EOS R50 Kit', 'sku' => 'CAN-EOS-R50', 'brand' => 'Canon',
                'family' => 'Informatique', 'sub' => 'Périphériques',
                'type' => ProductType::Serialized, 'unit' => 'pcs', 'model' => 'Hybride 24.2 MP + 18-45mm', 'color' => 'Noir',
                'cost' => 135000, 'price' => 162000,
                'desc' => 'Appareil hybride 4K création de contenu et studio.',
            ],
            [
                'name' => 'Vidéoprojecteur Full HD Epson', 'sku' => 'EPS-EB-FH06', 'brand' => 'Epson',
                'family' => 'Impression & Bureautique', 'sub' => 'Imprimantes & Scanners',
                'type' => ProductType::Serialized, 'unit' => 'pcs', 'model' => 'EB-FH06 3500 Lumens', 'color' => 'Blanc',
                'cost' => 96000, 'price' => 118000,
                'desc' => 'Projecteur 3LCD Full HD pour salles de réunion et formation.',
            ],
            [
                'name' => 'Écran de projection sur trépied', 'sku' => 'BUR-ECRAN-PROJ',
                'family' => 'Impression & Bureautique', 'sub' => 'Papeterie & Lots',
                'type' => ProductType::Simple, 'unit' => 'pcs', 'model' => 'Toile Blanc Mat', 'color' => 'Blanc',
                'cost' => 13500, 'price' => 18500,
                'desc' => 'Écran mobile pliable sur trépied.',
                'variants' => [
                    ['name' => '180 × 180 cm', 'size' => '180×180 cm', 'cost' => 13500, 'price' => 18500],
                    ['name' => '200 × 200 cm', 'sku' => 'BUR-ECRAN-200', 'size' => '200×200 cm', 'cost' => 16500, 'price' => 22500],
                ],
            ],
            [
                'name' => 'Destructeur de documents coupe croisée', 'sku' => 'BUR-SHRED-15L',
                'family' => 'Impression & Bureautique', 'sub' => 'Imprimantes & Scanners',
                'type' => ProductType::Simple, 'unit' => 'pcs', 'model' => '8 feuilles P-4', 'color' => 'Noir',
                'cost' => 11200, 'price' => 15400,
                'desc' => 'Broyeur papier confidentiel corbeille 15 litres.',
            ],
            [
                'name' => 'Plastifieuse de documents A4 / A3', 'sku' => 'BUR-PLAST-A3',
                'family' => 'Impression & Bureautique', 'sub' => 'Imprimantes & Scanners',
                'type' => ProductType::Simple, 'unit' => 'pcs', 'model' => 'Chauffe rapide 80-125 mic', 'color' => 'Argent',
                'cost' => 7800, 'price' => 10900,
                'desc' => 'Plastifieuse à chaud pour badges et affiches.',
            ],
            [
                'name' => 'Boîte de 100 pochettes de plastification', 'sku' => 'BUR-POCH-BOX',
                'family' => 'Impression & Bureautique', 'sub' => 'Papeterie & Lots',
                'type' => ProductType::Simple, 'unit' => 'box', 'model' => 'Brillant 100 microns',
                'cost' => 1650, 'price' => 2500,
                'desc' => 'Paquet de 100 pochettes transparentes.',
                'variants' => [
                    ['name' => 'Format A4 (×100)', 'size' => 'A4', 'cost' => 1650, 'price' => 2500],
                    ['name' => 'Format Badge 65×95 mm (×100)', 'sku' => 'BUR-POCH-BADGE', 'size' => 'Badge', 'cost' => 750, 'price' => 1250],
                ],
            ],
            [
                'name' => 'Purificateur d’air Xiaomi Smart Air Purifier 4', 'sku' => 'XIA-AIRPUR4', 'brand' => 'Xiaomi',
                'family' => 'Électroménager', 'sub' => 'Climatisation & Chauffage',
                'type' => ProductType::Serialized, 'unit' => 'pcs', 'model' => 'AC-M16-SC HEPA', 'color' => 'Blanc',
                'cost' => 32000, 'price' => 41000,
                'desc' => 'Purificateur d’air filtre HEPA haute efficacité pour bureaux et cliniques.',
            ],
            [
                'name' => 'Aspirateur robot laveur Xiaomi S10+', 'sku' => 'XIA-ROBO-S10', 'brand' => 'Xiaomi',
                'family' => 'Électroménager', 'sub' => 'Petit électroménager',
                'type' => ProductType::Serialized, 'unit' => 'pcs', 'model' => 'Navigation Laser LDS', 'color' => 'Blanc',
                'cost' => 54000, 'price' => 67000,
                'desc' => 'Robot aspirateur 4000 Pa double serpillière rotative.',
            ],
            [
                'name' => 'Fer à repasser vapeur Bosch Sensixx', 'sku' => 'BOS-FER-2400', 'brand' => 'Bosch',
                'family' => 'Électroménager', 'sub' => 'Petit électroménager',
                'type' => ProductType::Simple, 'unit' => 'pcs', 'model' => 'TDA3024010 2400W', 'color' => 'Noir/Rouge',
                'cost' => 7400, 'price' => 10200,
                'desc' => 'Fer vapeur semelle CeraniumGlissée anti-goutte.',
            ],
            [
                'name' => 'Robot pétrin multifonction Condor', 'sku' => 'CND-PETRIN', 'brand' => 'Condor',
                'family' => 'Électroménager', 'sub' => 'Petit électroménager',
                'type' => ProductType::Simple, 'unit' => 'pcs', 'model' => 'Bol Inox 5.5 L 1200W', 'color' => 'Rouge Métal',
                'cost' => 16500, 'price' => 21900,
                'desc' => 'Pétrin planétaire 6 vitesses avec fouet, crochet et batteur.',
            ],
            [
                'name' => 'Mixeur plongeant Bosch CleverMixx', 'sku' => 'BOS-MIX-600', 'brand' => 'Bosch',
                'family' => 'Électroménager', 'sub' => 'Petit électroménager',
                'type' => ProductType::Simple, 'unit' => 'pcs', 'model' => 'MSM2620B 600W', 'color' => 'Noir',
                'cost' => 6900, 'price' => 9500,
                'desc' => 'Pied mixeur inox avec hachoir et verre doseur.',
            ],
            [
                'name' => 'Plaque de cuisson encastrable 4 feux Iris', 'sku' => 'IRS-PLAQ-4F', 'brand' => 'Iris',
                'family' => 'Électroménager', 'sub' => 'Gros électroménager',
                'type' => ProductType::Serialized, 'unit' => 'pcs', 'model' => '60 cm Verre Trempé', 'color' => 'Noir',
                'cost' => 22500, 'price' => 28900,
                'desc' => 'Table de cuisson gaz verre noir grilles fonte.',
            ],
            [
                'name' => 'Four électrique encastrable ventilé Condor', 'sku' => 'CND-FOUR-65L', 'brand' => 'Condor',
                'family' => 'Électroménager', 'sub' => 'Gros électroménager',
                'type' => ProductType::Serialized, 'unit' => 'pcs', 'model' => '65 L Chaleur Tournante', 'color' => 'Inox/Noir',
                'cost' => 41000, 'price' => 51500,
                'desc' => 'Four encastrable 60 cm classe A minuterie digitale.',
            ],
            [
                'name' => 'Hotte aspirante casquette 60 cm Iris', 'sku' => 'IRS-HOTTE-60', 'brand' => 'Iris',
                'family' => 'Électroménager', 'sub' => 'Gros électroménager',
                'type' => ProductType::Simple, 'unit' => 'pcs', 'model' => 'Filtre Charbon LED', 'color' => 'Inox',
                'cost' => 11500, 'price' => 15500,
                'desc' => 'Hotte de cuisine 3 vitesses d’extraction.',
            ],

            // ── PRESTATIONS & SERVICES (Service — 0 stock variant, labor cost + fee in DZD!) ──
            [
                'name' => 'Diagnostic & maintenance complète PC / Mac', 'sku' => 'SRV-MAINT-PC',
                'family' => 'Prestations & Services', 'sub' => 'Maintenance informatique',
                'type' => ProductType::Service, 'unit' => 'pcs', 'model' => 'Forfait Atelier',
                'cost' => 1200, 'price' => 3500,
                'desc' => 'Nettoyage interne, remplacement pâte thermique, test SSD/RAM et optimisation OS.',
            ],
            [
                'name' => 'Réinstallation système & sauvegarde données', 'sku' => 'SRV-OS-BACKUP',
                'family' => 'Prestations & Services', 'sub' => 'Maintenance informatique',
                'type' => ProductType::Service, 'unit' => 'pcs', 'model' => 'Windows / macOS / Linux',
                'cost' => 1000, 'price' => 3000,
                'desc' => 'Sauvegarde des documents, installation système propre et pilotes.',
            ],
            [
                'name' => 'Contrat de maintenance parc informatique (Mensuel)', 'sku' => 'SRV-CONTRAT-PME',
                'family' => 'Prestations & Services', 'sub' => 'Maintenance informatique',
                'type' => ProductType::Service, 'unit' => 'pcs', 'model' => 'Jusqu’à 15 postes',
                'cost' => 12000, 'price' => 28000,
                'desc' => 'Support sur site et télémaintenance mensuelle pour PME.',
            ],
            [
                'name' => 'Récupération de données sur disque / SSD', 'sku' => 'SRV-RECUP-DATA',
                'family' => 'Prestations & Services', 'sub' => 'Maintenance informatique',
                'type' => ProductType::Service, 'unit' => 'pcs', 'model' => 'Niveau Logique',
                'cost' => 3000, 'price' => 9500,
                'desc' => 'Extraction et restauration de partitions endommagées.',
            ],
            [
                'name' => 'Installation & configuration point réseau RJ45', 'sku' => 'SRV-POSE-RJ45',
                'family' => 'Prestations & Services', 'sub' => 'Installation & Déploiement',
                'type' => ProductType::Service, 'unit' => 'pcs', 'model' => 'Tirage + Sertissage + Test',
                'cost' => 900, 'price' => 2500,
                'desc' => 'Main-d’œuvre pose d’une prise réseau avec certification.',
            ],
            [
                'name' => 'Installation & paramétrage caméra vidéosurveillance', 'sku' => 'SRV-POSE-CAM',
                'family' => 'Prestations & Services', 'sub' => 'Installation & Déploiement',
                'type' => ProductType::Service, 'unit' => 'pcs', 'model' => 'Pose par caméra + App mobile',
                'cost' => 1500, 'price' => 4000,
                'desc' => 'Fixation, raccordement PoE/12V et configuration accès distant.',
            ],
            [
                'name' => 'Montage & brassage baie informatique 19"', 'sku' => 'SRV-BAIE-RACK',
                'family' => 'Prestations & Services', 'sub' => 'Installation & Déploiement',
                'type' => ProductType::Service, 'unit' => 'pcs', 'model' => 'Forfait Baie',
                'cost' => 6500, 'price' => 16000,
                'desc' => 'Fixation murale, repérage des câbles, brassage panneau et mise en service switch/onduleur.',
            ],
            [
                'name' => 'Installation climatiseur Split (Mise en service)', 'sku' => 'SRV-POSE-CLIM',
                'family' => 'Prestations & Services', 'sub' => 'Installation & Déploiement',
                'type' => ProductType::Service, 'unit' => 'pcs', 'model' => '9K à 24K BTU',
                'cost' => 3500, 'price' => 7500,
                'desc' => 'Pose unité intérieure/extérieure, tirage au vide et mise en marche.',
            ],
            [
                'name' => 'Déploiement & formation logiciel de gestion', 'sku' => 'SRV-FORM-ERP',
                'family' => 'Prestations & Services', 'sub' => 'Installation & Déploiement',
                'type' => ProductType::Service, 'unit' => 'pcs', 'model' => 'Demi-journée équipe',
                'cost' => 5000, 'price' => 15000,
                'desc' => 'Paramétrage initial catalogue/stock et formation des utilisateurs.',
            ],
            [
                'name' => 'Livraison & installation sur site Grand Alger', 'sku' => 'SRV-LIV-ALGER',
                'family' => 'Prestations & Services', 'sub' => 'Installation & Déploiement',
                'type' => ProductType::Service, 'unit' => 'pcs', 'model' => 'Transport sécurisé',
                'cost' => 800, 'price' => 2000,
                'desc' => 'Acheminement et mise en place du matériel chez le client.',
            ],
        ];
    }
}
