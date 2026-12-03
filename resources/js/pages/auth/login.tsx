import { store } from '@/actions/App/Http/Controllers/Auth/AuthenticatedSessionController';
import { create as forgotPassword } from '@/actions/App/Http/Controllers/Auth/PasswordResetLinkController';
import TextField from '@/components/text-field';
import AuthLayout from '@/layouts/auth-layout';
import { register } from '@/routes';
import { Form, Head, Link } from '@inertiajs/react';

export default function Login() {
    return (
        <AuthLayout
            title="Masuk"
            description="Untuk pembeli, kasir, dan pemilik toko."
        >
            <Head title="Masuk" />

            <Form
                {...store.form.post()}
                resetOnError={['password']}
                disableWhileProcessing
            >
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

                        <TextField
                            label="Password"
                            name="password"
                            type="password"
                            required
                            autoComplete="current-password"
                            error={errors.password}
                        />

                        <div className="flex items-center justify-between gap-3 text-sm">
                            <label className="flex items-center gap-2 text-muted">
                                <input
                                    name="remember"
                                    type="checkbox"
                                    value="1"
                                    className="accent-primary"
                                />
                                Ingat saya
                            </label>
                            <Link
                                href={forgotPassword.url()}
                                className="font-semibold text-primary hover:text-primary-hover"
                            >
                                Lupa password?
                            </Link>
                        </div>

                        <button
                            type="submit"
                            className="mt-2 h-12 rounded-full bg-primary px-4 text-base font-semibold text-white transition hover:bg-primary-hover disabled:opacity-60"
                        >
                            {processing ? 'Memproses...' : 'Masuk'}
                        </button>

                        <p className="text-center text-sm text-muted">
                            Belum punya akun?{' '}
                            <Link
                                href={register.url()}
                                className="font-semibold text-primary hover:text-primary-hover"
                            >
                                Daftar
                            </Link>
                        </p>
                    </div>
                )}
            </Form>
        </AuthLayout>
    );
}
