import type { Order } from '@/types';

export default function OrderStatus({ order }: { order: Order }) {
    return (
        <span
            className={`inline-flex rounded-full px-3 py-1 text-xs font-semibold ${
                order.status === 'CANCELLED' || order.status === 'COMPLETED'
                    ? 'bg-canvas text-muted'
                    : 'bg-primary-tint text-primary'
            }`}
        >
            {order.status_label}
        </span>
    );
}
