# Формирование head (класс Heder)

Класс `Heder` (`kernel/Heder.php`) формирует содержимое блока `<head>`: заголовок страницы, meta-теги, подключённые CSS/JS и SEO-разметку.

`View` наследуется от `Heder`, а `Controller` — от `View`, поэтому свойства и методы `Heder` доступны в контроллерах и шаблонах через `$this`.

## Где вызывается

`views/main.php` внутри `<head>` вызывает `$this->Seo()`:

```php
<head>
    <meta http-equiv="Content-Type" content="text/html; charset = utf-8">
    <?php $this->Seo(); ?>
    ...
</head>
```

Отдельные шаблоны, которые подключаются напрямую (например, `default_page/404.php`), минуя `View`, не вызывают `Seo()` — заголовок в них нужно задавать вручную.

## Формирование head: `Seo()`

Основной метод класса. Вызывается в `views/main.php` внутри `<head>` и сразу выводит готовый HTML через `echo`.

Порядок формирования:

1. `$httpDomain` — протокол + `SERVER_NAME` + `REQUEST_URI` из `WCO::$config` и `$_SERVER`, экранированный через `htmlspecialchars(..., ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')` для безопасного вывода в атрибуты `href` и `content`.
2. Очистка `$title`, `$description`, `$keywords` через `WCO::safe_strip_tags()`, `strip_tags()` и удаление переводов строк.
3. `getTitle()` — `<title>` и meta-теги `description`/`keywords`.
4. `<link rel="canonical">` на текущий адрес.
5. Если задан `WCO::$config['site_name']` — `application-name` и `og:site_name`.
6. `og:title`.
7. Если `$description` не пусто — `og:description` и `twitter:description`.
8. Если `$image` не `false` — `og:image`.
9. `og:url`.
10. `WCO::getHeder()` — CSS/JS, зарегистрированные с позицией `head`.

**Возврат:** `void` — результат выводится сразу в браузер.

Пример в контроллере:

```php
$this->title = 'Главная страница';
$this->description = 'Описание страницы';
$this->generate('/index/index.php'); // main.php вызовет Seo()
```

## Заголовок страницы: `getTitle()`

Метод собирает и возвращает HTML для блока `<head>`:

```php
public function getTitle() {
    $head = '<title>'. $this->title.'</title>'.PHP_EOL;
    $head .= $this->meta('description', $this->description);
    $head .= $this->meta('keywords', $this->keywords);
    return $head;
}
```

| Возврат | Описание |
|---|---|
| `string` | Строка с `<title>`, `<meta name="description">` и `<meta name="keywords">`. |

Пример результата:

```html
<title>Главная страница</title>
<meta name="description" content="Описание страницы">
<meta name="keywords" content="ключевые, слова">
```

Метод вызывается внутри `Seo()`, которая предварительно очищает значения через `WCO::safe_strip_tags()` и `strip_tags()`. Напрямую из `views/main.php` он не вызывается.

## Meta-тег: `meta()`

Метод формирует один тег `<meta name="..." content="...">` и возвращает его как строку:

```php
public function meta($name, $value) {
    $head = "\t\t<meta name=\"$name\" content=\"$value\">".PHP_EOL;
    return $head;
}
```

| Параметр | Тип | Описание |
|---|---|---|
| `$name` | string | Имя meta-тега, например `description` или `keywords`. |
| `$value` | string|null | Значение атрибута `content`. Для `null` получится пустое значение. |

**Возврат:** `string` — HTML-строка с завершающим переводом строки.

Пример:

```php
echo $this->meta('description', 'Описание страницы');
// <meta name="description" content="Описание страницы">
```

Метод не экранирует значения: очистка данных выполняется вызывающим кодом (например, в `Seo()` перед `getTitle()`). Аналогичные методы для SEO-разметки — `metaSsr()` и `metaProperty()`.

## Meta-тег для Vue SSR: `metaSsr()`

Метод формирует тег `<meta>` с атрибутами `data-vue-meta="ssr"` и `data-vmid`:

```php
public function metaSsr($meta, $value) {
    return "\t\t<meta data-vue-meta=\"ssr\" content=\"$value\" data-vmid=\"$meta\">".PHP_EOL;
}
```

| Параметр | Тип | Описание |
|---|---|---|
| `$meta` | string | Имя метаданных для атрибута `data-vmid`, например `og:title` или `og:description`. |
| `$value` | string|null | Значение атрибута `content`. |

**Возврат:** `string` — HTML-строка с завершающим переводом строки.

Пример:

```php
echo $this->metaSsr('og:title', 'Главная страница');
// <meta data-vue-meta="ssr" content="Главная страница" data-vmid="og:title">
```

Используется в `Seo()` для `og:site_name`, `og:title`, `og:description` и `twitter:description`. Значения не экранируются внутри метода — очистка выполняется в `Seo()`.

## Meta-тег со свойством: `metaProperty()`

Метод формирует тег `<meta>` с атрибутами `property` и `content`:

```php
public function metaProperty($meta, $value) {
    return "\t\t<meta property=\"$meta\" content=\"$value\">".PHP_EOL;
}
```

| Параметр | Тип | Описание |
|---|---|---|
| `$meta` | string | Имя свойства для атрибута `property`, например `og:image` или `og:url`. |
| `$value` | string|null | Значение атрибута `content`. |

**Возврат:** `string` — HTML-строка с завершающим переводом строки.

Пример:

```php
echo $this->metaProperty('og:image', '/images/preview.png');
// <meta property="og:image" content="/images/preview.png">
```

Используется в `Seo()` для `og:image` и `og:url`. Значения не экранируются внутри метода.

## Подключение ассетов: `Link()`

Статический метод выводит теги `<link rel="stylesheet">` для списка CSS, который возвращает `app\Assets\AssetsCite::IncludeAssets()`:

```php
static public function Link()
{
    $assets = new AssetsCite();
    $arrayAssets = $assets->IncludeAssets();

    foreach($arrayAssets AS $css)
    {
        echo '<link rel="stylesheet" type="text/css"  href="'.$css['link'].'">'.PHP_EOL;
    }
}
```

Параметров нет. **Возврат:** `void` — HTML выводится сразу в браузер.

Пример вызова:

```php
\wco\kernel\Heder::Link();
```

Метод зависит от класса `AssetsCite` в пространстве `app\Assets` — он должен существовать в приложении. В 현재 репозитории шаблоны используют `WCO::setCss()` + `WCO::getHeder()` вместо `Link()`.

## Свойства

| Свойство | Тип | Описание |
|---|---|---|
| `$title` | string | Заголовок страницы, выводится в `<title>` (по умолчанию пустая строка). |
| `$description` | string|null | Значение meta-тега `description` и SEO-тегов `og:description`, `twitter:description`. |
| `$keywords` | string|null | Значение meta-тега `keywords`. |
| `$image` | bool|string | URL изображения для `og:image`; `false` — тег не выводится. |
| `$siteName` | bool|string | Объявлено, но в текущей реализации не используется: имя сайта берётся из `WCO::$config['site_name']`. |

## Методы

| Метод | Доступ | Описание |
|---|---|---|
| `Seo()` | public | Очищает `$title`, `$description`, `$keywords`, выводит `getTitle()`, `canonical`, meta-теги Open Graph/Twitter и результат `WCO::getHeder()`. |
| `getTitle()` | public | Возвращает `<title>...</title>` и meta-теги `description`, `keywords`. |
| `meta($name, $value)` | public | Формирует `<meta name="..." content="...">`. |
| `metaSsr($meta, $value)` | public | Формирует `<meta data-vue-meta="ssr" content="..." data-vmid="...">`. |
| `metaProperty($meta, $value)` | public | Формирует `<meta property="..." content="...">`. |
| `Link()` | static public | Через `app\Assets\AssetsCite::IncludeAssets()` выводит теги `<link rel="stylesheet">` для подключённых ассетов. Требует наличия класса `AssetsCite` в приложении. |

## Пример

```php
class SiteController extends \wco\kernel\Controller
{
    public function actionIndex()
    {
        $this->title = 'Главная страница';
        $this->description = 'Описание страницы';
        $this->keywords = 'ключевые, слова';

        $this->generate('/index/index.php');
    }
}
```

Значения очищаются через `WCO::safe_strip_tags()` и `strip_tags()`, переводы строк удаляются.

## Связь с WCO

`Seo()` добавляет в конец `<head>` результат `WCO::getHeder()` — HTML для CSS и JS, зарегистрированных через `WCO::setCss(..., 'head')` и `WCO::setJs(..., 'head')`. Ресурсы с позицией `end` выводятся в `views/main.php` через `WCO::getBodyEnd()`.
