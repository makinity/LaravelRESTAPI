# Laravel REST API (Envato Tuts+ Reference)

Reference implementation of the Envato Tuts+ course **“How to Build a REST API With Laravel”** on Laravel 12. The app exposes a JSON-only, versioned API at `/api/v1` with Sanctum personal access tokens and token abilities.

## Features
- Laravel 12 + Sanctum token auth (`posts:read`, `posts:write`)
- JSON-only responses with API Resources (no Blade views)
- Versioned routes `/api/v1` with filtering, sorting, pagination, and relationship includes
- Post CRUD plus bulk insert endpoint
- Seed data for quick testing (`author@example.com` / `password`)
- Pest feature tests for the HTTP layer

## Requirements
- PHP 8.2+, Composer
- MySQL database (`DB_DATABASE=laravel12_api_ref`)
- Node/Vite are not required for the API, but the scaffold remains available

## Setup
1) Install dependencies  
`composer install`

2) Environment  
Copy `.env.example` to `.env` and set your MySQL credentials (defaults target `laravel12_api_ref` on 127.0.0.1).

3) App key & database  
```
php artisan key:generate
php artisan migrate --seed
```

4) Run the test suite (uses in-memory SQLite)  
`php artisan test`

Base URL (Herd): `http://rest-api.test`

## Authentication
- Seeded user: `author@example.com` / `password`
- Request a token (default abilities: `posts:read` and `posts:write`):
```
curl -X POST http://rest-api.test/api/v1/auth/token \
  -H "Accept: application/json" \
  -d "email=author@example.com" \
  -d "password=password" \
  -d "device_name=cli"
```
Use the returned Bearer token on all protected endpoints.

## Endpoints (all JSON)
| Method | Path | Ability | Description |
| --- | --- | --- | --- |
| POST | `/api/v1/auth/token` | public | Issue Sanctum token |
| GET | `/api/v1/posts` | `posts:read` | List posts (filters/sort/pagination/includes) |
| GET | `/api/v1/posts/{slug}` | `posts:read` | Show a post |
| POST | `/api/v1/posts` | `posts:write` | Create a post |
| POST | `/api/v1/posts/bulk` | `posts:write` | Bulk insert posts |
| PATCH | `/api/v1/posts/{slug}` | `posts:write` | Update a post |
| DELETE | `/api/v1/posts/{slug}` | `posts:write` | Delete a post |

## Query options
- Filtering: `filter[search]=laravel`, `filter[category]=laravel` (slug or id), `filter[user]=1`
- Sorting: `sort=-published_at,title` (`-` = desc; defaults to `-published_at,-created_at`)
- Pagination: `per_page=10` (1–100), `page=1`
- Includes: `include=user,category`

## Examples
Fetch posts with filters and includes:
```
curl "http://rest-api.test/api/v1/posts?filter[category]=laravel&filter[search]=api&include=user,category&per_page=5" \
  -H "Authorization: Bearer YOUR_TOKEN"
```

Create a post:
```
curl -X POST http://rest-api.test/api/v1/posts?include=user,category \
  -H "Authorization: Bearer YOUR_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{
    "title": "API From Scratch",
    "excerpt": "Building a JSON API",
    "body": "Content goes here...",
    "category_id": 1,
    "published_at": "2026-01-06T12:00:00Z"
  }'
```

Bulk insert:
```
curl -X POST http://rest-api.test/api/v1/posts/bulk \
  -H "Authorization: Bearer YOUR_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{
    "posts": [
      { "title": "First Bulk", "body": "Body", "category_id": 1 },
      { "title": "Second Bulk", "body": "Body", "category_id": 2 }
    ]
  }'
```

## Project layout
- Controllers: `app/Http/Controllers/Api/V1`
- Requests: `app/Http/Requests`
- Resources: `app/Http/Resources`
- Models: `app/Models`
- Routes: `routes/api.php`
- Tests: `tests/Feature/PostApiTest.php`

## Notes
- All responses are JSON; HTML rendering is not used.
- Route-model binding uses the post `slug`.
- Tokens must carry the correct ability: `posts:read` for GET, `posts:write` for mutations.
