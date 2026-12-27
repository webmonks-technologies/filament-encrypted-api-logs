<?php

declare(strict_types=1);

namespace Webmonks\FilamentApiLogs\Resources\ApiLogResource\Pages;

use Filament\Resources\Pages\ViewRecord;
use Webmonks\FilamentApiLogs\Resources\ApiLogResource;

class ViewApiLog extends ViewRecord
{
    protected static string $resource = ApiLogResource::class;
}
