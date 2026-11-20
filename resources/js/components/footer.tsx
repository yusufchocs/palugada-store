import { index as catalogIndex } from '@/actions/App/Http/Controllers/CatalogController';
import home from '@/actions/App/Http/Controllers/HomeController';

export default function Footer() {
    return (
        <footer className="border-t border-[#E5E7EB] bg-surface">
            <div className="mx-auto flex max-w-7xl flex-col items-center justify-between gap-4 px-6 py-7 md:flex-row">
                <div className="text-center md:text-left">
                    <p className="text-base font-black text-ink">PaluGada</p>
                    <p className="mt-1 text-xs text-muted">
                        © 2026 PaluGada. Unit terverifikasi, layanan terpercaya.
                    </p>
                </div>

                <nav className="flex items-center gap-5 text-sm font-medium text-ink">
                    <a href={home.url()} className="hover:text-primary">
                        Beranda
                    </a>
                    <a href={catalogIndex.url()} className="hover:text-primary">
                        Katalog
                    </a>
                    <a
                        href={`${home.url()}#lokasi`}
                        className="hover:text-primary"
                    >
                        Lokasi Toko
                    </a>
                </nav>
            </div>
        </footer>
    );
}
