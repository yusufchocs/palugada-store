import { useEffect, useRef, useState } from 'react';

/**
 * Whether the element is on screen. With `once`, it stays true after the first
 * sighting.
 */
export function useInView<T extends Element>({
    once = false,
}: { once?: boolean } = {}) {
    const ref = useRef<T>(null);
    // null until the browser has reported, so nothing reacts to a guess.
    const [inView, setInView] = useState<boolean | null>(null);

    useEffect(() => {
        const element = ref.current;

        if (!element) {
            return;
        }

        const observer = new IntersectionObserver(([entry]) => {
            setInView(entry.isIntersecting);

            if (once && entry.isIntersecting) {
                observer.disconnect();
            }
        });

        observer.observe(element);

        return () => observer.disconnect();
    }, [once]);

    return [ref, inView] as const;
}
