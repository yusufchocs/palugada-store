import Footer from '@/components/footer';
import Navbar from '@/components/navbar';
import type { PropsWithChildren } from 'react';

export default function StorefrontLayout({ children }: PropsWithChildren) {
    return (
        <div className="flex min-h-screen flex-col bg-canvas text-ink">
            <Navbar />
            <main className="flex-1">{children}</main>
            <Footer />
        </div>
    );
}
