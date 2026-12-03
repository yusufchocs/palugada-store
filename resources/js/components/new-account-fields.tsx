import TextField from '@/components/text-field';

/** The fields of a new account, for a buyer or a cashier. */
export default function NewAccountFields({
    errors,
    own = true,
}: {
    errors: Partial<Record<string, string>>;
    /** Off when the owner fills in someone else's details. */
    own?: boolean;
}) {
    return (
        <>
            <TextField
                label="Nama"
                name="name"
                required
                maxLength={100}
                autoComplete={own ? 'name' : 'off'}
                error={errors.name}
            />
            <TextField
                label="Email"
                name="email"
                type="email"
                required
                autoComplete={own ? 'email' : 'off'}
                error={errors.email}
            />
            <TextField
                label="Nomor WhatsApp"
                name="phone"
                type="tel"
                inputMode="tel"
                placeholder="08xxxxxxxxxx"
                required
                autoComplete={own ? 'tel' : 'off'}
                error={errors.phone}
            />
            <TextField
                label="Password (minimal 8 karakter)"
                name="password"
                type="password"
                required
                autoComplete="new-password"
                error={errors.password}
            />
            <TextField
                label="Ulangi Password"
                name="password_confirmation"
                type="password"
                required
                autoComplete="new-password"
                error={errors.password_confirmation}
            />
        </>
    );
}
