<?php
namespace Tests\Feature;

use Tests\TestCase;
use Illuminate\Support\Facades\{DB, Schema, Auth};
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use App\Models\{Order, User, Ticket};
use App\Http\Controllers\Admin\Tickets\TicketsController;
use App\Http\Controllers\Admin\Analytics\AnalyticsController;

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
