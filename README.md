# Admin Polls — Система управления публичными опросами (Вариант 1)

## Параметры варианта 1
- **Код короткой ссылки:** 8 символов, `[a-z0-9]`
- **Часовой пояс отображения и фильтров:** `Asia/Almaty` (в БД хранится UTC)
- **Порог подозрительного прохождения:** 2 секунды на вопрос
- **Дополнительная функция (A):** Условный показ вопроса (зависимость от выбранного варианта в предыдущем вопросе типа `single`)

## Учётные записи по умолчанию
- **Администратор:** логин `admin`, пароль `toor`
- **Аналитик:** логин `analyst`, пароль `an@lyst-2026`

## Установка и запуск

```bash
composer install
cp .env.example .env
php artisan key:generate
```

Настройте подключение к MySQL 8 в `.env` (`DB_DATABASE=admin_polls`, `DB_USERNAME`, `DB_PASSWORD`), затем выполните миграции и сидирование:

```bash
php artisan migrate:fresh --seed
```

Запуск сервера разработки:

```bash
php artisan serve
```

## Запуск тестов

Создайте отдельную тестовую базу данных `admin_polls_test` (указана в `phpunit.xml`) и выполните:

```bash
php artisan test
```

## Генерация тестовых ответов и дамп БД

```bash
php artisan polls:fake-responses 1 50000
mysqldump -u root -p admin_polls > db-dump.sql
```
