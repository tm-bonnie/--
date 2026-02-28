# Elegance — вход и регистрация (Night Space)

## Подключение базы данных

1. Запустите **OSPanel** и включите модули **MySQL** и **PHP**.
2. Создайте базу и таблицу одним из способов.

### Вариант А: через phpMyAdmin

- Откройте phpMyAdmin (из панели OSPanel).
- Создайте базу данных `elegance` (если её нет).
- Выберите базу `elegance` → вкладка «SQL» → вставьте содержимое файла `schema.sql` → выполните.

### Вариант Б: через консоль MySQL

В папке OSPanel найдите `mysql\bin\mysql.exe` и выполните (подставьте свой путь к OSPanel):

```bash
mysql -u root -p -e "CREATE DATABASE IF NOT EXISTS elegance;"
mysql -u root -p elegance < c:\OSPanel\home\www\schema.sql
```

Пароль по умолчанию в OSPanel часто пустой (просто Enter).

## Настройка подключения

Файл `config.php`:

- `DB_HOST` — `127.0.0.1`
- `DB_USER` — `root`
- `DB_PASS` — пароль MySQL (пустая строка, если без пароля)
- `DB_NAME` — `elegance`
- `DB_PORT` — `3306` (или порт из настроек MySQL в OSPanel)

## Запуск

Через OSPanel: домен/папка проекта, например `http://www` или `http://localhost`, в зависимости от настроек доменов в OSPanel.

Проверка: откройте в браузере главную страницу — должны отображаться форма входа и форма регистрации в стиле Night Space.
