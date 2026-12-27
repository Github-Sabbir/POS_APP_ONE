<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Company;
use App\Models\Branch;
use App\Models\Warehouse;

class DashboardController extends Controller
{
    /**
     * Display the main dashboard.
     */
    public function index()
    {
        // Get total records from database
        $totalProducts = Product::count();
        $totalCompanies = Company::count();
        $totalBranches = Branch::count();
        $totalWarehouses = Warehouse::count();

        // Send data to dashboard view
        return view('dashboard', compact(
            'totalProducts',
            'totalCompanies',
            'totalBranches',
            'totalWarehouses'
        ));
    }
}
