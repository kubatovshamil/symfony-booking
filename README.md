# Бронь — сервис бронирования переговорных на Symfony

[![Tests](https://github.com/kubatovshamil/symfony-booking/actions/workflows/tests.yml/badge.svg)](https://github.com/kubatovshamil/symfony-booking/actions/workflows/tests.yml)

Небольшой, но полноценный сервис бронирования переговорных: каталог комнат, проверка занятости, брони с бизнес-правилами, личный кабинет, админка и JSON API. Проект сделан как портфолио: упор на доменную логику, тесты и аккуратную архитектуру.

**Стек:** PHP 8.4+, Symfony 8.1, Doctrine ORM 3, SQLite (переключается на PostgreSQL), Redis-кэш, Security, Messenger, Mailer, Twig, PHPUnit, PHPStan, Docker, GitHub Actions.

<p align="center">
  <img src="docs/screenshots/home.png" alt="Главная страница сервиса бронирования" width="900">
</p>

| Комната и слоты | Админка |
| --- | --- |
| ![Комната](docs/screenshots/room.png) | ![Админка](docs/screenshots/admin-bookings.png) |

## Что демонстрирует проект

- **Доменная модель:** `TimeSlot` как value object, проверка пересечений по полуинтервалу `[start, end)`.
- **Бизнес-правила в одном месте:** `BookingManager` — единственная точка создания/подтверждения/отмены брони.
- **События:** `BookingCreatedEvent`, `BookingConfirmedEvent`, `BookingCancelledEvent` и слушатели.
- **Messenger и очередь:** подтверждение отправляется письмом асинхронно через Doctrine transport.
- **Security:** form login для веб-интерфейса, HTTP Basic для API, роли `ROLE_USER` / `ROLE_ADMIN`.
- **Валидация:** Symfony Form + DTO, `#[MapRequestPayload]` для JSON API.
- **Redis-кэш:** доступность комнаты кэшируется на 5 минут, список комнат API — на 10 минут; события брони и изменения комнат инвалидируют кэш.
- **Тесты:** 31 тест — unit для домена и функциональные сценарии через HTTP, включая инвалидацию кэша.
- **Статический анализ:** PHPStan level 6 + phpstan-symfony + phpstan-doctrine.
- **Единый стиль:** PHP-CS-Fixer с правилами `@Symfony`.

## Бизнес-правила

1. Бронировать можно только с 09:00 до 20:00 и только в пределах одного дня.
2. Длительность — от 30 минут до 4 часов, старт не раньше чем через 15 минут.
3. Нельзя создать бронь, пересекающуюся с активной (`pending` или `confirmed`); отменённые не мешают.
4. Пользователь может отменить свою бронь не позднее чем за час до начала; администратор — без ограничения по времени.
5. Подтвердить можно только бронь в статусе `pending`.
6. Пересечения проверяются в `BookingRepository` на уровне SQL, а не в памяти.

## Функциональность

### Веб
- Главная и каталог активных комнат.
- Карточка комнаты: описание, вместимость, цена, часовая сетка занятости на выбранную дату.
- Форма бронирования (дата, начало, конец, цель встречи) с валидацией.
- Регистрация, вход, выход.
- Личный кабинет: свои брони и отмена.
- Админка: дашборд, CRUD комнат, скрытие/включение, подтверждение и отмена броней.

### API
- `GET /api/rooms` — активные комнаты.
- `GET /api/rooms/{slug}/availability?date=YYYY-MM-DD` — слоты на день.
- `GET /api/bookings` — свои брони (нужна авторизация).
- `POST /api/bookings` — создание брони (JSON, HTTP Basic).
- Ошибки валидации и бизнес-правил возвращаются как `422` с понятным сообщением.

## Архитектура: что смотреть в коде

| Файл | Зачем |
| --- | --- |
| `src/Domain/TimeSlot.php` | Value object: длительность, пересечения, рабочие часы |
| `src/Domain/BookingManager.php` | Все правила создания, подтверждения и отмены |
| `src/Domain/AvailabilityService.php` | Часовая сетка доступности и её Redis-кэш |
| `src/Cache/RoomCache.php` | Кэш публичного списка комнат для API |
| `src/EventListener/InvalidateAvailabilityCache.php` | Сброс кэша при создании/отмене брони |
| `src/Repository/BookingRepository.php` | Поиск пересечений и выборки для админки |
| `src/EventListener/DispatchBookingConfirmation.php` | Событие → сообщение в Messenger |
| `src/MessageHandler/SendBookingConfirmationHandler.php` | Асинхронная отправка письма |
| `src/Controller/Api/BookingController.php` | `#[MapRequestPayload]`, JSON API, коды ответов |
| `src/Controller/Admin/BookingController.php` | Подтверждение и отмена с CSRF |
| `tests/Unit/TimeSlotTest.php` | Граничные случаи пересечений |
| `tests/Functional/BookingFlowTest.php` | Сквозные сценарии бронирования и письма |

## Быстрый старт

Требуется PHP 8.4+ и Composer. По умолчанию используется SQLite — отдельная БД не нужна.

```bash
composer install
mkdir -p var
php bin/console doctrine:migrations:migrate --no-interaction
php bin/console app:seed-demo --no-interaction
php bin/console messenger:setup-transports
php -S 127.0.0.1:8000 -t public
```

Альтернатива с фикстурами:

```bash
php bin/console doctrine:fixtures:load --no-interaction
```

Приложение откроется на `http://127.0.0.1:8000`.

Для асинхронной отправки писем:

```bash
php bin/console messenger:consume async -vv
```

В dev-режиме `MAILER_DSN=null://null`, поэтому письма не уходят наружу. Для проверки используйте Mailpit из Docker или поменяйте DSN.

### Демо-доступ

| Роль | Email | Пароль |
| --- | --- | --- |
| Администратор | `admin@booking.test` | `password` |
| Пользователь | `user@booking.test` | `password` |

## Docker

```bash
docker compose up --build
```

Сервис будет доступен на `http://localhost:8081`, Mailpit — на `http://localhost:8025`, Redis работает внутри сети Compose. Миграции и демо-данные применяются автоматически при старте.

Очередь писем и Redis в контейнере:

```bash
docker compose exec app php bin/console messenger:consume async -vv
docker compose exec redis redis-cli
```

## Тесты и качество кода

```bash
php bin/phpunit                 # 31 тест
composer lint                   # PHP-CS-Fixer, только проверка
composer stan                   # PHPStan level 6
composer cs-fix                 # автоисправление стиля
```

CI на GitHub Actions прогоняет тесты, стиль и статический анализ на каждый push и pull request.

## API

```bash
# Комнаты
curl 'http://127.0.0.1:8000/api/rooms'

# Доступность на дату
curl 'http://127.0.0.1:8000/api/rooms/aurora/availability?date=2026-12-04'

# Создание брони (HTTP Basic)
curl -u user@booking.test:password \
  -H 'Content-Type: application/json' \
  -d '{
        "room": "aurora",
        "startsAt": "2026-12-04 10:00",
        "endsAt": "2026-12-04 11:30",
        "purpose": "Планёрка команды"
      }' \
  'http://127.0.0.1:8000/api/bookings'
```

Пример ответа на создание брони (`201 Created`):

```json
{
  "id": 12,
  "reference": "BK-20261203-A1B2",
  "room": {"id": 1, "name": "Aurora", "slug": "aurora"},
  "user": {"name": "Анна Смирнова", "email": "user@booking.test"},
  "starts_at": "2026-12-04T10:00:00+00:00",
  "ends_at": "2026-12-04T11:30:00+00:00",
  "duration_minutes": 90,
  "purpose": "Планёрка команды",
  "status": "pending",
  "status_label": "Ожидает подтверждения",
  "created_at": "2026-12-03T18:00:00+00:00"
}
```

## Кэширование

- В **prod** `cache.app` работает через Redis (`REDIS_URL`), в dev — filesystem, в тестах — array.
- Ключ доступности: `availability.{roomId}.{YYYY-MM-DD}`, TTL 5 минут.
- Список комнат для API: `rooms.api.v1`, TTL 10 минут.
- `BookingCreatedEvent` и `BookingCancelledEvent` удаляют кэш затронутого дня.
- Изменения комнат в админке сбрасывают кэш списка комнат.
- Тест `testBookingCreationInvalidatesAvailabilityCache` проверяет, что после создания брони слот сразу становится занятым.

## Структура данных

- `user` — пользователи и администраторы (`roles`).
- `room` — переговорные, вместимость, цена, активность.
- `booking` — бронь, ссылка на комнату и пользователя, интервал, статус.
- `messenger_messages` — очередь асинхронных задач.

## Что можно улучшить дальше

- Повторяющиеся брони (RRULE) и буферы между встречами.
- Календарная интеграция (Google Calendar / ICS).
- PostgreSQL + `EXCLUDE` constraint как дополнительная защита от пересечений.
- API Platform и OpenAPI-документация.
- Уведомления администратору в Telegram/Slack.

---

Проект учебный: оплата и внешние календари не подключены, письма в dev-режиме не уходят реальным адресатам.
