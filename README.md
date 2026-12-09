# Calauan Venue Finder

A web system for finding and reserving event venues in Calauan, Laguna. Customers search for venues and send reservation requests. Venue owners confirm or reject them. An admin oversees the system.

This is the capstone project of the group **colarina-delantar-mercado** (PUP Calauan campus):

- Ysthan Gabriel E. Colarina
- Jim Dandy G. Delantar
- Marchel Timothy S. Mercado

Full title: *A Web-Based Event Venue Finder with Match Ranking, Cost Estimation, and Group Travel Time Analysis (Calauan, Laguna)*.

---

## 1. What the system does today

**Built and working**

- Venue list with search (name or text), barangay, number of guests and maximum price filters, and sorting by name, price or capacity. 9 venues per page.
- Venue detail page with price, capacity, down payment and amenities.
- Reservation flow for customers: start date, end date, number of guests and a payment receipt upload (required only when the venue asks for a down payment).
- A pending request holds the dates for 24 hours. The owner or admin confirms or rejects it. The customer can edit a pending request, cancel it or delete it.
- Three roles with different pages: customer, owner and admin.
- Owners add, edit and delete their own venues, and choose amenities with checkboxes.
- Protection against double booking (see section 7).
- A dashboard for each role and a reservations page grouped by status.
- A small read-only JSON API for venues and date availability (section 13).
- Separate environments (local, testing, staging, production) with a settings check command (section 9).

**Not built yet** (these are part of the project title, but no page uses them)

- Match ranking as a scoring feature (only filters and sorting exist).
- A cost estimation page.
- A group travel time page. The `travel_times` table and the `TravelTime` model exist, but nothing uses them yet.
- Venue comparison.
- A user management page for the admin.
- Reservations by time of day. Reservations are date-only for now.

---

## 2. Technology

- PHP 8.2 and Laravel 12, with Blade views
- Laravel Breeze for login and registration
- PostgreSQL 17 (managed with pgAdmin) on local
- Supabase for production: hosted PostgreSQL and private Storage bucket (S3 protocol)
- Tailwind CSS and Vite
- Alpine.js (small JavaScript in the Blade views, installed with Breeze)
- PHPUnit for tests
- Windows with XAMPP for local development

---

## 3. Roles

- **customer** searches venues and sends, edits, cancels and deletes their own reservation requests.
- **owner** manages the venues they own and confirms or rejects requests for those venues.
- **admin** can see everything and can confirm or reject any request.

The role is stored in `users.role`. The database itself refuses any other value (`chk_users_role`).

---

## 4. How to run it on your computer

You need PHP 8.2, Composer, Node.js, PostgreSQL 17 and Git.

1. **Get the code**
   ```
   git clone https://github.com/ysthangabrielcolarina-lang/venue_finder.git
   cd venue_finder
   ```
2. **Install the packages**
   ```
   composer install
   npm install
   ```
3. **Create the settings file.** Copy `.env.example` to `.env`, then create the app key:
   ```
   copy .env.example .env
   php artisan key:generate
   ```
4. **Create the database and the two database roles** in pgAdmin or `psql`, as the `postgres` user:
   - Create an empty database named `venue_finder`.
   - Run `database/sql/create-roles.sql`. It creates `venue_app` and `venue_readonly`. Replace the example passwords first.
5. **Fill in `.env`.** Set `DB_PASSWORD` to the `venue_app` password, and `DB_ADMIN_PASSWORD` to the `postgres` password.
6. **Build the tables and sample data**
   ```
   php artisan migrate:fresh --seed --database=pgsql_admin
   ```
   This deletes everything in the database and rebuilds it. It runs as `postgres` because the limited `venue_app` role is not allowed to create tables.
7. **Start the site.** Use two terminals:
   ```
   npm run dev
   ```
   ```
   php artisan serve
   ```
8. Open `http://127.0.0.1:8000`.

After you edit a Blade file, run `php artisan view:clear`.

### Sample accounts

The password for every account is `password`.

- Admin: `admin@example.com`
- Owner: `owner@example.com`
- Second owner: `owner2@example.com`
- Customer: `customer@example.com`

---

## 5. Project structure

- `app/Http/Controllers` holds `VenueController`, `ReservationController`, `DashboardController`, `OwnerAreaController`, `AdminAreaController` and `ProfileController`, plus the Breeze login controllers.
- `app/Http/Middleware/EnsureRole.php` is the `role` middleware. `role:owner,admin` lets either role in and returns 403 for everyone else.
- `app/Http/Controllers/Api/VenueApiController.php` is the read-only JSON API. `routes/api.php` holds its routes.
- `app/Console/Commands/EnvCheck.php` is the `php artisan env:check` command.
- `app/Http/Requests` holds the validation rules: `VenueRequest`, `StoreReservationRequest` and `UpdateReservationRequest`.
- `app/Models` holds `User`, `Venue`, `Reservation`, `Barangay`, `Amenity` and `TravelTime`.
- `app/Policies` holds `VenuePolicy` and `ReservationPolicy`. They decide who may view, update, cancel, delete or manage a record.
- `app/View/Composers/NavigationComposer.php` prepares the menu data, so the Blade file only displays it.
- `resources/views` holds the Blade pages.
- `routes/web.php` holds the routes. `routes/auth.php` holds the Breeze routes.
- `database/migrations` holds the table definitions, the constraints, the overlap trigger and the row-level security policies.
- `database/sql` holds `create-roles.sql`, `roles.sql` and `storage-policy-check.sql`.
- `scripts` holds `backup.bat` and `restore.bat`.

### How one request flows (reserving a venue)

1. The customer submits the form to `POST /venues/{venue}/reservations`.
2. **Route.** `routes/web.php` sends it through the `auth` and `role:customer` middleware. Anyone else is turned away.
3. **Validation.** `StoreReservationRequest` checks the dates, the guest count against the venue capacity, and the receipt file. Invalid input goes back to the form with messages.
4. **Controller.** `ReservationController@store` runs inside a database transaction. It locks the venue row, then asks the model whether the dates are free.
5. **Model.** `Reservation::datesTaken()` asks the database. The model fills only the allowed fields (`$fillable`). The controller sets `status`, `user_id`, `venue_id` and `expires_at` itself.
6. **View.** The customer is sent to the reservation page, which is a Blade view that displays the saved data.

**JavaScript in the view.** Before step 1, the reservation form (`resources/views/reservations/create.blade.php`) uses a small Alpine.js script. When the customer picks both dates, the browser calls the JSON API (`GET /api/venues/{venue}/availability`) and shows "These dates are free" or "already taken" at once, without reloading the page. If the dates are taken, the send button is disabled. The script is only a convenience: the form still works without JavaScript, and steps 3 to 5 (validation, the row lock and the database trigger) check the dates again when the form is sent. Livewire was not used, because one small feature does not need another package.

---

## 6. Database

PostgreSQL, database name `venue_finder`. There are 8 project tables.

```mermaid
erDiagram
    USERS ||--o{ RESERVATIONS : "makes"
    VENUES ||--o{ RESERVATIONS : "receives"
    USERS ||--o{ VENUE_USER : "owns"
    VENUES ||--o{ VENUE_USER : "owned by"
    VENUES ||--o{ AMENITY_VENUE : "offers"
    AMENITIES ||--o{ AMENITY_VENUE : "listed in"
    BARANGAYS ||--o{ VENUES : "located in"
    BARANGAYS ||--o{ TRAVEL_TIMES : "starts from"
    VENUES ||--o{ TRAVEL_TIMES : "ends at"

    USERS {
        bigint id PK
        string name
        string email UK
        string password
        string role "CHECK customer, owner, admin"
        boolean is_approved
    }
    BARANGAYS {
        bigint id PK
        string name UK
        decimal latitude
        decimal longitude
    }
    VENUES {
        bigint id PK
        bigint barangay_id FK
        string name
        string address
        int capacity
        decimal base_price
        decimal down_payment
        string gcash_number
    }
    AMENITIES {
        bigint id PK
        string name UK
    }
    VENUE_USER {
        bigint venue_id PK, FK
        bigint user_id PK, FK
    }
    AMENITY_VENUE {
        bigint venue_id PK, FK
        bigint amenity_id PK, FK
    }
    RESERVATIONS {
        bigint id PK
        bigint venue_id FK
        bigint user_id FK
        date start_date
        date end_date "CHECK end >= start"
        int guest_count
        string status "CHECK pending, confirmed, rejected, cancelled, expired"
        timestamp expires_at
        string receipt_path
    }
    TRAVEL_TIMES {
        bigint id PK
        bigint barangay_id FK
        bigint venue_id FK
        smallint minutes
    }
```

### Constraints and indexes

- `chk_reservation_status` allows only pending, confirmed, rejected, cancelled and expired.
- `chk_reservation_dates` requires `end_date >= start_date`.
- `chk_users_role` allows only customer, owner and admin.
- A composite index on `reservations(venue_id, start_date, end_date)` speeds up the date clash check.
- Foreign keys use `ON DELETE` rules. A barangay cannot be deleted while venues use it. Deleting a venue removes its reservations, owner links and amenity links.
- `venue_user` and `amenity_venue` are join tables. A venue can have many owners and many amenities, and an owner can own many venues.

### Database roles and privileges

- `postgres` is the administrator. It is used only to run migrations and seeders (the `pgsql_admin` connection).
- `venue_app` is the account the website uses (the `pgsql` connection). It can read and write data but cannot create or drop tables.
- `venue_readonly` can only read venues, amenities and barangays. It cannot see users or reservations.

The grants are in `database/sql/roles.sql` and are applied by `RolesSeeder`.

### Row-level security (RLS)

RLS is on the `reservations` table, with four policies:

- **select** and **update**: a row is visible and changeable if it is the user's own reservation, or the user is an admin, or the reservation is for a venue the user owns.
- **insert**: a user can only create a reservation for themselves.
- **delete**: only the customer who made it, or an admin.

The database must know who is logged in. When Laravel authenticates a user, `AppServiceProvider` runs `set_config('app.user_id', ...)`. The helper functions `app_user_id()` and `app_user_role()` read it for the policies.

---

## 7. Protection against double booking

Two reservations cannot take the same dates. There are three layers, so a mistake in one still cannot create a clash.

1. **Laravel check.** Before saving, the controller asks the database function `dates_are_taken()` whether the dates clash with a confirmed booking or an unexpired pending hold. The function is used because RLS hides other people's reservations from a normal query.
2. **Row lock.** The controller runs inside a transaction and locks the venue row with `lockForUpdate()`. If two customers submit at the same moment, one waits for the other, so both cannot pass the check together.
3. **Database trigger.** `trg_no_overlap` calls `prevent_overlapping_reservation()` and rejects any clash, even if the code above were bypassed.

A pending request that is not answered within 24 hours becomes `expired` and frees the dates.

---

## 8. Security

- **CSRF.** Forms that change data include `@csrf`, and Laravel checks the token.
- **XSS.** All output uses Blade `{{ }}`, which escapes it. The project does not use `{!! !!}`.
- **SQL injection.** Queries use Eloquent or bound parameters. The few raw SQL parts use fixed text.
- **Mass assignment.** Models list their `$fillable` fields. `Model::preventSilentlyDiscardingAttributes()` is on, so an unexpected field raises an error instead of being ignored. The controller sets `status`, `user_id`, `venue_id` and `expires_at` itself.
- **Authorization.** Routes use the `role` middleware, and controllers use policies. Owners only see their own venues, and opening another owner's venue returns 403.
- **File uploads.** The receipt must be an image of at most 2 MB. It is saved on a private disk locally and in a private Supabase Storage bucket in production, never in a public folder. It is shown only through `reservations.receipt`, which checks the policy first.
- **Database.** Limited roles and row-level security (section 6).

---

## 9. Environments and settings

All settings come from environment files. The real files are never committed, because they hold passwords. Only the `.example` templates are in Git.

| Environment | File | Database | Used for |
| --- | --- | --- | --- |
| Local (development) | `.env` (from `.env.example`) | `venue_finder` | Daily work. `APP_DEBUG=true`. |
| Testing | `.env.testing` | `venue_finder_test` | `php artisan test`. Wiped on every run. |
| Staging | `.env.staging` (from `.env.staging.example`) | `venue_finder_staging` | A full copy used for a last check before going live. |
| Production | `.env.production` or `.env` on the server (from `.env.production.example`) | Supabase PostgreSQL (database `postgres`) | The real site. `APP_DEBUG=false`. |

Add `--env=staging` (or `--env=production`) to a command and Laravel reads that file instead of `.env`.

### The same migrations on every environment

```
php artisan migrate --env=staging --database=pgsql_admin --force
php artisan db:seed --class=RolesSeeder --env=staging --database=pgsql_admin --force
```

The first command builds the tables, and the second applies the limited privileges for `venue_app`. The same two commands were run on production (Supabase) and on a second local database (`venue_finder_staging`). The seeders use `firstOrCreate`, so running them again never fails or makes duplicates. `roles.sql` uses `current_database()`, so it works whatever the database is called (`venue_finder` locally, `postgres` on Supabase).

### Checking the settings

`php artisan env:check` prints the environment, and the host, database, user and SSL mode of both connections, and tests that each one connects. When receipts use a bucket it also writes and deletes a tiny test image to prove the keys work. It never prints passwords or keys. In production it fails if `APP_DEBUG` is true, if the database connection is not encrypted (`DB_SSLMODE`), or if the website uses the admin account. It only warns if receipts are still on the server's own disk.

### Production protections

- `migrate:fresh`, `migrate:reset` and `db:wipe` refuse to run in production (`DB::prohibitDestructiveCommands` in `AppServiceProvider`). Production is updated with `migrate --force` only.
- `DatabaseSeeder` skips the sample accounts and sample venues in production. It only loads the barangays, the amenities and the database privileges.
- `DB_SSLMODE=require` encrypts the database connection. Many hosts (for example Supabase) require it.
- `DB_ADMIN_HOST` and `DB_ADMIN_PORT` are optional. They let migrations use a direct database address while the website uses a pooler. When they are empty, the admin connection uses `DB_HOST` and `DB_PORT`.

### Production database (Supabase)

Production runs on a Supabase PostgreSQL project (region Sydney). It is the same PostgreSQL as local, so only the connection settings change. Laravel connects through the **session pooler**, which works on IPv4 networks. Supabase user names end with the project code, for example `venue_app.<project code>`.

How it was set up:

1. Create the project. The Supabase Data API is switched off, because Laravel talks to PostgreSQL directly and the tables hold user data.
2. Create the two accounts once in the Supabase SQL Editor: `CREATE ROLE venue_app LOGIN PASSWORD '...'` and `CREATE ROLE venue_readonly LOGIN PASSWORD '...'`.
3. Fill in `.env.production` (`DB_HOST`, `DB_USERNAME=venue_app.<project code>`, `DB_ADMIN_USERNAME=postgres.<project code>`, the passwords, `DB_SSLMODE=require`).
4. `php artisan env:check --env=production` shows both connections connected.
5. `php artisan migrate --env=production --database=pgsql_admin --force` ran all 13 migrations.
6. `php artisan db:seed --env=production --database=pgsql_admin --force` loaded the barangays, the amenities and the database privileges, but no sample accounts.
7. `php artisan migrate:fresh --env=production` is refused, as intended.

The website itself is **not hosted on a public server yet**. Production was tested by running the commands from the developer's computer with `--env=production`.

### Files and storage (receipts)

- **Local and tests:** the private local disk (`FILESYSTEM_DISK=local`, folder `storage/app/private`).
- **Production:** a private Supabase Storage bucket named `receipts` (`FILESYSTEM_DISK=s3`). It is limited to 2 MB and image types only. Laravel talks to it through the S3 protocol, with the `league/flysystem-aws-s3-v3` package and the `AWS_*` settings in `.env.production`. The S3 disk has `throw` on, so a failed upload raises an error instead of saving a reservation without its receipt.

**Storage policy.** Supabase refuses every request to a bucket that has no matching RLS policy, so the bucket has **no policy** on purpose. Nobody can reach it through the Supabase web API. Only the Laravel server can, with its S3 access key (the key bypasses RLS, so it exists only in `.env.production`, never in Git). The server then serves a receipt only through the `reservations.receipt` route, after `ReservationPolicy` allows it: the customer who made the reservation, the owners of that venue, and admins. `database/sql/storage-policy-check.sql` shows the bucket settings and the (empty) policy list in the SQL Editor. Tests prove that nobody else can open a receipt, that it is never saved in the public folder, and that the same code saves to the bucket when the `s3` disk is used.

---

## 10. Backup and restore

Both scripts are in `scripts` and ask for the database password when they run, so it is never saved in a file.

- **Backup:** `scripts\backup.bat` runs `pg_dump -Fc` and saves a file such as `backups\venue_finder_2026-10-21_2355.dump`. The `backups` folder is not committed.
- **Restore:** `scripts\restore.bat backups\venue_finder_2026-10-21_2355.dump` creates a new empty database named `venue_finder_restore` and loads the backup into it. This proves the backup works without touching the live database.

---

## 11. Tests

The project has automated tests that run with PHPUnit. There are 114 tests in total (the 25 that came with Laravel Breeze and 89 written for this system), and all of them pass.

### Separate test database

Tests never touch the real data. They run on their own PostgreSQL database named `venue_finder_test`, which is set in the `.env.testing` file (this file is not uploaded to GitHub, because it holds a password). `tests/TestCase.php` has a safety check: if the tests are pointed at any other database, they stop with an error before anything is changed. Each test uses `RefreshDatabase`, so it starts from a freshly migrated database.

### How to run them

```
psql -U postgres -c "CREATE DATABASE venue_finder_test;"
php artisan migrate:fresh --env=testing
php artisan test
```

The first two commands are only needed once. After that, `php artisan test` is enough.

### What is tested

| File | Tests | What it proves |
| --- | --- | --- |
| `tests/Feature/ReservationTest.php` | 17 | A customer can reserve free dates, and the request is held for 24 hours. Overlapping dates, a pending hold, past dates, too many guests, a missing receipt and a non-image receipt are all refused. An expired hold frees the dates. Extra form fields cannot change the status or the user. The owner can confirm or reject, and the customer can cancel or edit. |
| `tests/Feature/VenueCrudTest.php` | 19 | Create, read, update and delete for venues, with validation (name, barangay, capacity, down payment, GCash number) and mass assignment (`is_verified` cannot be set from the form). Only approved owners and admins can add venues, owners can only change their own venues, and deleting a venue deletes its reservations. |
| `tests/Feature/AccessControlTest.php` | 17 | A visitor must log in. Customers, owners and admins can only open the pages and actions their role allows. One owner cannot see or change another owner's venues or reservations. HTML typed into a venue name is escaped (XSS protection). |
| `tests/Feature/ReceiptStorageTest.php` | 9 | Receipts can only be opened by the customer, the venue's owners and admins. Everyone else gets 403, a visitor is sent to log in, and the file is never saved in the public folder. When the `s3` disk is the default, receipts go to the bucket and are still opened only through the policy-checked route. |
| `tests/Feature/ApiTest.php` | 8 | The JSON API returns venues with paging and filters, hides private fields, checks the dates it receives, answers errors in JSON, and is read-only. |
| `tests/Feature/DatabaseRulesTest.php` | 5 | PostgreSQL itself refuses overlapping reservations (the trigger), an end date before the start date, an unknown status and an unknown role, even when Laravel is skipped. The `dates_are_taken()` function answers correctly. |
| `tests/Feature/LiveAvailabilityTest.php` | 6 | The reservation form carries the Alpine.js script and points it at the venue's availability API, the form still has its normal fields and CSRF token, the API answers free, taken and invalid dates the way the script expects, and the server still refuses taken dates when the form is sent. A real browser is not tested. |
| `tests/Feature/EnvironmentTest.php` | 8 | `env:check` passes with working connections, never prints a password, fails in production when debug is on or the database connection is not encrypted, warns when receipts stay on the local disk, and tests the receipt bucket. |

The helper `tests/Concerns/MakesVenueData.php` builds the sample users, venues and reservations so each test stays short.

### Limits

The tests connect as the `postgres` superuser, which bypasses row-level security, so the RLS policies are not tested directly. The three layers against double booking (the Laravel check, the row lock and the database trigger) are covered by the reservation and database tests.

---

## 12. Design decisions

- **Three layers against double booking.** The most important rule is that dates are never booked twice. The code check gives friendly messages, the row lock handles two people at the same time, and the trigger is the last guard.
- **RLS on reservations.** A bug in a controller still cannot show a customer someone else's reservation, because the database filters the rows itself.
- **A function for the date check.** RLS hides other people's rows, so a normal query could not see a clash. `dates_are_taken()` returns only yes or no, so it reveals nothing private.
- **Two database connections.** The website runs with the least privilege it needs. Only migrations use the administrator account.
- **Private receipts.** A payment receipt is personal. It is stored on a private disk or in a private bucket and served only after a policy check.
- **A bucket in production.** Hosts with temporary disks erase local files on restart, so production keeps receipts in a private Supabase Storage bucket. The same code runs locally on the private disk, because only `FILESYSTEM_DISK` changes.
- **Safe production commands.** `migrate:fresh` is refused, the seeder skips sample accounts, and the seeders can run twice without errors.
- **JavaScript only where it helps.** The pages are normal server-rendered Blade. One small Alpine.js script checks dates live against the project's own API, and the server still decides.
- **Form Requests for validation.** Validation stays out of the controller, so each controller method is short and the rules are in one place.
- **Policies for permissions.** Who may do what is written once and reused by routes, controllers and views.

---

## 13. API

A small read-only JSON API, under `/api`. It shows only what any visitor can already see on the website. It cannot create, change or delete anything, and it allows 60 requests per minute from the same address. Errors are always answered in JSON. The GCash number, the owners and `is_verified` are never shown.

| Address | What it returns |
| --- | --- |
| `GET /api/venues` | The venue list, 9 per page, with the same filters as the website: `q`, `barangay`, `guests`, `max_price`, and `page`. |
| `GET /api/venues/{id}` | One venue with its amenities. |
| `GET /api/venues/{id}/availability?start_date=2026-12-20&end_date=2026-12-22` | `"available": true` or `false`. It uses the same database function as the reservation form (`dates_are_taken()`), so it reveals nothing about other people's reservations. Wrong or past dates return a 422 error. |

Example:

```
GET /api/venues?max_price=10000

{
  "data": [
    { "id": 2, "name": "Sample Venue B", "barangay": "Lamot 1", "capacity": 60,
      "base_price": 8000, "down_payment": 0, "reservable": true }
  ],
  "meta": { "current_page": 1, "last_page": 1, "per_page": 9, "total": 1 }
}
```

The code is in `routes/api.php` and `app/Http/Controllers/Api/VenueApiController.php`. The list reuses the `Venue::search()` scope, so the website and the API always agree.