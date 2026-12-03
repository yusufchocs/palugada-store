import type { ComponentProps } from 'react';

type TextFieldProps = ComponentProps<'input'> & {
    label: string;
    name: string;
    error?: string;
};

export default function TextField({
    label,
    name,
    id = name,
    error,
    ...props
}: TextFieldProps) {
    return (
        <div className="flex flex-col gap-1.5">
            <label htmlFor={id} className="text-sm font-semibold text-ink">
                {label}
            </label>
            <input
                id={id}
                name={name}
                aria-invalid={Boolean(error)}
                aria-describedby={error ? `${id}-error` : undefined}
                className="rounded-[12px] border border-border-input bg-white px-3 py-2.5 text-sm text-ink outline-none focus:border-primary aria-invalid:border-danger"
                {...props}
            />
            {error && (
                <p id={`${id}-error`} className="text-sm text-danger">
                    {error}
                </p>
            )}
        </div>
    );
}
