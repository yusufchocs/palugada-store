import { button } from '@/components/button-styles';
import { router } from '@inertiajs/react';
import { useRef, useState } from 'react';

/** A button that asks first, for a change that cannot be taken back. */
export default function ConfirmAction({
    label,
    title,
    description,
    confirmLabel,
    url,
    data = {},
    tone = 'danger',
}: {
    label: string;
    title: string;
    description: string;
    confirmLabel: string;
    url: string;
    data?: Record<string, string>;
    /** "danger" ends something; "primary" moves it forward. */
    tone?: 'danger' | 'primary';
}) {
    const dialog = useRef<HTMLDialogElement>(null);
    const [sending, setSending] = useState(false);

    function confirm() {
        router.patch(url, data, {
            preserveScroll: true,
            onStart: () => setSending(true),
            onFinish: () => {
                setSending(false);
                dialog.current?.close();
            },
        });
    }

    return (
        <>
            <button
                type="button"
                onClick={() => dialog.current?.showModal()}
                className={
                    tone === 'danger'
                        ? 'text-sm font-semibold text-danger hover:underline'
                        : button()
                }
            >
                {label}
            </button>
            <dialog
                ref={dialog}
                aria-label={title}
                className="motion-dialog m-auto w-[calc(100%-2rem)] max-w-md rounded-[18px] bg-white p-6 text-left backdrop:bg-black/40"
            >
                <p className="text-xl font-semibold text-ink">{title}</p>
                <p className="mt-2 text-sm text-muted">{description}</p>
                <div className="mt-6 flex justify-end gap-3">
                    <button
                        type="button"
                        onClick={() => dialog.current?.close()}
                        className={button('secondary')}
                    >
                        Kembali
                    </button>
                    <button
                        type="button"
                        onClick={confirm}
                        disabled={sending}
                        className={button(tone)}
                    >
                        {sending ? 'Memproses...' : confirmLabel}
                    </button>
                </div>
            </dialog>
        </>
    );
}
