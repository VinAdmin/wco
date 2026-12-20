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
