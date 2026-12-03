import { account } from '@/routes';
import { dashboard as ownerDashboard } from '@/routes/admin';
import { dashboard as cashierDashboard } from '@/routes/cashier';
import type { UserRole } from '@/types';

/** Where each role's own pages start, and what the link to them is called. */
export function accountHome(role: UserRole): { label: string; href: string } {
    switch (role) {
        case 'OWNER':
            return { label: 'Dashboard', href: ownerDashboard.url() };
        case 'CASHIER':
            return { label: 'Meja Kasir', href: cashierDashboard.url() };
        case 'BUYER':
            return { label: 'Akun Saya', href: account.url() };
    }
}
