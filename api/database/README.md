# Database Layer (`api/database`)

## Overview
Groups the relational schema migrations, raw SQL DDL/stored procedure scripts, Eloquent model factories, and canonical data seeders for the Reto Iguana ITNN platform (`reto_iguanas`).

## Subdirectories & Boundaries
- `factories`: [`./factories/README.md`](./factories/README.md) - Eloquent model factories (`UserFactory`) for automated testing.
- `migrations`: [`./migrations/README.md`](./migrations/README.md) - Incremental Laravel migrations defining 5NF tables, natural keys, views (`vw_*`), stored procedures (`sp_*`), triggers (`trg_*`), and Zero-Trust PoLP permissions.
- `seeders`: [`./seeders/README.md`](./seeders/README.md) - Canonical database seeders for `CONV2027`, ITNN institutional accounts, certificate templates, RIASEC/IQ psychometric banks, and basic sciences items.
- `sql`: [`./sql/README.md`](./sql/README.md) - Standalone MySQL 8.0+ DDL scripts, catalog consolidations, stored procedures, and generated bulk SQL dumps for EMS schools and SEPOMEX postal codes.
