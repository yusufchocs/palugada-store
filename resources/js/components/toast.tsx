import Icon from '@/components/icon';
import { useEffect, useState } from 'react';

const VISIBLE_FOR = 5000;

/**
 * Confirms an action wherever the admin has scrolled to. It leaves by itself,
 * but waits while the pointer rests on it.
 */
export default function Toast({ message }: { message: string }) {
    const [open, setOpen] = useState(true);
    const [held, setHeld] = useState(false);

    useEffect(() => {
        if (held) {
            return;
        }

        const timer = window.setTimeout(() => setOpen(false), VISIBLE_FOR);

        return () => window.clearTimeout(timer);
    }, [held]);

    return (
        <div
            role="status"
            className="pointer-events-none fixed inset-x-4 bottom-4 z-50 flex justify-center sm:right-6 sm:bottom-6 sm:left-auto"
        >
            {open && (
                <div
                    onPointerEnter={() => setHeld(true)}
                    onPointerLeave={() => setHeld(false)}
                    className="pointer-events-auto flex w-full max-w-sm animate-pop items-start gap-3 rounded-[14px] bg-ink px-4 py-3.5 text-sm font-semibold text-white shadow-[0_16px_40px_rgba(0,0,0,0.22)]"
                >
                    <Icon name="check" className="mt-px h-4 w-4 shrink-0" />
                    <p className="flex-1">{message}</p>
                    <button
                        type="button"
                        onClick={() => setOpen(false)}
                        aria-label="Tutup pesan"
                        className="-m-1 rounded-full p-1 text-white/70 transition hover:text-white"
                    >
                        <Icon name="close" className="h-4 w-4" />
                    </button>
                </div>
            )}
        </div>
    );
}
