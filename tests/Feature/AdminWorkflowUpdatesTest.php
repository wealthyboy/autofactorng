<?php
namespace Tests\Feature;

use Tests\TestCase;
use Illuminate\Support\Facades\{DB, Schema, Auth};
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use App\Models\{Order, User, Ticket};
use App\Http\Controllers\Admin\Tickets\TicketsController;
use App\Http\Controllers\Admin\Analytics\AnalyticsController;
use App\Http\Controllers\Admin\Orders\OrdersController;

class AdminWorkflowUpdatesTest extends TestCase
{
    public function createApplication()
    {
        $app = require __DIR__.'/../../bootstrap/app.php';
        $app->beforeBootstrapping(\Illuminate\Foundation\Bootstrap\RegisterProviders::class, function ($app) {
            $app['config']->set('app.providers', array_values(array_diff($app['config']->get('app.providers'), [\App\Providers\AppServiceProvider::class, \App\Providers\ViewServiceProvider::class])));
        });
        $app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();
        return $app;
    }

    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default'=>'sqlite','database.connections.sqlite.database'=>':memory:', 'cache.default'=>'array']);
        DB::purge('sqlite');
        Schema::create('settings', function (Blueprint $t) { $t->id(); });
        Schema::create('users', function (Blueprint $t) { $t->id(); $t->string('name')->nullable(); });
        Schema::create('tickets', function (Blueprint $t) {
            $t->id(); $t->unsignedBigInteger('order_id')->nullable(); $t->unsignedBigInteger('created_by')->nullable();
            $t->string('department'); $t->string('category'); $t->string('status'); $t->string('ticket_number'); $t->timestamps(); $t->softDeletes();
        });
        Schema::create('ticket_comments', function (Blueprint $t) { $t->id(); $t->unsignedBigInteger('ticket_id'); });
        Schema::create('orders', function (Blueprint $t) {
            $t->id(); $t->unsignedBigInteger('user_id')->nullable(); $t->string('invoice')->nullable(); $t->string('zone')->nullable();
            $t->string('status'); $t->string('order_type')->nullable(); $t->decimal('shipping_price')->default(0); $t->boolean('is_cancelled')->default(false); $t->timestamps();
        });
        Schema::create('order_statuses', function (Blueprint $t) { $t->id(); $t->unsignedBigInteger('order_id'); $t->string('status'); $t->timestamps(); });
        Schema::create('products', function (Blueprint $t) { $t->id(); $t->string('name'); $t->string('sku')->nullable(); $t->integer('quantity')->default(0); $t->timestamps(); });
        Schema::create('ordered_products', function (Blueprint $t) { $t->id(); $t->unsignedBigInteger('order_id'); $t->unsignedBigInteger('product_id')->nullable(); $t->string('product_name'); $t->integer('quantity'); $t->decimal('total'); });
    }

    private function classRules(): void
    {
        Schema::create('customer_classes', function (Blueprint $t) { $t->id(); $t->string('name')->unique(); $t->string('slug')->unique(); $t->unsignedInteger('minimum_orders')->unique(); $t->timestamps(); });
        Schema::create('activities', function (Blueprint $t) { $t->id(); $t->unsignedBigInteger('user_id'); $t->string('email'); $t->string('username'); $t->string('action'); $t->timestamps(); });
        foreach (\App\Models\CustomerClass::DEFAULTS as $rule) \App\Models\CustomerClass::create($rule);
        $user = new User; $user->setRawAttributes(['id'=>1,'name'=>'Admin','email'=>'admin@example.test']); Auth::setUser($user);
    }

    public function test_editing_maximum_moves_next_class_and_invalidates_cached_rules(): void
    {
        $this->classRules();
        $this->assertSame('Gold Customer', \App\Models\CustomerClass::forCount(40));
        $silver = \App\Models\CustomerClass::where('slug','silver')->first();
        (new \App\Http\Controllers\Admin\Customers\CustomerClassesController)->update(Request::create('/classes/1','PUT',['name'=>$silver->name,'minimum_orders'=>0,'maximum_orders'=>40]),$silver);
        $this->assertSame('Silver Customer', \App\Models\CustomerClass::forCount(40));
        $this->assertSame('Gold Customer', \App\Models\CustomerClass::forCount(41));
        $this->assertSame(41, \App\Models\CustomerClass::where('slug','gold')->first()->minimum_orders);
    }

    public function test_editing_both_boundaries_updates_adjacent_ranges(): void
    {
        $this->classRules();
        $gold = \App\Models\CustomerClass::where('slug','gold')->first();
        (new \App\Http\Controllers\Admin\Customers\CustomerClassesController)->update(Request::create('/classes/2','PUT',['name'=>$gold->name,'minimum_orders'=>25,'maximum_orders'=>60]),$gold);
        foreach ([24=>'Silver Customer',25=>'Gold Customer',60=>'Gold Customer',61=>'Black Customer',80=>'Black Customer',81=>'Platinum Customer'] as $count=>$expected) {
            $this->assertSame($expected, \App\Models\CustomerClass::forCount($count));
        }
    }

    public function test_overlapping_class_range_is_rejected_without_partial_changes(): void
    {
        $this->classRules();
        $gold = \App\Models\CustomerClass::where('slug','gold')->first();
        try {
            (new \App\Http\Controllers\Admin\Customers\CustomerClassesController)->update(Request::create('/classes/2','PUT',['name'=>$gold->name,'minimum_orders'=>25,'maximum_orders'=>80]),$gold);
            $this->fail('Overlapping range was accepted');
        } catch (\Illuminate\Validation\ValidationException $error) {
            $this->assertArrayHasKey('maximum_orders', $error->errors());
        }
        $this->assertSame(31,$gold->fresh()->minimum_orders);
        $this->assertSame(51,\App\Models\CustomerClass::where('slug','black')->first()->minimum_orders);
    }

    public function test_department_filter_combines_with_category_and_status(): void
    {
        foreach ([['Logistics','Refund','Open'],['Accounts','Refund','Open'],['Logistics','Wallet','Open']] as $i=>$values) {
            DB::table('tickets')->insert(['department'=>$values[0],'category'=>$values[1],'status'=>$values[2],'ticket_number'=>'TKT-'.$i]);
        }
        $view = (new TicketsController)->index(Request::create('/admin/tickets','GET',['department'=>'Logistics','category'=>'Refund','status'=>'Open']));
        $this->assertSame(['TKT-0'], $view->getData()['tickets']->pluck('ticket_number')->all());
    }

    public function test_delete_is_forbidden_without_delete_permission(): void
    {
        $user = new User; $user->setRelation('users_permission', null); Auth::setUser($user);
        try { (new TicketsController)->destroy(new Ticket); $this->fail('Delete was allowed'); }
        catch (\Symfony\Component\HttpKernel\Exception\HttpException $e) { $this->assertSame(403, $e->getStatusCode()); }
    }

    public function test_checkout_and_admin_pickup_are_both_recognized(): void
    {
        foreach ([['zone'=>'Pickup','status'=>'Confirmed'],['zone'=>'Ikeja','status'=>'Pickup']] as $attributes) {
            $order = new Order; $order->setRawAttributes($attributes); $this->assertTrue($order->isPickup());
        }
        $delivery = new Order; $delivery->setRawAttributes(['zone'=>'Ikeja','status'=>'Confirmed','shipping_price'=>2500]);
        $this->assertFalse($delivery->isPickup());
    }

    public function test_pickup_tracking_is_explicit_and_scoped_to_customer(): void
    {
        $user = new User; $user->setRawAttributes(['id'=>7]); Auth::setUser($user);
        DB::table('orders')->insert(['id'=>1,'user_id'=>7,'invoice'=>'INV-1','zone'=>'Pickup','status'=>'Confirmed']);
        $response = (new \App\Http\Controllers\TrackOrder\TrackOrdersController)->getOrderStatus(Request::create('/tracking','POST',['invoice'=>'INV-1']));
        $this->assertTrue($response->getData()->completed->is_pickup);
        $this->expectException(\Symfony\Component\HttpKernel\Exception\HttpException::class);
        (new \App\Http\Controllers\TrackOrder\TrackOrdersController)->getOrderStatus(Request::create('/tracking','POST',['invoice'=>'INV-OTHER']));
    }

    public function test_product_analytics_shell_runs_no_product_queries(): void
    {
        DB::enableQueryLog(); DB::flushQueryLog();
        $view = (new AnalyticsController)->products(Request::create('/admin/analytics/products'));
        $this->assertSame('admin.analytics.products', $view->name());
        $this->assertSame([], DB::getQueryLog());
    }

    public function test_order_exports_write_only_selected_rows_or_the_complete_list(): void
    {
        foreach ([1, 2, 3] as $id) {
            DB::table('orders')->insert(['id' => $id, 'invoice' => 'INV-'.$id,
                'status' => 'Confirmed', 'created_at' => '2026-12-12 12:00:00']);
        }
        $controller = new OrdersController;
        foreach (['POST' => ['INV-2', 'INV-3'], 'GET' => ['INV-1', 'INV-2', 'INV-3']] as $method => $expected) {
            $response = $controller->export(Request::create('/admin/orders/export', $method, ['selected' => [2, 3]]));
            $file = $response->getFile()->openFile('r');
            $file->setFlags(\SplFileObject::READ_CSV | \SplFileObject::SKIP_EMPTY | \SplFileObject::DROP_NEW_LINE);
            $rows = iterator_to_array($file);
            $this->assertSame('Invoice', array_shift($rows)[1]);
            $this->assertSame($expected, array_column($rows, 1));
        }
        $this->expectException(\Illuminate\Validation\ValidationException::class);
        $controller->export(Request::create('/admin/orders/export', 'POST'));
    }

    public function test_order_page_scripts_render_as_javascript_inside_the_admin_layout(): void
    {
        $originalUri = $_SERVER['REQUEST_URI'] ?? null;
        $_SERVER['REQUEST_URI'] = '/admin/orders';
        try {
            $controller = new OrdersController;
            $pages = [
                'const checkedOrders' => view('admin.orders.index', [
                    'orders' => ['unique' => $controller->unique(), 'routes' => $controller->routes()],
                ]),
                'setSubmitting(true)' => $controller->create(Request::create('/admin/orders/create'))
                    ->with('errors', new \Illuminate\Support\ViewErrorBag),
            ];
            foreach ($pages as $marker => $page) {
                $document = new \DOMDocument();
                $document->loadHTML($page->render(), LIBXML_NOERROR | LIBXML_NOWARNING);
                $scripts = (new \DOMXPath($document))->query('//script[contains(., "'.$marker.'")]');
                $this->assertSame(1, $scripts->length);
                $this->assertStringNotContainsString('<script', $scripts->item(0)->textContent);
            }
        } finally {
            if ($originalUri === null) {
                unset($_SERVER['REQUEST_URI']);
            } else {
                $_SERVER['REQUEST_URI'] = $originalUri;
            }
        }
    }

    public function test_existing_offline_submission_cannot_send_another_receipt_after_cache_expiry(): void
    {
        require_once database_path('migrations/2026_12_12_150000_add_offline_submission_key_to_orders.php');
        (new \AddOfflineSubmissionKeyToOrders)->up();
        $token = '822e4e1c-f612-44e0-a28a-e4f982173cc1';
        DB::table('orders')->insert([
            'status' => 'Confirmed', 'order_type' => 'Offline', 'offline_submission_key' => hash('sha256', '7:'.$token),
        ]);
        \Illuminate\Support\Facades\Mail::fake();
        \Illuminate\Support\Facades\Bus::fake();
        $request = Request::create('/admin/orders', 'POST', [
            'category' => 'private', '_submission_id' => $token, 'email' => 'customer@example.test',
        ]);
        $request->setUserResolver(function () { return (object) ['id' => 7]; });

        // The request reached the controller because its cache reservation was lost.
        $response = (new OrdersController)->store($request);
        $this->assertSame(route('admin.orders.index'), $response->getTargetUrl());
        $this->assertSame(1, Order::count());
        \Illuminate\Support\Facades\Mail::assertNothingQueued();
        \Illuminate\Support\Facades\Bus::assertNothingDispatched();
    }

    public function test_each_product_section_renders_independently(): void
    {
        foreach (['summary','top','fast','low','slow'] as $section) {
            $response = (new AnalyticsController)->productSection(Request::create('/section/'.$section,'GET',['from'=>'2026-12-01','to'=>'2026-12-08']), $section);
            $this->assertSame(200, $response->getStatusCode());
            $this->assertNotEmpty($response->getContent());
        }
    }

    public function test_top_products_section_excludes_cancelled_orders(): void
    {
        foreach ([1=>'Confirmed',2=>'Cancelled'] as $id=>$status) DB::table('orders')->insert(['id'=>$id,'status'=>$status,'created_at'=>'2026-12-08 12:00:00']);
        DB::table('ordered_products')->insert([
            ['order_id'=>1,'product_name'=>'Brake pad','quantity'=>2,'total'=>5000],
            ['order_id'=>2,'product_name'=>'Cancelled item','quantity'=>99,'total'=>9999],
        ]);
        $response = (new AnalyticsController)->productSection(Request::create('/section/top','GET',['from'=>'2026-12-01','to'=>'2026-12-08']), 'top');
        $this->assertStringContainsString('Brake pad', $response->getContent());
        $this->assertStringNotContainsString('Cancelled item', $response->getContent());
    }
}
