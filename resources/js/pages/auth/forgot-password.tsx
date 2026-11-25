import { store } from '@/actions/App/Http/Controllers/Auth/PasswordResetLinkController';
import TextField from '@/components/text-field';
import AuthLayout from '@/layouts/auth-layout';
import { login } from '@/routes';
import { Form, Head, Link } from '@inertiajs/react';

export default function ForgotPassword() {
    return (
        <AuthLayout
            title="Lupa Password"
            description="Masukkan email akun Anda. Kami kirimkan tautan untuk membuat password baru."
        >
            <Head title="Lupa Password" />

            <Form {...store.form.post()} disableWhileProcessing>
                {({ errors, processing }) => (
                    <div className="flex flex-col gap-4">
                        <TextField
                            label="Email"
                            name="email"
                            type="email"
                            required
                            autoFocus
                            autoComplete="email"
                            error={errors.email}
                        />

                        <button
                            type="submit"
                            className="mt-2 h-12 rounded-full bg-primary px-4 text-base font-semibold text-white transition hover:bg-primary-hover disabled:opacity-60"
                        >
                            {processing ? 'Mengirim...' : 'Kirim Tautan Reset'}
                        </button>

                        <p className="text-center text-sm text-muted">
                            Sudah ingat?{' '}
                            <Link
                                href={login.url()}
                                className="font-semibold text-primary hover:text-primary-hover"
                            >
                                Kembali ke halaman masuk
                            </Link>
                        </p>
                    </div>
                )}
            </Form>
        </AuthLayout>
    );
}
