import { store } from '@/actions/App/Http/Controllers/Auth/RegisteredUserController';
import NewAccountFields from '@/components/new-account-fields';
import AuthLayout from '@/layouts/auth-layout';
import { login } from '@/routes';
import { Form, Head, Link } from '@inertiajs/react';

export default function Register() {
    return (
        <AuthLayout
            title="Daftar Akun"
            description="Buat akun pembeli untuk berbelanja di Palugada."
        >
            <Head title="Daftar Akun" />

            <Form
                {...store.form.post()}
                resetOnError={['password', 'password_confirmation']}
                disableWhileProcessing
            >
                {({ errors, processing }) => (
                    <div className="flex flex-col gap-4">
                        <NewAccountFields errors={errors} />

                        <button
                            type="submit"
                            className="mt-2 h-12 rounded-full bg-primary px-4 text-base font-semibold text-white transition hover:bg-primary-hover disabled:opacity-60"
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
