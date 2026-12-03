import type { Auth } from '@/types/auth';
import type { StoreProfile } from '@/types/store';

declare module '@inertiajs/core' {
    export interface InertiaConfig {
        sharedPageProps: {
            name: string;
            auth: Auth;
            store: StoreProfile;
            cartCount: number;
            flash: { status: string | null };
            [key: string]: unknown;
        };
    }
}
