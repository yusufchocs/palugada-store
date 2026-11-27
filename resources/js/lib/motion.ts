export function prefersReducedMotion(): boolean {
    return (
        typeof window !== 'undefined' &&
        window.matchMedia('(prefers-reduced-motion: reduce)').matches
    );
}

/** Scroll to an element on the current page, gently when motion is welcome. */
export function scrollToId(id: string): boolean {
    const target = document.getElementById(id);

    target?.scrollIntoView({
        behavior: prefersReducedMotion() ? 'auto' : 'smooth',
    });

    return target !== null;
}
