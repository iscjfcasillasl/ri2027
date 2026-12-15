# Eloquent Model Factories (`api/database/factories`)

## Overview
Provides Eloquent model factories for generating synthetic test records during automated PHPUnit feature and unit testing.

## Interface
- `[UserFactory.php:UserFactory]` — Factory for `App\Models\User` providing `definition()` (`name`, `email`, `email_verified_at`, hashed `password`, `remember_token`) and state modifier `unverified()`.

## Invariants
- `[UserFactory.php:UserFactory::definition]` — Always hashes default passwords via `Hash::make('password')` and generates unique safe emails via `fake()->unique()->safeEmail()`.

## Side Effects
- None (instantiates in-memory model attributes until persisted by a caller).

## Verification
- Run: `cd api && php artisan test`
