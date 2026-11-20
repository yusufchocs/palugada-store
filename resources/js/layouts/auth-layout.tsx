import home from '@/actions/App/Http/Controllers/HomeController';
import logoMark from '@/images/logo-mark.jpg';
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
        <div className="flex min-h-screen items-center justify-center bg-canvas p-6 text-ink">
            <div className="w-full max-w-sm">
                <div className="mb-6 text-center">
                    <Link
                        href={home.url()}
                        className="inline-flex flex-col items-center gap-2"
                    >
                        <img
                            src={logoMark}
                            alt=""
                            className="h-12 w-12 rounded-full object-cover"
                        />
                        <span className="text-lg font-black text-ink">
                            PaluGada
                        </span>
                    </Link>
                    <h1 className="mt-3 text-xl font-bold tracking-tight text-ink">
                        {title}
                    </h1>
                    <p className="mt-1 text-sm text-muted">{description}</p>
                </div>

                {status && (
                    <p
                        role="status"
                        className="mb-4 rounded-[16px] border border-primary/20 bg-primary-tint px-4 py-3 text-sm text-ink"
                    >
                        {status}
                    </p>
                )}

                <div className="rounded-[24px] border border-border bg-white p-6 shadow-sm">
                    {children}
                </div>
            </div>
        </div>
    );
}
