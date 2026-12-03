<?php

namespace App\Http\Middleware;

use App\Models\Order;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * A computer running XAMPP has no task scheduler, so overdue orders are
 * cancelled when anyone uses the site, before the page reads any stock.
 */
class CancelOverdueOrders
{
    public function handle(Request $request, Closure $next): Response
    {
        Order::cancelOverdue();

        return $next($request);
    }
}
