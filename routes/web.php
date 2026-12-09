<?php

use App\Http\Controllers\Admin\AdminAuthController;
use App\Http\Controllers\Admin\AdminCategoryController;
use App\Http\Controllers\Admin\AdminChatController;
use App\Http\Controllers\Admin\AdminDashboardController;
use App\Http\Controllers\Admin\AdminOrderController;
use App\Http\Controllers\Admin\AdminPersonalizationController;
use App\Http\Controllers\Admin\AdminProductController;
use App\Http\Controllers\Admin\AdminSettingController;
use App\Http\Controllers\Auth\CustomerAuthController;
use App\Http\Controllers\CatalogController;
use App\Http\Controllers\CustomBouquetController;
use App\Http\Controllers\CustomerChatController;
use App\Http\Controllers\CustomerOrderController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\StaticPageController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes — BLOOMÉ Flowers & Stories
|--------------------------------------------------------------------------
*/

// ==========================================
// 1. RUTE PUBLIK (PENGUNJUNG)
// ==========================================

Route::get('/', [HomeController::class, 'index'])->name('home');

Route::get('/katalog', [CatalogController::class, 'index'])->name('catalog.index');
Route::get('/katalog/{slug}', [CatalogController::class, 'show'])->name('catalog.show');
Route::post('/katalog/{slug}/estimasi', [CatalogController::class, 'estimate'])->name('catalog.estimate');
Route::get('/custom-bouquet', [CustomBouquetController::class, 'create'])->name('custom.create');

Route::get('/tentang-kami', [StaticPageController::class, 'about'])->name('static.about');
Route::get('/kontak', [StaticPageController::class, 'contact'])->name('static.contact');

// ==========================================
// 2. RUTE AUTENTIKASI PELANGGAN
// ==========================================

Route::get('/login', [CustomerAuthController::class, 'showLoginForm'])->name('login');
Route::post('/login', [CustomerAuthController::class, 'login'])->middleware('throttle:5,1')->name('login.submit');
Route::get('/register', [CustomerAuthController::class, 'showRegisterForm'])->name('register');
Route::post('/register', [CustomerAuthController::class, 'register'])->middleware('throttle:10,1')->name('register.submit');
Route::post('/logout', [CustomerAuthController::class, 'logout'])->name('logout');

// ==========================================
// 3. RUTE CHAT & PESANAN PELANGGAN (TERPROTEKSI)
// ==========================================

Route::middleware(['auth:web'])->group(function () {
    Route::get('/chat', [CustomerChatController::class, 'index'])->name('chat.index');
    Route::get('/chat/mulai', [CustomerChatController::class, 'start'])->name('chat.start');
    Route::post('/chat/mulai', [CustomerChatController::class, 'create'])->name('chat.create');
    Route::post('/chat/pesan', [CustomerChatController::class, 'createCatalogOrder'])->name('chat.order.create');
    Route::post('/chat/mulai/custom', [CustomerChatController::class, 'startCustom'])->name('chat.custom.start');
    Route::get('/chat/{conversation}', [CustomerChatController::class, 'show'])->name('chat.show');
    Route::get('/chat/{conversation}/messages', [CustomerChatController::class, 'messages'])->name('chat.messages');
    Route::post('/chat/{conversation}/messages', [CustomerChatController::class, 'sendMessage'])->name('chat.messages.store');
    Route::post('/chat/{conversation}/menu', [CustomerChatController::class, 'selectMenu'])->name('chat.menu');
    Route::post('/chat/{conversation}/pick-product', [CustomerChatController::class, 'pickProduct'])->name('chat.pick_product');
    Route::post('/chat/{conversation}/custom-order', [CustomerChatController::class, 'storeCustomOrder'])->name('chat.custom_order');
    Route::post('/chat/{conversation}/image', [CustomerChatController::class, 'sendImage'])->name('chat.image');
    Route::post('/chat/{conversation}/location', [CustomerChatController::class, 'sendLocation'])->name('chat.location');
    Route::get('/chat/{conversation}/lampiran/{message}', [CustomerChatController::class, 'attachment'])->name('chat.attachment');

    Route::get('/pesanan', [CustomerOrderController::class, 'index'])->name('orders.index');
    Route::get('/pesanan/{order}', [CustomerOrderController::class, 'show'])->name('orders.show');
    Route::patch('/pesanan/{order}', [CustomerOrderController::class, 'updateDraft'])->name('orders.update_draft');
    Route::post('/pesanan/{order}/konfirmasi', [CustomerOrderController::class, 'confirm'])->name('orders.confirm');
    Route::post('/pesanan/{order}/revisi', [CustomerOrderController::class, 'requestRevision'])->name('orders.revision');
});

// ==========================================
// 4. RUTE OTENTIKASI ADMIN / OWNER
// ==========================================

Route::prefix('admin')->group(function () {
    Route::get('/login', [AdminAuthController::class, 'showLoginForm'])->name('admin.login');
    Route::post('/login', [CustomerAuthController::class, 'login'])->middleware('throttle:5,1')->name('admin.login.submit');
    Route::post('/logout', [AdminAuthController::class, 'logout'])->name('admin.logout');
});

// ==========================================
// 5. RUTE DASHBOARD & LIVE CHAT OWNER
// ==========================================

Route::prefix('admin')->middleware(['auth:admin'])->group(function () {
    Route::get('/dashboard', [AdminDashboardController::class, 'index'])->name('admin.dashboard');

    // Live Chat Owner
    Route::get('/chat', [AdminChatController::class, 'index'])->name('admin.chat.index');
    Route::get('/chat/{conversation}', [AdminChatController::class, 'show'])->name('admin.chat.show');
    Route::get('/chat/{conversation}/messages', [AdminChatController::class, 'messages'])->name('admin.chat.messages');
    Route::post('/chat/{conversation}/reply', [AdminChatController::class, 'reply'])->name('admin.chat.reply');
    Route::post('/chat/{conversation}/image', [AdminChatController::class, 'sendImage'])->name('admin.chat.image');
    Route::post('/chat/{conversation}/product', [AdminChatController::class, 'sendProduct'])->name('admin.chat.product');
    Route::post('/chat/{conversation}/location', [AdminChatController::class, 'sendLocation'])->name('admin.chat.location');
    Route::patch('/chat/{conversation}/status', [AdminChatController::class, 'updateStatus'])->name('admin.chat.status');
    Route::get('/chat/{conversation}/lampiran/{message}', [AdminChatController::class, 'attachment'])->name('admin.chat.attachment');

    // Manajemen Pesanan Owner
    Route::get('/pesanan', [AdminOrderController::class, 'index'])->name('admin.orders.index');
    Route::get('/pesanan/{order}', [AdminOrderController::class, 'show'])->name('admin.orders.show');
    Route::patch('/pesanan/{order}/status', [AdminOrderController::class, 'updateStatus'])->name('admin.orders.status');
    Route::patch('/pesanan/{order}/harga', [AdminOrderController::class, 'updatePrice'])->name('admin.orders.price');
    Route::post('/pesanan/{order}/penawaran', [AdminOrderController::class, 'sendQuote'])->name('admin.orders.quote');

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

    // Manajemen Personalisasi
    Route::get('/personalisasi', [AdminPersonalizationController::class, 'index'])->name('admin.personalization.index');
    Route::post('/personalisasi', [AdminPersonalizationController::class, 'store'])->name('admin.personalization.store');
    Route::put('/personalisasi/{optionId}', [AdminPersonalizationController::class, 'update'])->name('admin.personalization.update');
    Route::post('/personalisasi/{optionId}/nilai', [AdminPersonalizationController::class, 'storeValue'])->name('admin.personalization.values.store');
    Route::put('/personalisasi/{optionId}/nilai/{valueId}', [AdminPersonalizationController::class, 'updateValue'])->name('admin.personalization.values.update');
    Route::delete('/personalisasi/{optionId}/nilai/{valueId}', [AdminPersonalizationController::class, 'destroyValue'])->name('admin.personalization.values.destroy');
    Route::delete('/personalisasi/{optionId}', [AdminPersonalizationController::class, 'destroy'])->name('admin.personalization.destroy');

});
