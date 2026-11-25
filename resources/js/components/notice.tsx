import Icon from '@/components/icon';
import type { ReactNode } from 'react';

/** The neutral message box; only an error takes the red icon and text. */
export default function Notice({
    tone = 'info',
    children,
}: {
    tone?: 'info' | 'error';
    children: ReactNode;
}) {
    return (
        <div
            role="status"
            className={`flex items-start gap-3 rounded-[12px] bg-canvas px-4 py-3.5 text-sm font-semibold ${
                tone === 'error' ? 'text-danger' : 'text-ink'
            }`}
        >
            <Icon
                name={tone === 'error' ? 'alert' : 'check'}
                className="mt-px h-4 w-4 shrink-0"
            />
            <div>{children}</div>
        </div>
    );
}
