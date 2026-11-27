const base =
    'inline-flex items-center justify-center gap-2 rounded-full font-semibold transition duration-200 active:scale-[0.97] disabled:cursor-not-allowed disabled:opacity-50';

/** Pill buttons from the design file: primary, outlined and destructive. */
export const buttonVariant = {
    primary: `${base} bg-primary text-white hover:bg-primary-hover`,
    secondary: `${base} border border-primary bg-white text-primary hover:bg-canvas`,
    danger: `${base} bg-danger text-white hover:opacity-90`,
};

export const buttonSize = {
    large: 'h-12 px-6 text-base',
    medium: 'h-9 px-4 text-sm',
};

export function button(
    variant: keyof typeof buttonVariant = 'primary',
    size: keyof typeof buttonSize = 'medium',
): string {
    return `${buttonVariant[variant]} ${buttonSize[size]}`;
}
