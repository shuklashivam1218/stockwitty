<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\UnlistedLeadsController;
use App\Http\Controllers\UnlistedStocksController;
use App\Http\Controllers\UnlistedStockEditorController;
use App\Http\Controllers\UsersController;
use App\Http\Controllers\UnlistedOrdersController;
use App\Http\Controllers\UserDashboardController;
use App\Http\Controllers\UnlistedReportController;
use App\Http\Controllers\CmsPagesController;
use App\Http\Controllers\BlogPostsController;
use App\Http\Controllers\StockArticlesController;
use App\Http\Controllers\NewsArticlesController;
use App\Http\Controllers\BlogCategoriesController;
use App\Http\Controllers\BlogAuthorProfileController;
use App\Http\Controllers\Sw\BlogController;
use App\Http\Controllers\Sw\NewsController;
use App\Http\Controllers\Sw\CompanyController;
use App\Http\Controllers\Sw\HomeController;
use App\Http\Controllers\Sw\SeoController;
use App\Http\Controllers\Sw\StockPageController;

// ── Auth ─────────────────────────────────────────────────────────────────────
Route::get('/login', function () {
    return view('auth.login');
})->name('login')->middleware('guest.only');

Route::get('/signup', function () {
    return view('auth.signup');
})->name('signup')->middleware('guest.only');

Route::post('/login',    [AuthController::class, 'login'])->name('login.submit')->middleware('throttle:5,1');
Route::post('/register', [AuthController::class, 'register'])->name('register.submit')->middleware('throttle:5,1');
Route::post('/logout',   [AuthController::class, 'logout'])->name('logout');

// ── Public pages ─────────────────────────────────────────────────────────────
Route::get('/', [HomeController::class, 'index'])->name('home');

Route::get('/sitemap.xml', [SeoController::class, 'sitemap'])->name('sitemap');
Route::get('/llms.txt', [SeoController::class, 'llms'])->name('llms');

Route::get('/unlisted-shares/', [CompanyController::class, 'directory'])->name('sw.unlisted-shares');

Route::get('/unlisted-shares/{slug}/', [CompanyController::class, 'index'])->name('sw.unlisted-shares.company');
// Each stock's About / Thesis / WittyScore page, written in the CMS (stock_articles).
Route::get('/unlisted-shares/{slug}/about/', [StockPageController::class, 'show'])->defaults('type', 'about')->name('sw.unlisted-shares.company.about');
Route::get('/unlisted-shares/{slug}/thesis/', [StockPageController::class, 'show'])->defaults('type', 'thesis')->name('sw.unlisted-shares.company.thesis');
Route::get('/unlisted-shares/{slug}/wittyscore/', [StockPageController::class, 'show'])->defaults('type', 'wittyscore')->name('sw.unlisted-shares.company.wittyscore');

Route::view('/listed/', 'sw.listed.index')->name('sw.listed');
Route::view('/listed/reliance/', 'sw.listed.reliance')->name('sw.listed.reliance');

Route::view('/mutual-funds/', 'sw.mutual-funds.index')->name('sw.mutual-funds');

Route::view('/pms/', 'sw.pms.index')->name('sw.pms');

Route::view('/fixed-deposits/', 'sw.fixed-deposits.index')->name('sw.fixed-deposits');
Route::view('/fixed-deposits/suryoday/', 'sw.fixed-deposits.suryoday')->name('sw.fixed-deposits.suryoday');

Route::view('/digital-gold/', 'sw.digital-gold.index')->name('sw.digital-gold');

Route::view('/digital-silver/', 'sw.digital-silver.index')->name('sw.digital-silver');

Route::view('/etf/', 'sw.etf.index')->name('sw.etf');

Route::view('/screener/', 'sw.screener.index')->name('sw.screener');

Route::view('/compare/', 'sw.compare.index')->name('sw.compare');
Route::view('/compare/nse-india-vs-nayara-energy/', 'sw.compare.nse-india-vs-nayara-energy')->name('sw.compare.nse-india-vs-nayara-energy');

Route::view('/calculators/', 'sw.calculators.index')->name('sw.calculators');

Route::view('/wittyscore/', 'sw.wittyscore.index')->name('sw.wittyscore');

Route::get('/blog/', [BlogController::class, 'index'])->name('sw.blog');
Route::get('/blog/{slug}/', [BlogController::class, 'show'])->where('slug', '[a-z0-9]+(?:-[a-z0-9]+)*')->name('sw.blog.show');

Route::get('/news/', [NewsController::class, 'index'])->name('sw.news');
Route::view('/news/nse-ipo-sebi-noc-2026/', 'sw.news.nse-ipo-sebi-noc-2026')->name('sw.news.nse-ipo-sebi-noc-2026');
Route::get('/news/{slug}/', [NewsController::class, 'show'])->where('slug', '[a-z0-9]+(?:-[a-z0-9]+)*')->name('sw.news.show');

Route::view('/case-studies/', 'sw.case-studies.index')->name('sw.case-studies');
Route::view('/case-studies/nse-pre-ipo-journey/', 'sw.case-studies.nse-pre-ipo-journey')->name('sw.case-studies.nse-pre-ipo-journey');
Route::view('/case-studies/first-time-unlisted-kyc/', 'sw.case-studies.first-time-unlisted-kyc')->name('sw.case-studies.first-time-unlisted-kyc');
Route::view('/case-studies/research-over-hype/', 'sw.case-studies.research-over-hype')->name('sw.case-studies.research-over-hype');

Route::view('/why-witty/', 'sw.why-witty.index')->name('sw.why-witty');

Route::view('/contact/', 'sw.contact.index')->name('sw.contact');

Route::get('/disclaimer', [CmsPagesController::class, 'showDisclaimer'])->name('disclaimer');

// Profile placeholder (admin dropdown link)
Route::get('/profile', function () {
    return redirect('/admin');
})->name('profile');

// ── Admin entry ───────────────────────────────────────────────────────────────
Route::get('/admin', [AdminController::class, 'redirectToDashboard'])->name('admin.index');

Route::prefix('admin')->name('admin.')->group(function () {

    // Dashboard
    Route::get('/dashboard', [AdminController::class, 'dashboard'])
        ->middleware('privilege:admin')
        ->name('dashboard');

    // ── Users ─────────────────────────────────────────────────────────────────
    Route::get('/users', [UsersController::class, 'index'])
        ->middleware('privilege:user_master')
        ->name('users');

    Route::get('/users/{uid}/kyc-docs', [UsersController::class, 'getKycDocsModal'])
        ->middleware('privilege:user_master')
        ->name('admin.users.kyc.docs');

    Route::post('/users/{uid}/kyc/{type}/verify', [UsersController::class, 'verifyKyc'])
        ->middleware('privilege:user_master')
        ->name('admin.users.kyc.verify');

    Route::get('/users/{uid}/kyc/{type}', [UsersController::class, 'serveKycFile'])
        ->middleware('privilege:user_master')
        ->name('admin.users.kyc');

    Route::post('/users/{uid}/reset-lockout', [UsersController::class, 'resetLockout'])
        ->middleware('privilege:user_master')
        ->name('users.reset-lockout');

    Route::get('/users/{uid}/privilege', [UsersController::class, 'getPrivilegeModal'])
        ->middleware('privilege:user_master')
        ->name('users.privilege.modal');

    Route::post('/users/{uid}/privilege', [UsersController::class, 'savePrivilege'])
        ->middleware('privilege:user_master')
        ->name('users.privilege');

    // ── Unlisted Stocks ───────────────────────────────────────────────────────
    Route::get('/unlisted', [UnlistedStocksController::class, 'index'])
        ->middleware('privilege:unlisted')
        ->name('unlisted');

    Route::get('/unlisted/stocks/create', [UnlistedStockEditorController::class, 'create'])
        ->middleware('privilege:unlisted')
        ->name('unlisted.stocks.create');

    Route::post('/unlisted/stocks', [UnlistedStockEditorController::class, 'store'])
        ->middleware('privilege:unlisted')
        ->name('unlisted.stocks.store');

    Route::post('/unlisted/industries', [UnlistedStocksController::class, 'storeIndustry'])
        ->middleware('privilege:unlisted')
        ->name('unlisted.industries.store');

    Route::get('/unlisted/stocks/{fincode}/edit', [UnlistedStockEditorController::class, 'edit'])
        ->whereNumber('fincode')
        ->middleware('privilege:unlisted')
        ->name('unlisted.stocks.edit');

    Route::put('/unlisted/stocks/{fincode}', [UnlistedStockEditorController::class, 'update'])
        ->whereNumber('fincode')
        ->middleware('privilege:unlisted')
        ->name('unlisted.stocks.update');

    Route::get('/unlisted/stocks/{fincode}/prices', [UnlistedStockEditorController::class, 'prices'])
        ->whereNumber('fincode')
        ->middleware('privilege:unlisted')
        ->name('unlisted.stocks.prices');

    Route::get('/unlisted/stocks/{fincode}/financials', [UnlistedStockEditorController::class, 'financials'])
        ->whereNumber('fincode')
        ->middleware('privilege:unlisted')
        ->name('unlisted.stocks.financials');

    Route::post('/unlisted/stocks/{fincode}/toggle',[UnlistedStocksController::class, 'toggleStockStatus'])
        ->middleware('privilege:unlisted')
        ->name('unlisted.stocks.toggle');

    Route::post('/unlisted/stocks/{fincode}/price', [UnlistedStocksController::class, 'storePriceData'])
        ->middleware('privilege:unlisted')
        ->name('unlisted.stocks.price.store');

    Route::patch('/unlisted/stocks/{fincode}/price/{date}', [UnlistedStocksController::class, 'updatePriceEntry'])
        ->middleware('privilege:unlisted')
        ->name('unlisted.stocks.price.update');

    Route::delete('/unlisted/stocks/{fincode}/price/{date}', [UnlistedStocksController::class, 'togglePriceInvalid'])
        ->middleware('privilege:unlisted')
        ->name('unlisted.stocks.price.delete');

    Route::post('/unlisted/stocks/{fincode}/financials', [UnlistedStocksController::class, 'storeFinancialsData'])
        ->middleware('privilege:unlisted')
        ->name('unlisted.stocks.financials.store');

    Route::get('/unlisted/stocks/{fincode}/financials/{periodEnd}/{type}/{noMonths}/edit', [UnlistedStocksController::class, 'getFinancialsEditModal'])
        ->middleware('privilege:unlisted')
        ->name('unlisted.stocks.financials.edit');

    Route::put('/unlisted/stocks/{fincode}/financials/{periodEnd}/{type}/{noMonths}', [UnlistedStocksController::class, 'updateFinancialsData'])
        ->middleware('privilege:unlisted')
        ->name('unlisted.stocks.financials.update');

    Route::delete('/unlisted/stocks/{fincode}/financials/{periodEnd}/{type}/{noMonths}', [UnlistedStocksController::class, 'toggleFinancialStatus'])
        ->middleware('privilege:unlisted')
        ->name('unlisted.stocks.financials.delete');

    Route::post('/unlisted/stocks/{fincode}/about/upload-image', [UnlistedStocksController::class, 'uploadAboutImage'])
        ->middleware('privilege:unlisted')
        ->name('unlisted.stocks.about.upload');

    // ── Unlisted Leads ────────────────────────────────────────────────────────
    Route::get('/unlisted/leads', [UnlistedLeadsController::class, 'leads'])
        ->middleware('privilege:unlisted')
        ->name('unlisted.leads');

    Route::get('/unlisted/leads/data', [UnlistedLeadsController::class, 'leadsData'])
        ->middleware('privilege:unlisted')
        ->name('unlisted.leads.data');

    Route::post('/unlisted/leads/{leadId}/allocate', [UnlistedLeadsController::class, 'allocateLead'])
        ->middleware('privilege:unlisted')
        ->name('unlisted.leads.allocate');

    Route::post('/unlisted/leads/{leadId}/disposition', [UnlistedLeadsController::class, 'saveDisposition'])
        ->middleware('privilege:unlisted')
        ->name('unlisted.leads.disposition');

    Route::post('/unlisted/leads/{leadId}/clear-callback-request', [UnlistedLeadsController::class, 'clearCallbackRequest'])
        ->middleware('privilege:unlisted')
        ->name('unlisted.leads.clearCallbackRequest');

    Route::get('/unlisted/leads/{leadId}/activity', [UnlistedLeadsController::class, 'leadActivity'])
        ->middleware('privilege:unlisted')
        ->name('unlisted.leads.activity');

    // ── User Dashboard Modal ──────────────────────────────────────────────────
    Route::prefix('/users/{uid}/dashboard')->middleware('privilege:user_master,unlisted')->group(function () {
        Route::get('/',                [UserDashboardController::class, 'profile']);
        Route::get('/orders',          [UserDashboardController::class, 'orders']);
        Route::get('/demat',           [UserDashboardController::class, 'demat']);
        Route::get('/portfolio',       [UserDashboardController::class, 'portfolio']);
        Route::get('/transactions',    [UserDashboardController::class, 'transactions']);
        Route::get('/request-history',                          [UserDashboardController::class, 'requestHistory']);
        Route::post('/request-history/{requestId}/cancel',      [UserDashboardController::class, 'cancelRequest']);
        Route::get('/bank-demat',      [UserDashboardController::class, 'bankDemat']);
        Route::get('/communication',   [UserDashboardController::class, 'getCommunication']);
        Route::post('/communication',  [UserDashboardController::class, 'saveCommunication']);
        Route::get('/withdraw',        [UserDashboardController::class, 'withdrawForm']);
        Route::post('/withdraw',       [UserDashboardController::class, 'saveWithdraw']);
    });

    // ── Unlisted Orders ───────────────────────────────────────────────────────
    Route::get('/unlisted/orders', [UnlistedOrdersController::class, 'orders'])
        ->middleware('privilege:unlisted')
        ->name('unlisted.orders');

    Route::get('/unlisted/orders/data', [UnlistedOrdersController::class, 'ordersData'])
        ->middleware('privilege:unlisted')
        ->name('unlisted.orders.data');

    Route::post('/unlisted/orders/{orderId}/update', [UnlistedOrdersController::class, 'updateOrder'])
        ->middleware('privilege:unlisted')
        ->name('unlisted.orders.update');

    // ── Unlisted Reports ──────────────────────────────────────────────────────
    Route::get('/unlisted/reports', [UnlistedReportController::class, 'index'])
        ->middleware('privilege:unlisted')
        ->name('unlisted.reports');
    Route::post('/unlisted/reports/orders', [UnlistedReportController::class, 'ordersReport'])
        ->middleware('privilege:unlisted')
        ->name('unlisted.reports.orders');
    Route::post('/unlisted/reports/customers', [UnlistedReportController::class, 'customerOrders'])
        ->middleware('privilege:unlisted')
        ->name('unlisted.reports.customers');
    Route::post('/unlisted/reports/companies', [UnlistedReportController::class, 'companyOrders'])
        ->middleware('privilege:unlisted')
        ->name('unlisted.reports.companies');
    Route::post('/unlisted/reports/combined', [UnlistedReportController::class, 'combinedFinancial'])
        ->middleware('privilege:unlisted')
        ->name('unlisted.reports.combined');
    Route::post('/unlisted/reports/last-insert', [UnlistedReportController::class, 'lastInsert'])
        ->middleware('privilege:unlisted')
        ->name('unlisted.reports.last-insert');

    // ── CMS ───────────────────────────────────────────────────────────────────
    Route::get('/cms', [CmsPagesController::class, 'index'])
        ->middleware('privilege:author,reviewer')
        ->name('cms');

    Route::get('/cms/{slug}/edit', [CmsPagesController::class, 'getEditModal'])
        ->middleware('privilege:author,reviewer')
        ->name('cms.edit');

    Route::post('/cms/{slug}', [CmsPagesController::class, 'update'])
        ->middleware('privilege:author,reviewer')
        ->name('cms.update');

    Route::post('/cms/{slug}/upload-image', [CmsPagesController::class, 'uploadImage'])
        ->middleware('privilege:author,reviewer')
        ->name('cms.upload');

    // ── Blog CMS ── authors and reviewers can both write and publish ───────────
    Route::prefix('/blog')->name('blog.')->middleware('privilege:author,reviewer')->group(function () {
        Route::get('/',                       [BlogPostsController::class, 'index'])->name('posts');
        Route::get('/create',                 [BlogPostsController::class, 'create'])->name('posts.create');
        Route::post('/',                      [BlogPostsController::class, 'store'])->name('posts.store');
        Route::post('/upload-image',          [BlogPostsController::class, 'uploadContentImage'])->name('posts.upload-image');
        Route::get('/stocks/search',          [BlogPostsController::class, 'searchStocks'])->name('posts.stocks.search');

        Route::get('/categories',             [BlogCategoriesController::class, 'index'])->name('categories');
        Route::post('/categories',            [BlogCategoriesController::class, 'store'])->name('categories.store');
        Route::put('/categories/{id}',        [BlogCategoriesController::class, 'update'])->whereNumber('id')->name('categories.update');
        Route::delete('/categories/{id}',     [BlogCategoriesController::class, 'destroy'])->whereNumber('id')->name('categories.destroy');

        Route::get('/profile',                [BlogAuthorProfileController::class, 'edit'])->name('profile.edit');
        Route::post('/profile',               [BlogAuthorProfileController::class, 'update'])->name('profile.update');

        Route::get('/{id}/edit',              [BlogPostsController::class, 'edit'])->whereNumber('id')->name('posts.edit');
        Route::get('/{id}/preview',           [BlogController::class, 'preview'])->whereNumber('id')->name('posts.preview');
        Route::put('/{id}',                   [BlogPostsController::class, 'update'])->whereNumber('id')->name('posts.update');
        Route::post('/{id}/heartbeat',        [BlogPostsController::class, 'heartbeat'])->whereNumber('id')->name('posts.heartbeat');
        Route::post('/{id}/release-lock',     [BlogPostsController::class, 'releaseLock'])->whereNumber('id')->name('posts.release-lock');
        Route::post('/{id}/publish-toggle',   [BlogPostsController::class, 'publishToggle'])->whereNumber('id')->name('posts.publish-toggle');
        Route::delete('/{id}',                [BlogPostsController::class, 'trash'])->whereNumber('id')->name('posts.trash');
        Route::post('/{id}/restore',          [BlogPostsController::class, 'restore'])->whereNumber('id')->name('posts.restore');
        Route::delete('/{id}/force',          [BlogPostsController::class, 'forceDelete'])->whereNumber('id')->name('posts.force-delete');
    });

    // ── Stock pages (About / Thesis / WittyScore per stock) ── same CMS privilege as the blog ──
    // One list for all three types (filtered by ?type=); pages are addressed by id.
    Route::prefix('/stock-pages')->name('stock-articles.')->middleware('privilege:author,reviewer')->group(function () {
        Route::get('/',                       [StockArticlesController::class, 'index'])->name('index');
        Route::get('/create',                 [StockArticlesController::class, 'create'])->name('create');
        Route::get('/stocks',                 [StockArticlesController::class, 'stockOptions'])->name('stocks');
        Route::post('/',                      [StockArticlesController::class, 'store'])->name('store');
        Route::post('/upload-image',          [StockArticlesController::class, 'uploadContentImage'])->name('upload-image');

        Route::get('/{id}/edit',              [StockArticlesController::class, 'edit'])->whereNumber('id')->name('edit');
        Route::get('/{id}/preview',           [StockPageController::class, 'preview'])->whereNumber('id')->name('preview');
        Route::put('/{id}',                   [StockArticlesController::class, 'update'])->whereNumber('id')->name('update');
        Route::post('/{id}/heartbeat',        [StockArticlesController::class, 'heartbeat'])->whereNumber('id')->name('heartbeat');
        Route::post('/{id}/release-lock',     [StockArticlesController::class, 'releaseLock'])->whereNumber('id')->name('release-lock');
        Route::post('/{id}/publish-toggle',   [StockArticlesController::class, 'publishToggle'])->whereNumber('id')->name('publish-toggle');
        Route::delete('/{id}',                [StockArticlesController::class, 'trash'])->whereNumber('id')->name('trash');
        Route::post('/{id}/restore',          [StockArticlesController::class, 'restore'])->whereNumber('id')->name('restore');
        Route::delete('/{id}/force',          [StockArticlesController::class, 'forceDelete'])->whereNumber('id')->name('force-delete');
    });

    // ── News stories (/news/{slug}/) ── same CMS privilege as the blog ──
    Route::prefix('/news')->name('news.')->middleware('privilege:author,reviewer')->group(function () {
        Route::get('/',                       [NewsArticlesController::class, 'index'])->name('index');
        Route::get('/create',                 [NewsArticlesController::class, 'create'])->name('create');
        Route::post('/',                      [NewsArticlesController::class, 'store'])->name('store');
        Route::post('/upload-image',          [NewsArticlesController::class, 'uploadContentImage'])->name('upload-image');

        Route::get('/{id}/edit',              [NewsArticlesController::class, 'edit'])->whereNumber('id')->name('edit');
        Route::get('/{id}/preview',           [NewsController::class, 'preview'])->whereNumber('id')->name('preview');
        Route::put('/{id}',                   [NewsArticlesController::class, 'update'])->whereNumber('id')->name('update');
        Route::post('/{id}/heartbeat',        [NewsArticlesController::class, 'heartbeat'])->whereNumber('id')->name('heartbeat');
        Route::post('/{id}/release-lock',     [NewsArticlesController::class, 'releaseLock'])->whereNumber('id')->name('release-lock');
        Route::post('/{id}/publish-toggle',   [NewsArticlesController::class, 'publishToggle'])->whereNumber('id')->name('publish-toggle');
        Route::delete('/{id}',                [NewsArticlesController::class, 'trash'])->whereNumber('id')->name('trash');
        Route::post('/{id}/restore',          [NewsArticlesController::class, 'restore'])->whereNumber('id')->name('restore');
        Route::delete('/{id}/force',          [NewsArticlesController::class, 'forceDelete'])->whereNumber('id')->name('force-delete');
    });
});
