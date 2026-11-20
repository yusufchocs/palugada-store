import type { ReactNode } from 'react';

export const fieldClass =
    'w-full rounded-[12px] border border-border-input bg-white px-3 py-2.5 text-sm text-ink outline-none focus:border-primary disabled:cursor-not-allowed disabled:bg-canvas disabled:text-muted';

export default function FormField({
    label,
    error,
    hint,
    htmlFor,
    children,
}: {
    label: string;
    error?: string;
    hint?: string;
    htmlFor: string;
    children: ReactNode;
}) {
    return (
        <div className="flex flex-col gap-1.5">
            <label htmlFor={htmlFor} className="text-sm font-semibold text-ink">
                {label}
            </label>
            {children}
            {hint && !error && <p className="text-xs text-muted">{hint}</p>}
            {error && <p className="text-sm text-red-600">{error}</p>}
        </div>
    );
}
