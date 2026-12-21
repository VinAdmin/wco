# Базовый контроллер (класс Controller)

Класс `Controller` (`kernel/Controller.php`) — базовый контроллер приложения. Наследуется от `View` (а значит, имеет доступ к свойствам и методам `Heder`/`View`) и предоставляет методы для получения и фильтрации входных данных запросов.

## Фильтрация значения: `FilteringFields()`

Обрезает пробелы и удаляет HTML/PHP-теги из значения.

```php
protected function FilteringFields($filter, ?string $allowed = null) {
    $filter = trim((string) $filter);
    $filter = strip_tags($filter, $allowed);
    return $filter;
}
```

| Параметр | Тип | Описание |
|---|---|---|
| `$filter` | mixed | Исходное значение для фильтрации. `null` безопасно приводится к пустой строке. |
| `$allowed` | string\|null | Разрешённые теги для `strip_tags()` (например, `'<p><a>'`). |

| Возврат | Описание |
|---|---|
| `string` | Отфильтрованная строка. |

## Получение параметра GET: `FilterInputGet()`

Читает параметр из `$_GET` через `filter_input()`, фильтрует его методом `FilteringFields()` и экранирует спецсимволы для защиты от XSS.

```php
protected function FilterInputGet($filter, $allowed = null) {
    $filter = filter_input(INPUT_GET, $filter);
    $filter = $this->FilteringFields($filter, $allowed);
    $filter = htmlspecialchars($filter, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    return $filter;
}
```

| Параметр | Тип | Описание |
|---|---|---|
| `$filter` | string | Имя параметра запроса GET. |
| `$allowed` | string\|null | Разрешённые теги для `strip_tags()`. |

| Возврат | Описание |
|---|---|
| `string` | Значение параметра после фильтрации и HTML-экранирования. Если параметр отсутствует, возвращается пустая строка. |

> **Примечание:** из-за `htmlspecialchars()` разрешённые через `$allowed` теги также будут экранированы. Для безопасного вывода «сырого» HTML с разрешёнными тегами используйте отдельную обработку/санитизацию.

## Получение параметра POST: `FilterInputPost()`

Читает параметр из `$_POST` через `filter_input()`, фильтрует его методом `FilteringFields()` и экранирует спецсимволы для защиты от XSS.

```php
protected function FilterInputPost($filter, ?string $allowed = null) {
    $filter = filter_input(INPUT_POST, $filter);
    $filter = $this->FilteringFields($filter, $allowed);
    $filter = htmlspecialchars($filter, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    return $filter;
}
```

| Параметр | Тип | Описание |
|---|---|---|
| `$filter` | string | Имя параметра запроса POST. |
| `$allowed` | string\|null | Разрешённые теги для `strip_tags()`. |

| Возврат | Описание |
|---|---|
| `string` | Значение параметра после фильтрации и HTML-экранирования. Если параметр отсутствует, возвращается пустая строка. |

> **Примечание:** из-за `htmlspecialchars()` разрешённые через `$allowed` теги также будут экранированы. Для безопасного вывода «сырого» HTML с разрешёнными тегами используйте отдельную обработку/санитизацию.

## Пример использования

```php
class SiteController extends \wco\kernel\Controller
{
    public function actionIndex()
    {
        $page = $this->FilterInputGet('page');
        $name = $this->FilterInputPost('name');

        // $page и $name — строки без HTML-тегов и лишних пробелов
    }
}
```

> **Примечание:** `FilterInputGet()` и `FilterInputPost()` экранируют результат через `htmlspecialchars()` для защиты от XSS. Из-за этого разрешённые через `$allowed` теги также будут выведены как текст; для безопасного вывода «сырого» HTML с разрешёнными тегами используйте отдельную обработку/санитизацию.
