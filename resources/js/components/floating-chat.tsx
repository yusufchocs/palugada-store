import whatsappIcon from '@/images/design/button-whatsapp.svg';
import { useScrolledPast } from '@/hooks/use-scrolled-past';
import { whatsappUrl } from '@/lib/whatsapp';
import { usePage } from '@inertiajs/react';

/** A chat shortcut that stays within reach once the page is scrolled. */
export default function FloatingChat() {
    const { store } = usePage().props;
    const visible = useScrolledPast(500);

    if (!visible) {
        return null;
    }

    return (
        <a
            href={whatsappUrl(store.whatsapp)}
            target="_blank"
            rel="noreferrer noopener"
            aria-label="Chat toko lewat WhatsApp"
            className="group fixed right-4 bottom-4 z-40 flex h-14 animate-pop items-center rounded-full bg-primary px-[17px] text-white shadow-[0_12px_30px_rgba(0,113,227,0.35)] transition-colors hover:bg-primary-hover sm:right-6 sm:bottom-6"
        >
            <img src={whatsappIcon} alt="" className="h-[22px] w-[22px]" />
            <span className="max-w-0 overflow-hidden text-sm font-semibold whitespace-nowrap transition-all duration-300 ease-glide group-hover:max-w-40 group-hover:pl-2.5 group-focus-visible:max-w-40 group-focus-visible:pl-2.5">
                Chat toko
            </span>
        </a>
    );
}
