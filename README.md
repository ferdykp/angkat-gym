# Angkat — Gym Workout Planner & Log

Mobile-first PWA for planning and logging gym workouts. Every feature is free.

- **11-step onboarding** produces a deterministic weekly plan
  (`App\Services\PlanGenerator`): split from training frequency, sets × reps from
  the goal, equipment filter, focus-area priority, exercises avoided for the
  user's limitations, and starting weights from an estimated 1RM (Epley).
- **Workout session**: one tap per set, rest timer (Wake Lock, vibration,
  sound), supersets, set types (W/D/F), "previous" from the last session,
  double progression, and a pause menu. Runs fully **offline** (IndexedDB +
  outbox, idempotent sync per `client_uuid`).
- **Automatic records** (max weight, e1RM, set volume, reps) and **Stats**:
  totals, this week + streak, 7/30-day muscle heatmap, weekly volume, body
  weight & BMI, per-exercise progress, and a history calendar, all in the
  user's own timezone.
- **897 exercises** from free-exercise-db (public domain), plus custom
  exercises with photos.
- CSV export/import (Hevy/Strong), kg/lbs, cm/ft, light/dark theme, English and
  Indonesian.

## Stack

Laravel 13 · PHP 8.3+ · MySQL 8 · Blade + Tailwind CSS v4 + Alpine.js ·
Fortify · Chart.js · Dexie (IndexedDB) · Workbox · Pest

## Running it

```bash
composer install && npm install
cp .env.example .env && php artisan key:generate   # fill in the DB_* credentials
php artisan migrate --seed      # tables + muscles + 897 exercises and WebP images
php artisan storage:link        # custom exercise photos
composer dev                    # server + queue + Vite
```

## Tests

```bash
./vendor/bin/pest     # PHP (SQLite in memory)
npm run test:js       # JS: workout state, onboarding, offline sync outbox
./vendor/bin/pint     # formatting
```

CI runs all three on every push (`.github/workflows/ci.yml`).

## Docs

- `docs/SPEC.md`: features, schema and domain rules
- `docs/DESIGN.md`: the "Iron & Ember" design system
- `docs/OFFLINE.md`: how offline sessions and sync work
