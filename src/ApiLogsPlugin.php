<?php

declare(strict_types=1);

namespace Webmonks\FilamentApiLogs;

use Closure;
use Filament\Contracts\Plugin;
use Filament\Panel;
use Filament\Support\Concerns\EvaluatesClosures;
use Filament\View\PanelsRenderHook;
use Illuminate\Support\HtmlString;
use UnitEnum;
use Webmonks\FilamentApiLogs\Resources\ApiLogResource;
use Webmonks\FilamentApiLogs\Resources\ApiLogResource\Pages\ListApiLogs;
use Webmonks\FilamentApiLogs\Resources\ApiLogResource\Pages\ViewApiLog;

class ApiLogsPlugin implements Plugin
{
    use EvaluatesClosures;

    private string|UnitEnum|Closure|null $navigationGroup = null;

    private int|Closure|null $navigationSort = null;

    private bool $credit = true;

    public static function make(): static
    {
        return app(static::class);
    }

    public static function get(): static
    {
        /** @var static */
        return filament('webmonks-api-logs');
    }

    public function getId(): string
    {
        return 'webmonks-api-logs';
    }

    public function navigationGroup(string|UnitEnum|Closure|null $group): static
    {
        $this->navigationGroup = $group;

        return $this;
    }

    public function navigationSort(int|Closure|null $sort): static
    {
        $this->navigationSort = $sort;

        return $this;
    }

    /** Hide the "Built by WebMonks Technologies" line under the pages. */
    public function hideCredit(bool $hide = true): static
    {
        $this->credit = ! $hide;

        return $this;
    }

    public function getNavigationGroup(): string|UnitEnum|null
    {
        return $this->evaluate($this->navigationGroup);
    }

    public function getNavigationSort(): ?int
    {
        return $this->evaluate($this->navigationSort);
    }

    public function register(Panel $panel): void
    {
        $panel
            ->resources([ApiLogResource::class])
            ->renderHook(
                PanelsRenderHook::PAGE_END,
                fn (): ?HtmlString => $this->credit ? new HtmlString(
                    '<p style="font-size:.75rem;opacity:.7;text-align:center;padding-block:1rem">Built by <a href="https://webmonks.in" target="_blank" rel="noopener" style="text-decoration:underline">WebMonks Technologies</a></p>'
                ) : null,
                scopes: [ListApiLogs::class, ViewApiLog::class],
            );
    }

    public function boot(Panel $panel): void {}
}
