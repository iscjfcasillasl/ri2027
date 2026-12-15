# Heroicons SVG Partials (`api/resources/views/partials/heroicons`)

## Overview
Inline SVG Heroicon Blade partials included dynamically by `partials/dashboard-sidebar.blade.php` (`@includeIf('partials.heroicons.' . $item['icono'], ['solid' => ...])`) for sidebar navigation and submenus.

## Responsibility
- Render 24x24 Heroicon SVG vectors supporting both outline (`$solid = false`) and solid (`$solid = true`) variants via `@props(['solid' => false])`.

## Interface
- 33 icon templates (`academic-cap.blade.php`, `adjustments-horizontal.blade.php`, `archive-box.blade.php`, `arrow-trending-up.blade.php`, `beaker.blade.php`, `building-library.blade.php`, `calendar.blade.php`, `chart-bar.blade.php`, `chart-pie.blade.php`, `check-badge.blade.php`, `clipboard-document-check.blade.php`, `clipboard-document-list.blade.php`, `clock.blade.php`, `cog-6-tooth.blade.php`, `cpu-chip.blade.php`, `document-chart-bar.blade.php`, `document-text.blade.php`, `exclamation-triangle.blade.php`, `folder.blade.php`, `home.blade.php`, `lifebuoy.blade.php`, `light-bulb.blade.php`, `map-pin.blade.php`, `megaphone.blade.php`, `play-circle.blade.php`, `presentation-chart-bar.blade.php`, `presentation-chart-line.blade.php`, `rocket-launch.blade.php`, `shield-check.blade.php`, `shield-exclamation.blade.php`, `sparkles.blade.php`, `table-cells.blade.php`, `trophy.blade.php`, `user-circle.blade.php`, `user-group.blade.php`, `user.blade.php`, `users.blade.php`): Accept `@props(['solid' => false])` and output `<svg class="w-5 h-5 shrink-0" ...>` (top-level icons) or `<svg class="w-4 h-4 shrink-0" ...>` (submenu icons) `[academic-cap.blade.php:$solid]`, `[users.blade.php:$solid]`.

## Key Invariants & Rules
- **Consistent Prop Signature**: Every partial declares `@props(['solid' => false])` and inherits `currentColor` so parent navigation states (`--ri-sidebar-icon`) control icon color `[academic-cap.blade.php:$solid]`.

## Side Effects & I/O
- Pure stateless SVG markup; no database, network, or JavaScript side effects.
