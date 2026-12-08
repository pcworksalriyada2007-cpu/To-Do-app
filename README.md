# To Do

A simple to-do list app built with **Laravel 12** and **SQLite**.
Each task has a title, description, due date, priority (low / medium / high) and a "done" flag.

## Requirements

- PHP 8.2 or newer, with the `pdo_sqlite` extension enabled
- [Composer](https://getcomposer.org/)
- Git

No MySQL is needed: the database is a single SQLite file inside the project.

## Getting started (first time)

Run these commands in **Git Bash**:

```bash
# 1. Clone the project and enter the folder
git clone https://github.com/pcworksalriyada2007-cpu/githubwork.git
cd githubwork

# 2. Install PHP dependencies
composer install

# 3. Create your local environment file
cp .env.example .env

# 4. Generate the application key
php artisan key:generate

# 5. Create the SQLite database file and run the migrations
touch database/database.sqlite
php artisan migrate

# 6. Start the app (web server + reminders queue + scheduler, all in one)
composer run dev
```

Open **http://127.0.0.1:8000** in your browser, then **create an account**.
Press `Ctrl+C` to stop everything.

> `composer run dev` needs Node.js (any version from 18). Without Node, open 3 Git Bash windows and run one in each:
> `php artisan serve` · `php artisan queue:work` · `php artisan schedule:work`
> With only `php artisan serve`, the app works but **reminders are not sent**.

> If `php artisan migrate` asks whether to create the database file, answer **yes**.

## Day-to-day workflow

```bash
git pull                 # get your partner's latest changes
composer install         # only needed if composer.json/composer.lock changed
php artisan migrate      # only needed if new migrations were added
composer run dev
```

## Reminder emails

Every minute the scheduler runs `php artisan reminders:send`, which finds reminders that are due and puts the emails in the queue.

- **While developing**, emails are not really sent. They are written to `storage/logs/laravel.log` (`MAIL_MAILER=log` in `.env`). Open that file to see them.
- **To send real emails** (for example with Gmail), change these lines in your `.env`. Use a Gmail *App Password*, not your normal password:

  ```
  MAIL_MAILER=smtp
  MAIL_HOST=smtp.gmail.com
  MAIL_PORT=587
  MAIL_USERNAME=your.address@gmail.com
  MAIL_PASSWORD=your-app-password
  MAIL_FROM_ADDRESS=your.address@gmail.com
  ```

  Never commit `.env`: it holds your password.
- Times use `APP_TIMEZONE` from `.env` (default `Asia/Muscat`).

## Push notifications (phone and computer)

Reminders can also arrive as notifications, like any app. Turn them on per device on the **🔔 Notifications** page.

1. **Once per developer**, create your own push keys (they are saved in your `.env`):

   ```bash
   php artisan webpush:vapid
   ```

   Also set `VAPID_SUBJECT=mailto:your.address@example.com` in `.env` (Apple needs it).
2. On this computer, `http://127.0.0.1:8000` works for testing.
3. **Phones need https.** Before the app is on a real server, use a tunnel, for example
   [cloudflared](https://developers.cloudflare.com/cloudflare-one/connections/connect-networks/do-more-with-tunnels/trycloudflare/):
   `cloudflared tunnel --url http://127.0.0.1:8000`, then put the https address in `APP_URL`.
4. **Install the app:** Android Chrome → menu → *Install app*. iPhone Safari (iOS 16.4+) → Share → *Add to Home Screen*, then open it from the Home Screen and turn on notifications there.

On the Notifications page you can also turn **email reminders off** once push works.

## Automatic SMS and WhatsApp (help chains)

"Automatic help" on a task page asks your contacts one by one until someone presses **"OK, I'll remind them"**.
Email works without setup. SMS and WhatsApp are **skipped** until you add a [Twilio](https://www.twilio.com) account to `.env`:

```
TWILIO_SID=ACxxxxxxxxxxxxxxxx
TWILIO_TOKEN=your-auth-token
TWILIO_SMS_FROM=+15551234567        # a Twilio phone number
TWILIO_WHATSAPP_FROM=+14155238886   # Twilio WhatsApp sandbox number while testing
```

Twilio charges per message. For WhatsApp, the sandbox only sends to phones that joined it; for real use, WhatsApp needs an approved sender and message template.

Before pushing your own work:

```bash
php artisan test         # make sure the tests still pass
git add .
git commit -m "Describe your change"
git push
```

## Project structure

| What                | Where                                                  |
|---------------------|--------------------------------------------------------|
| Task model          | `app/Models/Task.php`                                  |
| Controller          | `app/Http/Controllers/TaskController.php`              |
| Routes              | `routes/web.php`                                       |
| Migration           | `database/migrations/*_create_tasks_table.php`         |
| Views               | `resources/views/tasks/` (index, create, edit, _form)  |
| Layout              | `resources/views/layouts/app.blade.php`                |
| Design (CSS)        | `public/css/app.css` (light and night colors at the top) |
| Tests               | `tests/Feature/ExampleTest.php`                        |

## Notes

- `.env` and `database/database.sqlite` are **not** committed. Each person has their own local copy,
  so your tasks will not appear on your partner's machine.
- The `vendor/` folder is not committed either; `composer install` recreates it.
