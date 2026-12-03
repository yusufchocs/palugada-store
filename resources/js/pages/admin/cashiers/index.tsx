import {
    store,
    toggleActive,
    updatePassword,
} from '@/actions/App/Http/Controllers/Admin/CashierController';
import { button } from '@/components/button-styles';
import EmptyState from '@/components/empty-state';
import NewAccountFields from '@/components/new-account-fields';
import TextField from '@/components/text-field';
import AdminLayout from '@/layouts/admin-layout';
import { Form, Head } from '@inertiajs/react';

type Cashier = {
    id: number;
    name: string;
    email: string;
    phone: string | null;
    is_active: boolean;
};

function CashierRow({ cashier }: { cashier: Cashier }) {
    return (
        <li className="p-4">
            <div className="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <div className="min-w-0">
                    <p className="text-sm font-semibold">
                        {cashier.name}
                        {!cashier.is_active && (
                            <span className="ml-2 rounded-full bg-canvas px-2.5 py-0.5 text-xs text-danger">
                                Nonaktif
                            </span>
                        )}
                    </p>
                    <p className="truncate text-xs text-muted">
                        {cashier.email} · {cashier.phone}
                    </p>
                </div>
                <Form
                    {...toggleActive.form.patch(cashier.id)}
                    options={{ preserveScroll: true }}
                    disableWhileProcessing
                >
                    <button type="submit" className={button('secondary')}>
                        {cashier.is_active ? 'Nonaktifkan' : 'Aktifkan'}
                    </button>
                </Form>
            </div>

            <details className="mt-3">
                <summary className="cursor-pointer text-sm font-semibold text-primary">
                    Ganti password
                </summary>
                <Form
                    {...updatePassword.form.patch(cashier.id)}
                    errorBag={`password-${cashier.id}`}
                    options={{ preserveScroll: true }}
                    resetOnSuccess
                    disableWhileProcessing
                >
                    {({ errors }) => (
                        <div className="mt-3 flex flex-col gap-3 sm:max-w-sm">
                            <TextField
                                label="Password Baru"
                                name="password"
                                id={`password-${cashier.id}`}
                                type="password"
                                required
                                autoComplete="new-password"
                                error={errors.password}
                            />
                            <TextField
                                label="Ulangi Password Baru"
                                name="password_confirmation"
                                id={`password-confirmation-${cashier.id}`}
                                type="password"
                                required
                                autoComplete="new-password"
                            />
                            <button
                                type="submit"
                                className={`${button()} self-start`}
                            >
                                Simpan password
                            </button>
                        </div>
                    )}
                </Form>
            </details>
        </li>
    );
}

export default function CashierAccounts({ cashiers }: { cashiers: Cashier[] }) {
    return (
        <AdminLayout title="Akun Kasir">
            <Head title="Akun Kasir" />

            <div className="grid items-start gap-6 lg:grid-cols-[1fr_320px]">
                <section aria-label="Daftar kasir">
                    {cashiers.length === 0 ? (
                        <EmptyState
                            icon="user"
                            title="Belum ada akun kasir."
                            description="Buat akun kasir lewat formulir Tambah Kasir."
                        />
                    ) : (
                        <ul className="divide-y divide-border rounded-[18px] border border-border">
                            {cashiers.map((cashier) => (
                                <CashierRow
                                    key={cashier.id}
                                    cashier={cashier}
                                />
                            ))}
                        </ul>
                    )}
                </section>

                <section className="rounded-[18px] border border-border p-5">
                    <h2 className="text-lg font-semibold">Tambah Kasir</h2>
                    <Form
                        {...store.form.post()}
                        options={{ preserveScroll: true }}
                        resetOnSuccess
                        resetOnError={['password', 'password_confirmation']}
                        disableWhileProcessing
                    >
                        {({ errors, processing }) => (
                            <div className="mt-4 flex flex-col gap-4">
                                <NewAccountFields errors={errors} own={false} />
                                <button type="submit" className={button()}>
                                    {processing
                                        ? 'Menyimpan...'
                                        : 'Buat akun kasir'}
                                </button>
                            </div>
                        )}
                    </Form>
                </section>
            </div>
        </AdminLayout>
    );
}
