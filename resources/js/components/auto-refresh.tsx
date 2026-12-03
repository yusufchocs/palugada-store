import { usePoll } from '@inertiajs/react';

/** How often a page that waits for someone else asks again, in milliseconds. */
const INTERVAL = 15_000;

/**
 * While rendered, reloads the named props, so a payment or its confirmation
 * shows up without pressing reload.
 */
export default function AutoRefresh({ only }: { only: string[] }) {
    usePoll(INTERVAL, { only });

    return null;
}
