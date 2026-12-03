import { button } from '@/components/button-styles';
import Notice from '@/components/notice';
import { formatRupiah } from '@/lib/format';
import { compressToWebp } from '@/lib/image';
import { store } from '@/routes/orders/payment';
import type { Order, PaymentInfo, PaymentMethod } from '@/types';
import { useForm } from '@inertiajs/react';
import { useEffect, useState, type ChangeEvent, type FormEvent } from 'react';

const methods: Array<{ value: PaymentMethod; label: string }> = [
    { value: 'QRIS', label: 'QRIS' },
    { value: 'TRANSFER', label: 'Transfer Bank' },
];

/** Stands in until the store adds its own QRIS image. It cannot be scanned. */
function ExampleQris() {
    return (
        <div
            role="img"
            aria-label="Contoh tempat gambar QRIS, bukan kode pembayaran"
            className="mx-auto flex h-48 w-48 flex-col items-center justify-center rounded-[12px] border-2 border-dashed border-border-input bg-white text-center"
        >
            <span className="text-2xl font-semibold">CONTOH</span>
            <span className="mt-1 px-4 text-xs text-muted">
                Tempat gambar QRIS toko. Tidak bisa dipindai.
            </span>
        </div>
    );
}

export default function PaymentForm({
    order,
    payment,
    maxProofKilobytes,
}: {
    order: Order;
    payment: PaymentInfo;
    maxProofKilobytes: number;
}) {
    const [preparing, setPreparing] = useState(false);
    const [preview, setPreview] = useState<string | null>(null);
    const [fileProblem, setFileProblem] = useState<string | null>(null);
    const form = useForm<{ method: PaymentMethod; proof: File | null }>({
        method: 'QRIS',
        proof: null,
    });
    const { data, setData, errors, processing } = form;
    const isExample =
        data.method === 'QRIS'
            ? payment.qris_is_example
            : payment.bank_is_example;

    // The preview address is released when it is replaced or the form leaves.
    useEffect(
        () => () => {
            if (preview) {
                URL.revokeObjectURL(preview);
            }
        },
        [preview],
    );

    async function choose(event: ChangeEvent<HTMLInputElement>) {
        const input = event.target;
        const picked = input.files?.[0];

        if (!picked) {
            return;
        }

        setPreparing(true);

        // Phone screenshots are often too big to upload as they are.
        const file = await compressToWebp(picked);
        const usable =
            ['image/jpeg', 'image/png', 'image/webp'].includes(file.type) &&
            file.size <= maxProofKilobytes * 1024;

        setFileProblem(
            usable
                ? null
                : `Foto itu tidak bisa dipakai. Pilih JPG, PNG, atau WebP di bawah ${(maxProofKilobytes / 1024).toFixed(1)} MB.`,
        );
        // An unusable pick is cleared, so the field does not look filled in and
        // picking again always counts as a change.
        if (!usable) {
            input.value = '';
        }

        setData('proof', usable ? file : null);
        setPreview(usable ? URL.createObjectURL(file) : null);
        setPreparing(false);
    }

    function submit(event: FormEvent) {
        event.preventDefault();
        form.post(store.url(order.code), {
            forceFormData: true,
            preserveScroll: true,
        });
    }

    return (
        <form onSubmit={submit} className="flex flex-col gap-4">
            <fieldset>
                <legend className="text-sm font-semibold">Cara bayar</legend>
                <div className="mt-2 grid grid-cols-2 gap-2">
                    {methods.map((method) => (
                        <label
                            key={method.value}
                            className={`flex cursor-pointer items-center justify-center rounded-full border px-4 py-2.5 text-sm font-semibold transition-colors focus-within:ring-2 focus-within:ring-primary ${
                                data.method === method.value
                                    ? 'border-primary bg-primary text-white'
                                    : 'border-border-input bg-white text-ink'
                            }`}
                        >
                            <input
                                type="radio"
                                name="method"
                                value={method.value}
                                checked={data.method === method.value}
                                onChange={() => setData('method', method.value)}
                                className="sr-only"
                            />
                            {method.label}
                        </label>
                    ))}
                </div>
            </fieldset>

            {isExample && (
                <p className="rounded-[12px] border border-danger bg-white px-4 py-3 text-sm font-semibold text-danger">
                    Data pembayaran ini hanya contoh. Jangan mengirim uang
                    sungguhan.
                </p>
            )}

            <div className="rounded-[12px] bg-white p-4 text-center">
                {data.method === 'QRIS' ? (
                    payment.qris_image ? (
                        <img
                            src={payment.qris_image}
                            alt="Kode QRIS toko"
                            className="mx-auto w-56"
                        />
                    ) : (
                        <ExampleQris />
                    )
                ) : (
                    <div className="divide-y divide-border">
                        {payment.banks.length > 1 && (
                            <p className="pb-3 text-sm text-muted">
                                Transfer ke salah satu rekening ini.
                            </p>
                        )}
                        {payment.banks.map((bank) => (
                            <dl
                                key={`${bank.name}-${bank.account_number}`}
                                className="py-3 text-sm first:pt-0 last:pb-0"
                            >
                                <dt className="text-muted">{bank.name}</dt>
                                <dd className="mt-1 text-2xl font-semibold tracking-wide">
                                    {bank.account_number}
                                </dd>
                                <dd className="text-muted">
                                    a.n. {bank.account_name}
                                </dd>
                            </dl>
                        ))}
                    </div>
                )}
                <p className="mt-3 text-sm text-muted">
                    Bayar tepat{' '}
                    <span className="font-semibold text-ink">
                        {formatRupiah(order.total)}
                    </span>
                </p>
            </div>

            <div>
                <label htmlFor="proof" className="text-sm font-semibold">
                    Bukti pembayaran
                </label>
                <input
                    id="proof"
                    type="file"
                    accept="image/*"
                    onChange={choose}
                    className="mt-1.5 block w-full rounded-[12px] border border-border-input bg-white p-2 text-sm file:mr-3 file:rounded-full file:border-0 file:bg-canvas file:px-4 file:py-2 file:text-sm file:font-semibold"
                />
                {preview && (
                    <img
                        src={preview}
                        alt="Pratinjau bukti pembayaran"
                        className="mt-3 max-h-64 rounded-[12px] border border-border bg-white"
                    />
                )}
            </div>

            {[fileProblem, errors.method, errors.proof]
                .filter(Boolean)
                .map((message) => (
                    <Notice key={message} tone="error">
                        {message}
                    </Notice>
                ))}

            <button
                type="submit"
                disabled={!data.proof || preparing || processing}
                className={button('primary', 'large')}
            >
                {preparing
                    ? 'Menyiapkan foto...'
                    : processing
                      ? 'Mengirim...'
                      : 'Kirim Bukti Pembayaran'}
            </button>
        </form>
    );
}
