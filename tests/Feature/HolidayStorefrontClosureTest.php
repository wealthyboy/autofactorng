<?php

namespace Tests\Feature;

use App\Http\Middleware\HolidayStorefrontClosure;
use App\Http\Middleware\TrackUserActivity;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Tests\TestCase;

class HolidayStorefrontClosureTest extends TestCase
{
    protected function tearDown(): void
    {
        CarbonImmutable::setTestNow();

        parent::tearDown();
    }

    public function test_home_shows_the_notice_and_bookmarks_redirect_without_caching(): void
    {
        $this->freezeLagosTime('2027-01-04 23:59:59');
        $this->withoutMiddleware(TrackUserActivity::class);

        $home = $this->get('/');
        $home->assertOk()
            ->assertSee('aria-modal="true"', false)
            ->assertSee('January 5, 2027')
            ->assertSee('For further inquiries, email')
            ->assertSee('href="mailto:care@autofactorng.com"', false)
            ->assertDontSee('Staff login')
            ->assertDontSee('googletagmanager.com', false)
            ->assertDontSee('/js/jquery.min.js', false)
            ->assertDontSee('/js/app.js', false)
            ->assertDontSee('class="slider-loader', false);
        $this->assertMatchesRegularExpression('/<div id="app" class="page-wrapper"\s+inert\s*>/', $home->getContent());
        $this->assertTrue($home->baseResponse->headers->hasCacheControlDirective('no-store'));

        foreach ([
            '/product/spare-parts/bookmarked-part', '/checkout', '/cart', '/search?q=brake',
            '/account', '/register', '/logout', '/api/cart', '/old-bookmark?ref=saved', '/administrator',
        ] as $path) {
            $response = $this->get($path);
            $response->assertStatus(302)->assertRedirect('/');
            $this->assertTrue($response->baseResponse->headers->hasCacheControlDirective('no-store'));
        }

        $this->post('/checkout/confirm')->assertStatus(303)->assertRedirect('/');
    }

    public function test_staff_routes_and_existing_integrations_keep_their_original_handling(): void
    {
        $this->freezeLagosTime('2026-12-24 12:00:00');

        foreach ([
            ['GET', '/login'], ['POST', '/login'], ['POST', '/logout'],
            ['GET', '/admin'], ['GET', '/admin/orders'], ['POST', '/admin/orders'],
            ['POST', '/webhook/payment'], ['POST', '/webhook/payment/zilla'],
            ['POST', '/webhook/github'], ['POST', '/api/stock-snapshots'],
        ] as [$method, $path]) {
            $this->assertSame('normal handling', $this->handle($path, $method));
        }
    }

    public function test_normal_routing_resumes_exactly_at_midnight_in_lagos(): void
    {
        $this->freezeLagosTime('2027-01-05 00:00:00');

        $this->assertSame('normal handling', $this->handle('/'));
        $this->assertSame('normal handling', $this->handle('/product/spare-parts/bookmarked-part'));
        $this->assertSame('normal handling', $this->handle('/checkout/confirm', 'POST'));
    }

    public function test_the_regular_homepage_has_no_overlay_after_reopening(): void
    {
        $this->freezeLagosTime('2027-01-05 00:00:00');
        $this->withoutMiddleware(TrackUserActivity::class);

        $this->get('/')->assertOk()
            ->assertSee('id="app" class="page-wrapper"', false)
            ->assertSee('/js/app.js', false)
            ->assertSee('class="slider-loader', false)
            ->assertDontSee('af-holiday-modal');
    }

    private function freezeLagosTime(string $date): void
    {
        CarbonImmutable::setTestNow(CarbonImmutable::parse($date, 'Africa/Lagos'));
    }

    private function handle(string $path, string $method = 'GET')
    {
        return $this->app->make(HolidayStorefrontClosure::class)
            ->handle(Request::create($path, $method), static fn () => 'normal handling');
    }
}
