import Icon, { type IconName } from '@/components/icon';
import type { ReactNode } from 'react';

export default function EmptyState({
    icon,
    title,
    description,
    children,
}: {
    icon: IconName;
    title: string;
    description: string;
    children?: ReactNode;
}) {
    return (
        <div className="flex flex-col items-center rounded-[18px] bg-canvas px-6 py-14 text-center">
            <span className="flex h-12 w-12 items-center justify-center rounded-full bg-white text-muted">
                <Icon name={icon} />
            </span>
            <p className="mt-4 text-lg font-semibold text-ink">{title}</p>
            <p className="mt-1 max-w-md text-sm text-muted">{description}</p>
            {children && <div className="mt-5">{children}</div>}
        </div>
    );
}
