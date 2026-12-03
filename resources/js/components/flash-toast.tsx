import Toast from '@/components/toast';
import { usePage } from '@inertiajs/react';
import { useState } from 'react';

/** Announces the message the last action left behind. */
export default function FlashToast() {
    const { flash } = usePage().props;
    // Each response brings a new flash object, so a repeated message such as
    // booking the same unit twice is announced again.
    const [announcement, setAnnouncement] = useState({
        source: flash,
        count: 0,
    });

    if (announcement.source !== flash) {
        setAnnouncement({ source: flash, count: announcement.count + 1 });
    }

    return flash?.status ? (
        <Toast key={announcement.count} message={flash.status} />
    ) : null;
}
