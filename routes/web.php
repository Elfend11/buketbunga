<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\CatalogController;
use App\Http\Controllers\CustomBouquetController;
use App\Http\Controllers\StaticPageController;
use App\Http\Controllers\Admin\AdminAuthController;
use App\Http\Controllers\Admin\AdminDashboardController;
use App\Http\Controllers\Admin\AdminProductController;
use App\Http\Controllers\Admin\AdminCategoryController;
use App\Http\Controllers\Admin\AdminSettingController;
use App\Http\Controllers\Admin\AdminPersonalizationController;
use App\Http\Controllers\Admin\AdminAddOnController;

/*
|--------------------------------------------------------------------------
| Web Routes — BLOOMÉ Flowers & Stories
|--------------------------------------------------------------------------
| Sesuai Dokumen Spesifikasi Arsitektur Routing (Task ARC-005)
*/

// ==========================================
// 1. RUTE PUBLIK (GUEST DOMAIN)
// ==========================================

Route::get('/', [HomeController::class, 'index'])->name('home');

// Katalog & Detail Produk
Route::get('/katalog', [CatalogController::class, 'index'])->name('catalog.index');
Route::get('/katalog/{slug}', [CatalogController::class, 'show'])->name('catalog.show');
Route::post('/katalog/{slug}/estimasi', [CatalogController::class, 'estimate'])->name('catalog.estimate');
Route::get('/custom-bouquet', [CustomBouquetController::class, 'create'])->name('custom.create');

// Halaman Informasi Statis Florist
Route::get('/tentang-kami', [StaticPageController::class, 'about'])->name('static.about');
Route::get('/kontak', [StaticPageController::class, 'contact'])->name('static.contact');

// ==========================================
// 2. RUTE OTENTIKASI ADMIN
// ==========================================

Route::prefix('admin')->group(function () {
    Route::get('/login', [AdminAuthController::class, 'showLoginForm'])->name('admin.login');
    Route::post('/login', [AdminAuthController::class, 'login'])->middleware('throttle:5,1')->name('admin.login.submit');
    Route::post('/logout', [AdminAuthController::class, 'logout'])->name('admin.logout');
});

// ==========================================
// 3. RUTE DASHBOARD & OPERASIONAL ADMIN
// ==========================================

Route::prefix('admin')->middleware(['auth:admin'])->group(function () {
    // Dashboard Metrik
    Route::get('/dashboard', [AdminDashboardController::class, 'index'])->name('admin.dashboard');

    // Manajemen Master Produk
    Route::get('/produk', [AdminProductController::class, 'index'])->name('admin.products.index');
    Route::get('/produk/tambah', [AdminProductController::class, 'create'])->name('admin.products.create');
    Route::post('/produk', [AdminProductController::class, 'store'])->name('admin.products.store');
    Route::get('/produk/{id}/edit', [AdminProductController::class, 'edit'])->name('admin.products.edit');
    Route::put('/produk/{id}', [AdminProductController::class, 'update'])->name('admin.products.update');
    Route::patch('/produk/{id}/toggle', [AdminProductController::class, 'toggleStatus'])->name('admin.products.toggle');
    Route::post('/produk/{id}/galeri', [AdminProductController::class, 'storeGalleryImage'])->name('admin.products.gallery.store');
    Route::delete('/produk/{id}/galeri/{imageId}', [AdminProductController::class, 'destroyGalleryImage'])->name('admin.products.gallery.destroy');
    Route::delete('/produk/{id}', [AdminProductController::class, 'destroy'])->name('admin.products.destroy');

    // Manajemen Kategori
    Route::get('/kategori', [AdminCategoryController::class, 'index'])->name('admin.categories.index');
    Route::post('/kategori', [AdminCategoryController::class, 'store'])->name('admin.categories.store');
    Route::put('/kategori/{id}', [AdminCategoryController::class, 'update'])->name('admin.categories.update');
    Route::delete('/kategori/{id}', [AdminCategoryController::class, 'destroy'])->name('admin.categories.destroy');

    // Pengaturan Akun & Profil Toko
    Route::get('/pengaturan', [AdminSettingController::class, 'index'])->name('admin.settings.index');
    Route::put('/pengaturan', [AdminSettingController::class, 'update'])->name('admin.settings.update');

    Route::get('/personalisasi', [AdminPersonalizationController::class, 'index'])->name('admin.personalization.index');
    Route::post('/personalisasi', [AdminPersonalizationController::class, 'store'])->name('admin.personalization.store');
    Route::put('/personalisasi/{optionId}', [AdminPersonalizationController::class, 'update'])->name('admin.personalization.update');
    Route::post('/personalisasi/{optionId}/nilai', [AdminPersonalizationController::class, 'storeValue'])->name('admin.personalization.values.store');
    Route::put('/personalisasi/{optionId}/nilai/{valueId}', [AdminPersonalizationController::class, 'updateValue'])->name('admin.personalization.values.update');
    Route::delete('/personalisasi/{optionId}/nilai/{valueId}', [AdminPersonalizationController::class, 'destroyValue'])->name('admin.personalization.values.destroy');
    Route::delete('/personalisasi/{optionId}', [AdminPersonalizationController::class, 'destroy'])->name('admin.personalization.destroy');

    Route::get('/add-on', [AdminAddOnController::class, 'index'])->name('admin.addons.index');
    Route::post('/add-on', [AdminAddOnController::class, 'store'])->name('admin.addons.store');
    Route::put('/add-on/{id}', [AdminAddOnController::class, 'update'])->name('admin.addons.update');
    Route::delete('/add-on/{id}', [AdminAddOnController::class, 'destroy'])->name('admin.addons.destroy');
});

