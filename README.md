## Fund Transfer API (Symfony)

A small, production-minded Symfony 6.4 API that performs secure, idempotent fund transfers between accounts using MySQL for persistence and Redis-backed caching for high-load scenarios.

### Running with Docker (recommended)

- **Start services** (PHP app, MySQL, Redis):

```bash
docker compose build
docker compose up -d
```

- **Install dependencies**:

```bash
docker compose exec app composer install
```

- **Create schema** (simple, no migrations for brevity):

```bash
docker compose exec app php bin/console doctrine:database:create --if-not-exists
docker compose exec app php bin/console doctrine:schema:create

# create the test DB/schema used by integration tests
docker compose exec mysql mysql -uroot -proot -e "CREATE DATABASE IF NOT EXISTS fund_transfer_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci; GRANT ALL PRIVILEGES ON fund_transfer_test.* TO 'symfony'@'%'; FLUSH PRIVILEGES;"
docker compose exec -e DATABASE_URL="mysql://symfony:symfony@mysql:3306/fund_transfer_test?serverVersion=8.0&charset=utf8mb4" app php bin/console doctrine:schema:create
```

- **Run tests**:

```bash
docker compose exec app ./vendor/bin/simple-phpunit
```

The API will be available at `http://localhost:8000`.

### HTTP API

- **POST** `/api/transfers`
  - **Body (JSON)**:
    - `source_account_id` (string) – external account id of the debited account
    - `destination_account_id` (string) – external account id of the credited account
    - `amount` (string/decimal) – positive amount with 2 decimal places
    - `idempotency_key` (string) – caller-generated key to make the operation idempotent
  - **Responses**:
    - `201` `{ "transfer_id": "...", "status": "COMPLETED" }`
    - `4xx` `{ "error": "..." }` for validation and business rule violations
  - **Authentication**:
    - Send header `X-API-Key: local-dev-key` (configurable via `API_KEYS` env var; tests skip auth in `APP_ENV=test`).

Idempotency is implemented using Symfony's cache abstraction (Redis via `cache.app`) so the same `idempotency_key` and payload returns the same successful transfer without reprocessing.

### Architecture & Design Notes

- **Domain model**: `Account` (with versioned balance and decimal precision via BCMath/polyfill) and `MoneyTransfer` (records transfer metadata + status).
- **Integrity**: transfers are executed in a single database transaction; debits enforce sufficient balance; exceptions cause rollback and are logged via Monolog.
- **High load**: read/write patterns are centered around the database as the source of truth, with Redis used for idempotency caching; additional per-account locks or read caches could be layered in as future work.
- **Validation & errors**: basic request validation is performed in the controller, domain/business validation in the `TransferService`; errors are mapped to structured JSON with appropriate HTTP codes.

### Local (non-Docker) Development

If you prefer running locally:

1. Ensure you have PHP 8.1+, Composer, MySQL 8, and Redis running.
2. Configure `DATABASE_URL` and `REDIS_URL` environment variables (e.g. in `.env.local`).
3. Run:

```bash
export API_KEYS="local-dev-key"
composer install
php bin/console doctrine:database:create --if-not-exists
php bin/console doctrine:schema:create
php -S 0.0.0.0:8000 -t public
```

### Time & AI Usage

- **Approximate time spent**: ~ 3 hours.
- **AI tools used**: ChatGPT (code scaffolding, reminders for Symfony/Doctrine configuration, and writing this README). All code was reviewed and adjusted manually.

### Possible Future Improvements

- Add proper Doctrine migrations and seeders instead of `schema:create`.
- Implement stronger idempotency semantics (e.g. persist idempotency keys and payload hashes in the database).
- Add per-account locking (e.g. Redis-based locks)
- Extend validation with Symfony Validator constraints.


