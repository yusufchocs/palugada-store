import Notice from '@/components/notice';
import home from '@/actions/App/Http/Controllers/HomeController';
import logo from '@/images/design/logo.jpg';
import { Link, usePage } from '@inertiajs/react';
import type { PropsWithChildren } from 'react';

type AuthLayoutProps = PropsWithChildren<{
    title: string;
    description: string;
}>;

export default function AuthLayout({
    title,
    description,
    children,
}: AuthLayoutProps) {
    const status = usePage().props.flash?.status ?? null;

    return (
        <div className="flex min-h-screen items-center justify-center bg-canvas p-4 text-ink">
            <div className="w-full max-w-[420px] rounded-[18px] border border-border bg-white p-6 sm:p-8">
                <div className="mb-6 text-center">
                    <Link href={home.url()} aria-label="Ke beranda toko">
                        <img
                            src={logo}
                            alt=""
                            className="mx-auto h-12 w-12 rounded-full object-cover"
                        />
                    </Link>
                    <h1 className="mt-3 text-3xl font-semibold tracking-tight">
                        {title}
                    </h1>
                    <p className="mt-2 text-base text-muted">{description}</p>
                </div>

                {status && (
                    <div className="mb-5">
                        <Notice>{status}</Notice>
                    </div>
                )}

                {children}
            </div>
        </div>
    );
}
