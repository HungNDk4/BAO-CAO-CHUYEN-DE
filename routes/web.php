<?php

use App\Http\Controllers\Shop\MaisonPageController;
use Illuminate\Support\Facades\Route;
use Webkul\Category\Repositories\CategoryRepository;
use Webkul\Shop\Http\Controllers\SubscriptionController;
use Webkul\Shop\Http\Resources\CategoryTreeResource;

Route::get('/maison-media/{path}', function (string $path) {
    $baseDir = realpath(public_path('themes/shop/default/maison'));
    $target = realpath($baseDir.DIRECTORY_SEPARATOR.$path);

    abort_unless($baseDir && $target && str_starts_with($target, $baseDir.DIRECTORY_SEPARATOR) && is_file($target), 404);

    return response()->file($target);
})->where('path', '.*')->name('shop.maison.media');

Route::middleware(['shop'])->group(function () {
    Route::get('/shop', function (CategoryRepository $categoryRepository) {
        $categories = CategoryTreeResource::collection(
            $categoryRepository->getVisibleCategoryTree(core()->getCurrentChannel()->root_category_id)
        );

        return view('shop::shop.cabinet', compact('categories'));
    })->name('shop.cabinet.index');

    Route::get('/about', function () {
        return view('shop::shop.about');
    })->name('shop.maison.about');

    Route::controller(MaisonPageController::class)->group(function () {
        Route::get('/authenticity-returns', 'authenticity')->name('shop.maison.authenticity');
        Route::get('/fragrance-care', 'care')->name('shop.maison.care');
        Route::get('/faq', 'faq')->name('shop.maison.faq');
        Route::get('/atelier-booking', 'contact')->name('shop.maison.contact');
        Route::post('/atelier-booking', 'submitContact')
            ->middleware('throttle:10,1')
            ->name('shop.maison.contact.submit');
    });

    Route::middleware(['customer'])->group(function () {
        Route::post('/customer/account/orders/cancel-with-reason/{id}', [MaisonPageController::class, 'cancelOrderWithReason'])
            ->name('shop.maison.orders.cancel_reason');
    });

    Route::post('/maison-subscription', function (SubscriptionController $subscriptionController) {
        $subscriptionController->store();

        $error = session()->pull('error');
        $success = session()->pull('success');

        return response()->json([
            'ok' => empty($error),
            'message' => $error ?: ($success ?: trans('shop::app.subscription.subscribe-success')),
        ]);
    })->name('shop.maison.subscription');
});
