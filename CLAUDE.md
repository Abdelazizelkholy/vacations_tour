# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## Project overview

A Laravel 12 + Filament 5 app for a vacation/tours booking site ("Vacations Tours"). It has two halves:

- A public, Arabic (RTL) marketing/booking site built with Blade + Tailwind CSS v4 (via Vite) and vanilla JS (no SPA framework).
- A Filament admin panel at `/admin` for managing Packages, Categories, Bookings, and Contact messages.

Local environment is XAMPP with MySQL (see `.env`: `DB_CONNECTION=mysql`, database `vacations_tours`). Tests run against in-memory SQLite (see `phpunit.xml` env overrides), not the dev MySQL database. Node.js (LTS, via winget) is installed; run `npm install` once, then `npm run build` (or `npm run dev` for hot reload) to produce `public/build/`.

## Commands

Run these from the project root (`c:\xampp\htdocs\vacations_tours`).

```
composer install                     # PHP dependencies
npm install                          # JS dependencies (requires Node.js)

php artisan serve                    # run the app (or use XAMPP/Apache directly)
npm run dev                          # Vite dev server (hot reload for Tailwind/JS)
npm run build                        # production asset build

php artisan migrate:fresh --seed     # rebuild schema + demo data (Categories/Packages) against .env DB (mysql)

php artisan test                     # full test suite (clears config cache first)
vendor/bin/phpunit                   # equivalent, direct phpunit invocation
php artisan test --filter=testName   # run a single test by method/test name

vendor/bin/pint                      # code style fixer (Laravel Pint)
vendor/bin/pint --test               # check style without fixing

composer run dev                     # runs server + queue listener + pail logs + vite concurrently
```

There is no configured JS linter/formatter beyond Tailwind/Vite; there is no PHPStan/Larastan config present.

## Architecture

### Public site request flow

- `routes/web.php` wires four endpoints: `/` (`HomeController@index`), `POST /bookings` (`BookingController@store`, called via `fetch()`/JSON, not a normal form post), and `GET|POST /contact` (`ContactController`).
- `HomeController@index` loads active categories (`Category::active()`) for the "browse by category" grid, and either the packages of the category passed in `?category=slug`, or `Package::featured()` (the `is_featured` flag) when no filter is applied. Both scopes live on the models (`Category::scopeActive`, `Package::scopeFeatured`).
- Views live under `resources/views/`:
  - `layouts/app.blade.php` — the shared HTML shell (`<head>` with `@vite`, header nav, footer, RTL Arabic).
  - `home/index.blade.php` — composes the homepage from components: hero, category browse grid, the packages grid ("Featured Packages" or a filtered category's packages), a static "Why Choose Us" section, and a contact CTA.
  - `contact/index.blade.php` — the contact form page.
  - `components/hero.blade.php`, `components/category-section.blade.php`, `components/package-card.blade.php`, `components/booking-modal.blade.php` — anonymous Blade components (`<x-hero />`, `<x-category-section :categories="..." :active-category="..." />`, `<x-package-card :package="..." />`, `<x-booking-modal />`).
- The booking modal (`components/booking-modal.blade.php`) does a plain `fetch()` POST to `route('bookings.store')` with a manually-set `X-CSRF-TOKEN` header — no Livewire/Alpine/Axios involved for this flow, despite `resources/js/bootstrap.js` configuring axios.
- `components/category-section.blade.php` maps known demo category slugs (`dahab`, `ain-sokhna`, `sharm`, `siwa`) to emoji icons for display; unmapped categories fall back to a generic pin emoji. There is no icon column on the `categories` table.

### Data model

- `Category` hasMany `Package` hasMany `Booking`. `Contact` is standalone (no relations).
- `Package::getFormattedPriceAttribute()` derives a display string from `price` + `price_type` (`per_night` / `per_person`). `Package::scopeFeatured()` filters `is_featured`.
- `Booking.status` lifecycle: `pending` → `contacted` → `confirmed` / `cancelled` (enum column, indexed with `created_at` for admin queries). `Booking` has `scopePending()`.
- `Contact.is_read` gates `scopeUnread()`.
- `Category.is_active` gates `scopeActive()`, used by the public homepage and the admin category filter.
- `database/seeders/CategorySeeder.php` and `PackageSeeder.php` populate demo categories (Dahab, Ain Sokhna, Sharm El Sheikh, Siwa) and a handful of packages per category (some `is_featured`). Seeded packages point `image_path` at `storage/app/public/packages/placeholder.svg` (a generic "no image" graphic checked into the repo) — replace via the admin panel for real photos.

### Filament admin panel

- Configured in `app/Providers/Filament/AdminPanelProvider.php`: panel id `admin`, path `/admin`, login-protected, primary color Amber. Resources/pages/widgets are auto-discovered from `app/Filament/Resources`, `app/Filament/Pages`, `app/Filament/Widgets`.
- `App\Models\User` implements Filament's `FilamentUser` contract (`canAccessPanel()`). This is required — without it, Filament's `Authenticate` middleware 403s **every** admin user whenever `APP_ENV` isn't `local` (i.e. it would lock out the panel entirely in production). Don't remove it without replacing it with real role/permission logic.
- Convention for each resource: a top-level `{Name}Resource.php` inside its own subfolder (e.g. `Packages/PackageResource.php`, namespace `App\Filament\Resources\Packages`), plus `Schemas/{Name}Form.php` (form fields), `Tables/{Name}sTable.php` (table columns/filters), and `Pages/{List,Create,Edit}{Name}.php`. The resource class just delegates to `Form::configure()` / `Table::configure()`. All four resources (`Bookings`, `Categories`, `Contacts`, `Packages`) now follow this same layout — keep new resources consistent with it.
- **Permissions**: `PackageResource` and `CategoryResource` support create (Packages also have delete); `ContactResource` and `BookingResource` are list + edit only — they override `canCreate(): false`, have no `create` entry in `getPages()`, no `CreateXxx` page class, and no delete action in their tables/edit pages. Filament's list page only shows a "New" button when `getHeaderActions()` explicitly adds `CreateAction::make()` (this codebase does not rely on Filament's default header actions), so re-enabling create for a resource means: add the `create` page class, register it in `getPages()`, add `CreateAction::make()` to the List page's `getHeaderActions()`, and drop the `canCreate(): false` override.
- `ContactForm` shows the customer's submitted fields (`name`, `email`, `phone`, `subject`, `message`) as `disabled()` (read-only, not dehydrated) and exposes only an `is_read` toggle as editable — admins triage contact messages, they don't edit the customer's message.
- `BookingForm` disables `package_id`/`customer_name`/`phone_number` for the same reason; only `status` (all four enum values: pending/contacted/confirmed/cancelled) and `admin_notes` are editable.

### Frontend build

- Tailwind CSS v4 via `@tailwindcss/vite` plugin (no `tailwind.config.js` — v4 CSS-based config in `resources/css/app.css`). Entry points are `resources/css/app.css` and `resources/js/app.js`, wired through `laravel-vite-plugin` in `vite.config.js`.
- `npm install` may warn that `esbuild`'s postinstall script needs approval (`npm warn allow-scripts`) — run `npm approve-scripts esbuild` once if so; without it, `npm run build`/`npm run dev` fail silently on native binaries.
