# DocumentoExpedidoResource Pages

## Overview
Provides Filament page controllers for listing, viewing, and issuing foliated official certificates and diplomas (`DocumentoExpedido`) in the Admin panel.

## Interface
- `[CreateDocumentoExpedido.php:CreateDocumentoExpedido]` — Extends `Filament\Resources\Pages\CreateRecord` for `DocumentoExpedidoResource`; overrides `[CreateDocumentoExpedido.php:handleRecordCreation]` and `[CreateDocumentoExpedido.php:getRedirectUrl]`.
- `[ListDocumentosExpedidos.php:ListDocumentosExpedidos]` — Extends `Filament\Resources\Pages\ListRecords` for `DocumentoExpedidoResource`; registers `CreateAction` in `[ListDocumentosExpedidos.php:getHeaderActions]`.
- `[ViewDocumentoExpedido.php:ViewDocumentoExpedido]` — Extends `Filament\Resources\Pages\ViewRecord` for `DocumentoExpedidoResource`; returns an empty action array in `[ViewDocumentoExpedido.php:getHeaderActions]`.

## Invariants
- `[CreateDocumentoExpedido.php:handleRecordCreation]` delegates document creation, folio generation, SHA-256 digital seal calculation, and QR content generation to stored procedure `sp_expedir_documento_foliado`, defaulting the issuer CURP to `'ADMI010101HNNSXX01'` if unauthenticated, and resolves the persisted `DocumentoExpedido` record via `findOrFail($folio)`.
- `[ViewDocumentoExpedido.php:getHeaderActions]` returns `[]`, preventing modification or deletion of issued certificates from the detail view.

## Side Effects
- `[CreateDocumentoExpedido.php:handleRecordCreation]` executes `DB::select('CALL sp_expedir_documento_foliado(?, ?, ?, ?, ?, ?, ?, @folio, @sello, @qr)', ...)` and queries `DocumentoExpedido::findOrFail($folio)`.

## Verification
- Run: `cd api && php artisan test`
