export type SalesTotals = {
    orders: number;
    units: number;
    revenue: number;
};

export type SalesReport = {
    totals: SalesTotals;
    by_method: Array<SalesTotals & { method: string }>;
    by_day: Array<SalesTotals & { date: string }>;
    sales: Array<{
        code: string;
        paid_at: string | null;
        status_label: string;
        buyer: string | null;
        method: string | null;
        confirmed_by: string | null;
        items: string[];
        total: number;
    }>;
};
