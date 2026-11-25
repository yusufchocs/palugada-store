import { store } from '@/actions/App/Http/Controllers/Auth/NewPasswordController';
import TextField from '@/components/text-field';
import AuthLayout from '@/layouts/auth-layout';
import { Form, Head } from '@inertiajs/react';

export default function ResetPassword({
    token,
    email,
}: {
    token: string;
    email: string;
}) {
    return (
        <AuthLayout
            title="Buat Password Baru"
            description="Pilih password baru untuk akun Anda."
        >
            <Head title="Buat Password Baru" />

            <Form
                {...store.form.post()}
                resetOnError={['password', 'password_confirmation']}
                disableWhileProcessing
            >
                {({ errors, processing }) => (
                    <div className="flex flex-col gap-4">
                        <input type="hidden" name="token" value={token} />

                        <TextField
                            label="Email"
                            name="email"
                            type="email"
                            required
                            defaultValue={email}
                            autoComplete="email"
                            error={errors.email}
                        />

                        <TextField
                            label="Password Baru"
                            name="password"
                            type="password"
                            required
                            autoFocus
                            autoComplete="new-password"
                            error={errors.password}
                        />

                        <TextField
                            label="Ulangi Password Baru"
                            name="password_confirmation"
                            type="password"
                            required
                            autoComplete="new-password"
                            error={errors.password_confirmation}
                        />

                        <button
                            type="submit"
                            className="mt-2 h-12 rounded-full bg-primary px-4 text-base font-semibold text-white transition hover:bg-primary-hover disabled:opacity-60"
                        >
                            {processing ? 'Menyimpan...' : 'Simpan Password'}
                        </button>
                    </div>
                )}
            </Form>
        </AuthLayout>
    );
}
