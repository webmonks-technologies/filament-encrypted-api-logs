# Encrypted API Logs for Filament

Read the API calls your Laravel app receives and makes inside your Filament panel. Requests and responses stay encrypted in the database, and only the users you approve can open them.

[![Version](https://img.shields.io/packagist/v/webmonks/filament-encrypted-api-logs.svg?style=flat-square)](https://packagist.org/packages/webmonks/filament-encrypted-api-logs)
[![Downloads](https://img.shields.io/packagist/dt/webmonks/filament-encrypted-api-logs.svg?style=flat-square)](https://packagist.org/packages/webmonks/filament-encrypted-api-logs)
[![Tests](https://img.shields.io/github/actions/workflow/status/webmonks-technologies/filament-encrypted-api-logs/tests.yml?branch=main&style=flat-square&label=tests)](https://github.com/webmonks-technologies/filament-encrypted-api-logs/actions)
![Filament](https://img.shields.io/badge/Filament-4%20and%205-fdae4b?style=flat-square)

![The list of API calls](docs/list.png)

It is the Filament page for [Laravel Encrypted API Logs](https://github.com/webmonks-technologies/laravel-encrypted-api-logs), which does the logging, masking and encryption.

## Versions

| Filament | Laravel | PHP |
|---|---|---|
| 5 | 11.28 to 13 | 8.2 or newer |
| 4 | 11.28 to 13 | 8.2 or newer |

Laravel 11 no longer gets security fixes, and Composer may refuse to install it. Use Laravel 12 or 13 for new projects.

## Setup

### 1. Install

```bash
composer require webmonks/filament-encrypted-api-logs
php artisan migrate
```

This also installs the logging package. Outgoing calls made with Laravel's HTTP client are logged from now on.

### 2. Log incoming calls

Add the `api.log` middleware to the routes you want to log.

```php
Route::middleware('api.log')->group(function () {
    // your API routes
});
```

### 3. Add the plugin to your panel

```php
use Webmonks\FilamentApiLogs\ApiLogsPlugin;

public function panel(Panel $panel): Panel
{
    return $panel
        // ...
        ->plugin(ApiLogsPlugin::make());
}
```

### 4. Choose who can open it

The page stays hidden from everyone until you define this gate.

```php
// app/Providers/AppServiceProvider.php, in boot()
Gate::define('viewApiLogs', fn ($user) => $user->is_admin);
```

## What you get

- Search by URL, and filter by direction, status and date
- Request and response of each call, decrypted only when you open it
- Passwords, tokens and card numbers already replaced by `[hidden]` before they were saved
- Read only: calls cannot be edited or deleted from the panel

![One call, decrypted](docs/call.png)

## Options

```php
ApiLogsPlugin::make()
    ->navigationGroup('System')
    ->navigationSort(90)
    ->hideCredit() // removes the "Built by" line under the pages
```

The settings of the logging package, such as how many days to keep and which fields to hide, are in [its README](https://github.com/webmonks-technologies/laravel-encrypted-api-logs#readme).

**Turn off the other viewer.** The logging package has its own page at `/api-logs`, behind the same gate. To use only Filament, publish the config with `php artisan vendor:publish --tag=api-logs-config` and set `viewer.enabled` to `false`.

## If something does not work

| Problem | Fix |
|---|---|
| "API logs" is not in the menu | Define the `viewApiLogs` gate and sign in as a user it allows |
| Incoming calls are missing | Add the `api.log` middleware to those routes |
| "This call cannot be decrypted" | The key changed after the call was saved. Put the old `API_LOGS_KEY` or `APP_KEY` back to read it. |

## About WebMonks Technologies

<a href="https://webmonks.in"><img src="docs/webmonks-technologies.png" alt="WebMonks Technologies" height="48"></a>

[WebMonks Technologies](https://webmonks.in) has built web apps, mobile apps and SaaS products since 2015, from Ahmedabad, India. Need help with a Laravel or Filament project? [Get in touch](https://webmonks.in) or email [info@webmonks.in](mailto:info@webmonks.in).

Our other Filament package: [India Fields for Filament](https://github.com/webmonks-technologies/filament-india). All our packages: [github.com/webmonks-technologies](https://github.com/webmonks-technologies).
