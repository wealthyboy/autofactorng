<?php
namespace Tests\Feature;

use Tests\TestCase;
use App\Http\Middleware\PreventDuplicateOfflineOrder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Validation\ValidationException;

class OfflineOrderSubmissionTest extends TestCase
{
    public function createApplication()
    {
        $app = require __DIR__.'/../../bootstrap/app.php';
        // The unrelated product observer reads the production settings table during boot.
        $app->beforeBootstrapping(\Illuminate\Foundation\Bootstrap\RegisterProviders::class, function ($app) {
            $app['config']->set('app.providers', array_values(array_diff($app['config']->get('app.providers'), [\App\Providers\AppServiceProvider::class])));
        });
        $app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();
        return $app;
    }

    private function submission($token = '822e4e1c-f612-44e0-a28a-e4f982173cc1')
    {
        $request = Request::create('/admin/orders', 'POST', ['_submission_id' => $token]);
        $request->setUserResolver(function () { return (object) ['id' => 123]; });
        return $request;
    }

    public function test_repeat_click_only_processes_one_order_and_receipt()
    {
        Cache::flush();
        $runs = 0;
        $next = function () use (&$runs) { $runs++; return response('created'); };
        $guard = new PreventDuplicateOfflineOrder;
        $guard->handle($this->submission(), $next);
        $repeat = $guard->handle($this->submission(), $next);
        $this->assertSame(1, $runs);
        $this->assertSame(302, $repeat->getStatusCode());
        $guard->handle($this->submission('622e4e1c-f612-44e0-a28a-e4f982173cc1'), $next);
        $this->assertSame(2, $runs);
    }

    public function test_validation_failure_can_be_corrected_and_retried()
    {
        Cache::flush();
        $guard = new PreventDuplicateOfflineOrder;
        try {
            $guard->handle($this->submission(), function () {
                throw ValidationException::withMessages(['category' => 'Choose a customer type.']);
            });
        } catch (ValidationException $exception) {}
        $response = $guard->handle($this->submission(), function () { return response('created'); });
        $this->assertSame('created', $response->getContent());
    }

    public function test_uncertain_failure_does_not_repeat_side_effects()
    {
        Cache::flush();
        $guard = new PreventDuplicateOfflineOrder;
        try {
            $guard->handle($this->submission(), function () { throw new \RuntimeException('Failed after saving'); });
        } catch (\RuntimeException $exception) {}
        $runs = 0;
        $guard->handle($this->submission(), function () use (&$runs) { $runs++; });
        $this->assertSame(0, $runs);
    }

    public function test_admin_repeat_order_prefills_the_saved_shipping_details()
    {
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
        app('events')->forget('composing: *');
        app('events')->forget('composing: admin.*');
        $db = \Illuminate\Support\Facades\DB::connection();
        $db->statement('CREATE TABLE orders (id INTEGER PRIMARY KEY, user_id INTEGER, address_id INTEGER, address TEXT, city TEXT, state TEXT, first_name TEXT, last_name TEXT, email TEXT, phone_number TEXT, order_type TEXT, shipping_price REAL)');
        require_once database_path('migrations/2026_12_13_200000_add_shipping_details_to_orders.php');
        (new \AddShippingDetailsToOrders)->up();
        $db->statement('CREATE TABLE users (id INTEGER PRIMARY KEY, name TEXT, email TEXT, phone_number TEXT)');
        $db->statement('CREATE TABLE addresses (id INTEGER PRIMARY KEY, user_id INTEGER, address TEXT, address_2 TEXT, city TEXT, state_id INTEGER, postcode TEXT, is_active INTEGER, first_name TEXT, last_name TEXT, email TEXT, phone_number TEXT)');
        $db->statement('CREATE TABLE locations (id INTEGER PRIMARY KEY, name TEXT, parent_id INTEGER)');
        $db->statement('CREATE TABLE order_emails (id INTEGER PRIMARY KEY, order_id INTEGER, address TEXT, fullname TEXT, email TEXT, phone TEXT)');
        $db->table('users')->insert(['id' => 1, 'name' => 'Ada', 'email' => 'account@example.test', 'phone_number' => '0100']);
        $db->table('locations')->insert([
            ['id' => 1, 'name' => 'Ogun', 'parent_id' => 3],
            ['id' => 2, 'name' => 'Lagos', 'parent_id' => 3],
            ['id' => 3, 'name' => 'Nigeria', 'parent_id' => null],
        ]);
        $linked = [
            'user_id' => 1, 'address' => 'Linked shipping address', 'address_2' => 'Linked flat',
            'city' => 'Abeokuta', 'state_id' => 1, 'postcode' => '110001', 'is_active' => 0,
            'first_name' => 'Linked', 'last_name' => 'Recipient', 'email' => 'linked@example.test', 'phone_number' => '0200',
        ];
        $db->table('addresses')->insert($linked + ['id' => 1]);
        $db->table('addresses')->insert(array_replace($linked, [
            'id' => 2, 'is_active' => 1, 'address' => 'Current profile address',
            'first_name' => 'Active', 'email' => 'active@example.test', 'phone_number' => '0900',
        ]));
        $savedDetails = ['email' => 'parcel@example.test', 'address_2' => 'Original flat', 'postcode' => '100001', 'country' => 'Nigeria'];
        $db->table('orders')->insert([
            'id' => 1, 'user_id' => 1, 'address_id' => 1, 'address' => 'Original checkout address',
            'city' => 'Ikeja', 'state' => 'Lagos', 'first_name' => 'Original', 'last_name' => 'Recipient',
            'phone_number' => '0300', 'order_type' => 'Online', 'shipping_price' => 1500, 'shipping_details' => json_encode($savedDetails),
        ]);
        $db->table('orders')->insert([
            'id' => 2, 'user_id' => 1, 'address_id' => 1, 'first_name' => 'Ada', 'last_name' => 'Account',
            'phone_number' => '0100', 'order_type' => 'Online', 'shipping_price' => 1500,
        ]);
        $db->table('orders')->insert(['id' => 3]);
        $db->table('orders')->insert(['id' => 4, 'user_id' => 1]);
        $db->table('order_emails')->insert(['order_id' => 3, 'address' => 'Order email address', 'fullname' => 'Email Recipient', 'email' => 'email@example.test', 'phone' => '0400']);

        $controller = new \App\Http\Controllers\Admin\Orders\OrdersController;
        foreach ([
            1 => ['Original Recipient', 'Original checkout address', 'Ikeja', 'Lagos', '0300', $savedDetails],
            2 => ['Linked Recipient', 'Linked shipping address', 'Abeokuta', 'Ogun', '0200',
                ['email' => 'linked@example.test', 'address_2' => 'Linked flat', 'postcode' => '110001', 'country' => 'Nigeria']],
            3 => ['Email Recipient', 'Order email address', null, null, '0400',
                ['email' => 'email@example.test', 'address_2' => null, 'postcode' => null, 'country' => null]],
            4 => ['', null, null, null, null,
                ['email' => null, 'address_2' => null, 'postcode' => null, 'country' => null]],
        ] as $id => [$name, $address, $city, $state, $phone, $details]) {
            $view = $controller->edit($id);
            $this->assertSame('admin.orders.create', $view->getName());
            $data = $view->getData();
            $expected = [
                'name' => $name, 'phone_number' => $phone, 'address' => $address, 'city' => $city, 'state' => $state,
            ] + $details;
            $this->assertSame($expected, $data['shippingDetails']);

            $order = \App\Models\Order::findOrFail($id);
            $this->assertSame($expected, $order->shippingContact());
            $shippingBlock = view('admin.orders.shipping-address', ['order' => $order, 'shippingDetails' => $expected])->render();
            $this->assertStringNotContainsString('Ada', $shippingBlock);
            $this->assertStringNotContainsString('Current profile address', $shippingBlock);
            if ($name !== '') {
                $this->assertStringContainsString($name, $shippingBlock);
                $this->assertStringContainsString($address, $shippingBlock);
                $this->assertStringContainsString($phone, $shippingBlock);
            }
        }
        $this->assertSame('account@example.test', $controller->edit(1)->getData()['customerDetails']['email']);
        $this->assertNull($db->table('orders')->where('id', 2)->value('address'));
    }

    public function test_ticket_search_matches_full_and_partial_customer_names_and_keeps_status_filter()
    {
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
        $db = \Illuminate\Support\Facades\DB::connection();
        $db->statement('CREATE TABLE orders (id INTEGER PRIMARY KEY, invoice TEXT, first_name TEXT, last_name TEXT, user_id INTEGER)');
        $db->statement('CREATE TABLE users (id INTEGER PRIMARY KEY, name TEXT, last_name TEXT)');
        $db->statement('CREATE TABLE tickets (id INTEGER PRIMARY KEY, order_id INTEGER, created_by INTEGER, ticket_number TEXT, reason TEXT, category TEXT, status TEXT, created_at TEXT, updated_at TEXT, deleted_at TEXT)');
        $db->statement('CREATE TABLE ticket_comments (id INTEGER PRIMARY KEY, ticket_id INTEGER)');
        $db->table('users')->insert(['id' => 1, 'name' => 'Grace', 'last_name' => 'Okafor']);
        $db->table('orders')->insert([
            ['id' => 1, 'invoice' => 'INV-1', 'first_name' => 'Ada', 'last_name' => 'Obi', 'user_id' => null],
            ['id' => 2, 'invoice' => 'INV-2', 'first_name' => '', 'last_name' => '', 'user_id' => 1],
        ]);
        foreach ([1 => 'Open', 2 => 'Closed'] as $id => $status) {
            $db->table('tickets')->insert(['id' => $id, 'order_id' => $id, 'created_by' => null, 'ticket_number' => 'TKT-'.$id, 'reason' => 'Return', 'category' => $id === 1 ? 'Refund' : 'Wallet', 'status' => $status, 'created_at' => '2026-12-01']);
        }
        $controller = new \App\Http\Controllers\Admin\Tickets\TicketsController;
        foreach (['Refund' => [1], 'Wallet' => [2], 'Escalation' => [], '' => [1, 2]] as $category => $expected) {
            $view = $controller->index(Request::create('/admin/tickets', 'GET', ['category' => $category]));
            $this->assertSame($expected, $view->getData()['tickets']->pluck('id')->sort()->values()->all());
        }
        $view = $controller->index(Request::create('/admin/tickets', 'GET', ['q' => 'Ada', 'status' => 'Open', 'category' => 'Wallet']));
        $this->assertCount(0, $view->getData()['tickets']);
        $ticket = \App\Models\Ticket::findOrFail(1);
        $ticket->delete();
        $this->assertNull(\App\Models\Ticket::find(1));
        $this->assertSame(2, $db->table('orders')->count());
        $this->assertSame(1, \App\Models\Ticket::onlyTrashed()->count());
        $ticket->restore();
        $this->assertNotNull(\App\Models\Ticket::find(1));
        $controller = new \App\Http\Controllers\Admin\Tickets\TicketsController;
        foreach (['Ada Obi' => [1], 'Obi Ada' => [1], 'Gra Oka' => [2], 'Nobody' => []] as $term => $expected) {
            $view = $controller->index(Request::create('/admin/tickets', 'GET', ['q' => $term]));
            $this->assertSame($expected, $view->getData()['tickets']->pluck('id')->all());
        }
        $view = $controller->index(Request::create('/admin/tickets', 'GET', ['q' => 'Grace', 'status' => 'Open']));
        $this->assertCount(0, $view->getData()['tickets']);
    }

    public function test_customer_class_crud_changes_live_labels_and_preserves_starting_class()
    {
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
        Cache::flush();
        require_once __DIR__.'/../../database/migrations/2026_12_06_230000_create_customer_classes_table.php';
        (new \CreateCustomerClassesTable)->up();
        $db = \Illuminate\Support\Facades\DB::connection();
        $db->statement('CREATE TABLE activities (id INTEGER PRIMARY KEY, user_id INTEGER, email TEXT, username TEXT, action TEXT, created_at TEXT, updated_at TEXT)');
        $user = (new \ReflectionClass(\App\Models\User::class))->newInstanceWithoutConstructor();
        $user->setRawAttributes(['id' => 123, 'email' => 'admin@example.com', 'name' => 'Admin']);
        \Illuminate\Support\Facades\Auth::setUser($user);
        $this->assertSame('Gold Customer', \App\Models\CustomerClass::forCount(31));
        $controller = new \App\Http\Controllers\Admin\Customers\CustomerClassesController;
        $controller->store(Request::create('/', 'POST', ['name' => 'Diamond Customer', 'minimum_orders' => 100]));
        $diamond = \App\Models\CustomerClass::where('name', 'Diamond Customer')->firstOrFail();
        $this->assertSame('Diamond Customer', \App\Models\User::customerClassForOrderCount(100));
        $controller->update(Request::create('/', 'PUT', ['name' => 'VIP Customer', 'minimum_orders' => 90]), $diamond);
        $this->assertSame('VIP Customer', \App\Models\User::customerClassForOrderCount(90));
        $this->assertContains('VIP Customer', \App\Models\CustomerClass::options());
        $controller->destroy($diamond);
        $this->assertSame('Platinum Customer', \App\Models\CustomerClass::forCount(100));
        $silver = \App\Models\CustomerClass::where('minimum_orders', 0)->firstOrFail();
        try {
            $controller->destroy($silver);
            $this->fail('The starting class must be retained.');
        } catch (ValidationException $exception) {
            $this->assertTrue(\App\Models\CustomerClass::whereKey($silver->id)->exists());
        }
        try {
            $controller->update(Request::create('/', 'PUT', ['name' => 'Silver', 'minimum_orders' => 10]), $silver);
            $this->fail('The starting threshold must remain zero.');
        } catch (ValidationException $exception) {
            $this->assertSame(0, $silver->fresh()->minimum_orders);
        }
    }

    public function test_product_image_order_and_default_persist_and_reject_other_products_images()
    {
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
        $db = \Illuminate\Support\Facades\DB::connection();
        $db->statement('CREATE TABLE settings (id INTEGER PRIMARY KEY)');
        $db->statement('CREATE TABLE products (id INTEGER PRIMARY KEY)');
        $db->statement('CREATE TABLE images (id INTEGER PRIMARY KEY, image TEXT, imageable_id INTEGER, imageable_type TEXT, created_at TEXT, updated_at TEXT, sort_order INTEGER DEFAULT 0, is_default INTEGER DEFAULT 0)');
        $db->table('products')->insert([['id' => 1], ['id' => 2]]);
        foreach ([1 => 1, 2 => 1, 3 => 2] as $id => $productId) {
            $db->table('images')->insert(['id' => $id, 'image' => 'picture'.$id.'.jpg', 'imageable_id' => $productId, 'imageable_type' => \App\Models\Product::class]);
        }
        $product = \App\Models\Product::findOrFail(1);
        $service = new \App\Services\ProductImageLayout;
        $service->save($product, Request::create('/', 'POST', ['image_layout' => ['id:2', 'id:1'], 'default_image' => 'id:1']));
        $this->assertSame([2, 1], $product->fresh()->images->pluck('id')->all());
        $this->assertSame(1, $product->fresh()->defaultImage()->id);
        $this->assertSame([1, 2], $product->fresh()->gallery_images->pluck('id')->all());
        $this->assertStringContainsString('picture1.jpg', $product->fresh()->image_m);
        $service->save($product, Request::create('/', 'POST', ['images' => null, 'image_layout' => ['id:2', 'id:1'], 'default_image' => 'id:2']));
        $this->assertSame(2, $product->fresh()->defaultImage()->id);
        $this->assertSame(1, $product->images()->where('is_default', true)->count());
        try {
            $service->save($product, Request::create('/', 'POST', ['image_layout' => ['id:2', 'id:3'], 'default_image' => 'id:3']));
            $this->fail('Images belonging to another product must be rejected.');
        } catch (ValidationException $exception) {
            $this->assertSame(2, $product->fresh()->defaultImage()->id);
            $this->assertSame(0, (int) $db->table('images')->where('id', 3)->value('is_default'));
        }
        $service->save($product, Request::create('/', 'POST', ['images' => ['new.jpg'], 'image_layout' => ['id:2', 'upload:new.jpg', 'id:1'], 'default_image' => 'upload:new.jpg']));
        $this->assertSame('new.jpg', $product->fresh()->defaultImage()->image);
        $this->assertSame([0, 1, 2], $product->fresh()->images->pluck('sort_order')->all());
        $product->defaultImage()->delete();
        $this->assertSame(2, $product->fresh()->defaultImage()->id);
    }

    public function test_brake_alias_backfill_previews_and_preserves_product_tags()
    {
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
        $db = \Illuminate\Support\Facades\DB::connection();
        $db->statement('CREATE TABLE settings (id INTEGER PRIMARY KEY)');
        $db->statement('CREATE TABLE products (id INTEGER PRIMARY KEY, name TEXT, product_name TEXT, sku TEXT, allow INTEGER, deleted_at TEXT)');
        $db->statement('CREATE TABLE categories (id INTEGER PRIMARY KEY, name TEXT)');
        require_once database_path('migrations/2026_12_13_210000_create_product_search_aliases_table.php');
        (new \CreateProductSearchAliasesTable)->up();

        $names = [
            1 => 'Front Brake Pad Set',
            2 => 'Rear Brake Rotor/Disc Assy',
            3 => 'Brake Pad Wear Sensor',
            4 => 'Wheel Hub and Bearing',
            5 => 'Brake Rotor and Brake Pad Bundle',
            6 => 'Archived Brake Caliper',
            7 => 'Hidden Brake Pads',
            8 => 'Brake Disc Pad Set',
        ];
        foreach ($names as $id => $name) {
            $db->table('products')->insert([
                'id' => $id, 'name' => $name,
                'allow' => $id !== 7, 'deleted_at' => $id === 6 ? '2026-12-12' : null,
            ]);
        }
        $db->table('product_search_aliases')->insert([
            ['product_id' => 1, 'phrase' => 'Brake Pads'],
            ['product_id' => 1, 'phrase' => 'custom shop name'],
        ]);

        $this->assertSame(0, \Illuminate\Support\Facades\Artisan::call('products:backfill-brake-aliases'));
        $this->assertStringContainsString('Would add', \Illuminate\Support\Facades\Artisan::output());
        $this->assertSame(2, $db->table('product_search_aliases')->count());

        $this->assertSame(0, \Illuminate\Support\Facades\Artisan::call('products:backfill-brake-aliases', ['--apply' => true]));
        $rows = $db->table('product_search_aliases')->orderBy('id')->get()->groupBy('product_id');
        $this->assertSame([1, 2, 8], $rows->keys()->all());
        $this->assertSame(['Brake Pads', 'custom shop name', 'brake pad set', 'front brake pads', 'front brake pad set'], $rows[1]->pluck('phrase')->all());
        $this->assertContains('rear brake disk', $rows[2]->pluck('phrase')->all());
        $this->assertNotContains('brake rotor', $rows[8]->pluck('phrase')->all());

        $search = new \App\Services\SmartProductSearch;
        $this->assertSame([2], $search->products('rear brake disk')->pluck('id')->all());
        $this->assertSame([1], $search->products('front brake pad')->pluck('id')->all());

        $count = $db->table('product_search_aliases')->count();
        $this->assertSame(0, \Illuminate\Support\Facades\Artisan::call('products:backfill-brake-aliases', ['--apply' => true]));
        $this->assertStringContainsString('Added 0 aliases', \Illuminate\Support\Facades\Artisan::output());
        $this->assertSame($count, $db->table('product_search_aliases')->count());
    }

    public function test_smart_search_handles_typos_categories_and_exact_part_numbers()
    {
        config([
            'app.key' => str_repeat('a', 32),
            'database.default' => 'sqlite',
            'database.connections.sqlite.database' => ':memory:',
        ]);
        $db = \Illuminate\Support\Facades\DB::connection();
        $db->statement('CREATE TABLE settings (id INTEGER PRIMARY KEY)');
        $db->statement('CREATE TABLE products (id INTEGER PRIMARY KEY, name TEXT, sku TEXT, barcode TEXT, allow INTEGER, is_available INTEGER DEFAULT 0, created_at TEXT)');
        $db->statement('CREATE TABLE categories (id INTEGER PRIMARY KEY, name TEXT, slug TEXT)');
        $db->statement('CREATE TABLE category_product (category_id INTEGER, product_id INTEGER, curated_position INTEGER)');
        $db->statement('CREATE TABLE images (id INTEGER PRIMARY KEY, imageable_id INTEGER, imageable_type TEXT, sort_order INTEGER)');
        $db->statement('CREATE TABLE attributes (id INTEGER PRIMARY KEY, name TEXT)');
        $db->statement('CREATE TABLE engines (id INTEGER PRIMARY KEY, name TEXT)');
        $db->statement('CREATE TABLE make_model_year_engines (id INTEGER PRIMARY KEY, product_id INTEGER, parent_id INTEGER, attribute_id INTEGER, engine_id INTEGER, year_from INTEGER, year_to INTEGER)');
        require_once database_path('migrations/2026_12_13_210000_create_product_search_aliases_table.php');
        (new \CreateProductSearchAliasesTable)->up();
        $db->table('products')->insert([
            ['id' => 1, 'name' => 'Hydraulic Trolley Jack', 'sku' => 'JK-123', 'allow' => 1],
            ['id' => 2, 'name' => 'Toyota Brake Pads', 'sku' => 'BP-123', 'allow' => 1],
            ['id' => 3, 'name' => 'Hidden Jack', 'sku' => 'JK-124', 'allow' => 0],
            ['id' => 4, 'name' => 'Jack Oil', 'sku' => 'JO-123', 'allow' => 1],
        ]);
        $db->table('products')->insert([
            ['id' => 5, 'name' => 'Front Brake Rotor', 'sku' => 'BR-7199', 'barcode' => null, 'allow' => 1],
            ['id' => 6, 'name' => 'Brake Pad 71990', 'sku' => '17199', 'barcode' => null, 'allow' => 1],
            ['id' => 7, 'name' => 'Exact SKU', 'sku' => '71-99', 'barcode' => null, 'allow' => 1],
            ['id' => 8, 'name' => 'Exact Barcode', 'sku' => 'AF-8', 'barcode' => '7199', 'allow' => 1],
            ['id' => 9, 'name' => 'Disc Rotor', 'sku' => '019', 'barcode' => null, 'allow' => 1],
            ['id' => 10, 'name' => 'Genuine Disc Rotor Kit', 'sku' => 'AF-10', 'barcode' => null, 'allow' => 1],
            ['id' => 11, 'name' => 'Tyre 195/65R15', 'sku' => 'AF-11', 'barcode' => null, 'allow' => 1],
            ['id' => 12, 'name' => 'Bosch Oil Filter F026407199', 'sku' => null, 'barcode' => null, 'allow' => 1],
            ['id' => 13, 'name' => 'Other Filter F026471990', 'sku' => '149719987', 'barcode' => null, 'allow' => 1],
            ['id' => 14, 'name' => 'Short Reference', 'sku' => 'F02649199Z', 'barcode' => null, 'allow' => 1],
            ['id' => 15, 'name' => 'Alternative Filter', 'sku' => 'F110007199', 'barcode' => null, 'allow' => 1],
            ['id' => 16, 'name' => 'Toyota Air Flow Sensor 22204-28010', 'sku' => null, 'barcode' => null, 'allow' => 1],
            ['id' => 17, 'name' => 'Toyota MAF Sensor 2220428010', 'sku' => 'AF-17', 'barcode' => null, 'allow' => 1],
            ['id' => 18, 'name' => 'Other Sensor 22204-280100', 'sku' => null, 'barcode' => null, 'allow' => 1],
            ['id' => 19, 'name' => 'Michelin 215/55R17', 'sku' => null, 'barcode' => null, 'allow' => 1],
            ['id' => 20, 'name' => 'Bridgestone 215/55/R17', 'sku' => null, 'barcode' => null, 'allow' => 1],
            ['id' => 21, 'name' => 'Bridgestone 215/55/R18', 'sku' => null, 'barcode' => null, 'allow' => 1],
            ['id' => 22, 'name' => '22204 replacement for 28010', 'sku' => null, 'barcode' => null, 'allow' => 1],
            ['id' => 23, 'name' => 'Hidden tyre 215/55R17', 'sku' => null, 'barcode' => null, 'allow' => 0],
            ['id' => 24, 'name' => 'Trailer tyre', 'sku' => null, 'barcode' => null, 'allow' => 1],
            ['id' => 25, 'name' => 'Different size 215/55/R170', 'sku' => null, 'barcode' => null, 'allow' => 1],
            ['id' => 26, 'name' => 'Bosch Cabin Air Filter 1987432170', 'sku' => null, 'barcode' => null, 'allow' => 1],
            ['id' => 27, 'name' => 'Honda Serpentine Drive Belt 7PK2170 (56992-RNA-A01)', 'sku' => null, 'barcode' => null, 'allow' => 1],
            ['id' => 28, 'name' => 'Other Filter 1982170431', 'sku' => '12170', 'barcode' => '1987432170', 'allow' => 1],
            ['id' => 29, 'name' => 'Short Numeric Reference 12170', 'sku' => null, 'barcode' => null, 'allow' => 1],
            ['id' => 30, 'name' => 'Hidden Cabin Air Filter 1987442170', 'sku' => null, 'barcode' => null, 'allow' => 0],
        ]);
        $db->table('categories')->insert(['id' => 1, 'name' => 'Trolley Jacks', 'slug' => 'trolley-jacks']);
        $db->table('product_search_aliases')->insert(['product_id' => 24, 'phrase' => '215/55/R17']);
        Cache::flush();
        $search = new \App\Services\SmartProductSearch;
        foreach (['jacvk', 'javk', 'jack'] as $term) {
            $this->assertSame([1, 4], $search->products($term)->pluck('id')->sort()->values()->all());
            $this->assertSame([1], $search->categories($term)->pluck('id')->all());
        }
        $this->assertSame([2], $search->products('toyota break pad')->pluck('id')->all());
        $this->assertSame([1], $search->products('JK123')->pluck('id')->all());
        $this->assertCount(0, $search->products('JK125')->get());
        $this->assertCount(0, $search->products('zzzzzz')->get());
        $this->assertCount(0, $search->products('')->get());
        $this->assertSame(['12a4'], $search->alternatives('12a4', ['1234']));
        $this->assertSame([7, 8], $search->products('7199')->orderBy('id')->pluck('id')->all());
        $db->table('products')->whereIn('id', [7, 8])->update(['allow' => 0]);
        $this->assertSame([5, 12, 15], $search->products('7199')->orderBy('id')->pluck('id')->all());
        $this->assertSame([12], $search->products('bosch 7199')->pluck('id')->all());
        $this->assertSame([12], $search->products('026407199')->pluck('id')->all());
        $this->assertSame([12], $search->products('F026407199')->pluck('id')->all());
        $this->assertSame([], $search->products('199')->pluck('id')->all());
        $this->assertSame([5], $search->products('BR 7199')->pluck('id')->all());
        $this->assertSame([5], $search->products('brake 7199')->pluck('id')->all());
        $this->assertSame([11], $search->products('195/65 R15')->pluck('id')->all());
        $this->withoutMiddleware(\App\Http\Middleware\TrackUserActivity::class);
        $this->assertSame([26, 27], $search->products('2170')->orderBy('id')->pluck('id')->all());
        $response = $this->getJson('/auto-complete?q=2170')->assertOk();
        $this->assertSame([26, 27], collect($response->json('products'))->pluck('id')->sort()->values()->all());
        $db->table('products')->where('id', 28)->update(['barcode' => null]);
        $this->assertSame([26], $search->products('1987432170')->pluck('id')->all());
        foreach ([
            [[16, 17], ['22204-28010', '2220428010']],
            [[19, 20, 24], ['215/55/R17', '215/55R17', '215/55 r17', '215-55-R17']],
        ] as [$ids, $terms]) {
            foreach ($terms as $term) {
                $this->assertSame($ids, $search->products($term)->orderBy('id')->pluck('id')->all());
                $response = $this->getJson('/auto-complete?'.http_build_query(['q' => $term]))->assertOk();
                $this->assertSame($ids, collect($response->json('products'))->pluck('id')->sort()->values()->all());
                $this->assertSame([], $response->json('categories'));
            }
        }
        $db->table('products')->where('id', 19)->update(['is_available' => 1]);
        $request = Request::create('/search', 'GET', ['q' => '215/55/R17']);
        $request->headers->set('X-Requested-With', 'XMLHttpRequest');
        $controller = new \App\Http\Controllers\Products\ProductsController;
        $results = $controller->search($request, \App\Models\Product::query());
        $this->assertSame([19, 20, 24], $results->collection->pluck('id')->sort()->values()->all());
        $this->assertSame(1, (int) $db->table('products')->where('id', 19)->value('is_available'));

        $db->table('make_model_year_engines')->insert([
            'product_id' => 20, 'parent_id' => 1, 'attribute_id' => 2, 'engine_id' => 3,
            'year_from' => 2018, 'year_to' => 2022,
        ]);
        $request->cookies->add(['make_id' => 1, 'model_id' => 2, 'engine_id' => 3, 'year' => 2020]);
        $results = $controller->search($request, \App\Models\Product::query());
        $this->assertSame(20, $results->collection->first()->id);
        $this->assertSame(0, (int) $db->table('products')->where('id', 20)->value('is_available'));

        $this->assertSame([9], $search->products('019')->pluck('id')->all());

        $admin = (new \ReflectionClass(\App\Models\User::class))->newInstanceWithoutConstructor();
        $admin->setRawAttributes(['id' => 123]);
        $admin->setRelation('users_permission', new \App\Models\UserPermission);
        $editAliases = route('admin.products.search-aliases.update', ['product' => 5]);
        $viewAliases = route('admin.products.search-aliases', ['product' => 5]);
        $this->actingAs($admin);
        $this->getJson($viewAliases)->assertOk()->assertJsonPath('aliases', '');
        $this->patchJson($editAliases, ['aliases' => ' Brake disc, disc rotor, , disc rotor, sombrake '])
            ->assertOk()->assertJsonPath('aliases', 'Brake disc, disc rotor, sombrake');
        $this->getJson($viewAliases)->assertOk()->assertJsonPath('aliases', 'Brake disc, disc rotor, sombrake');
        $this->assertSame([5], $search->products('brake disc')->pluck('id')->all());
        $this->assertSame([9, 5, 10], $search->products('disc rotor')->pluck('id')->all());
        $this->assertSame([5], $search->products('sombrak')->pluck('id')->all());
        $this->assertNotContains(5, $search->products('brake pad')->pluck('id')->all());
        $this->patchJson($editAliases, ['aliases' => str_repeat('x', 121)])
            ->assertUnprocessable()->assertJsonValidationErrors('aliases');
        $this->patchJson($editAliases, ['aliases' => ''])->assertOk()->assertJsonPath('aliases', '');
        $this->assertSame([], $search->products('brake disc')->pluck('id')->all());
        $this->assertSame(0, $db->table('product_search_aliases')->where('product_id', 5)->count());
    }
}
