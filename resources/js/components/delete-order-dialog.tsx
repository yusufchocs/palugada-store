import { destroy } from '@/actions/App/Http/Controllers/Admin/OrderController';
import { fieldClass } from '@/components/form-field';
import { useForm } from '@inertiajs/react';
import { useId, useRef, type FormEvent } from 'react';

const CONFIRMATION_WORD = 'hapus';

/**
 * "Hapus" button that opens a dialog and only deletes once the admin has
 * typed the confirmation word, so an order is never removed by a stray click.
 */
export default function DeleteOrderDialog({
    order,
    compact = false,
}: {
    order: { id: number; order_number: string };
    compact?: boolean;
}) {
    const dialog = useRef<HTMLDialogElement>(null);
    const inputId = useId();
    const form = useForm({ confirmation: '' });
    const confirmed =
        form.data.confirmation.trim().toLowerCase() === CONFIRMATION_WORD;

    function open() {
        form.reset();
        form.clearErrors();
        dialog.current?.showModal();
    }

    function close() {
        dialog.current?.close();
    }

    function submit(event: FormEvent) {
        event.preventDefault();

        if (!confirmed) {
            return;
        }

        form.delete(destroy.url(order.id), {
            onSuccess: close,
        });
    }

    return (
        <>
            <button
                type="button"
                onClick={open}
                className={
                    compact
                        ? 'text-sm font-semibold text-red-600 hover:text-red-700'
                        : 'rounded-full border border-red-200 px-4 py-2 text-sm font-bold text-red-600 transition hover:bg-red-50'
                }
            >
                {compact ? 'Hapus' : 'Hapus Pesanan'}
            </button>

            <dialog
                ref={dialog}
                aria-labelledby={`${inputId}-title`}
                className="m-auto w-[calc(100%-2rem)] max-w-md rounded-[24px] border border-border bg-white p-0 text-ink shadow-xl backdrop:bg-ink/40"
            >
                <form onSubmit={submit} className="p-6">
                    <h2
                        id={`${inputId}-title`}
                        className="text-lg font-bold tracking-tight"
                    >
                        Hapus pesanan {order.order_number}?
                    </h2>
                    <p className="mt-2 text-sm text-muted">
                        Pesanan dihapus permanen dan tidak bisa dikembalikan.
                        Unit yang masih ditahan pesanan ini kembali tersedia di
                        katalog; unit yang sudah diserahterimakan tetap
                        berstatus Terjual.
                    </p>

                    <label
                        htmlFor={inputId}
                        className="mt-5 block text-sm font-semibold"
                    >
                        Ketik <span className="font-mono">hapus</span> untuk
                        konfirmasi
                    </label>
                    <input
                        id={inputId}
                        type="text"
                        autoComplete="off"
                        value={form.data.confirmation}
                        onChange={(event) =>
                            form.setData('confirmation', event.target.value)
                        }
                        className={`mt-1.5 ${fieldClass}`}
                    />
                    {form.errors.confirmation && (
                        <p className="mt-1 text-sm text-red-600">
                            {form.errors.confirmation}
                        </p>
                    )}

                    <div className="mt-6 flex justify-end gap-3">
                        <button
                            type="button"
                            onClick={close}
                            className="rounded-full border border-border-input px-4 py-2 text-sm font-bold text-ink transition hover:bg-canvas"
                        >
                            Batal
                        </button>
                        <button
                            type="submit"
                            disabled={!confirmed || form.processing}
                            className="rounded-full bg-red-600 px-4 py-2 text-sm font-bold text-white transition hover:bg-red-700 disabled:cursor-not-allowed disabled:opacity-50"
                        >
                            {form.processing ? 'Menghapus...' : 'Hapus Pesanan'}
                        </button>
                    </div>
                </form>
            </dialog>
        </>
    );
}
