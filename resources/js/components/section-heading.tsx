import Icon from '@/components/icon';
import { Link } from '@inertiajs/react';

export default function SectionHeading({
    eyebrow,
    title,
    description,
    link,
}: {
    eyebrow: string;
    title: string;
    description?: string;
    link?: { href: string; label: string };
}) {
    return (
        <div className="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <p className="text-sm font-semibold text-muted">{eyebrow}</p>
                <h2 className="mt-2 text-2xl font-semibold tracking-tight text-ink md:text-4xl">
                    {title}
                </h2>
                {description && (
                    <p className="mt-2 text-base text-muted md:text-lg">
                        {description}
                    </p>
                )}
            </div>
            {link && (
                <Link
                    href={link.href}
                    className="inline-flex shrink-0 items-center gap-1 text-base font-semibold text-primary hover:text-primary-hover"
                >
                    {link.label}
                    <Icon name="chevron-right" className="h-4 w-4" />
                </Link>
            )}
        </div>
    );
}
