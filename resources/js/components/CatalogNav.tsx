import { Link } from '@inertiajs/react';

type CatalogSection =
    | 'products'
    | 'sub-families'
    | 'brands'
    | 'units'
    | 'orders';

interface CatalogNavProps {
    current: CatalogSection;
}

const navItems: Array<{
    key: CatalogSection;
    label: string;
    href: string;
}> = [
    { key: 'products', label: 'Catalogue produits', href: '/products' },
    { key: 'sub-families', label: 'Sous-familles', href: '/sub-families' },
    { key: 'brands', label: 'Marques', href: '/brands' },
    { key: 'units', label: 'Unités de mesure', href: '/units' },
    { key: 'orders', label: 'Commandes marketplace', href: '/orders' },
];

export default function CatalogNav({ current }: CatalogNavProps) {
    return (
        <nav
            aria-label="Navigation du catalogue"
            style={{
                display: 'flex',
                flexWrap: 'wrap',
                gap: '8px',
                paddingBottom: '16px',
                marginBottom: '24px',
                borderBottom: '1px solid #e2e8f0',
            }}
        >
            {navItems.map((item) => {
                const isActive = item.key === current;

                return (
                    <Link
                        key={item.key}
                        href={item.href}
                        style={{
                            padding: '8px 14px',
                            borderRadius: '6px',
                            textDecoration: 'none',
                            fontSize: '14px',
                            fontWeight: isActive ? 600 : 500,
                            backgroundColor: isActive ? '#2563eb' : '#f8fafc',
                            color: isActive ? '#ffffff' : '#334155',
                            border: isActive
                                ? '1px solid #2563eb'
                                : '1px solid #cbd5e1',
                        }}
                    >
                        {item.label}
                    </Link>
                );
            })}
        </nav>
    );
}
