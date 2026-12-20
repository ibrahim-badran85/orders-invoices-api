# Orders & Invoices API

A small REST API for the paperwork behind a services business: customers, orders with line items, and invoices raised from orders. Laravel 12, PHP 8.3, MySQL 8, JSON only, no front end.

![tests](https://github.com/ibrahim-badran85/orders-invoices-api/actions/workflows/tests.yml/badge.svg)

## What it does

- Create customers, browse products, create orders with line items.
- Totals are computed on the server: line totals, subtotal, tax from a basis-point rate, total. The client never sends a price.
- Orders move through `draft -> pending -> paid` or `draft|pending -> cancelled`.
- A pending order can be invoiced. The invoice carries 30-day terms and moves through `issued -> paid` or `issued -> void`.
- Paying an invoice settles the order. Voiding an invoice cancels it.
- Validation errors come back as 422 with field messages. Broken business rules come back as 409 with a stable `error` code, not a stack trace.

| Order state | Action | Next state |
| --- | --- | --- |
| `draft` | `POST /orders/{id}/place` | `pending` |
| `draft` | `POST /orders/{id}/cancel` | `cancelled` |
| `pending` | `POST /orders/{id}/cancel` | `cancelled`, refused while its invoice is still open |
| `pending` | `POST /invoices/{id}/pay` on its invoice | `paid` |
| `pending` | `POST /invoices/{id}/void` on its invoice | `cancelled` |

| Invoice state | Action | Next state |
| --- | --- | --- |
| `issued` | `POST /invoices/{id}/pay` | `paid` |
| `issued` | `POST /invoices/{id}/void` | `void` |

Anything not in these tables is rejected with `409 invalid_status_transition`.

## Stack

| Piece | Choice |
| --- | --- |
| Framework | Laravel 12 (current supported major line) |
| PHP | 8.3 |
| Database | MySQL 8.4 (tests also run on SQLite in memory) |
| Tests | PHPUnit 11, 26 tests, 109 assertions |
| Runtime | Docker image with `php artisan serve` behind port 8000 |

## Run it

```bash
docker compose up --build
```

That starts MySQL, waits for it to accept connections, runs the migrations, seeds demo data once, and serves the API on <http://localhost:8000>.

```bash
curl -s http://localhost:8000/api/products | jq
```

The database is seeded with 8 customers, 6 products and 24 orders spread across the order states, so there is something to query straight away.

To run it without Docker you need PHP 8.3 with `pdo_mysql` and a MySQL 8 database:

```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate --seed
php artisan serve
```

## Endpoints

| Method | Path | What it does |
| --- | --- | --- |
| `GET` | `/api/customers` | Paginated customers with an order count |
| `POST` | `/api/customers` | Create a customer |
| `GET` | `/api/customers/{id}` | One customer |
| `GET` | `/api/products` | Active products |
| `GET` | `/api/orders` | Paginated orders, filterable by `status` and `customer_id`, `per_page` up to 100 |
| `POST` | `/api/orders` | Create a draft order |
| `GET` | `/api/orders/{id}` | One order with customer, items and invoice |
| `POST` | `/api/orders/{id}/place` | Move a draft order to pending |
| `POST` | `/api/orders/{id}/cancel` | Cancel a draft or pending order |
| `POST` | `/api/orders/{id}/invoice` | Issue an invoice for a pending order |
| `GET` | `/api/invoices/{id}` | One invoice with its order |
| `POST` | `/api/invoices/{id}/pay` | Record payment, settle the order |
| `POST` | `/api/invoices/{id}/void` | Void an issued invoice, cancel the order |

`GET /up` is the health check.

## Examples

### Create an order

```bash
curl -s -X POST http://localhost:8000/api/orders \
  -H 'Content-Type: application/json' \
  -d '{
        "customer_id": 1,
        "items": [
          {"product_id": 1, "quantity": 2},
          {"product_id": 6, "quantity": 1}
        ],
        "tax_rate_basis_points": 1100,
        "notes": "Deliver by end of month."
      }'
```

```json
{
  "data": {
    "id": 25,
    "number": "ORD-2026-0025",
    "status": "draft",
    "customer_id": 1,
    "currency": "USD",
    "subtotal": "5300.00",
    "tax": "583.00",
    "total": "5883.00",
    "tax_rate_basis_points": 1100,
    "notes": "Deliver by end of month.",
    "placed_at": null,
    "created_at": "2026-12-20T08:41:19+00:00",
    "customer": {
      "id": 1,
      "name": "Rana Khoury",
      "email": "rana.khoury@cedarandco.com",
      "phone": "+961 1 336 220",
      "company": "Cedar & Co",
      "created_at": "2026-12-20T08:41:16+00:00"
    },
    "items": [
      {
        "id": 46,
        "position": 1,
        "product_id": 1,
        "description": "API integration package",
        "quantity": 2,
        "unit_price": "2500.00",
        "line_total": "5000.00"
      },
      {
        "id": 47,
        "position": 2,
        "product_id": 6,
        "description": "Developer training workshop (per seat)",
        "quantity": 1,
        "unit_price": "300.00",
        "line_total": "300.00"
      }
    ]
  }
}
```

### Place it, then invoice it

```bash
curl -s -X POST http://localhost:8000/api/orders/25/place
curl -s -X POST http://localhost:8000/api/orders/25/invoice
```

```json
{
  "data": {
    "id": 14,
    "number": "INV-2026-0014",
    "status": "issued",
    "order_id": 25,
    "customer_id": 1,
    "currency": "USD",
    "subtotal": "5300.00",
    "tax": "583.00",
    "total": "5883.00",
    "issued_at": "2026-12-20T08:41:19+00:00",
    "due_at": "2027-01-19T08:41:19+00:00",
    "paid_at": null,
    "voided_at": null,
    "customer": {
      "id": 1,
      "name": "Rana Khoury",
      "email": "rana.khoury@cedarandco.com",
      "phone": "+961 1 336 220",
      "company": "Cedar & Co",
      "created_at": "2026-12-20T08:41:16+00:00"
    }
  }
}
```

### A refused action

Invoicing the same order twice is a conflict, not a validation error:

```bash
curl -s -X POST http://localhost:8000/api/orders/25/invoice
```

```json
{"message":"Order ORD-2026-0025 already has an invoice.","error":"order_already_invoiced"}
```

The other 409 codes are `invalid_status_transition`, `order_has_open_invoice`, and `currency_mismatch` (422). Validation failures return the standard Laravel shape:

```json
{"message":"The items field is required.","errors":{"items":["The items field is required."]}}
```

## Design decisions

**Money is integer minor units.** Every amount is stored as `*_cents` (`unsignedBigInteger`) and handled by a small `Money` value object in `app/Support/Money.php`. It parses decimal strings, adds, multiplies by quantity, and applies rates, all in integers. No float touches a price. Tax is stored as basis points (1100 = 11%), so the rate itself is an integer too. Rounding is half up and happens once, at the tax line, which is the rule most tax authorities use for invoice-level rounding.

**Status transitions live in the enums.** `OrderStatus` and `InvoiceStatus` each declare their own `allowedTransitions()`. The actions ask the enum whether a move is legal, so the state machine has exactly one definition, and an illegal move returns 409 with the current and requested state in the message.

**Write flows are actions, reads are controllers.** `app/Actions` holds one class per state change (`CreateOrder`, `PlaceOrder`, `CancelOrder`, `IssueInvoice`, `RecordInvoicePayment`, `VoidInvoice`). Each is a single `handle()` method wrapped in `DB::transaction()` and is the only place that writes those tables. Controllers stay thin: validate, call the action, return a resource. Reads have no logic worth isolating, so they stay in the controller.

**Every write locks the row it changes.** Actions re-read the aggregate with `lockForUpdate()` inside the transaction instead of trusting the bound model, so two simultaneous requests cannot both pass a status check. On top of that, `invoices.order_id` is unique: even if the application logic were wrong, MySQL refuses a second invoice for the same order.

**Invoices are snapshots.** Issuing an invoice copies the order's subtotal, tax and total onto the invoice row. Editing a product price later cannot rewrite a document that has already been sent.

**Order lines are snapshots too.** `order_items` stores the description, unit price and currency at the time of the order, next to the `product_id`. Deleting a product nulls the reference and leaves the line intact.

**One invoice per order, and voiding cancels the order.** This is the main tradeoff in the design. A real billing system lets you void an invoice and re-invoice the same order. I chose the version where the unique index gives a hard guarantee against double invoicing, and voiding therefore withdraws the sale and cancels the order. The alternative is on the "next" list below.

**Document numbers are gap-free per year.** `ORD-2026-0025` and `INV-2026-0014` come from `NumberGenerator`, which locks a row in `number_sequences` for the duration of the transaction. `sprintf` padding keeps the numbers sortable.

**Validation lives in form requests.** `StoreOrderRequest` requires at least one line, distinct products per order, quantities between 1 and 1000, and uses an `exists` rule constrained to active products, so an inactive product is a 422 rather than a 500.

**Strict models outside production.** `Model::shouldBeStrict()` is on whenever the app is not in production, so lazy loading and missing attributes throw during development and in the test suite instead of quietly issuing N+1 queries.

**No authentication in this slice.** The API is open because the point of the project is the order and invoice domain. Adding Sanctum plus per-customer policies is the first item under "next".

**Tests run on SQLite locally, MySQL in CI.** The suite uses `:memory:` SQLite for speed, and the GitHub Actions workflow runs the same suite against MySQL 8.4 as well. The schema sticks to portable column types so both are honest targets.

## Tests

```bash
composer test          # or: php artisan test
```

```
   PASS  Tests\Feature\CustomerTest
   PASS  Tests\Feature\InvoiceTest
   PASS  Tests\Feature\OrderTest
   PASS  Tests\Unit\MoneyTest

  Tests:    26 passed (109 assertions)
  Duration: 0.47s
```

The feature tests go through the HTTP layer with `RefreshDatabase`, so they exercise routing, form requests, actions, resources and the database together. They cover the happy paths (create, place, invoice, pay), the failure paths (inactive product, duplicate line, empty order, invoicing a draft, invoicing twice, paying twice, cancelling an order with an open invoice), and a JSON 404. `MoneyTest` covers parsing, integer arithmetic, rounding and currency mismatch.

## Layout

```
app/
  Actions/            one class per write flow, transactional
  Enums/              OrderStatus, InvoiceStatus and their transitions
  Exceptions/         DomainException and the 409 cases it renders
  Http/Controllers/Api
  Http/Requests/      validation
  Http/Resources/     JSON shape
  Models/
  Services/           NumberGenerator
  Support/Money.php
database/
  factories/  migrations/  seeders/
docker/               entrypoint and seed-once script
tests/Feature  tests/Unit
```

## What I would do next

1. **Re-invoicing.** Allow several invoices per order with at most one active, so a voided invoice does not cancel the sale. That means dropping the unique index and enforcing "one active invoice" inside the locked transaction.
2. **Authentication and authorization.** Sanctum tokens, a `Customer` policy so a customer only sees their own orders, and an admin scope for staff.
3. **Idempotency keys** on `POST` endpoints, so a retried request cannot create a second order or invoice.
4. **Partial payments and credit notes.** `payments` as their own table with amounts and dates, and an invoice balance instead of a single paid flag.
5. **OpenAPI spec** generated from the routes, plus a Postman or `.http` collection.
6. **PDF invoices** rendered from a Blade template, queued as a job and mailed to the customer.
7. **Multi-currency properly.** A currency table with minor-unit scale (JPY has zero decimals), and an explicit exchange-rate policy for reporting.
8. **Audit trail.** An append-only `events` table written by the actions, so every status change has a who and a why.
9. **A production image.** `php-fpm` behind nginx, config and route caching at build time, `--no-dev` dependencies, health check wired to `/up`.
10. **Static analysis.** PHPStan or Larastan at level 8 in CI, and mutation testing on the money code.

## License

MIT.
