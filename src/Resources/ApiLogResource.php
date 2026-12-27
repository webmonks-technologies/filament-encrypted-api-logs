<?php

declare(strict_types=1);

namespace Webmonks\FilamentApiLogs\Resources;

use BackedEnum;
use Filament\Facades\Filament;
use Filament\Forms\Components\DatePicker;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\HtmlString;
use UnitEnum;
use Webmonks\ApiLogs\ApiLog;
use Webmonks\FilamentApiLogs\ApiLogsPlugin;

/** Read only. Open to the users that the "viewApiLogs" gate allows, and to nobody until it is defined. */
class ApiLogResource extends Resource
{
    protected static ?string $model = ApiLog::class;

    protected static ?string $slug = 'api-logs';

    protected static ?string $modelLabel = 'API call';

    protected static ?string $navigationLabel = 'API logs';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArrowsRightLeft;

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return ApiLogsPlugin::get()->getNavigationGroup();
    }

    public static function getNavigationSort(): ?int
    {
        return ApiLogsPlugin::get()->getNavigationSort();
    }

    public static function canViewAny(): bool
    {
        return Gate::forUser(Filament::auth()->user())->allows('viewApiLogs');
    }

    public static function canView(Model $record): bool
    {
        return static::canViewAny();
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit(Model $record): bool
    {
        return false;
    }

    public static function canDelete(Model $record): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return $table
            // The encrypted columns are large and the list does not show them.
            ->modifyQueryUsing(fn (Builder $query) => $query->select(['id', 'direction', 'method', 'url', 'status', 'duration_ms', 'user_id', 'created_at']))
            ->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('created_at')->label('Time')->dateTime('d M Y, H:i:s'),
                TextColumn::make('direction')->badge()->color('gray')->formatStateUsing(fn (string $state) => ucfirst($state)),
                TextColumn::make('method'),
                TextColumn::make('url')->label('URL')->searchable()->limit(70)->tooltip(fn (ApiLog $record) => $record->url),
                TextColumn::make('status')->badge()->placeholder('No response')->color(self::statusColor(...)),
                TextColumn::make('duration_ms')->label('Duration')->numeric()->suffix(' ms')->placeholder('-'),
                TextColumn::make('user_id')->label('User')->placeholder('-')->toggleable(),
            ])
            ->filters([
                SelectFilter::make('direction')->options(['incoming' => 'Incoming', 'outgoing' => 'Outgoing']),
                SelectFilter::make('status')
                    ->options(['2' => '2xx Success', '3' => '3xx Redirect', '4' => '4xx Client error', '5' => '5xx Server error', 'none' => 'No response'])
                    ->query(fn (Builder $query, array $data) => match (true) {
                        ($data['value'] ?? null) === 'none' => $query->whereNull('status'),
                        in_array($data['value'] ?? null, ['2', '3', '4', '5'], false) => $query->whereBetween('status', [$data['value'] * 100, $data['value'] * 100 + 99]),
                        default => $query,
                    }),
                Filter::make('created_at')
                    ->schema([DatePicker::make('from'), DatePicker::make('until')])
                    ->query(fn (Builder $query, array $data) => $query
                        ->when($data['from'] ?? null, fn (Builder $query, $date) => $query->where('created_at', '>=', Carbon::parse($date)->startOfDay()))
                        ->when($data['until'] ?? null, fn (Builder $query, $date) => $query->where('created_at', '<=', Carbon::parse($date)->endOfDay()))),
            ])
            ->recordUrl(fn (ApiLog $record) => static::getUrl('view', ['record' => $record]))
            ->emptyStateHeading('No API calls');
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            Section::make()->columnSpanFull()->columns(3)->schema([
                TextEntry::make('url')->label('URL')->columnSpanFull()->copyable(),
                TextEntry::make('method'),
                TextEntry::make('status')->badge()->placeholder('No response')->color(self::statusColor(...)),
                TextEntry::make('direction')->formatStateUsing(fn (string $state) => ucfirst($state)),
                TextEntry::make('created_at')->label('Time')->dateTime('d M Y, H:i:s'),
                TextEntry::make('duration_ms')->label('Duration')->numeric()->suffix(' ms')->placeholder('-'),
                TextEntry::make('user_id')->label('User')->placeholder('-'),
                TextEntry::make('ip')->label('IP address')->placeholder('-'),
            ]),
            self::part('request'),
            self::part('response'),
        ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ApiLogResource\Pages\ListApiLogs::route('/'),
            'view' => ApiLogResource\Pages\ViewApiLog::route('/{record}'),
        ];
    }

    private static function part(string $name): Section
    {
        return Section::make(ucfirst($name))->schema([
            TextEntry::make($name)
                ->hiddenLabel()
                ->state(fn (ApiLog $record) => self::content($record, $name))
                ->placeholder('Empty'),
        ]);
    }

    private static function content(ApiLog $record, string $name): HtmlString|string|null
    {
        try {
            $part = $record->getAttribute($name);
        } catch (DecryptException) {
            return 'This call cannot be decrypted. It was saved with a different API_LOGS_KEY or APP_KEY.';
        }

        $html = '';
        foreach ((array) $part as $title => $content) {
            $text = is_string($content) ? $content : json_encode($content, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
            $html .= '<strong>'.e(ucfirst((string) $title)).'</strong><pre tabindex="0" style="overflow:auto;max-height:28rem;margin-block:.25rem 1rem;font-size:.8125rem">'.e($text).'</pre>';
        }

        return $html === '' ? null : new HtmlString($html);
    }

    private static function statusColor(int|string|null $state): string
    {
        return match (true) {
            $state === null, $state >= 500 => 'danger',
            $state >= 400 => 'warning',
            default => 'success',
        };
    }
}
