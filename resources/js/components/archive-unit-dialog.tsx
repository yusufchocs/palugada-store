import { archive as archiveUnit } from '@/actions/App/Http/Controllers/Admin/ProductController';
import { button } from '@/components/button-styles';
import Icon from '@/components/icon';
import type { Product } from '@/types';
import { router } from '@inertiajs/react';
import { useRef, useState } from 'react';

export default function ArchiveUnitDialog({ product }: { product: Product }) {
    const dialog = useRef<HTMLDialogElement>(null);
    const [archiving, setArchiving] = useState(false);

    function archive() {
        router.patch(
            archiveUnit.url(product.id),
            {},
            {
                preserveScroll: true,
                onStart: () => setArchiving(true),
                onFinish: () => {
                    setArchiving(false);
                    dialog.current?.close();
                },
            },
        );
    }

    return (
        <>
            <button
                type="button"
                onClick={() => dialog.current?.showModal()}
                className="text-sm font-medium text-muted hover:text-ink"
            >
                Arsipkan
            </button>
            <dialog
                ref={dialog}
                aria-label={`Arsipkan ${product.name}`}
                className="motion-dialog m-auto w-[calc(100%-2rem)] max-w-md rounded-[18px] bg-white p-6 text-left whitespace-normal backdrop:bg-black/40"
            >
                <span className="flex h-11 w-11 items-center justify-center rounded-full bg-canvas text-ink">
                    <Icon name="box" />
                </span>
                <p className="mt-4 text-xl font-semibold text-ink">
                    Arsipkan {product.name}?
                </p>
                <p className="mt-2 text-sm text-muted">
                    IMEI {product.imei}. Unit ditandai Terjual dan hilang dari
                    katalog.
                </p>
                <div className="mt-6 flex justify-end gap-3">
                    <button
                        type="button"
                        onClick={() => dialog.current?.close()}
                        className={button('secondary')}
                    >
                        Batal
                    </button>
                    <button
                        type="button"
                        onClick={archive}
                        disabled={archiving}
                        className={button('danger')}
                    >
                        {archiving ? 'Mengarsipkan...' : 'Arsipkan'}
                    </button>
                </div>
            </dialog>
        </>
    );
}
