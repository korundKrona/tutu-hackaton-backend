# Архитектура проекта (Backend — Symfony)

Проект построен по принципам **гексагональной архитектуры (Ports & Adapters)** с разделением на 3 верхнеуровневых слоя (`Application`, `Infrastructure`, `Presentation`) и общим переиспользуемым ядром **`Common`** внутри каждого слоя.

## Главное правило зависимостей

```text
Presentation  ──▶  Application  ◀──  Infrastructure
```

Слой `Application` полностью изолирован: он **не знает** про Symfony, Doctrine, Redis, HTTP-клиенты или формат ответов внешних API. Внешний мир взаимодействует с ядром только через интерфейсы (порты) и строгие DTO.

---

## Общая структура `src/`

```text
src/
├── Application/
│   └── Common/
│       ├── Domain/
│       │   ├── Enum/
│       │   ├── Model/
│       │   ├── Service/
│       │   └── ValueObject/
│       ├── DTO/
│       ├── Exception/
│       ├── Port/
│       │   ├── Inbound/
│       │   └── Outbound/
│       └── UseCase/
├── Infrastructure/
│   └── Common/
│       ├── DataProvider/
│       │   ├── Doctrine/
│       │   ├── Http/
│       │   └── InMemory/
│       ├── ExternalApi/
│       ├── Gateway/
│       │   ├── Contract/
│       │   │   └── ApiGatewayInterface.php
│       │   ├── Exception/
│       │   │   └── GatewayException.php
│       │   └── Http/
│       │       └── SymfonyHttpGateway.php
│       └── Persistence/
│           ├── Doctrine/
│           │   ├── Entity/
│           │   ├── Mapping/
│           │   └── Repository/
│           └── Redis/
├── Presentation/
│   └── Common/
│       ├── Console/
│       └── Http/
│           ├── Rest/
│           │   └── HealthCheckController.php
│           └── Webhook/
├── Kernel.php
└── Migrations/
```

---

## 1. `src/Application/` — Замкнутое ядро бизнес-логики

Содержит бизнес-правила, сущности, сценарии использования и контракты (порты). Внутри не должно быть зависимостей от фреймворка, БД или сети.

* **`src/Application/Common/`** — общее ядро, переиспользуемое всеми модулями проекта.
  * **`Domain/`** — бизнес-модель и правила предметной области:
    * **`Enum/`** — перечисления со строгими типами (`LocationType`, `BookingMechanics`, `TripStatus`, `PaymentType` и др.).
    * **`Model/`** — чистые PHP-сущности без ORM-аннотаций и атрибутов Doctrine (`Location`, `Offer`, `Trip`, `BookingOrder`, `PaymentTransaction` и др.).
    * **`Service/`** — доменные сервисы для бизнес-логики, которая затрагивает сразу несколько сущностей (например, `TripBudgetCalculator`, `TripTimingValidator`). Технические утилиты и форматеры сюда не кладутся.
    * **`ValueObject/`** — неизменяемые объекты-значения (`Money`, `DateRange`, `GeoPoint`, `GroupComposition`, `TimingWarning`) вместо примитивов `array`/`float`/`string`.
  * **`DTO/`** — объекты передачи данных (входные `Command`/`Query` и выходные `ResponseDTO`), а также дефолтный `ApiResponseDTO` для контрактов с внешними API. Вся коммуникация между слоями идёт через строгие DTO, а не через сырые массивы.
  * **`Exception/`** — доменные и прикладные исключения (`LocationNotFoundException`, `TripNotFoundException` и др.).
  * **`Port/`** — контракты (интерфейсы) взаимодействия ядра с внешним миром:
    * **`Inbound/`** — входные порты (интерфейсы сценариев использования / UseCase, если модуль вызывается напрямую как библиотека).
    * **`Outbound/`** — выходные порты (репозитории, провайдеры каталога, платёжные шлюзы, диспетчеры заказов). Реализуются в слое `Infrastructure`.
  * **`UseCase/`** — сценарии использования (оркестрация доменных моделей, сервисов и портов, например: `SearchLocationsUseCase`, `AddTripItemUseCase`, `CheckoutTripUseCase`).

---

## 2. `src/Infrastructure/` — Адаптеры и работа с внешним миром

Реализует интерфейсы из `Application/Common/Port/Outbound/` и инкапсулирует всю работу с БД, кэшем, очередями и внешними HTTP API.

* **`src/Infrastructure/Common/`** — общая инфраструктура проекта:
  * **`DataProvider/`** — адаптеры чтения внешних/каталожных данных, которыми сервис **не владеет** (локации, офферы, тарифы). Позволяет переключать источник через `.env` (`APP_DATA_SOURCE`):
    * **`Doctrine/`** — чтение каталога напрямую из локальной БД MySQL.
    * **`Http/`** — получение каталога по REST API основной площадки (через `Gateway`).
    * **`InMemory/`** — предзаполненные мок-данные для локальной разработки и тестов.
  * **`ExternalApi/`** — интеграции с конкретными внешними API (например, эквайринг, погода, карты). Каждый API реализует свой порт из `Application/Common/Port/Outbound/` и при необходимости содержит `Mapper/` (антикоррупционный слой ACL) для перевода чужого JSON в наши DTO/доменные модели.
  * **`Gateway/`** — единый универсальный HTTP-транспорт (инструмент для `DataProvider/Http` и `ExternalApi`). Не содержит бизнес-логики конкретных сервисов:
    * **`Contract/ApiGatewayInterface.php`** — внутренний интерфейс HTTP-запросов (`get`, `post`, `put`, `delete`).
    * **`Exception/GatewayException.php`** — единое исключение для транспортных и HTTP-ошибок внешних API.
    * **`Http/SymfonyHttpGateway.php`** — реализация на базе `Symfony HttpClient` (base URI, Bearer-токен, таймауты, логирование ошибок). Новые API подключаются созданием именованного инстанса в `config/services.yaml`.
  * **`Persistence/`** — хранение **собственного состояния** микросервиса (данных, которыми он владеет):
    * **`Doctrine/`** — работа с MySQL 8 через Doctrine ORM:
      * **`Entity/`** — ORM-сущности с атрибутами `#[ORM\...]` и методами `toDomain()` / `updateFromDomain()`.
      * **`Mapping/`** — директория под XML/YAML-маппинги (если понадобятся вместо атрибутов).
      * **`Repository/`** — реализации репозиториев (`DoctrineBookingOrderRepository`, `DoctrinePaymentTransactionRepository`).
    * **`Redis/`** — быстрое хранение временного состояния (например, черновиков визарда `Trip` и смет по `shareToken` с TTL).

---

## 3. `src/Presentation/` — Точки входа в приложение

Принимает внешние запросы, валидирует входные параметры, вызывает `UseCase` из `Application` и форматирует ответ (JSON, HTTP-коды, вывод в консоль).

* **`src/Presentation/Common/`** — общие точки входа:
  * **`Console/`** — CLI-команды Symfony (крон-задачи, фоновые воркеры, утилиты).
  * **`Http/`** — HTTP-контроллеры:
    * **`Rest/`** — REST API эндпоинты под префиксом `/api/v1` (`HealthCheckController.php` для проверки живости сервиса и текущих драйверов из `.env`).
    * **`Webhook/`** — обработчики входящих вебхуков под префиксом `/webhooks` (от платёжных шлюзов и поставщиков).

---

## 4. Корневые файлы и папки в `src/`

* **`src/Kernel.php`** — стандартное ядро Symfony, отвечающее за загрузку бандлов и конфигурации.
* **`src/Migrations/`** — директория для миграций базы данных Doctrine.

---

## Как работать с архитектурой (шпаргалка для команды)

1. **Новая бизнес-фича:** описываешь модели/VO в `Application/Common/Domain/`, порт в `Port/Outbound/`, DTO и `UseCase`.
2. **Новый внешний API:**
   * добавляешь порт в `Application/Common/Port/Outbound/<Name>GatewayInterface.php`;
   * создаёшь реализацию в `Infrastructure/Common/ExternalApi/<Name>/<Name>ApiClient.php` (используя `ApiGatewayInterface` / `SymfonyHttpGateway`);
   * при необходимости добавляешь `<Name>Mapper.php` рядом с клиентом;
   * регистрируешь инстанс шлюза и алиас порта в `config/services.yaml` (и URL/токен в `.env`).
3. **Подмена реализации:** `Application` зависит только от интерфейсов, поэтому переключение между `in_memory`, `db` и `api` делается в `config/services.yaml` и `.env` без изменения бизнес-кода.

---

## 5. Ограниченные контексты (`<Context>`) и `Common`

По мере роста проекта предметная логика выносится из `Common` в отдельные папки контекстов во всех трёх слоях:
* `src/Application/<Context>/` — доменные модели, `DTO`, `Exception`, `Port`, `UseCase`;
* `src/Infrastructure/<Context>/` — `Entity`, `Repository`, `DataProvider`;
* `src/Presentation/<Context>/` — контроллеры и `Request` DTO.

В `Common` остаются только общие переиспользуемые элементы (например, `User`, `HealthCheckController`, единый `ApiExceptionListener`, `Gateway`).

При добавлении нового контекста `<Context>` необходимо:
1. Добавить маппинг Doctrine в `config/packages/doctrine.yaml`:
   ```yaml
   <Context>:
       type: attribute
       is_bundle: false
       dir: '%kernel.project_dir%/src/Infrastructure/<Context>/Persistence/Doctrine/Entity'
       prefix: 'App\Infrastructure\<Context>\Persistence\Doctrine\Entity'
       alias: <Context>
   ```
2. Подключить роутинг контроллеров контекста в `config/routes.yaml`:
   ```yaml
   <context>_rest_controllers:
       resource:
           path: ../src/Presentation/<Context>/Http/Rest/
           namespace: App\Presentation\<Context>\Http\Rest
       type: attribute
       prefix: /api/v1
   ```
3. Исключить `Domain/`, `DTO/`, `Exception/` и `Request/` из autowiring и привязать Outbound-порты к реализациям в `config/services.yaml`.

---

## 6. Сборка `Response` и обработка ошибок

* **Сборка ответа в `UseCase`**: выходные `Response` DTO (`final readonly class`) содержат статический метод `from(...)`. Маппинг доменной модели в `Response` выполняется внутри `UseCase`, а контроллер только передаёт `Command`/`Query` и возвращает `$this->json($response)`.
* **Тонкие контроллеры**: каждый endpoint оформляется отдельным invokable-контроллером. Входные данные валидируются и десериализуются через `#[MapRequestPayload]` и `#[MapQueryString]`. Блоки `try/catch` в контроллерах не используются.
* **Единый обработчик исключений**: `ApiExceptionListener` (`#[AsEventListener(event: KernelEvents::EXCEPTION)]`) перехватывает ошибки на путях `/api/`, преобразует `ValidationFailedException` в список `violations`, а доменные исключения (наследники `\DomainException`) — в JSON с соответствующим HTTP-кодом (`403`, `404`, `409`, `422`).
* **Документация OpenAPI**: контроллеры размечаются атрибутами `nelmio/api-doc-bundle` (`#[OA\Tag]`, `#[OA\Post]` / `#[OA\Get]`, `new Model(type: ...)`).

---

## 7. Проверка архитектуры и тестирования

* **Контейнер и маршруты**: `php bin/console lint:container`, `php bin/console debug:router`.
* **Схема БД и маппинг**: `php bin/console doctrine:migrations:migrate --no-interaction`, `php bin/console doctrine:schema:validate --skip-sync`.
* **OpenAPI**: `php bin/console nelmio:apidoc:dump --format=json`.
* **Юнит-тесты**: размещаются в `tests/Unit/Application/<Context>/UseCase/` и тестируют `UseCase` с in-memory или анонимными реализациями выходных портов без запуска БД и Symfony-контейнера.