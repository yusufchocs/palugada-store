import FlashToast from '@/components/flash-toast';
import FloatingChat from '@/components/floating-chat';
import Footer from '@/components/footer';
import Navbar from '@/components/navbar';
import type { PropsWithChildren } from 'react';

export default function StorefrontLayout({
    floatingChat = true,
    children,
}: PropsWithChildren<{ floatingChat?: boolean }>) {
    return (
        <div className="flex min-h-screen flex-col bg-white text-ink">
            <Navbar />
            <main className="flex-1">{children}</main>
            <Footer roomForBar={!floatingChat} />
            {floatingChat && <FloatingChat />}
            <FlashToast />
        </div>
    );
}
