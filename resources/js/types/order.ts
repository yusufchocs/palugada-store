import type { Product } from './catalog';

export type OrderType = 'STORE_PICKUP' | 'DELIVERY';

/**
 * Real backend payment_status values. There is no distinct "completed"
 * state: a finished handover is still PAID, just with wa_confirmed = true
 * and booking_verified_at set.
 */
export type OrderStatus =
    | 'PENDING'
    | 'PAID'
    | 'EXPIRED'
    | 'FAILED'
    | 'CANCELLED';

/** The address already holds street, city, province and postal code. */
export type ShippingAddress = {
    recipient_name: string;
    phone: string;
    address: string;
};

export type OrderCustomer = {
    id: number;
    name: string;
    email?: string;
};

/** Order as served to admin screens, with its product and buyer loaded. */
export type AdminOrder = {
    id: number;
    order_number: string;
    total_amount: string;
    order_type: OrderType;
    pickup_verification_code: string | null;
    shipping_address: ShippingAddress | null;
    shipping_tracking_number: string | null;
    wa_confirmed: boolean;
    status: OrderStatus;
    booking_verified_at: string | null;
    warranty_valid_until: string | null;
    product: Product;
    user: OrderCustomer;
    verified_by_admin: { id: number; name: string } | null;
};

export type FulfillmentQueueItem = {
    id: number;
    order_number: string;
    order_type: OrderType;
    wa_confirmed: boolean;
    product: { id: number; model_name: string };
    user: { id: number; name: string };
};
