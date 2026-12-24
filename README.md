# Бэкенд-сервис туризма и событий

Symfony 8.2 сервис для планирования поездок на мероприятия, сбора заявок на групповой трансфер и оформления бронирований.

## Стек

- PHP 8.4+ (образ Docker: `php:8.5-fpm-alpine`)
- Symfony 8.2 (`framework-bundle`, `http-client`, `messenger`, `serializer`, `validator`, `uid`, `console`)
- Doctrine ORM 3.8 и Doctrine Migrations 4.0
- NelmioApiDocBundle 5.14 (OpenAPI 3.0.0)
- MySQL 8.0 (`tourism_db`)
- Redis 7
- Nginx (`stable-alpine`)
- PHPUnit 13.5

## Архитектура

Проект построен по гексагональной архитектуре (Ports and Adapters), описанной в [docs/architecture.md](docs/architecture.md). Код в `src/` разделён на три слоя:

- `src/Application/`: доменные модели, доменные сервисы, исключения, выходные порты и сценарии использования (UseCase). Этот слой не зависит от Symfony и Doctrine.
- `src/Infrastructure/`: ORM-сущности и репозитории Doctrine, а также общий HTTP-шлюз (`SymfonyHttpGateway`).
- `src/Presentation/`: REST-контроллеры, обработчики исключений и заголовков кэширования, помощник работы с cookie сессии и консольные команды.

В проекте два контекста:

- `Common`: проверка состояния сервиса (`GET /api/v1/health`) и общий HTTP-шлюз (`src/Infrastructure/Common/Gateway/`).
- `Events`: каталог мероприятий, расчёт маршрутов, заявки на групповой трансфер и бронирования (`src/*/Events/`).

## Схема базы данных

Миграции находятся в `src/Migrations/`:

- `Version20261223000001`: создаёт 10 основных таблиц.
- `Version20261224000001`: обновляет `events` (`image_url`, `suggested_origin`) и `carrier_services` (`min_passengers`, `estimated_price`, `decision_by`).

Таблицы каталога (заполняются командой `app:seed`):

- `events`: активный каталог мероприятий в порядке показа на главной (`sort_order`).
- `fares`: стоимость проезда туда и обратно на одного человека по паре `(origin, destination)`.
- `city_routes`: вид транспорта, терминал, длительность, разница часовых поясов, время пересадки и посадки, рейсы туда (`departures`), вложенные обратные рейсы по числу ночей (`returns`) и отели (`hotels`).
- `airport_connections`: время автобуса до аэропорта Кольцово для города отправления.
- `nevyansk_bus_durations`: длительность автобуса при выезде из Невьянска.
- `venue_transfers`: переопределение времени пути от терминала до площадки для конкретного `event_id`.
- `transfer_stops`: остановки группового трансфера, длительности пути и исходное число пассажиров.

Транзакционные таблицы:

- `transfer_requests`: активные заявки на групповой трансфер с уникальным ключом `(session_id, event_id, event_date)`.
- `carrier_services`: решение перевозчика (`collecting`, `confirmed`, `declined`), тариф `price`, задержка `delay` и параметры сбора (`min_passengers`, `estimated_price`, `decision_by`) по ключу `(event_id, event_date)`.
- `bookings`: снимки оформленных поездок (`event_snapshot`, `plan_snapshot`, `budget`) по `booking_id` с привязкой к `session_id`.

## HTTP API

Контроллеры событий подключены с префиксом `/api` в `config/routes.yaml`. Healthcheck подключён с префиксом `/api/v1`.

### Эндпоинты

| Метод | Путь | Контроллер | Назначение |
| --- | --- | --- | --- |
| `GET` | `/api/v1/health` | `HealthCheckController` | Проверка состояния сервиса |
| `GET` | `/api/main` | `GetMainController` | Подборка «Яркие события» для главной страницы |
| `GET` | `/api/events` | `SearchEventsController` | Поиск мероприятий с расчётом маршрута и цены (`origin`, `destination`, `departureFrom`, `returnBy`, `people`, `budget`, `query`, `hasTicket`, `format`) |
| `GET` | `/api/events/{eventId}` | `GetEventController` | Карточка мероприятия, варианты маршрута, трансфер или просмотр бронирования (`bookingId`) |
| `PUT` | `/api/events/{eventId}/transfer-request` | `PutTransferRequestController` | Создание или замена заявки на групповой трансфер (`city`, `people`) |
| `DELETE` | `/api/events/{eventId}/transfer-request` | `DeleteTransferRequestController` | Отзыв заявки текущей сессии |
| `GET` | `/api/trips` | `GetTripsController` | Список бронирований и заявок текущей сессии |
| `POST` | `/api/trips` | `CreateBookingController` | Оформление поездки (`eventId`, `origin`, `people`, `budget`, `hasTicket`, `options`) |
| `GET` | `/api/doc` | `SwaggerUiController` | Интерфейс Swagger UI |
| `GET` | `/api/doc.json` | `nelmio_api_doc.controller.swagger` | Спецификация OpenAPI 3.0.0 в JSON |

Обложки, указанные в `imageUrl` (например, `/api/images/dora.webp`), раздаются Nginx из каталога `public/api/images/`.

### Сессия и формат ответов

- Для анонимной сессии используется cookie `tutu_session` (`HttpOnly`, `Path=/api`, `SameSite=Lax`, `Max-Age=2592000`). Сервер выдаёт её при первом успешном `PUT /api/events/{eventId}/transfer-request` или `POST /api/trips`.
- Все ответы `/api/*` (кроме `/api/v1/health`) содержат заголовок `Cache-Control: no-store`.
- Успешный ответ возвращает HTTP 200 и JSON `{ "status": "success", "message": null, "result": ... }`.
- Ошибки возвращают HTTP 400 (`"bad-request"`), 404 (`"not-found"`) или 500 (`"error"`) с полями `errors` и `result: null`.

## Запуск в Docker

Запуск контейнеров:

```bash
docker compose up -d --build
```

Порты по умолчанию (настраиваются через `.env`):

- Nginx: `18000` -> `80`
- MySQL: `12306` -> `3306` (`DB_PORT`)
- Redis: `16379` -> `6379` (`REDIS_PORT`)

Установка зависимостей, применение миграций и заполнение каталога:

```bash
docker compose exec php composer install
docker compose exec php php bin/console doctrine:migrations:migrate --no-interaction
docker compose exec php php bin/console app:seed
```

Права доступа при деплое: контейнер `php` работает от пользователя `UID=1000` (`appuser`). Каталоги `var/` и `vendor/` должны быть доступны на запись пользователю `1000:1000`.

## Консольные команды

Идемпотентное заполнение и обновление каталога (сохраняет `bookings`, `transfer_requests` и текущие решения перевозчика):

```bash
docker compose exec php php bin/console app:seed
```

Управление решением перевозчика и задержкой окончания мероприятия:

```bash
docker compose exec php php bin/console app:carrier:set-service nba-all-star confirmed --price=900 --delay=0
docker compose exec php php bin/console app:carrier:set-service nba-all-star declined
docker compose exec php php bin/console app:carrier:set-service nba-all-star collecting
```

Выгрузка OpenAPI-спецификации в JSON:

```bash
docker compose exec php php bin/console nelmio:apidoc:dump --format=json
```

## Проверки и тесты

Запуск проверок контейнера, конфигурации, схемы БД и тестов внутри контейнера `php`:

```bash
docker compose exec php php bin/console lint:container
docker compose exec php php bin/console lint:yaml config/
docker compose exec php php bin/console doctrine:schema:validate
docker compose exec php php bin/phpunit
```

Юнит-тесты в `tests/Unit/Application/Events/EventsApiUseCasesTest.php` используют `InMemoryEventsStorage` и проверяют все сценарии использования без подключения к БД.
