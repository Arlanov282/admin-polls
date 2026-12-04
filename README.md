# Admin Polls — система публичных опросов (вариант 7)

Laravel 12 · PHP 8.2+ · MySQL 8. Без готовых админок и стартеров аутентификации.

Параметры варианта 7 (`config/polls.php`):

| Параметр | Значение |
|---|---|
| Код короткой ссылки | 12 символов `[a-f0-9]` |
| Часовой пояс отображения | `Asia/Bishkek` |
| Порог «подозрительного» прохождения | 2 с × количество вопросов |
| Доп. функция | G. Автозакрытие по расписанию |

## Запуск

```bash
composer install
cp .env.example .env          # на Windows: copy .env.example .env
php artisan key:generate
# создать в MySQL две базы: admin_polls и admin_polls_test (utf8mb4)
php artisan migrate:fresh --seed
php artisan serve             # или домен в Open Server Panel → папка public
```

Админ-панель: `http://<домен>/admin`

| Роль | Логин | Пароль |
|---|---|---|
| Администратор | admin | toor |
| Аналитик | analyst | an@lyst-2026 |

Сидер загружает категории и опросы из папки `media/` и создаёт по одной короткой ссылке
для каждого опроса, кроме черновиков (ссылки видны на странице «Ссылки» опроса).

## Автозакрытие по расписанию (функция G)

Команда `php artisan polls:schedule` закрывает опубликованные опросы с наступившей датой окончания
и публикует черновики с отметкой «Опубликовать автоматически», когда наступает дата начала
(если вопросы проходят проверку для публикации). В `routes/console.php` она поставлена
в планировщик Laravel на каждую минуту. Действия пишутся в журнал от имени пользователя `system`
(создаётся сидером, войти под ним нельзя).

Запуск планировщика локально:
```bash
php artisan schedule:work
```
На сервере — cron: `* * * * * cd /путь/к/проекту && php artisan schedule:run >> /dev/null 2>&1`

## Тесты

```bash
php artisan test
```
Тесты работают на отдельной базе `admin_polls_test` (см. `phpunit.xml`).

## Генерация тестовых ответов и экспорт

```bash
php artisan polls:fake-responses 1 50000
```
Затем «Ответы» → «Экспорт CSV». Выгрузка потоковая (`chunkById` по 500), работает при `memory_limit=128M`.

## REST API

```
GET /api/polls/{id}/stats
Authorization: Bearer <токен>
```
Токен создаётся на странице «API-токены» и показывается один раз. Ответы: 401 — нет/отозван токен,
404 — опрос не найден или удалён, 429 — больше 60 запросов в минуту на токен.

## Дамп и ERD

- `db-dump.sql` — `mysqldump -u root admin_polls > db-dump.sql` после `migrate:fresh --seed`
- `ERD_scheme.png` — схема БД, совпадает с миграциями

## Где что лежит

| Что | Где |
|---|---|
| Маршруты | `routes/web.php`, `routes/api.php` |
| Права ролей | `app/Policies/*` (+ `->can()` на маршрутах) |
| Валидация | `app/Http/Requests/*` |
| Бизнес-логика | `app/Services/*` |
| Журнал действий | `app/Observers/AuditObserver.php` |
| Проверки доступа к опросу (п. 5) | `app/Services/PollAccessService.php`, `app/Http/Middleware/ResolvePollAccess.php` |
| Статистика | `app/Services/PollStatsService.php`, `app/Support/Percent.php` |
