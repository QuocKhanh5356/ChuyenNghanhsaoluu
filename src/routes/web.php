<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\Admin\AccountManagementController;
use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\PlaceController;
use App\Http\Controllers\Admin\ProposalReviewController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\Auth\RegisteredUserController;
use App\Http\Controllers\CategoryImageController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\MapNavigationController;
use App\Http\Controllers\PlaceImageController;
use App\Http\Controllers\PlaceReviewController;
use App\Http\Controllers\ProposalController;
use App\Http\Controllers\PublicCategoryController;
use App\Http\Controllers\PublicPlaceController;
use Illuminate\Support\Facades\Route;

Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/api/map/address', [MapNavigationController::class, 'address'])->middleware('throttle:30,1,map-address:')->name('map.address');
Route::get('/api/map/route', [MapNavigationController::class, 'route'])->middleware('throttle:30,1,map-route:')->name('map.route');
Route::get('/api/categories', [PublicCategoryController::class, 'index'])
    ->name('public.categories.index');

Route::get('/api/places', [PublicPlaceController::class, 'index'])->name('public.places.index');
Route::get('/api/places/{place}/reviews', [PlaceReviewController::class, 'index'])->whereNumber('place')->name('place-reviews.index');
Route::get('/api/places/{place}', [PublicPlaceController::class, 'show'])
    ->whereNumber('place')->name('public.places.show');

Route::get('/place-images/{image}', [PlaceImageController::class, 'show'])->whereNumber('image')->name('place-images.show');
Route::get('/service-images/{category}', [CategoryImageController::class, 'show'])->whereNumber('category')->name('category-images.show');

Route::middleware('guest:web')->group(function (): void {
    Route::get('/forgot-password', [PasswordResetController::class, 'request'])->name('password.request');
    Route::post('/forgot-password', [PasswordResetController::class, 'send'])->middleware('throttle:5,1,password-reset-email:')->name('password.email');
    Route::get('/reset-password/{token}', [PasswordResetController::class, 'edit'])->where('token', '[A-Za-z0-9]{1,128}')->name('password.reset');
    Route::post('/reset-password', [PasswordResetController::class, 'update'])->middleware('throttle:10,1,password-reset:')->name('password.update');
    Route::get('/register', [RegisteredUserController::class, 'create'])->name('register');
    Route::post('/register', [RegisteredUserController::class, 'store'])
        ->middleware('throttle:5,1,registration:')->name('register.store');
    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store'])
        ->middleware('throttle:20,1,authentication:')->name('login.store');
});

Route::middleware('auth:web')->group(function (): void {
    Route::post('/api/places/{place}/reviews', [PlaceReviewController::class, 'store'])->whereNumber('place')->middleware('throttle:10,1,place-review:')->name('place-reviews.store');
    Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');
    Route::get('/account', [AccountController::class, 'show'])->name('account.show');
    Route::get('/account/avatar', [AccountController::class, 'avatar'])->name('account.avatar');
    Route::post('/account/avatar', [AccountController::class, 'updateAvatar'])->middleware('throttle:20,1,avatar:')->name('account.avatar.update');
    Route::get('/saved', [AccountController::class, 'saved'])->name('account.saved');
    Route::post('/saved/{place}', [AccountController::class, 'savePlace'])->whereNumber('place')->name('account.saved.store');
    Route::delete('/saved/{place}', [AccountController::class, 'unsavePlace'])->whereNumber('place')->name('account.saved.destroy');

    Route::get('/my-proposals', [ProposalController::class, 'index'])->name('proposals.index');
    Route::get('/proposals/create', [ProposalController::class, 'create'])->name('proposals.create');
    Route::post('/proposals', [ProposalController::class, 'store'])->middleware('throttle:10,1,proposal:')->name('proposals.store');
    Route::get('/my-proposals/{proposal}', [ProposalController::class, 'show'])->whereNumber('proposal')->name('proposals.show');

    // Mọi chức năng quản trị bổ sung sau này phải đặt trong nhóm này.
    Route::prefix('admin')->name('admin.')->middleware('admin')->group(function (): void {
        Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
        Route::get('/places/{place}/explore-actions', [PlaceController::class, 'exploreActions'])->whereNumber('place')->name('places.explore-actions');
        Route::post('/places/{place}/images', [PlaceController::class, 'images'])->whereNumber('place')->middleware('throttle:20,1,admin-images:')->name('places.images');
        Route::patch('/places/{place}/visibility', [PlaceController::class, 'visibility'])->name('places.visibility');
        Route::patch('/places/{place}/restore', [PlaceController::class, 'restore'])->withTrashed()->name('places.restore');
        Route::delete('/places/{place}/permanent', [PlaceController::class, 'forceDestroy'])->whereNumber('place')->withTrashed()->name('places.force-destroy');
        Route::get('/accounts', [AccountManagementController::class, 'index'])->name('accounts.index');
        Route::get('/accounts/{user}/avatar', [AccountManagementController::class, 'avatar'])->whereNumber('user')->name('accounts.avatar');
        Route::patch('/accounts/{user}', [AccountManagementController::class, 'update'])->whereNumber('user')->name('accounts.update');
        Route::delete('/accounts/{user}', [AccountManagementController::class, 'destroy'])->whereNumber('user')->name('accounts.destroy');
        Route::get('/reviews', [ProposalReviewController::class, 'index'])->name('reviews.index');
        Route::get('/reviews/{place}', [ProposalReviewController::class, 'show'])->whereNumber('place')->name('reviews.show');
        Route::post('/reviews/{place}', [ProposalReviewController::class, 'store'])->whereNumber('place')->name('reviews.store');
        Route::delete('/reviews/{place}', [ProposalReviewController::class, 'destroy'])->whereNumber('place')->name('reviews.destroy');
        Route::resource('places', PlaceController::class)->except('show');
        Route::patch('/categories/{category}/status', [CategoryController::class, 'status'])->whereNumber('category')->name('categories.status');
        Route::resource('categories', CategoryController::class)->except('show');
    });
});
