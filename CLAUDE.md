# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## Project overview

A Laravel 12 + Filament 5 app for a vacation/tours booking site ("Vacations Tours"). It has two halves:

- A public, bilingual (Arabic/English) hotel-and-package browsing/booking site built with Blade + Tailwind CSS v4 (via Vite) and vanilla JS (no SPA framework). Arabic is the default/primary language and drives RTL layout.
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

php artisan migrate                  # apply pending migrations against .env DB (mysql)
php artisan db:seed --class=CategorySeeder   # re-seed the 4 demo categories (updateOrCreate by slug, safe to re-run)
php artisan db:seed --class=PackageSeeder    # re-seed the demo Siwa package (updateOrCreate by slug, safe to re-run)

php artisan test                     # full test suite (clears config cache first)
vendor/bin/phpunit                   # equivalent, direct phpunit invocation
php artisan test --filter=testName   # run a single test by method/test name

vendor/bin/pint                      # code style fixer (Laravel Pint)
vendor/bin/pint --test               # check style without fixing

composer run dev                     # runs server + queue listener + pail logs + vite concurrently
```

Avoid `migrate:fresh` unless you've checked for real (non-seed) data first — categories/packages added via the admin panel outside the seeders will be lost. There is no configured JS linter/formatter beyond Tailwind/Vite; there is no PHPStan/Larastan config present.

## Localization (Arabic/English)

The whole app is bilingual. This was retrofitted onto originally-Arabic-only content, so the pattern is consistent but manual (no i18n package):

- **Locale switching**: `GET /lang/{locale}` (`LocaleController@switch`) stores the locale in `session('locale')`; `App\Http\Middleware\SetLocale` (registered on the `web` middleware group in `bootstrap/app.php`) reads it each request and calls `App::setLocale()` + `Carbon::setLocale()`. Supported locales: `SetLocale::SUPPORTED_LOCALES` (`ar`, `en`). Default/fallback is `ar` (`.env` `APP_LOCALE`/`APP_FALLBACK_LOCALE`).
- **Translatable model fields** (`Category.name`/`description`, `Package.title`/`destination`/`description`/`duration_text`, `PackageHotel.name`/`description`/`room_types[].name`, `PackageExtra.title`/`description`, and the text fields inside `Package`'s JSON repeater columns — `room_types[].name`, `itinerary[].day_label`/`details`, `accommodations[].title`/`details`) are stored as `{"ar": "...", "en": "..."}` JSON (column-cast `array`), **not** via a translation package.
- **Reading a translatable value**: use the global `t($value)` helper (`app/helpers.php`, autoloaded via `composer.json`'s `autoload.files` — run `composer dump-autoload` if it ever seems undefined). It resolves the current locale's value, falls back to `ar`, then to whatever's present; plain (non-array) strings pass through unchanged, so it's always safe to call even on legacy/un-migrated data. Client-side JS has an equivalent `window.t()` set up in `layouts/app.blade.php` (`window.currentLocale` + `window.t()`), used e.g. by `booking-modal.blade.php` to read `room.name` since `Package::room_types` is passed to the modal as JSON via `Illuminate\Support\Js::from()`.
- **Static UI strings** use Laravel's JSON translation convention: `__('Arabic phrase')` throughout Blade/PHP, where the Arabic phrase is both the lookup key *and* the fallback/default text. English strings live in `lang/en.json` only (flat key → English value map, key = the Arabic source string). There's no `lang/ar.json` — Arabic needs no translation file since it's already the fallback. When adding a new user-facing string, wrap it in `__()` and add the English entry to `lang/en.json`, or it'll silently render in Arabic under the English locale.
- **Careful with duplicate Arabic strings that mean different things in different contexts** — Laravel JSON translations are a flat key→value map, so the same Arabic source string always resolves to the same English translation everywhere it's used. E.g. don't reuse a bare `__('من')` for both "from" (date field) and "of" (pagination) — they need different English translations, so one of them must be part of a longer, more specific phrase (see `صفحة :current من :total` in `home/index.blade.php` for the parameterized pattern used to avoid this collision).
- **Filament admin forms**: bilingual fields are edited via `Filament\Schemas\Components\Tabs` with an "العربية" tab and an "English" tab, each containing `TextInput::make('field.ar')` / `TextInput::make('field.en')` (dot-notation binds directly to the JSON array — no accessor magic needed since the model attribute is just a plain cast array). Arabic sub-fields are `required()`, English ones are optional (falls back to Arabic via `t()` when empty). See `PackageForm`/`CategoryForm` for the pattern; repeaters (`schedules`, `room_types`, `itinerary`, `accommodations`) put the `.ar`/`.en` pairs directly inside each repeater item's schema.
- **Filament `Select::relationship()` / `SelectFilter::relationship()` don't work with translatable title columns** (they expect a plain string column to pluck/display). Use `->getOptionLabelFromRecordUsing(fn ($record) => t($record->name))` on selects, and build `SelectFilter` options manually via `->options(fn () => Model::all()->mapWithKeys(...))` instead of `->relationship($name, $titleAttribute)`. Same reasoning applies to `Resource::$recordTitleAttribute` — `PackageResource` overrides `getRecordTitle()` to call `t()` rather than relying on the raw attribute (which would return the whole `{ar,en}` array to Filament's UI chrome).
- Not done as part of this pass: full RTL/LTR-aware Tailwind logical properties. Physical-direction utilities (`pr-`, `pl-`, `border-l`, etc.) are used in a few places (e.g. the sidebar filters, hero search bar); they render correctly in the default Arabic/RTL mode but may have minor padding/border asymmetry when viewed in English/LTR mode.

## Architecture

### Public site request flow

- `routes/web.php`: `/` (`HomeController@index`), `/packages/{package:slug}` (`PackageController@show`), `POST /bookings` (`BookingController@store`, called via `fetch()`/JSON, not a normal form post), `GET|POST /contact` (`ContactController`), `GET /lang/{locale}` (locale switch).
- `HomeController@index` loads **all** active categories and **all** packages (with `category` eager-loaded) and hands them to the view as-is; filtering (by category, price range, star rating, amenities, day-use, date range, and the hero search box) all happens **client-side in JS** (`home/index.blade.php`'s inline `<script>` — `getFilteredItems()`/`applyFilters()`/`renderPackages()`), reading `data-*` attributes rendered onto each `.package-item`. With no filter active it defaults to showing only `is_featured` packages. There is no server-side filtering/pagination endpoint.
- **Hotels, trip dates & seats**: a package hasMany `PackageHotel` (name/stars/description/`price`/`gallery`, ordered by `sort_order`) and hasMany `PackageDeparture` (`departure_date`, optional `return_date`, `seats`). Both are edited as `Repeater::relationship()` repeaters in `PackageForm`. When a package has hotels, the chosen hotel's `price` replaces `Package.price` in `adultBasePrice()`/`estimateTotal()` and `startingPrice()` (cheapest hotel) is what cards/filters show. Seats are **never decremented in storage**: remaining = `seats` − travellers (adults + children, min 1 — `Booking::TRAVELLERS_SQL` / `travellersCount()`) across that departure's non-`cancelled` bookings, so cancelling a booking frees its seats. `PackageDeparture::scopeWithBookedSeats()` loads this as a `booked_seats` subselect (used by `Package::upcomingDepartures()`) to avoid N+1s. `Package::isSoldOut()` = has upcoming departures and all are full. `BookingController@store` requires a hotel/departure when the package has any, and locks the departure row (`lockForUpdate`) inside a transaction before checking seats so concurrent bookings can't oversell. The homepage date-range filter matches against `data-schedule-dates` (upcoming non-sold-out departure dates). **Room upgrades are per hotel**: `PackageHotel.room_types` (same `[{name: {ar,en}, extra_price}]` shape, nested repeater inside each hotel); `Package::roomTypesFor($hotel)` returns the hotel's list, or the package-level `Package.room_types` only for packages without hotels (that admin repeater is hidden once hotels exist). `extra_price` is per night × nights, once per booking. The booking page rebuilds the room `<select>` from the chosen hotel (`renderRoomTypes()`), and `BookingController@store` rejects a `room_type` not offered by the chosen hotel. **Extras**: a package also hasMany `PackageExtra` (bilingual `title`/`description`, `price`, `image`, `charge_type` = `per_booking` (once) or `per_person` (× travellers)), edited via a third relationship repeater. The customer ticks extras on the booking page (`extra_ids[]`); `estimateTotal()` adds `PackageExtra::costFor($travellers)` for each, and the booking stores a snapshot in `bookings.extras` (JSON: id/title/price/charge_type/total) so later price edits don't change old bookings. The old `packages.schedules` (recurring weekdays) and `packages.hotel_gallery` columns still exist in the DB but are no longer used.
- Views live under `resources/views/`:
  - `layouts/app.blade.php` — shared HTML shell: `@vite`, the `window.t()`/`window.currentLocale` JS bridge, header nav + AR/EN language switcher, footer.
  - `home/index.blade.php` — hero, sidebar filters + package grid, "Travel Memories" carousel, static "Why Choose Us"/contact-CTA sections.
  - `packages/show.blade.php` — the package detail page: image gallery/carousel, description, itinerary (tabs, one per day — only rendered `@if(!empty($package->itinerary))`), trip dates, room types, accommodation options (tabs, only rendered if present), booking CTA. Itinerary/accommodation tabs share one generic `switchTab(group, index)` JS function keyed by `data-{group}-tab` / `data-{group}-panel` attributes.
  - `contact/index.blade.php` — the contact form page.
  - `components/hero.blade.php`, `components/category-section.blade.php` (also renders the price/stars/date/amenities sidebar filters, despite the name), `components/package-card.blade.php`, `components/booking-modal.blade.php`, `components/travel-memories.blade.php`.
- The booking modal does a plain `fetch()` POST to `route('bookings.store')` with a manually-set `X-CSRF-TOKEN` header — no Livewire/Alpine/Axios involved, despite `resources/js/bootstrap.js` configuring axios. It also collects an optional room-type choice (populated from the package's `room_types` when opened) and a "guests & rooms" count picked in the hero's popover widget (`hero.blade.php`'s `guestsSelection` global) — that widget is purely informational (no capacity data exists per hotel to filter against); it just gets attached to whichever booking is submitted next.
- `components/category-section.blade.php` maps known demo category slugs (`dahab`, `ain-sokhna`, `sharm`, `siwa`) to Heroicon + gradient combos for display; unmapped categories (e.g. one added later via the admin) fall back to a generic map-pin icon/gray gradient. A synthetic "Day Use" entry is appended to the same category list (not a real `Category` row) — selecting it filters on `Package.is_day_use` instead of `category_id`; the JS treats the sentinel category value `'__day_use__'` specially wherever category filtering happens.

### Data model

- `Category` hasMany `Package` hasMany `Booking`. `Contact` is standalone (no relations).
- `Package` fields beyond the basics: `stars` (1–5, nullable), `has_aqua_park`/`is_all_inclusive`/`is_beachfront`/`is_kids_friendly`/`is_day_use` (booleans, all admin-set — there's no customer-facing review/rating submission anywhere), `gallery` (JSON array of storage paths, shown as a carousel + thumbnail grid on the detail page), `room_types`/`itinerary`/`accommodations` (JSON arrays managed via Filament repeaters — see Localization section above for their bilingual sub-fields). All of `itinerary` and `accommodations` are optional/dynamic (0..n items); the corresponding detail-page section simply doesn't render when empty.
- `Package::scopeFeatured()` / `scopeDayUse()` filter `is_featured` / `is_day_use` — mostly used for the *default* (no-filter) homepage state, since the rest of the filtering is client-side (see above).
- `Booking` captures a lead, not a real reservation: `package_id`, optional `package_hotel_id`/`package_departure_id` (see "Hotels, trip dates & seats" above), `customer_name`, `phone_number`, optional `room_type` (free text, copied from whatever the customer picked in the modal), optional `rooms_count`/`adults_count`/`children_count` (from the hero guests widget, informational), `status` lifecycle `pending` → `contacted` → `confirmed`/`cancelled`, `admin_notes`. `Booking` has `scopePending()`.
- `Contact.is_read` gates `scopeUnread()`.
- `Category.is_active` gates `scopeActive()`, used by the public homepage and the admin category filter.
- `database/seeders/CategorySeeder.php` and `PackageSeeder.php` are both `updateOrCreate`-by-`slug`, so re-running them is non-destructive and won't duplicate or touch categories/packages added manually via the admin. Currently seed 4 demo categories (Dahab, Ain Sokhna, Sharm El Sheikh, Siwa) and **one** demo package (`siwa-oasis-trip-4-days`) with full bilingual content — this was deliberately pared down from an earlier larger demo catalog; don't assume there are multiple packages seeded. Seeded package images (`storage/app/public/packages/siwa-1.jpg`, `siwa-2.jpg`, plus the older `sea.jpg`/`sea-2.jpg` used as generic fallbacks — see `package-card.blade.php`'s `$hasImage` check) are real CC-licensed stock photos, not placeholders; their attribution is credited in the site footer and inline on cards/hero when the fallback image is used.

### Filament admin panel

- Configured in `app/Providers/Filament/AdminPanelProvider.php`: panel id `admin`, path `/admin`, login-protected, primary color Amber. Resources/pages/widgets are auto-discovered from `app/Filament/Resources`, `app/Filament/Pages`, `app/Filament/Widgets`.
- `App\Models\User` implements Filament's `FilamentUser` contract (`canAccessPanel()`). This is required — without it, Filament's `Authenticate` middleware 403s **every** admin user whenever `APP_ENV` isn't `local` (i.e. it would lock out the panel entirely in production). Don't remove it without replacing it with real role/permission logic.
- Convention for each resource: a top-level `{Name}Resource.php` inside its own subfolder (e.g. `Packages/PackageResource.php`, namespace `App\Filament\Resources\Packages`), plus `Schemas/{Name}Form.php` (form fields), `Tables/{Name}sTable.php` (table columns/filters), and `Pages/{List,Create,Edit}{Name}.php`. The resource class just delegates to `Form::configure()` / `Table::configure()`. All four resources (`Bookings`, `Categories`, `Contacts`, `Packages`) follow this same layout — keep new resources consistent with it.
- **Permissions**: `PackageResource` and `CategoryResource` support create (Packages also have delete); `ContactResource` and `BookingResource` are list + edit only — they override `canCreate(): false`, have no `create` entry in `getPages()`, no `CreateXxx` page class, and no delete action in their tables/edit pages. Filament's list page only shows a "New" button when `getHeaderActions()` explicitly adds `CreateAction::make()` (this codebase does not rely on Filament's default header actions), so re-enabling create for a resource means: add the `create` page class, register it in `getPages()`, add `CreateAction::make()` to the List page's `getHeaderActions()`, and drop the `canCreate(): false` override.
- `ContactForm` shows the customer's submitted fields (`name`, `email`, `phone`, `subject`, `message`) as `disabled()` (read-only, not dehydrated) and exposes only an `is_read` toggle as editable — admins triage contact messages, they don't edit the customer's message.
- `BookingForm` disables `package_id`/`customer_name`/`phone_number`/`room_type`/`rooms_count`/`adults_count`/`children_count` for the same reason (all customer-submitted); only `status` (all four enum values: pending/contacted/confirmed/cancelled) and `admin_notes` are editable.
- See the Localization section above for the bilingual-fields Tabs pattern used in `CategoryForm`/`PackageForm`, and the `getOptionLabelFromRecordUsing()`/manual-`options()` workarounds needed wherever a Select/SelectFilter would otherwise try to use a translatable column as its relationship title attribute.

### Frontend build

- Tailwind CSS v4 via `@tailwindcss/vite` plugin (no `tailwind.config.js` — v4 CSS-based config in `resources/css/app.css`). Entry points are `resources/css/app.css` and `resources/js/app.js`, wired through `laravel-vite-plugin` in `vite.config.js`. Font is Google Fonts "Cairo" (loaded via `<link>` in `layouts/app.blade.php`, set as `--font-sans` in `app.css`) — chosen for good Arabic + Latin coverage.
- `npm install` may warn that `esbuild`'s postinstall script needs approval (`npm warn allow-scripts`) — run `npm approve-scripts esbuild` once if so; without it, `npm run build`/`npm run dev` fail silently on native binaries.
