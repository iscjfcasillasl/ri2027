# Frontend JavaScript Entrypoints (`api/resources/js`)

## Overview
Provides the client-side JavaScript bundle entrypoints compiled by Vite, configuring Axios HTTP defaults and enforcing external link security and navigation rules across Livewire SPA transitions.

## Interface
- `[app.js:procesarEnlacesExternos]` — Scans DOM subtrees for `http://` and `https://` anchor elements pointing to external hostnames, sets `target="_blank"` and `rel="noopener noreferrer"`, and strips `wire:navigate` / `wire:navigate.hover` attributes (`ATRIBUTOS_NAVEGACION`); exposed on `window.RetoIguana.procesarEnlacesExternos`.
- `[bootstrap.js:window.axios]` — Attaches Axios to `window.axios` and sets `X-Requested-With: XMLHttpRequest` on default common headers.

## Invariants
- `[app.js:procesarEnlacesExternos]` — External links (`destino.hostname !== window.location.hostname`) must never retain `wire:navigate` or `wire:navigate.hover` and must always include `target="_blank"` and `rel="noopener noreferrer"`.

## Side Effects
- `[app.js:iniciarObservador]` — Registers `DOMContentLoaded` and `livewire:navigated` listeners on `document` and attaches a debounced `MutationObserver` on `document.body`.
- `[bootstrap.js:window.axios]` — Mutates `window.axios` and `window.RetoIguana` global objects.

## Verification
- Run: `cd api && php artisan test`
