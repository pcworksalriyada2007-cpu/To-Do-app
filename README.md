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

# 6. Start the development server
php artisan serve
```

Open **http://127.0.0.1:8000** in your browser.

> If `php artisan migrate` asks whether to create the database file, answer **yes**.

## Day-to-day workflow

```bash
git pull                 # get your partner's latest changes
composer install         # only needed if composer.json/composer.lock changed
php artisan migrate      # only needed if new migrations were added
php artisan serve
```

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
| Tests               | `tests/Feature/ExampleTest.php`                        |

## Notes

- `.env` and `database/database.sqlite` are **not** committed. Each person has their own local copy,
  so your tasks will not appear on your partner's machine.
- The `vendor/` folder is not committed either; `composer install` recreates it.
