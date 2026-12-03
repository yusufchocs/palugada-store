import { formatRupiah } from '@/lib/format';
import type { OrderItem } from '@/types';

export default function OrderLines({ items }: { items: OrderItem[] }) {
    return (
        <ul className="divide-y divide-border">
            {items.map((item) => (
                <li
                    key={item.id}
                    className="flex flex-wrap items-baseline justify-between gap-x-4 py-3"
                >
                    <div>
                        <p className="text-sm font-semibold">{item.name}</p>
                        <p className="text-xs text-muted">
                            {item.variant} · IMEI {item.masked_imei}
                        </p>
                    </div>
                    <p className="text-sm font-semibold">
                        {formatRupiah(item.price)}
                    </p>
                </li>
            ))}
        </ul>
    );
}
