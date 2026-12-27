<?php

declare(strict_types=1);

namespace Webmonks\FilamentApiLogs\Tests;

use Filament\Facades\Filament;
use Filament\Panel;
use Illuminate\Foundation\Auth\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Livewire\Livewire;
use Orchestra\Testbench\TestCase;
use Webmonks\ApiLogs\ApiLog;
use Webmonks\FilamentApiLogs\ApiLogsPlugin;
use Webmonks\FilamentApiLogs\Resources\ApiLogResource;
use Webmonks\FilamentApiLogs\Resources\ApiLogResource\Pages\ListApiLogs;

class ApiLogsPluginTest extends TestCase
{
    use RefreshDatabase;

    protected function getPackageProviders($app): array
    {
        $installed = json_decode((string) file_get_contents(dirname(__DIR__).'/vendor/composer/installed.json'), true);

        return array_merge(...array_map(static fn (array $package): array => $package['extra']['laravel']['providers'] ?? [], $installed['packages']));
    }

    protected function defineEnvironment($app): void
    {
        $app['config']->set('app.key', 'base64:'.base64_encode(str_repeat('a', 32)));
        $app['config']->set('database.default', 'testing');

        Filament::registerPanel(static fn (): Panel => Panel::make()
            ->default()
            ->id('admin')
            ->path('admin')
            ->middleware(['web'])
            ->plugin(ApiLogsPlugin::make()->navigationGroup('System')));
    }

    private function signIn(): void
    {
        $user = new User;
        $user->id = 1;
        $user->name = 'Asha';
        $this->actingAs($user);
    }

    private function log(array $attributes = []): ApiLog
    {
        return ApiLog::query()->create($attributes + [
            'direction' => 'incoming', 'method' => 'POST', 'url' => 'https://shop.test/orders', 'status' => 201, 'duration_ms' => 12,
            'request' => ['body' => ['note' => '<script>alert(1)</script>']], 'response' => ['body' => ['id' => 77]],
        ]);
    }

    public function test_it_is_closed_until_the_gate_is_defined(): void
    {
        $log = $this->log();
        $this->signIn();

        $this->get('/admin/api-logs')->assertForbidden();
        $this->get("/admin/api-logs/{$log->id}")->assertForbidden();

        Gate::define('viewApiLogs', static fn ($user) => false);
        $this->get('/admin/api-logs')->assertForbidden();
    }

    public function test_approved_users_can_read_calls(): void
    {
        $log = $this->log();
        $this->signIn();
        Gate::define('viewApiLogs', static fn ($user) => true);

        $this->get('/admin/api-logs')->assertOk()->assertSee('https://shop.test/orders')->assertSee('System')->assertSee('https://webmonks.in', false);
        $this->get("/admin/api-logs/{$log->id}")->assertOk()
            ->assertSee('77')
            ->assertSee('&lt;script&gt;alert(1)', false)
            ->assertDontSee('<script>alert(1)', false);
    }

    public function test_the_credit_can_be_hidden(): void
    {
        $this->log();
        $this->signIn();
        Gate::define('viewApiLogs', static fn ($user) => true);
        ApiLogsPlugin::get()->hideCredit();

        $this->get('/admin/api-logs')->assertOk()->assertDontSee('https://webmonks.in', false);
    }

    public function test_filters(): void
    {
        $this->signIn();
        Gate::define('viewApiLogs', static fn ($user) => true);
        $ok = $this->log();
        $failed = $this->log(['direction' => 'outgoing', 'status' => 503, 'url' => 'https://bank.test/pay']);
        $lost = $this->log(['direction' => 'outgoing', 'status' => null]);

        Livewire::test(ListApiLogs::class)
            ->assertCanSeeTableRecords([$ok, $failed, $lost])
            ->filterTable('status', '5')->assertCanSeeTableRecords([$failed])->assertCanNotSeeTableRecords([$ok, $lost])
            ->filterTable('status', 'none')->assertCanSeeTableRecords([$lost])->assertCanNotSeeTableRecords([$ok, $failed])
            ->resetTableFilters()
            ->filterTable('direction', 'incoming')->assertCanSeeTableRecords([$ok])->assertCanNotSeeTableRecords([$failed, $lost])
            ->resetTableFilters()
            ->searchTable('bank.test')->assertCanSeeTableRecords([$failed])->assertCanNotSeeTableRecords([$ok, $lost]);

        Livewire::test(ListApiLogs::class)
            ->filterTable('created_at', ['from' => now()->addDay()->toDateString()])
            ->assertCanNotSeeTableRecords([$ok, $failed, $lost])
            ->filterTable('created_at', ['from' => now()->toDateString(), 'until' => now()->toDateString()])
            ->assertCanSeeTableRecords([$ok, $failed, $lost]);
    }

    public function test_a_call_saved_with_another_key_says_so(): void
    {
        $log = $this->log();
        DB::table('api_logs')->update(['request' => 'unreadable']);
        $this->signIn();
        Gate::define('viewApiLogs', static fn ($user) => true);

        $this->get("/admin/api-logs/{$log->id}")->assertOk()->assertSee('cannot be decrypted')->assertSee('77');
    }

    public function test_calls_cannot_be_changed(): void
    {
        $log = $this->log();
        Gate::define('viewApiLogs', static fn ($user) => true);
        $this->signIn();

        $this->assertFalse(ApiLogResource::canCreate() || ApiLogResource::canEdit($log) || ApiLogResource::canDelete($log));
        $this->assertSame(['index', 'view'], array_keys(ApiLogResource::getPages()));
    }
}
