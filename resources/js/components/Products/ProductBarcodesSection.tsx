import { router, useForm } from '@inertiajs/react';
import { Barcode, Plus, Printer, Star, Trash2, Wand2 } from 'lucide-react';
import { useState } from 'react';

export interface ProductBarcodeItem {
    id: number;
    product_id: number;
    product_variant_id: number | null;
    code: string;
    type: 'ean13' | 'code128' | 'internal';
    is_primary: boolean;
}

interface Props {
    productId: number;
    productName: string;
    barcodes: ProductBarcodeItem[];
}

const typeLabel: Record<ProductBarcodeItem['type'], string> = {
    ean13: 'EAN-13 (Fabricant)',
    code128: 'Code 128',
    internal: 'Interne (non GS1)',
};

export default function ProductBarcodesSection({
    productId,
    productName,
    barcodes,
}: Props) {
    const [printBarcode, setPrintBarcode] = useState<ProductBarcodeItem | null>(
        null,
    );

    const { data, setData, post, processing, errors, reset } = useForm({
        code: '',
        type: 'ean13' as 'ean13' | 'code128' | 'internal',
        is_primary: barcodes.length === 0,
    });

    const addBarcode = (e: React.FormEvent) => {
        e.preventDefault();
        post(`/products/${productId}/barcodes`, {
            preserveScroll: true,
            onSuccess: () => reset('code'),
        });
    };

    const generateInternal = () => {
        router.post(
            `/products/${productId}/barcodes/generate`,
            {},
            { preserveScroll: true },
        );
    };

    const setPrimary = (barcodeId: number) => {
        router.patch(
            `/products/${productId}/barcodes/${barcodeId}/primary`,
            {},
            { preserveScroll: true },
        );
    };

    const removeBarcode = (barcodeId: number) => {
        if (!confirm('Supprimer ce code-barres ?')) return;
        router.delete(`/products/${productId}/barcodes/${barcodeId}`, {
            preserveScroll: true,
        });
    };

    return (
        <section className="rounded-xl border border-slate-200 bg-white p-6 shadow-xs">
            <div className="mb-4 flex flex-wrap items-center justify-between gap-3">
                <div className="flex items-center gap-2.5">
                    <div className="flex h-9 w-9 items-center justify-center rounded-lg bg-slate-100 text-slate-700">
                        <Barcode className="h-5 w-5" />
                    </div>
                    <div>
                        <h2 className="text-base font-semibold text-slate-900">
                            Codes-barres &amp; Étiquetage
                        </h2>
                        <p className="text-xs text-slate-500">
                            EAN-13 (contrôle clé), Code 128 ou code interne (préfixe INT- non GS1).
                        </p>
                    </div>
                </div>

                <button
                    type="button"
                    onClick={generateInternal}
                    className="inline-flex items-center gap-1.5 rounded-lg border border-indigo-200 bg-indigo-50 px-3 py-1.5 text-xs font-semibold text-indigo-700 hover:bg-indigo-100"
                >
                    <Wand2 className="h-3.5 w-3.5" />
                    Générer code interne
                </button>
            </div>

            {/* Add barcode form */}
            <form
                onSubmit={addBarcode}
                className="mb-5 grid grid-cols-1 gap-3 rounded-lg border border-slate-200 bg-slate-50/70 p-4 sm:grid-cols-12 sm:items-end"
            >
                <div className="sm:col-span-5">
                    <label className="mb-1 block text-xs font-medium text-slate-700">
                        Code-barres
                    </label>
                    <input
                        type="text"
                        value={data.code}
                        onChange={(e) => setData('code', e.target.value)}
                        placeholder="Ex : 3666154001234 ou REF-001"
                        className="w-full rounded-lg border-slate-300 bg-white py-2 px-3 text-sm font-mono text-slate-900 focus:border-indigo-500 focus:ring-indigo-500"
                    />
                    {errors.code && (
                        <p className="mt-1 text-xs text-rose-600">{errors.code}</p>
                    )}
                </div>

                <div className="sm:col-span-4">
                    <label className="mb-1 block text-xs font-medium text-slate-700">
                        Format
                    </label>
                    <select
                        value={data.type}
                        onChange={(e) =>
                            setData(
                                'type',
                                e.target.value as 'ean13' | 'code128' | 'internal',
                            )
                        }
                        className="w-full rounded-lg border-slate-300 bg-white py-2 px-3 text-sm text-slate-700 focus:border-indigo-500 focus:ring-indigo-500"
                    >
                        <option value="ean13">EAN-13 (13 chiffres)</option>
                        <option value="code128">Code 128</option>
                        <option value="internal">Interne</option>
                    </select>
                </div>

                <div className="sm:col-span-3">
                    <button
                        type="submit"
                        disabled={processing || !data.code.trim()}
                        className="inline-flex w-full items-center justify-center gap-1.5 rounded-lg bg-slate-900 px-3 py-2 text-sm font-semibold text-white hover:bg-slate-800 disabled:opacity-50"
                    >
                        <Plus className="h-4 w-4" />
                        Ajouter
                    </button>
                </div>
            </form>

            {/* Barcode list */}
            {barcodes.length === 0 ? (
                <p className="rounded-lg border border-dashed border-slate-200 py-6 text-center text-xs text-slate-500">
                    Aucun code-barres enregistré pour ce produit.
                </p>
            ) : (
                <div className="divide-y divide-slate-100 rounded-lg border border-slate-200">
                    {barcodes.map((b) => (
                        <div
                            key={b.id}
                            className="flex flex-wrap items-center justify-between gap-3 px-4 py-3"
                        >
                            <div className="flex items-center gap-3">
                                <span className="rounded bg-slate-100 px-2.5 py-1 font-mono text-sm font-semibold text-slate-900">
                                    {b.code}
                                </span>
                                <span className="text-xs text-slate-500">
                                    {typeLabel[b.type]}
                                </span>
                                {b.is_primary && (
                                    <span className="inline-flex items-center gap-1 rounded-full bg-amber-50 px-2 py-0.5 text-[11px] font-semibold text-amber-700 ring-1 ring-inset ring-amber-600/20">
                                        <Star className="h-3 w-3 fill-amber-500 text-amber-500" />
                                        Principal
                                    </span>
                                )}
                            </div>

                            <div className="flex items-center gap-1.5">
                                <button
                                    type="button"
                                    onClick={() =>
                                        setPrintBarcode(
                                            printBarcode?.id === b.id ? null : b,
                                        )
                                    }
                                    className="inline-flex items-center gap-1 rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-50"
                                >
                                    <Printer className="h-3.5 w-3.5" />
                                    Étiquette
                                </button>

                                {!b.is_primary && (
                                    <button
                                        type="button"
                                        onClick={() => setPrimary(b.id)}
                                        className="rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-50"
                                    >
                                        Définir principal
                                    </button>
                                )}

                                <button
                                    type="button"
                                    onClick={() => removeBarcode(b.id)}
                                    aria-label={`Supprimer ${b.code}`}
                                    className="rounded-lg p-1.5 text-rose-600 hover:bg-rose-50"
                                >
                                    <Trash2 className="h-4 w-4" />
                                </button>
                            </div>
                        </div>
                    ))}
                </div>
            )}

            {/* Printable label preview */}
            {printBarcode && (
                <div className="mt-4 rounded-lg border border-slate-300 bg-white p-4 print:border-0">
                    <div className="flex items-center justify-between border-b border-slate-100 pb-2 mb-3 print:hidden">
                        <span className="text-xs font-semibold text-slate-700">
                            Aperçu étiquette
                        </span>
                        <button
                            type="button"
                            onClick={() => window.print()}
                            className="inline-flex items-center gap-1.5 rounded-lg bg-slate-900 px-3 py-1 text-xs font-semibold text-white hover:bg-slate-800"
                        >
                            <Printer className="h-3.5 w-3.5" />
                            Imprimer
                        </button>
                    </div>
                    <div className="mx-auto max-w-xs rounded border border-dashed border-slate-400 p-4 text-center">
                        <p className="truncate text-xs font-semibold text-slate-900">
                            {productName}
                        </p>
                        <div className="my-2 flex h-10 items-center justify-center gap-0.5">
                            {printBarcode.code.split('').map((ch, idx) => (
                                <span
                                    key={idx}
                                    className={`inline-block h-full bg-slate-900 ${
                                        ch.charCodeAt(0) % 2 === 0 ? 'w-0.5' : 'w-1'
                                    }`}
                                />
                            ))}
                        </div>
                        <p className="font-mono text-xs font-bold tracking-widest text-slate-900">
                            {printBarcode.code}
                        </p>
                        <p className="mt-0.5 text-[10px] text-slate-500">
                            {typeLabel[printBarcode.type]}
                        </p>
                    </div>
                </div>
            )}
        </section>
    );
}
