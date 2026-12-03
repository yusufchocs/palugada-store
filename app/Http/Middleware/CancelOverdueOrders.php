<?php

namespace App\Http\Middleware;

use App\Models\Order;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * PEMBATALAN OTOMATIS PESANAN YANG LEWAT BATAS BAYAR
 *
 * Berjalan di SETIAP halaman (didaftarkan di bootstrap/app.php).
 *
 * Kenapa di middleware dan bukan penjadwal (cron)? Laptop dengan XAMPP tidak
 * punya penjadwal tugas yang berjalan sendiri. Jadi pemeriksaan dilakukan
 * setiap kali ada yang membuka web, sebelum halaman membaca stok, sehingga
 * stok yang ditampilkan selalu sudah benar.
 */
class CancelOverdueOrders
{
    public function handle(Request $request, Closure $next): Response
    {
        Order::cancelOverdue();

        return $next($request);
    }
}
