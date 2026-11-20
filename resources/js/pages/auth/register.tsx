import { login } from '@/routes';
import { store } from '@/actions/App/Http/Controllers/Auth/RegisteredUserController';
import TextField from '@/components/text-field';
import AuthLayout from '@/layouts/auth-layout';
import { Form, Head, Link } from '@inertiajs/react';

export default function Register() {
    return (
        <AuthLayout
            title="Daftar Akun"
            description="Buat akun untuk mulai booking unit."
        >
            <Head title="Daftar" />

            <Form
                {...store.form.post()}
                resetOnError={['password', 'password_confirmation']}
                disableWhileProcessing
            >
                {({ errors, processing }) => (
                    <div className="flex flex-col gap-4">
                        <TextField
                            label="Nama Lengkap"
                            name="name"
                            type="text"
                            required
                            autoFocus
                            autoComplete="name"
                            error={errors.name}
                        />

                        <TextField
                            label="Email"
                            name="email"
                            type="email"
                            required
                            autoComplete="email"
                            error={errors.email}
                        />

                        <TextField
                            label="Password"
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

                        <button
                            type="submit"
                            className="mt-2 rounded-full bg-primary px-4 py-2.5 text-sm font-bold text-white transition hover:bg-primary-hover disabled:opacity-60"
                        >
                            {processing ? 'Memproses...' : 'Daftar'}
                        </button>

                        <p className="text-center text-sm text-muted">
                            Sudah punya akun?{' '}
                            <Link
                                href={login.url()}
                                className="font-semibold text-primary hover:text-primary-hover"
                            >
                                Masuk
                            </Link>
                        </p>
                    </div>
                )}
            </Form>
        </AuthLayout>
    );
}
