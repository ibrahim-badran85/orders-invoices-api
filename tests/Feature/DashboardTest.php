<?php

namespace Tests\Feature;

use Tests\TestCase;

/**
 * The dashboard is a single page app built into public/index.html. These tests
 * cover the handover between Laravel and React: the shell is served for every
 * non-API path, and a missing build says so instead of returning a blank 404.
 */
class DashboardTest extends TestCase
{
    private const SHELL = '<!doctype html><html><head><title>Orders</title></head><body><div id="root"></div><script type="module" src="/assets/app.js"></script></body></html>';

    private ?string $originalIndex = null;

    private bool $hadIndex = false;

    protected function setUp(): void
    {
        parent::setUp();

        $path = public_path('index.html');
        $this->hadIndex = is_file($path);
        $this->originalIndex = $this->hadIndex ? (string) file_get_contents($path) : null;
    }

    protected function tearDown(): void
    {
        $path = public_path('index.html');

        if ($this->hadIndex && $this->originalIndex !== null) {
            file_put_contents($path, $this->originalIndex);
        } elseif (! $this->hadIndex && is_file($path)) {
            unlink($path);
        }

        parent::tearDown();
    }

    public function test_it_serves_the_dashboard_shell_for_the_root(): void
    {
        file_put_contents(public_path('index.html'), self::SHELL);

        $this->get('/')
            ->assertOk()
            ->assertHeader('Content-Type', 'text/html; charset=UTF-8')
            ->assertSee('<div id="root"></div>', false);
    }

    public function test_it_serves_the_shell_for_client_side_routes_so_a_refresh_works(): void
    {
        file_put_contents(public_path('index.html'), self::SHELL);

        $this->get('/orders/17')->assertOk()->assertSee('<div id="root"></div>', false);
        $this->get('/customers')->assertOk()->assertSee('<div id="root"></div>', false);
    }

    public function test_it_explains_how_to_build_the_dashboard_when_the_build_is_missing(): void
    {
        $path = public_path('index.html');

        if (is_file($path)) {
            unlink($path);
        }

        $this->get('/')
            ->assertStatus(503)
            ->assertJsonPath('message', fn (string $message) => str_contains($message, 'npm --prefix frontend run build'));
    }

    public function test_api_routes_are_not_swallowed_by_the_dashboard(): void
    {
        file_put_contents(public_path('index.html'), self::SHELL);

        $this->getJson('/api/does-not-exist')->assertNotFound();
        $this->get('/up')->assertOk();
    }
}
