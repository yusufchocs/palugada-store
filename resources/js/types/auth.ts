export type Admin = {
    id: number;
    username: string;
    email: string;
    name: string;
    created_at: string;
    updated_at: string;
    [key: string]: unknown; // This allows for additional properties...
};

export type Auth = {
    admin: Admin | null;
};
