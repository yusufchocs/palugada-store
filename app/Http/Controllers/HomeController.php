<?php

namespace App\Http\Controllers;

use App\Models\Product;
use Inertia\Inertia;
use Inertia\Response;

/**
 * BERANDA
 *
 * URL: GET /
 *
 * Menampilkan maksimal 8 unit unggulan (ditandai pemilik) yang masih tampil di katalog.
 */
class HomeController extends Controller
{
    public function __invoke(): Response
    {
        return Inertia::render('home', [
            'featuredProducts' => Product::query()
                ->listed()
                ->featured()
                ->with('brand:id,name')
                ->latest('created_at')
                ->take(8)
                ->get(),
        ]);
    }
}
