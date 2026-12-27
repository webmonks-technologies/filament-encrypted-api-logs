<?php

declare(strict_types=1);

namespace Webmonks\FilamentApiLogs\Resources\ApiLogResource\Pages;

use Filament\Resources\Pages\ListRecords;
use Webmonks\FilamentApiLogs\Resources\ApiLogResource;

class ListApiLogs extends ListRecords
{
    protected static string $resource = ApiLogResource::class;
}
