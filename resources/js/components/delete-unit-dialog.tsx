import { destroy } from '@/actions/App/Http/Controllers/Admin/ProductController';
import { button } from '@/components/button-styles';
import Icon from '@/components/icon';
import { fieldClass } from '@/components/form-field';
import type { Product } from '@/types';
import { useForm } from '@inertiajs/react';
import { useRef, type FormEvent } from 'react';

const CONFIRMATION_WORD = 'hapus';

/** Permanent deletion: the button stays locked until the word is typed. */
export default function DeleteUnitDialog({ product }: { product: Product }) {
    const dialog = useRef<HTMLDialogElement>(null);
    const form = useForm({ confirmation: '' });
    const confirmed =
        form.data.confirmation.trim().toLowerCase() === CONFIRMATION_WORD;
    const inputId = `hapus-unit-${product.id}`;

    function submit(event: FormEvent) {
        event.preventDefault();

        if (confirmed) {
            form.delete(destroy.url(product.id), { preserveScroll: true });
        }
    }

    return (
        <>
            <button
                type="button"
                onClick={() => dialog.current?.showModal()}
                className="text-sm font-medium text-danger hover:underline"
            >
                Hapus
            </button>
            <dialog
                ref={dialog}
                aria-label={`Hapus ${product.name}`}
                onClose={() => {
                    form.reset();
                    form.clearErrors();
                }}
                className="motion-dialog m-auto w-[calc(100%-2rem)] max-w-md rounded-[18px] bg-white p-6 text-left whitespace-normal backdrop:bg-black/40"
            >
                <form onSubmit={submit}>
                    <span className="flex h-11 w-11 items-center justify-center rounded-full bg-canvas text-danger">
                        <Icon name="alert" />
                    </span>
                    <p className="mt-4 text-xl font-semibold text-ink">
                        Hapus {product.name} permanen?
                    </p>
                    <p className="mt-2 text-sm text-muted">
                        {product.variant} · IMEI {product.imei}. Data dan
                        fotonya hilang dan tidak bisa dikembalikan. Kalau
                        unitnya hanya terjual, pakai Arsipkan.
                    </p>

                    <label
                        htmlFor={inputId}
                        className="mt-5 mb-1.5 block text-sm font-semibold text-ink"
                    >
                        Ketik &quot;{CONFIRMATION_WORD}&quot; untuk melanjutkan
                    </label>
                    <input
                        id={inputId}
                        type="text"
                        autoComplete="off"
                        value={form.data.confirmation}
                        onChange={(event) =>
                            form.setData('confirmation', event.target.value)
                        }
                        className={fieldClass}
                    />
                    {form.errors.confirmation && (
                        <p className="mt-1.5 text-sm text-danger">
                            {form.errors.confirmation}
                        </p>
                    )}

                    <div className="mt-6 flex justify-end gap-3">
                        <button
                            type="button"
                            onClick={() => dialog.current?.close()}
                            className={button('secondary')}
                        >
                            Batal
                        </button>
                        <button
                            type="submit"
                            disabled={!confirmed || form.processing}
                            className={button('danger')}
                        >
                            {form.processing
                                ? 'Menghapus...'
                                : 'Hapus permanen'}
                        </button>
                    </div>
                </form>
            </dialog>
        </>
    );
}
