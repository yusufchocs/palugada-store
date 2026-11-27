import { useInView } from '@/hooks/use-in-view';
import type { PropsWithChildren } from 'react';

/** Lets a group of items settle in one after another when first seen. */
export default function Reveal({
    delay = 0,
    className = '',
    children,
}: PropsWithChildren<{ delay?: number; className?: string }>) {
    const [ref, seen] = useInView<HTMLDivElement>({ once: true });

    return (
        <div
            ref={ref}
            data-visible={seen === true}
            style={{ transitionDelay: `${delay}ms` }}
            className={`reveal ${className}`}
        >
            {children}
        </div>
    );
}
