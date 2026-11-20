<?php

namespace App\Http\Controllers;

use App\Models\Product;
use Inertia\Inertia;
use Inertia\Response;

class HomeController extends Controller
{
    /**
     * Show the storefront landing page.
     */
    public function __invoke(): Response
    {
        return Inertia::render('home', [
            'featuredProducts' => Product::query()
                ->available()
                ->featured()
                ->with('brand:id,name')
                ->latest('created_at')
                ->take(8)
                ->get(),
            'store' => config('palugada.store'),
        ]);
    }
}
