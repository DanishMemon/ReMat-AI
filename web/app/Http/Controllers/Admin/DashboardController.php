<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BusinessProfile;
use App\Models\MaterialCategory;
use App\Models\MaterialListing;
use App\Models\MaterialMatch;
use App\Models\MaterialRequirement;
use App\Models\User;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Admin/Dashboard', [
            'stats' => [
                'users' => User::count(),
                'businesses' => BusinessProfile::count(),
                'categories' => MaterialCategory::count(),
                'activeListings' => MaterialListing::where('status', 'active')->count(),
                'activeRequirements' => MaterialRequirement::where('status', 'active')->count(),
                'matches' => MaterialMatch::count(),
            ],
        ]);
    }
}
