<?php

use App\Models\Cart;
use App\Models\Order;
use App\Models\User;
use App\Notifications\WelcomeNotification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;


/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| contains the "web" middleware group. Now create something great!
|
*/

Route::group(['middleware' => 'admin', 'prefix' => 'admin'], function () {

    Route::get('/', 'Admin\HomeController@index')->name('admin_home');
    Route::get('/export', 'Admin\Exports\ExportsController@index');

    Route::get('/maintainance/mode', 'Admin\Live\LiveController@index')->name('maintainance');
    Route::get('live', 'Admin\Live\LiveController@activate');
    Route::resource('activities', 'Admin\Activity\ActivityController', ['names' => 'admin.activities']);
    Route::resource('trackings', 'Admin\Tracking\TrackingController')
        ->only(['index', 'show'])
        ->names([
            'index' => 'trackings.index',
            'show' => 'trackings.show',
        ]);
    Route::get('abandoned-carts', 'Admin\AbandonedCarts\AbandonedCartsController@index')->name('admin.abandoned-carts.index');
    Route::get('reports', 'Admin\Account\AccountsController@index');
    Route::get('account/filter', 'Admin\Account\AccountsController@index')->name('filter_sales');
    Route::post('customers/wallet/{id}', 'Admin\Customers\CustomersController@fundWallet');
    Route::post('customers/status', 'Admin\Customers\CustomersController@updateStatus')->name('admin.customers.status');
    Route::post('/update/status', 'Admin\Orders\OrdersController@updateStatus');
    Route::resource('credits',  'Admin\AutoCredit\AutoCreditController', ['names' => 'admin.credits']);

    Route::resource('blogs',  'Admin\Blog\BlogController', ['names' => 'blogs']);


    Route::resource('customer-classes', 'Admin\Customers\CustomerClassesController')->except(['show'])->parameters(['customer-classes' => 'customerClass'])->names('admin.customer-classes');
    Route::resource('customers', 'Admin\Customers\CustomersController', ['name' => 'customers']);

    Route::get('orders/invoice/{id}', 'Admin\Orders\OrdersController@invoice')->name('order.invoice');
    Route::post('orders/status', 'Admin\Orders\OrdersController@updateStatus');

    Route::get('orders/dispatch/{id}', 'Admin\Orders\OrdersController@dispatchNote')->name('order.dispatch.note');
    Route::get('indrive-orders', 'Admin\InDrive\InDriveOrdersController@index')->name('admin.indrive-orders.index');
    Route::get('indrive-orders/export', 'Admin\InDrive\InDriveOrdersController@export')->name('admin.indrive-orders.export');
    Route::get('indrive-orders/{id}', 'Admin\InDrive\InDriveOrdersController@show')->name('admin.indrive-orders.show');
    Route::get('indrive-customers', 'Admin\InDrive\InDriveCustomersController@index')->name('admin.indrive-customers.index');
    Route::get('indrive-customers/export', 'Admin\InDrive\InDriveCustomersController@export')->name('admin.indrive-customers.export');
    Route::resource('location', 'Admin\Location\LocationController', ['names' => 'location']);
    Route::resource('engines', 'Admin\Engines\EnginesController', ['names' => 'engines']);
    Route::get('stocks', 'Admin\\Stocks\\StocksController@index')->name('admin.stocks.index');


    //Route::post('register','Admin\Users\UsersController@create')->name('create.admin.users');

    Route::resource('permissions', 'Admin\Permission\PermissionsController', ['names' => 'permissions']);
    Route::post('upload/image', 'Admin\Image\ImagesController@store');
    Route::post('delete/image', 'Admin\Image\ImagesController@undo');
    Route::post('upload', 'Admin\Uploads\UploadsController@store');
    Route::get('delete/upload', 'Admin\Uploads\UploadsController@destroy');
    Route::resource('users',  'Admin\Users\UsersController', ['names' => 'admin.users']);
    Route::post('/products/update-price/{id}', 'Admin\Product\ProductController@updatePrice');
    Route::post('/products/{id}/adjust-stock', 'Admin\Product\ProductController@adjustStock')->name('admin.products.adjust-stock');
    Route::get('/products/{product:id}/search-aliases', 'Admin\Product\ProductController@searchAliases')
        ->where('product', '[0-9]+')->name('admin.products.search-aliases');
    Route::patch('/products/{product:id}/search-aliases', 'Admin\Product\ProductController@updateSearchAliases')
        ->where('product', '[0-9]+')->name('admin.products.search-aliases.update');



    Route::resource('banners', 'Admin\Design\BannersController', ['names' => 'banners']);
    Route::resource('pages', 'Admin\Information\InformationController', ['names' => 'pages']);
    Route::resource('settings', 'Admin\Settings\SettingsController', ['names' => 'settings']);
    Route::get('payment-on-delivery-exemptions', 'Admin\Settings\PaymentOnDeliveryExemptionsController@index')->name('admin.payment-on-delivery-exemptions.index');
    Route::post('payment-on-delivery-exemptions', 'Admin\Settings\PaymentOnDeliveryExemptionsController@store')->name('admin.payment-on-delivery-exemptions.store');
    Route::delete('payment-on-delivery-exemptions/{exemption}', 'Admin\Settings\PaymentOnDeliveryExemptionsController@destroy')->name('admin.payment-on-delivery-exemptions.destroy');

    Route::resource('shipping', 'Admin\Shipping\ShippingController', ['names' => 'shipping']);
    Route::resource('location', 'Admin\Location\LocationController', ['names' => 'location']);
    Route::resource('attributes', 'Admin\Attributes\AttributesController', ['names' => 'attributes']);
    Route::resource('payments', 'Admin\Payments\PaymentController', ['name' => 'payments']);
    Route::resource('rates', 'Admin\CurrencyRates\CurrencyRatesController', ['name' => 'rates']);
    Route::resource('vouchers', 'Admin\Vouchers\VouchersController', ['names' => 'vouchers']);
    Route::get('out-of-stock-products', 'Admin\Inventory\OutOfStockProductsController@index')->name('admin.out-of-stock-products.index');
    Route::get('products/search/makemodelyear', 'Admin\Product\ProductController@makeModelYearSearch');
    Route::get('/related/products', 'Admin\Product\ProductController@getRelatedProducts');
    Route::delete('/related_products/{id}', 'Admin\RelatedProducts\RelatedProductsController@destroy');

    Route::get('products/category-filters/options', 'Admin\Product\ProductController@categoryFilterOptions')->name('products.category-filters.options');

    Route::resource('products', 'Admin\Product\ProductController', ['names' => 'products']);

    Route::get('/download-products', 'Admin\Product\ProductController@downloadProducts');


    Route::resource('category', 'Admin\Category\CategoryController', ['name' => 'category']);
    Route::post('category/delete/image', 'Admin\Category\CategoryController@undo');
    Route::resource('reviews',  'Admin\Reviews\ReviewsController', ['names' => 'admin.reviews']);
    Route::get('orders/products/search', 'Admin\Orders\OrdersController@searchProducts')->name('admin.orders.products.search');
    Route::get('orders/export', 'Admin\Orders\OrdersController@export')->name('admin.orders.export.all');
    Route::post('orders/export', 'Admin\Orders\OrdersController@export')->name('admin.orders.export.selected');
    Route::resource('orders', 'Admin\Orders\OrdersController', ['names' => 'admin.orders']);
    Route::get('tickets/order-preview', 'Admin\Tickets\TicketsController@orderPreview')->name('admin.tickets.order-preview');
    Route::post('tickets/{ticket}/comments', 'Admin\Tickets\TicketsController@addComment')->name('admin.tickets.comments.store');
    Route::post('tickets/{ticket}/close', 'Admin\Tickets\TicketsController@close')->name('admin.tickets.close');
    Route::post('tickets/{ticket}/approve-payment', 'Admin\Tickets\TicketsController@approvePayment')->name('admin.tickets.approve-payment');
    Route::post('tickets/{ticket}/restore', 'Admin\Tickets\TicketsController@restore')->name('admin.tickets.restore');
    Route::resource('tickets', 'Admin\Tickets\TicketsController')->only(['index', 'create', 'store', 'show', 'destroy'])->names('admin.tickets');
    Route::get('customer-surveys', 'CustermerSurvey\CustermerSurveyController@index')->name('admin.customer-surveys.index');
    Route::get('customer-surveys/{survey}', 'CustermerSurvey\CustermerSurveyController@show')->name('admin.customer-surveys.show');
    Route::post('customer-surveys/destroy-selected', 'CustermerSurvey\CustermerSurveyController@destroySelected')->name('admin.customer-surveys.destroy-selected');
    Route::resource('brands', 'Admin\Brand\BrandsController', ['names' => 'brands']);
    Route::resource('promos', 'Admin\Promo\PromoController', ['names' => 'promos']);
    Route::get('promo-text/create/{id}', 'Admin\PromoText\PromoTextController@create')->name('create.promo.text');
    Route::get('promo-text/edit/{id}', 'Admin\PromoText\PromoTextController@edit')->name('edit_promo_text');
    Route::post('promo-text/edit/{id}', 'Admin\PromoText\PromoTextController@update');
    Route::post('promo-text/create/{id}', 'Admin\PromoText\PromoTextController@store');
    Route::get('promo-text/delete/{id}', 'Admin\PromoText\PromoTextController@destroy')->name('delete.promo.text');
    Route::resource('discounts', 'Admin\Discounts\DiscountsController', ['names' => 'discounts']);

    Route::get('analytics/products/section/{section}', 'Admin\Analytics\AnalyticsController@productSection')->name('admin.analytics.products.section');
    Route::get('analytics/products', 'Admin\Analytics\AnalyticsController@products')->name('admin.analytics.products');
    Route::get('analytics/orders', 'Admin\Analytics\AnalyticsController@orders')->name('admin.analytics.orders');
    Route::get('analytics/customers', 'Admin\Analytics\AnalyticsController@customers')->name('admin.analytics.customers');
    Route::get('analytics/inventory', 'Admin\Analytics\AnalyticsController@inventory')->name('admin.analytics.inventory');
    Route::get('analytics/inventory/one-remaining', 'Admin\Analytics\AnalyticsController@inventoryOneRemaining')->name('admin.analytics.inventory.one-remaining');
    Route::get('analytics/marketing/section/{section}', 'Admin\Analytics\MarketingAnalyticsController@section')->name('admin.analytics.marketing.section');
    Route::get('analytics/marketing', 'Admin\Analytics\MarketingAnalyticsController@index')->name('admin.analytics.marketing');
    Route::get('analytics/search/section/{section}', 'Admin\Analytics\SearchAnalyticsController@section')->name('admin.analytics.search.section');
    Route::get('analytics/search', 'Admin\Analytics\SearchAnalyticsController@index')->name('admin.analytics.search');
    Route::get('analytics/all', 'Admin\Analytics\AnalyticsController@all')->name('admin.analytics.all');
});


Route::post('password/reset/link',           'Auth\ForgotPasswordController@sendResetLinkEmail');
Route::get('validate/token/{token}',         'Auth\ForgotPasswordController@validateToken');

Auth::routes();


Route::get('/notification', function () {
    $user = User::find(1);

    return (new WelcomeNotification($user))
        ->toMail($user);
});


Route::get('/', [App\Http\Controllers\HomeController::class, 'index']);
Route::get('/test', [App\Http\Controllers\HomeController::class, 'test']);

Route::get('plans', [App\Http\Controllers\Plans\PlansController::class, 'index']);
Route::get('buy-now-pay-later', [App\Http\Controllers\BuyNowPayLater\BuyNowPayLaterController::class, 'index']);
Route::get('customer-survey', 'CustermerSurvey\CustermerSurveyController@create')->name('customer-survey');
Route::post('customer-survey', 'CustermerSurvey\CustermerSurveyController@store')->name('customer-survey.submit');
Route::post('analytics/visit-duration', 'Tracking\VisitDurationController@store')->name('analytics.visit-duration');


Route::get('subscribe', [App\Http\Controllers\Subscribe\SubscribeController::class, 'index']);
Route::get('checkout', [App\Http\Controllers\Checkout\CheckoutController::class, 'index']);
Route::get('products/{category}', 'Products\ProductsController@index');
Route::get('product/{category}/{product}', 'Products\ProductsController@show');
Route::get('make-model-year-engine', 'Products\ProductsController@makeModelYearSearch');
Route::get('auto-complete', 'Products\ProductsController@autoComplete');
Route::get('search', 'Products\ProductsController@search');




Route::get('/mailable', function () {
    $order = Order::find(14205);
    $total =  DB::table('ordered_products')->select(\DB::raw('SUM(ordered_products.price*ordered_products.quantity) as items_total'))->where('order_id', $order->id)->get();
    $sub_total = $total[0]->items_total ?? '0.00';
    $order->currency = '₦';

    return  new App\Mail\OrderReceipt($order, null, null, $sub_total);
});

Route::get('cart', 'Cart\CartController@index');
Route::post('cart/meta', 'Cart\CartController@meta');

Route::resource('account', 'Account\AccountController', ['names' => 'account']);
Route::get('change/password', 'ChangePassword\ChangePasswordController@index');
Route::post('change/password', 'ChangePassword\ChangePasswordController@changePassword');
Route::get('wallet-balance', 'Wallets\WalletsController@walletBalnce');
Route::get('video-tips', 'HowTo\HowToController@index');

Route::get('forum', 'Forum\ForumController@index')->name('forum.index');
Route::get('forum/{id}', 'Forum\ForumController@show')->whereNumber('id')->name('forum.show');

Route::post('reset/password', 'Auth\ResetPasswordController@reset');

Route::resource('wallets', 'Wallets\WalletsController', ['names' => 'wallets']);

Route::resource('orders', 'Orders\OrdersController', ['names' => 'orders']);
Route::get('tracking', 'TrackOrder\TrackOrdersController@index');
Route::post('tracking', 'TrackOrder\TrackOrdersController@getOrderStatus');

Route::resource('address', 'Address\AddressController', ['names' => 'address']);

Route::get('checkout', 'Checkout\CheckoutController@index')->name('checkout');
Route::post('checkout/confirm', 'Checkout\CheckoutController@confirm');

Route::post('checkout/coupon', 'Checkout\CheckoutController@coupon');





Route::group(['prefix' => '/api'], function () {
    Route::get('products/{category}',             'Api\Products\ProductsController@index');
    Route::get('filters/products/{category}',     'Api\Products\ProductsController@filters');
    Route::get('product/{category}/{product}',    'Api\Products\ProductsController@show');
    Route::get('/search',      'Api\Products\ProductsController@search');
    Route::get('cart',   'Api\Cart\CartController@loadCart');
    Route::post('cart',   'Api\Cart\CartController@store');
    Route::delete('cart/delete/{id}',   'Api\Cart\CartController@destroy');
    Route::resource('addresses',   'Api\Address\AddressController');
    Route::get('addresses/active/{id}',   'Api\Address\AddressController@makeDefault');
    Route::post('wishlist',   'Api\Favorites\FavoritesController@store');
    Route::get('wishlist',   'Api\Favorites\FavoritesController@index');
    Route::delete('wishlist/delete/{id}',   'Api\Favorites\FavoritesController@destroy');
    Route::get('blog/{blog}',   'Api\Blog\BlogController@show');
    Route::get('years',   'Api\Years\YearsController@index');
    Route::post('newsletter/signup',              'Api\NewsLetter\NewsLetterController@store');
});

Route::get('errors',                  'Errors\ErrorsController@index');


Route::controller(Products\ProductsController::class)->group(function () {
    Route::get('products/{category}', 'index');
    Route::get('clear-cookies', 'clearMMYCookies');
});

Route::get('reviews/{id}', 'Api\Reviews\ReviewsController@index');
Route::post('reviews/store',  'Api\Reviews\ReviewsController@store');
//xRoute::post('brands/{brand}', 'Brands\BrandsController@index');



Route::post('webhook/payment',     'WebHook\WebHookController@payment');
Route::post('webhook/payment/zilla',     'WebHook\WebHookController@zilla');

//Route::post('contact/store',  'Contact\ContactController@store');
Route::post('webhook/github',   'WebHook\WebHookController@gitHub');
Route::get('pages/{information}', 'Pages\PagesController@index');
