export type UserRole = 'BUYER' | 'CASHIER' | 'OWNER';

export type User = {
    id: number;
    name: string;
    email: string;
    role: UserRole;
};

export type Auth = {
    user: User | null;
};
