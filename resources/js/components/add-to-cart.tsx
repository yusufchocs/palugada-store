import { button } from '@/components/button-styles';
import Icon from '@/components/icon';
import { index as cartIndex, store } from '@/routes/cart';
import type { Product } from '@/types';
import { Form, Link, usePage } from '@inertiajs/react';

/** Whether this visitor can put this unit in a cart. */
export function useCanBuy(product: Product): boolean {
    const user = usePage().props.auth.user;

    return (
        // A guest is asked to sign in first; staff accounts do not shop.
        (user === null || user.role === 'BUYER') &&
        product.status === 'AVAILABLE' &&
        product.price !== null
    );
}

export default function AddToCart({
    product,
    inCart,
    size = 'medium',
    className = '',
}: {
    product: Product;
    inCart: boolean;
    size?: 'medium' | 'large';
    className?: string;
}) {
    if (inCart) {
        return (
            <Link
                href={cartIndex.url()}
                className={`${button('primary', size)} ${className}`}
            >
                <Icon name="cart" className="h-5 w-5" />
                Lihat Keranjang
            </Link>
        );
    }

    return (
        <Form
            {...store.form.post(product.id)}
            options={{ preserveScroll: true }}
            disableWhileProcessing
            className={className}
        >
            <button
                type="submit"
                className={`${button('primary', size)} w-full`}
            >
                <Icon name="cart" className="h-5 w-5" />
                Tambah ke Keranjang
            </button>
        </Form>
    );
}
