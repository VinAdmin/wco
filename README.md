# Русский:
Фреймворк оптимизации веб-кодирования.
Внимание! Проект на стадии разработки.

# English:
Web coding optimization framework
Attention! The project is under development.

### Авторизации пользоватей
Для работы с профилями необходимо в папке models создать класс User.php.
В этом классе нужно определить функцию Authorisation(), в которой будет реализован функционал авторизации.

### Маршрутизация (класс Route)
Класс `Route` (`kernel/Route.php`) обрабатывает адресную строку, определяет контроллер и экшен и запускает их. Подробная документация — в [docs/Route.md](docs/Route.md).

### Таблица записей (класс Grid)
Класс `Grid` (`kernel/Grid/Grid.php`) выводит записи из таблицы БД в виде HTML-таблицы с сортировкой по столбцам, фильтрами и пагинацией. Запрос строится через `ModelSelect`.

#### Пример
```php
use wco\kernel\Grid\Grid;

$grid = new Grid(['get' => 'id', 'action_edit' => 'edit']);
$grid->uri = 'users';
$grid->rows = 25;

// 1. Сначала объявляем столбцы
$grid->setColumn('t1.id', 'ID', 60);
$grid->setColumn('t1.name', 'Имя')->setFilter('text');

// 2. Затем выполняем выборку
$counter = new UserRepository();
$counter->select('COUNT(*)');
$counter->from();
$count = $counter->Count();

$repo = new UserRepository();
$repo->select('t1.id, t1.name');
$model = $repo->from();
$grid->FromTable($count, $model);

echo $grid->Render();
```

> **Важно:** `setColumn()` нужно вызывать до `FromTable()`. По списку объявленных столбцов строятся фильтры и проверяется сортировка из URL.

#### Свойства
| Свойство | Тип | Описание |
|---|---|---|
| `$rows` | int | Количество строк на странице (по умолчанию 25). |
| `$offset` | int | Смещение выборки. |
| `$uri` | string|null | Адрес страницы для ссылок сортировки, пагинации и действий. |

#### Методы
| Метод | Доступ | Описание |
|---|---|---|
| `__construct($options)` | public | Принимает опции `get` (имя параметра id), `action_edit`, `action_delete`, `edit`; читает GET-параметры `col` и `sort`. |
| `setColumn($column, $aliace, $width, $list)` | public | Объявляет столбец таблицы, его заголовок, ширину и список подстановки значений. Возвращает `TableProperties` (например, для `setFilter('text')`). |
| `FromTable($count, ModelSelect $model)` | public | Применяет фильтры, сортировку и LIMIT, выполняет запрос. |
| `setSort($column, $sorting)` | public | Задаёт сортировку из кода (`ASC` или `DESC`). |
| `Render($option)` | public | Возвращает HTML таблицы с пагинацией. |
| `getRows()` | public | Возвращает массив выбранных записей. |

#### Сортировка и фильтры: безопасность
- **Сортировка из URL** (`?col=<столбец>&sort=ASC|DESC`) применяется, только если `col` совпадает с одним из столбцов, объявленных через `setColumn()`, а `sort` равен `ASC` или `DESC`. Любое другое значение игнорируется, и сортировка не добавляется. Так в `ORDER BY` нельзя подставить произвольный SQL.
- **Сортировка из кода** через `setSort()` не проверяется по списку столбцов: значение задаёт разработчик, и можно сортировать по столбцу, которого нет в таблице. Не передавайте в `setSort()` данные пользователя.
- **Значения фильтров** передаются в запрос через bind-параметры PDO (`LIKE :grid_filter_N`), а не подставляются в SQL-строку.
