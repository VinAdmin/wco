# Ядро (класс WCO)

Класс `WCO` (`kernel/WCO.php`) содержит статические методы ядра: конфигурацию, генерацию URL, перенаправления, подключение CSS/JS и запуск роутера.

## Перенаправление: `WCO::Redirect()`

```php
static public function Redirect($url) {
    header('Location: ' . $url);
    exit();
}
```

Метод отправляет HTTP-заголовок `Location` (статус по умолчанию — 302) и сразу завершает выполнение скрипта через `exit()`. Возвращаемое значение отсутствует (`void`).

| Параметр | Тип | Описание |
|---|---|---|
| `$url` | string | Адрес перенаправления: относительный (`/login`) или абсолютный (`https://example.com/`). |

Пример:

```php
if (!WCO::Login()) {
    WCO::Redirect('/login');
}
```

> **Важно:** `header()` можно вызывать только до вывода любого содержимого в браузер. Вывод до вызова `Redirect()` приведёт к ошибке «Cannot modify header information».

### Перенаправления внутри ядра

В самом пакете `WCO::Redirect()` не вызывается. Ещё одно перенаправление реализовано напрямую в `kernel/Route.php` (`getUri()`, строка 165): если `REQUEST_URI` содержит `%27`, выполняется `header('Location: /')` и `exit`.

## Генерация URL: `WCO::Url()`

Преобразует адрес в стиле `?option=...&action=...` в «красивый» путь и добавляет GET-параметры:

```php
WCO::Url('/?option=users&action=edit', ['id' => 5]); // /users/edit?id=5
```

## Связанные методы

| Метод | Описание |
|---|---|
| `WCO::ServerName()` | Возвращает адрес сайта с протоколом: `http(s)://host/`. |
| `WCO::setCss(array $files, $position = 'head')` | Регистрирует CSS для вывода в `<head>` или в конце `<body>` (`end`). |
| `WCO::setJs(array $files, $position = 'end')` | Регистрирует JS для вывода в конце `<body>` или в `<head>`. |
| `WCO::getHeder()` | Возвращает HTML для CSS/JS, зарегистрированных с позицией `head`. Используется в `Heder::Seo()`. |
| `WCO::getBodyEnd()` | Возвращает HTML для CSS/JS с позицией `end`. Вызывается в `views/main.php`. |
| `WCO::RunKernel()` | Создаёт `Access` и `Route`, запускает обработку запроса. |
| `WCO::safe_strip_tags($value, $allowed_tags = '')` | Безопасная очистка значения от HTML-тегов; `null` превращается в пустую строку. |
| `WCO::User()`, `WCO::Login()` | Данные авторизованного пользователя из `$_SESSION['user']`. |
