<?php

use App\Http\Controllers\ProfileController;
use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;
use App\Http\Controllers\BusinessProfileController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\MaterialListingController;
use App\Http\Controllers\MaterialMatchController;
use App\Http\Controllers\MaterialRequirementController;
use App\Models\MaterialListing;
use App\Models\MaterialMatch;
use App\Models\MaterialRequirement;

Route::get('/', function () {
    return Inertia::render('Welcome', [
        'canLogin' => Route::has('login'),
        'canRegister' => Route::has('register'),
        'laravelVersion' => Application::VERSION,
        'phpVersion' => PHP_VERSION,
    ]);
});

Route::get('/dashboard', function (\Illuminate\Http\Request $request) {
    $profile = $request->user()->businessProfile;
    $hasBusinessProfile = $profile
        && filled($profile->business_name)
        && filled($profile->city);

    $listingCounts = [
        'active' => 0,
        'total' => 0,
    ];

    if ($profile) {
        $ownedListings = MaterialListing::query()
            ->where('business_profile_id', $profile->id);

        $listingCounts = [
            'active' => (clone $ownedListings)->where('status', 'active')->count(),
            'total' => (clone $ownedListings)->count(),
        ];
    }

    $requirementCounts = [
        'active' => 0,
        'total' => 0,
    ];

    $matchCounts = [
        'suggested' => 0,
        'total' => 0,
    ];

    if ($profile) {
        $ownedRequirements = MaterialRequirement::query()
            ->where('business_profile_id', $profile->id);

        $requirementCounts = [
            'active' => (clone $ownedRequirements)->where('status', 'active')->count(),
            'total' => (clone $ownedRequirements)->count(),
        ];

        $ownedMatches = MaterialMatch::query()->where(function ($query) use ($profile) {
            $query->whereHas(
                'materialListing',
                fn ($listing) => $listing->where('business_profile_id', $profile->id)
            )->orWhereHas(
                'materialRequirement',
                fn ($requirement) => $requirement->where('business_profile_id', $profile->id)
            );
        });

        $matchCounts = [
            'suggested' => (clone $ownedMatches)->presentable()->where('status', 'suggested')->count(),
            'total' => (clone $ownedMatches)->presentable()->count(),
        ];
    }

    return Inertia::render('Dashboard', [
        'hasBusinessProfile' => $hasBusinessProfile,
        'listingCounts' => $listingCounts,
        'requirementCounts' => $requirementCounts,
        'matchCounts' => $matchCounts,
    ]);
})->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    Route::get('/business-profile', [BusinessProfileController::class, 'edit'])
    ->name('business-profile.edit');

    Route::put('/business-profile', [BusinessProfileController::class, 'update'])
    ->name('business-profile.update');
    Route::middleware(['verified', 'business.profile.complete'])->group(function () {
        Route::get('/businesses/{businessProfile}', [BusinessProfileController::class, 'show'])
            ->name('businesses.show');
        Route::get('/materials', [MaterialListingController::class, 'index'])
            ->name('materials.index');
        Route::get('/materials/search', [MaterialListingController::class, 'search'])
            ->name('materials.search');
        Route::get('/materials/create', [MaterialListingController::class, 'create'])
            ->name('materials.create');
        Route::post('/materials', [MaterialListingController::class, 'store'])
            ->name('materials.store');
        Route::get('/materials/{materialListing}', [MaterialListingController::class, 'show'])
            ->name('materials.show');
        Route::get('/materials/{materialListing}/edit', [MaterialListingController::class, 'edit'])
            ->name('materials.edit');
        Route::put('/materials/{materialListing}', [MaterialListingController::class, 'update'])
            ->name('materials.update');
        Route::patch('/materials/{materialListing}/archive', [MaterialListingController::class, 'archive'])
            ->name('materials.archive');

        Route::get('/requirements', [MaterialRequirementController::class, 'index'])
            ->name('requirements.index');
        Route::get('/requirements/create', [MaterialRequirementController::class, 'create'])
            ->name('requirements.create');
        Route::post('/requirements', [MaterialRequirementController::class, 'store'])
            ->name('requirements.store');
        Route::get('/requirements/{materialRequirement}', [MaterialRequirementController::class, 'show'])
            ->name('requirements.show');
        Route::get('/requirements/{materialRequirement}/edit', [MaterialRequirementController::class, 'edit'])
            ->name('requirements.edit');
        Route::put('/requirements/{materialRequirement}', [MaterialRequirementController::class, 'update'])
            ->name('requirements.update');
        Route::patch('/requirements/{materialRequirement}/cancel', [MaterialRequirementController::class, 'cancel'])
            ->name('requirements.cancel');

        Route::get('/matches', [MaterialMatchController::class, 'index'])
            ->name('matches.index');
        Route::post('/matches/generate', [MaterialMatchController::class, 'generate'])
            ->middleware('throttle:5,1')
            ->name('matches.generate');
        Route::get('/matches/{materialMatch}', [MaterialMatchController::class, 'show'])
            ->name('matches.show');
        Route::patch('/matches/{materialMatch}/accept', [MaterialMatchController::class, 'accept'])
            ->name('matches.accept');
        Route::patch('/matches/{materialMatch}/reject', [MaterialMatchController::class, 'reject'])
            ->name('matches.reject');
        Route::post('/matches/{materialMatch}/feedback', [MaterialMatchController::class, 'feedback'])
            ->name('matches.feedback');
    });
});


//admin routes
Route::middleware(['auth', 'admin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::get('/', [AdminDashboardController::class, 'index'])
            ->name('dashboard');
    });

require __DIR__.'/auth.php';
