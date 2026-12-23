# Технологический стек проекта «От заказа до рассвета»

## 1. Backend

* **PHP 8.4+** (в Docker-образе `php:8.5-fpm-alpine`). Строгая типизация (`declare(strict_types=1)`), backed enums, `readonly`-классы для DTO и Value Objects.
* **Symfony 8.2** (`framework-bundle`, `console`, `dotenv`, `http-client`, `messenger`, `property-access`, `property-info`, `runtime`, `serializer`, `uid`, `validator`, `yaml`, `twig-bundle`, `asset`).
  * `#[MapRequestPayload]` и `#[MapQueryString]` для десериализации и валидации входных данных.
  * `#[AsEventListener]` (`ApiExceptionListener`) для централизованного преобразования исключений в JSON.
  * `#[AsCommand]` для консольных команд (`app:seed-tours`).
* **Doctrine ORM 3.8** (`doctrine/doctrine-bundle` ^3.4) и **Doctrine Migrations 4.0** (`doctrine/doctrine-migrations-bundle` ^4.0) — маппинг через PHP-атрибуты, версионированные SQL-миграции.
* **NelmioApiDocBundle 5.14** (`nelmio/api-doc-bundle`, `zircote/swagger-php`) — автоматическая генерация OpenAPI 3.0 спецификации (`/api/doc.json`) и Swagger UI (`/api/doc`) по атрибутам `#[OA\...]`.
* **PHPUnit 13.5** — модульные тесты слоя `Application` без зависимости от БД и HTTP.

## 2. База данных и кэш

* **MySQL 8.0** (`tourism_db`) — основное реляционное хранилище в 3НФ (`users`, `cities`, `tours`, `pickup_points`, `tour_included_services`, `tour_days`, `tour_activities`, `tour_packing_items`, `tour_reviews`, `trip_orders`, `participants`). JSON-колонки используются для координат трассы (`route_polyline`), галереи (`gallery_urls`), опций конструктора (`extra_options`, `selected_options`) и выпущенных билетов (`tickets`).
* **Redis 7** (`redis:7-alpine`) — сервис кэширования и временного хранения состояния.

## 3. Frontend

* **Vue 3** (`vue` ^3.5.13, Composition API с `<script setup>`) — одностраничное приложение (SPA).
* **Vite 6** (`vite` ^6.0.7, `@vitejs/plugin-vue` ^5.2.1) — сборка бандла и dev-сервер с проксированием `/api` и `/webhooks`.
* **Tailwind CSS 3** (`tailwindcss` ^3.4.17, `postcss`, `autoprefixer`) — стилизация интерфейса с кастомной палитрой (`cream`, `wine`) и шрифтом **Onest** (Google Fonts).
* **Yandex Maps JS API 2.1** — интерактивные карты:
  * отображение каталога туров с кластеризацией (`ymaps.Clusterer`);
  * построение маршрута заказа по дорогам (`ymaps.multiRouter.MultiRoute` с fallback на `ymaps.Polyline`) с отметками старта, финиша и точек посадки;
  * выбор произвольного города посадки на карте с прямым и обратным геокодированием (`ymaps.geocode`).

## 4. Инфраструктура и деплой

* **Docker Compose** — единый стек сервисов в корневом `docker-compose.yml`:
  * `nginx` (`nginx:stable-alpine`, порт `18001:80`) — единая точка входа: проксирует `/` на `frontend`, а `/api`, `/webhooks`, `/bundles` — в Symfony (`php:9000`);
  * `php` (`php:8.5-fpm-alpine` + `pdo_mysql`, `redis`, `xml`, `dom`, `composer`);
  * `frontend` (multi-stage сборка: `node:22-alpine` -> `nginx:stable-alpine`, порт `15173:80`);
  * `database` (`mysql:8.0`, порт `13306:3306`);
  * `redis` (`redis:7-alpine`, порт `15379:6379`).
