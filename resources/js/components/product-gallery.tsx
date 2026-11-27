import Icon, { type IconName } from '@/components/icon';
import imageIcon from '@/images/design/image.svg';
import type { Product } from '@/types';
import { useRef, useState, type PointerEvent } from 'react';

/** A drag shorter than this is a tap, not a swipe. */
const SWIPE_DISTANCE = 40;

function Arrow({
    icon,
    label,
    onClick,
    className,
}: {
    icon: IconName;
    label: string;
    onClick: () => void;
    className: string;
}) {
    return (
        <button
            type="button"
            onClick={onClick}
            aria-label={label}
            className={`absolute top-1/2 z-10 flex h-10 w-10 -translate-y-1/2 items-center justify-center rounded-full border border-border bg-white/90 text-ink shadow transition active:scale-90 ${className}`}
        >
            <Icon name={icon} />
        </button>
    );
}

/**
 * The unit's photos. Buyers of a used phone want a close look, so a photo can
 * be swiped, opened full screen and magnified where the pointer is.
 */
export default function ProductGallery({ product }: { product: Product }) {
    const photos = product.image_urls;
    const [active, setActive] = useState(0);
    const [zoomed, setZoomed] = useState(false);
    const [origin, setOrigin] = useState('50% 50%');
    const viewer = useRef<HTMLDialogElement>(null);
    const dragStart = useRef<number | null>(null);
    const swiped = useRef(false);
    const several = photos.length > 1;
    const name = `${product.name} ${product.variant}`;

    function show(position: number) {
        setActive((position + photos.length) % photos.length);
        setZoomed(false);
    }

    function startDrag(event: PointerEvent) {
        dragStart.current = event.clientX;
        swiped.current = false;
    }

    function endDrag(event: PointerEvent) {
        const distance = event.clientX - (dragStart.current ?? event.clientX);
        dragStart.current = null;

        if (several && Math.abs(distance) > SWIPE_DISTANCE) {
            swiped.current = true;
            show(active + (distance < 0 ? 1 : -1));
        }
    }

    function aim(event: PointerEvent<HTMLElement>) {
        const box = event.currentTarget.getBoundingClientRect();
        const x = ((event.clientX - box.left) / box.width) * 100;
        const y = ((event.clientY - box.top) / box.height) * 100;

        setOrigin(`${x}% ${y}%`);
    }

    if (photos.length === 0) {
        return (
            <div className="flex aspect-square items-center justify-center rounded-[18px] border border-border">
                <span className="flex flex-col items-center gap-2 text-sm text-muted">
                    <img src={imageIcon} alt="" />
                    Foto menyusul
                </span>
            </div>
        );
    }

    return (
        <div className="min-w-0">
            <div className="group relative">
                <button
                    type="button"
                    onClick={() => {
                        if (!swiped.current) {
                            viewer.current?.showModal();
                        }
                    }}
                    onPointerDown={startDrag}
                    onPointerUp={endDrag}
                    aria-label="Perbesar foto"
                    className="block aspect-square w-full cursor-zoom-in touch-pan-y overflow-hidden rounded-[18px] border border-border p-8"
                >
                    <img
                        key={photos[active]}
                        src={photos[active]}
                        alt={`${name}, foto ${active + 1}`}
                        draggable={false}
                        style={{
                            viewTransitionName: `unit-photo-${product.id}`,
                        }}
                        className="h-full w-full animate-fade object-contain transition-[scale] duration-500 ease-glide select-none group-hover:scale-[1.03]"
                    />
                </button>

                <span className="pointer-events-none absolute right-3 bottom-3 flex items-center gap-1.5 rounded-full bg-white/90 px-3 py-1.5 text-xs font-semibold text-ink shadow-sm">
                    <Icon name="search" className="h-3.5 w-3.5" />
                    Perbesar
                </span>

                {several && (
                    <>
                        <Arrow
                            icon="chevron-left"
                            label="Foto sebelumnya"
                            onClick={() => show(active - 1)}
                            className="left-3 md:opacity-0 md:group-hover:opacity-100 md:focus-visible:opacity-100"
                        />
                        <Arrow
                            icon="chevron-right"
                            label="Foto berikutnya"
                            onClick={() => show(active + 1)}
                            className="right-3 md:opacity-0 md:group-hover:opacity-100 md:focus-visible:opacity-100"
                        />
                    </>
                )}
            </div>

            {several && (
                <div className="mt-3 flex gap-2 overflow-x-auto pb-1">
                    {photos.map((url, position) => (
                        <button
                            key={url}
                            type="button"
                            onClick={() => show(position)}
                            aria-label={`Lihat foto ${position + 1}`}
                            aria-current={position === active}
                            className={`flex h-16 w-16 shrink-0 items-center justify-center rounded-[12px] border-2 p-1.5 transition active:scale-95 ${
                                position === active
                                    ? 'border-primary'
                                    : 'border-border hover:border-border-input'
                            }`}
                        >
                            <img
                                src={url}
                                alt=""
                                className="h-full w-full object-contain"
                            />
                        </button>
                    ))}
                </div>
            )}

            <dialog
                ref={viewer}
                aria-label={`Foto ${name}`}
                onClose={() => setZoomed(false)}
                onKeyDown={(event) => {
                    if (several && event.key === 'ArrowLeft') {
                        show(active - 1);
                    }

                    if (several && event.key === 'ArrowRight') {
                        show(active + 1);
                    }
                }}
                className="motion-dialog m-auto h-[92dvh] max-h-none w-[min(96vw,1000px)] max-w-none overflow-hidden rounded-[18px] bg-white backdrop:bg-black/80"
            >
                <div className="flex h-full flex-col">
                    <div className="flex items-center justify-between gap-3 border-b border-border px-4 py-3">
                        <p className="text-sm font-semibold text-ink">
                            {active + 1} / {photos.length}
                            <span className="ml-3 font-medium text-muted">
                                {zoomed
                                    ? 'Klik untuk memperkecil'
                                    : 'Klik foto untuk memperbesar'}
                            </span>
                        </p>
                        <button
                            type="button"
                            onClick={() => viewer.current?.close()}
                            aria-label="Tutup"
                            className="rounded-full p-2 text-ink transition hover:bg-canvas"
                        >
                            <Icon name="close" />
                        </button>
                    </div>

                    <div className="relative min-h-0 flex-1">
                        <button
                            type="button"
                            onClick={(event) => {
                                if (swiped.current) {
                                    return;
                                }

                                // A keyboard "click" has no position to aim at.
                                if (event.detail === 0) {
                                    setOrigin('50% 50%');
                                }

                                setZoomed((value) => !value);
                            }}
                            onPointerDown={(event) => {
                                aim(event);
                                startDrag(event);
                            }}
                            onPointerUp={(event) => {
                                if (!zoomed) {
                                    endDrag(event);
                                }
                            }}
                            onPointerMove={(event) => {
                                if (zoomed) {
                                    aim(event);
                                }
                            }}
                            aria-label={
                                zoomed ? 'Perkecil foto' : 'Perbesar foto'
                            }
                            className={`h-full w-full overflow-hidden p-4 ${
                                zoomed
                                    ? 'cursor-zoom-out touch-none'
                                    : 'cursor-zoom-in touch-pan-y'
                            }`}
                        >
                            <img
                                src={photos[active]}
                                alt={`${name}, foto ${active + 1}`}
                                draggable={false}
                                style={{
                                    transformOrigin: origin,
                                    scale: zoomed ? '2.4' : '1',
                                }}
                                className="h-full w-full object-contain transition-[scale] duration-300 ease-glide select-none"
                            />
                        </button>

                        {several && (
                            <>
                                <Arrow
                                    icon="chevron-left"
                                    label="Foto sebelumnya"
                                    onClick={() => show(active - 1)}
                                    className="left-3"
                                />
                                <Arrow
                                    icon="chevron-right"
                                    label="Foto berikutnya"
                                    onClick={() => show(active + 1)}
                                    className="right-3"
                                />
                            </>
                        )}
                    </div>
                </div>
            </dialog>
        </div>
    );
}
