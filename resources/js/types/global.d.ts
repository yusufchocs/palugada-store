import type { Auth } from '@/types/auth';
import type { StoreProfile } from '@/types/store';

declare module 'react' {
    interface InputHTMLAttributes<T> {
        passwordrules?: string;
    }
}

declare module '@inertiajs/core' {
    export interface InertiaConfig {
        sharedPageProps: {
            name: string;
            auth: Auth;
            store: StoreProfile;
            flash: { status: string | null };
            sidebarOpen: boolean;
            [key: string]: unknown;
        };
    }
}
