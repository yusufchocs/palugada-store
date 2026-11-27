import { index as catalogIndex } from '@/actions/App/Http/Controllers/CatalogController';
import { button } from '@/components/button-styles';
import circle from '@/images/design/banner-circle.svg';
import banner from '@/images/design/banner.png';
import instagramIcon from '@/images/design/button-instagram.svg';
import mapPinButtonIcon from '@/images/design/button-map-pin.svg';
import { prefersReducedMotion, scrollToId } from '@/lib/motion';
import { Link, usePage } from '@inertiajs/react';
import type { CSSProperties, PointerEvent } from 'react';

const headline = ['TENTUKAN', 'HANDPHONE', 'TERBAIK', 'KAMU'];

/** Layers drift with the pointer by different amounts, which gives depth. */
const drift = (x: number, y: number): CSSProperties => ({
    transform: `translate3d(calc(var(--px, 0) * ${x}px), calc(var(--py, 0) * ${y}px), 0)`,
});

export default function Hero() {
    const { store } = usePage().props;

    function follow(event: PointerEvent<HTMLElement>) {
        if (event.pointerType !== 'mouse' || prefersReducedMotion()) {
            return;
        }

        const box = event.currentTarget.getBoundingClientRect();
        const x = (event.clientX - box.left) / box.width - 0.5;
        const y = (event.clientY - box.top) / box.height - 0.5;

        event.currentTarget.style.setProperty('--px', x.toFixed(3));
        event.currentTarget.style.setProperty('--py', y.toFixed(3));
    }

    function settle(event: PointerEvent<HTMLElement>) {
        event.currentTarget.style.setProperty('--px', '0');
        event.currentTarget.style.setProperty('--py', '0');
    }

    return (
        <section
            onPointerMove={follow}
            onPointerLeave={settle}
            className="relative -mt-[76px] overflow-hidden bg-canvas pt-[76px] lg:pt-0"
        >
            <div
                style={drift(-36, -24)}
                className="pointer-events-none absolute top-0 -left-80 hidden transition-transform duration-700 ease-glide lg:block"
            >
                <img src={circle} alt="" />
            </div>
            <div
                style={drift(44, 30)}
                className="pointer-events-none absolute -top-52 -right-72 hidden transition-transform duration-700 ease-glide lg:block"
            >
                <img src={circle} alt="" />
            </div>

            <div className="relative mx-auto grid max-w-[1440px] lg:h-[500px] lg:grid-cols-[1.18fr_1fr]">
                <div className="animate-slide-in self-end">
                    <div
                        style={drift(22, 10)}
                        className="transition-transform duration-500 ease-glide"
                    >
                        <img
                            src={banner}
                            alt="Empat iPhone dalam warna berbeda"
                            className="h-56 w-full object-cover object-top md:h-80 lg:h-[440px]"
                        />
                    </div>
                </div>

                <div className="self-center px-4 py-6 sm:px-6 lg:px-0 lg:pt-[76px] lg:pb-0">
                    <h1 className="max-w-[620px] text-3xl font-semibold tracking-tight text-ink md:text-5xl md:leading-[52px]">
                        {headline.map((word, position) => (
                            <span key={word}>
                                <span
                                    style={{
                                        animationDelay: `${150 + position * 90}ms`,
                                    }}
                                    className="inline-block animate-rise"
                                >
                                    {word}
                                </span>{' '}
                            </span>
                        ))}
                    </h1>
                    <p
                        style={{ animationDelay: '480ms' }}
                        className="mt-3 animate-rise text-base font-medium text-primary"
                    >
                        {store.opening_hours}
                    </p>
                    <div
                        style={{ animationDelay: '560ms' }}
                        className="mt-5 grid animate-rise grid-cols-2 gap-3 sm:flex sm:flex-wrap lg:mt-7"
                    >
                        <Link
                            href={catalogIndex.url()}
                            className={`${button('primary', 'large')} col-span-2`}
                        >
                            Lihat Produk
                        </Link>
                        <a
                            href="#lokasi"
                            onClick={(event) => {
                                if (scrollToId('lokasi')) {
                                    event.preventDefault();
                                }
                            }}
                            className={`${button('secondary', 'large')} whitespace-nowrap max-sm:px-3`}
                        >
                            Lokasi Toko
                            <img src={mapPinButtonIcon} alt="" />
                        </a>
                        <a
                            href={store.instagram}
                            target="_blank"
                            rel="noreferrer noopener"
                            className={`${button('secondary', 'large')} whitespace-nowrap max-sm:px-3`}
                        >
                            Instagram
                            <img src={instagramIcon} alt="" />
                        </a>
                    </div>
                </div>
            </div>
        </section>
    );
}
