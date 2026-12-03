export type OrderStatus =
    | 'PENDING_PAYMENT'
    | 'PAYMENT_REVIEW'
    | 'PAID'
    | 'COMPLETED'
    | 'CANCELLED';

export type PaymentMethod = 'QRIS' | 'TRANSFER';

export type BankAccount = {
    name: string;
    account_number: string;
    account_name: string;
};

export type PaymentInfo = {
    banks: BankAccount[];
    qris_image: string | null;
    bank_is_example: boolean;
    qris_is_example: boolean;
};

export type OrderItem = {
    id: number;
    name: string;
    variant: string;
    masked_imei: string;
    price: number;
};

export type Order = {
    code: string;
    status: OrderStatus;
    status_label: string;
    cancel_reason: string | null;
    rejection_reason: string | null;
    /** The method's label, once a proof was sent. */
    payment_method: string | null;
    /** Names the current proof, so staff accept only what they saw. */
    proof_key: string | null;
    total: number;
    created_at: string;
    payment_due_at: string;
    proof_uploaded_at: string | null;
    paid_at: string | null;
    completed_at: string | null;
    items: OrderItem[];
};

export type StaffOrder = Order & {
    buyer: { name: string; email: string; phone: string | null } | null;
    confirmed_by: string | null;
};

export type CartLine = {
    id: number;
    name: string;
    slug: string;
    variant: string;
    price: number | null;
    image: string | null;
    buyable: boolean;
};
