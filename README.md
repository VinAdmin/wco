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
Класс `Grid` (`kernel/Grid/Grid.php`) выводит записи из таблицы БД в виде HTML-таблицы с сортировкой по столбцам, фильтрами и пагинацией. Подробная документация — в [docs/Grid.md](docs/Grid.md).

### Базовый контроллер (класс Controller)
Класс `Controller` (`kernel/Controller.php`) — базовый контроллер с методами фильтрации входных данных (`FilterInputGet()`, `FilterInputPost()`, `FilteringFields()`). Подробная документация — в [docs/Controller.md](docs/Controller.md).

### Формирование head (класс Heder)
Класс `Heder` (`kernel/Heder.php`) формирует заголовок и meta-теги страницы. Подробная документация — в [docs/Heder.md](docs/Heder.md).

### Ядро (класс WCO)
Класс `WCO` (`kernel/WCO.php`) содержит методы ядра, включая перенаправление `WCO::Redirect()`. Подробная документация — в [docs/WCO.md](docs/WCO.md).
