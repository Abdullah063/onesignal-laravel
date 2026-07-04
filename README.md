# OneSignal for Laravel

A Laravel package for sending push notifications via the OneSignal API. Supports web push, iOS, Android, bulk sending, tag filtering, scheduled delivery, action buttons, and database fallback.

---

## Requirements

- PHP ^8.0
- Laravel ^9.0 | ^10.0 | ^11.0 | ^12.0 | ^13.0
- A [OneSignal](https://onesignal.com) account

---

## Installation

### 1. Install via Composer

Published package:

```bash
composer require abdullah-altun/onesignal-laravel
```

> If you get a stability error, add `"minimum-stability": "dev"` and `"prefer-stable": true` to your project's `composer.json`.

For a local package, place this repository at `packages/onesignal-laravel`, then add the following to the Laravel project's `composer.json`:

```json
{
    "repositories": [
        {
            "type": "path",
            "url": "./packages/onesignal-laravel",
            "options": {
                "symlink": true
            }
        }
    ]
}
```

Install it with:

```bash
composer require abdullah-altun/onesignal-laravel:@dev
```

Laravel discovers the service provider and facade automatically.

### 2. Publish config and run migrations

```bash
php artisan vendor:publish --tag=onesignal-config
php artisan migrate
```

### 3. Add environment variables

```env
ONESIGNAL_APP_ID=your-app-id
ONESIGNAL_AUTH_KEY=your-rest-api-key
ONESIGNAL_TIMEOUT=10
ONESIGNAL_POOL_SIZE=10
ONESIGNAL_USE_FALLBACK=false
```

You can find these values in your OneSignal dashboard under **Settings > Keys & IDs**:
- `ONESIGNAL_APP_ID` → OneSignal App ID
- `ONESIGNAL_AUTH_KEY` → REST API Key

> Setting `ONESIGNAL_USE_FALLBACK=true` will save every notification and API request to the database.

---

## Web Push Setup

Web push requires an additional setup step compared to mobile push.

### 1. Configure OneSignal Dashboard

1. Go to **Settings > Platforms > Web**
2. Select **Typical Site**
3. Enter your site name and URL (e.g. `https://yoursite.com`)
4. Enable **Auto Resubscribe**
5. Save

### 2. Add ServiceWorker file

Download the OneSignal ServiceWorker file and place it in your project's `public` folder:

```bash
cd public
curl -O https://cdn.onesignal.com/sdks/web/v16/OneSignalSDK.sw.js
mv OneSignalSDK.sw.js OneSignalSDKWorker.js
```

> This file is required. Without it, web push subscriptions will not register.

### 3. Add SDK to your layout

Add the following script to your Blade layout file (e.g. `resources/views/layouts/app.blade.php`) just before `</head>`:

```html
<!-- OneSignal Web Push -->
<script src="https://cdn.onesignal.com/sdks/web/v16/OneSignalSDK.page.js" defer></script>
<script>
    window.OneSignalDeferred = window.OneSignalDeferred || [];
    OneSignalDeferred.push(async function(OneSignal) {
        await OneSignal.init({
            appId: "YOUR_ONESIGNAL_APP_ID",
        });
    });
</script>
```

Once a user visits your site and accepts the browser notification prompt, they will appear in **Audience > Subscriptions** in your OneSignal dashboard.

---

## Sending Notifications

### Basic usage

```php
use Carbon\Carbon;
use AbdullahAltun\OneSignal\OneSignalFacade as OneSignal;

$instance = OneSignal::createNotification();

$instance->notification
    ->setHead('Title')
    ->setContent('Notification body')
    ->setData('key', 'value')                          // Hidden data (delivered in background)
    ->setUrl('https://yoursite.com')                   // URL to open on click
    ->setSendAfter(Carbon::now()->addMinutes(10));      // Scheduled delivery (Carbon instance)
```

### Send to all subscribers

```php
$response = $instance->sendToAll();
```

### Send to specific users (External ID)

```php
// Array values must be strings
$response = $instance->sendToExternal(['user_id_1', 'user_id_2']);
```

### Send by tag filter

```php
// Supported operators: '=', '!=', '>', '<', 'exists', 'not_exists'
$response = $instance->sendToTag('company_id', '=', ['1', '2', '3']);
```

---

## Action Buttons

### Mobile buttons — iOS & Android

```php
$instance->notification
    ->addButton('accept', 'Accept', 'ic_check')   // (id, text, icon?)
    ->addButton('reject', 'Reject');
```

### Web push buttons

```php
$instance->notification
    ->addWebButton('open', 'Open Page', 'https://yoursite.com')   // (id, text, url?, icon?)
    ->addWebButton('dismiss', 'Dismiss');
```

> Both `addButton` and `addWebButton` can be used in the same notification. Each platform handles its own field.

---

## Response Structure

All send methods return a `stdClass`:

```php
$response->success  // Collection — successful API responses
$response->error    // Collection — failed API responses
```

---

## Querying Notification Status

### Fetch status from OneSignal API

```php
// Using a database model
$notification = \AbdullahAltun\OneSignal\Models\Notification::query()->first();
$response = OneSignal::getNotification($notification);

// Or directly with a OneSignal notification ID
$response = OneSignal::getNotification('onesignal-notification-id');
```

### Get notification list

```php
$response = OneSignal::getNotificationList(limit: 50, offset: 0);
```

---

## Deleting Notifications

```php
$notification = \AbdullahAltun\OneSignal\Models\Notification::query()->first();
$response = OneSignal::deleteNotification($notification);

// Or directly with a OneSignal notification ID
$response = OneSignal::deleteNotification('onesignal-notification-id');
```

---

## Device List

```php
$response = OneSignal::getDeviceList(limit: 300, offset: 0);
$response = OneSignal::getDevice('player-id');
```

---

## Retrying Failed Notifications

If a notification job fails, you can retry it using the `retryFailed()` method.
Each retry increments the `attempt_count` on the job record so you can track how many times it was attempted.

```php
$notification = \AbdullahAltun\OneSignal\Models\Notification::query()->first();

$response = OneSignal::retryFailed($notification);

$response->success  // Collection — successfully retried jobs
$response->error    // Collection — jobs that failed again
```

> `retryFailed()` only retries jobs with `job_status = failed`. Skipped jobs (0 recipients) are not retried automatically.

---

## Database Fallback

When `ONESIGNAL_USE_FALLBACK=true`, each notification is recorded in the database.

**Tables:**
- `onesignal_notifications` — master record per send (title, content, receiver count)
- `onesignal_notification_jobs` — one record per API request (status, onesignal_id, recipients, attempt_count)

**`job_status` values:** `pending` / `completed` / `skipped` / `failed`

```php
use AbdullahAltun\OneSignal\Models\Notification;

// List failed notifications
Notification::failed()->get();

// List successful notifications
Notification::success()->get();

// Job details for a notification
$notification->jobs;
$notification->failedJobs();
$notification->successJobs();
```

---

## Local Development

Web push requires HTTPS. For local testing, follow these steps:

### 1. Enable local testing in OneSignal

In your OneSignal dashboard go to **Settings > Platforms > Web** and enable:
> **Treat HTTP localhost as HTTPS for testing**

Set your Site URL to `http://localhost:8000`.

### 2. Use ngrok for HTTPS tunnel

If the above does not work (some browsers block push on HTTP), use [ngrok](https://ngrok.com) to create a temporary HTTPS tunnel:

```bash
brew install ngrok
ngrok http 8000
```

ngrok will give you a URL like `https://abc123.ngrok-free.app`. Update your OneSignal dashboard Site URL to this address.

### 3. Update your Laravel `.env`

```env
APP_URL=https://abc123.ngrok-free.app
```

### 4. Trust the proxy

In `bootstrap/app.php`, add `trustProxies` inside your existing `withMiddleware` block:

```php
->withMiddleware(function (Middleware $middleware): void {
    $middleware->trustProxies(at: '*');

    // ... your other middleware
})
```

### 5. composer.json stability

When installing from a local path repository, add to your project's `composer.json`:

```json
"minimum-stability": "dev",
"prefer-stable": true
```

---

## License

MIT
