import { button } from '@/components/button-styles';
import { fieldClass } from '@/components/form-field';
import { reject } from '@/routes/cashier/orders';
import type { StaffOrder } from '@/types';
import { useForm } from '@inertiajs/react';
import { useRef, type FormEvent } from 'react';

/** Turn down a proof, telling the buyer why. */
export default function RejectPaymentDialog({ order }: { order: StaffOrder }) {
    const dialog = useRef<HTMLDialogElement>(null);
    const form = useForm({ reason: '' });
    const fieldId = `reason-${order.code}`;

    function submit(event: FormEvent) {
        event.preventDefault();
        form.transform((data) => ({
            ...data,
            proof_key: order.proof_key ?? '',
        }));
        form.patch(reject.url(order.code), {
            preserveScroll: true,
            onSuccess: () => {
                form.reset();
                dialog.current?.close();
            },
        });
    }

    return (
        <>
            <button
                type="button"
                onClick={() => dialog.current?.showModal()}
                className={button('secondary')}
            >
                Tolak
            </button>
            <dialog
                ref={dialog}
                aria-label={`Tolak bukti ${order.code}`}
                className="motion-dialog m-auto w-[calc(100%-2rem)] max-w-md rounded-[18px] bg-white p-6 text-left backdrop:bg-black/40"
            >
                <form onSubmit={submit}>
                    <p className="text-xl font-semibold text-ink">
                        Tolak bukti {order.code}?
                    </p>
                    <label
                        htmlFor={fieldId}
                        className="mt-4 block text-sm font-semibold"
                    >
                        Alasan, dibaca oleh pembeli
                    </label>
                    <textarea
                        id={fieldId}
                        value={form.data.reason}
                        onChange={(event) =>
                            form.setData('reason', event.target.value)
                        }
                        required
                        maxLength={200}
                        rows={3}
                        placeholder="Contoh: uang belum masuk ke rekening."
                        className={`${fieldClass} mt-1.5`}
                    />
                    {form.errors.reason && (
                        <p className="mt-1 text-sm text-danger">
                            {form.errors.reason}
                        </p>
                    )}
                    <div className="mt-5 flex justify-end gap-3">
                        <button
                            type="button"
                            onClick={() => dialog.current?.close()}
                            className={button('secondary')}
                        >
                            Kembali
                        </button>
                        <button
                            type="submit"
                            disabled={form.processing}
                            className={button('danger')}
                        >
                            {form.processing ? 'Memproses...' : 'Tolak bukti'}
                        </button>
                    </div>
                </form>
            </dialog>
        </>
    );
}
