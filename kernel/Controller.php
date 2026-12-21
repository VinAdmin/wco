<?php
/**
 * Базовый контроллер приложения.
 *
 * Предоставляет общие методы фильтрации входных данных запросов GET/POST.
 *
 * @package    WCO
 * @subpackage Controller
 * @author     Ольхин Виталий <volkhin@texnoblog.uz>
 * @copyright  (C) 2019-2026
 */

namespace wco\kernel;
use wco\kernel\View;

class Controller extends View{
    /**
     * Фильтрация строкового значения: обрезка пробелов и удаление HTML/PHP-тегов.
     *
     * @param mixed       $filter  Исходное значение для фильтрации
     * @param string|null $allowed Разрешённые теги для strip_tags (например, '<p><a>')
     * @return string Отфильтрованная строка
     */
    protected function FilteringFields($filter, ?string $allowed = null) {
        $filter = trim((string) $filter);
        $filter = strip_tags($filter, $allowed);
        return $filter;
    }
    
    /**
     * Фильтр полученных данных от метода GET с защитой от XSS.
     *
     * @param string      $filter  Имя параметра запроса GET
     * @param string|null $allowed Разрешённые теги для strip_tags (например, '<p><a>')
     * @return string Отфильтрованное и экранированное значение
     */
    protected function FilterInputGet($filter, $allowed = null) {
        $filter = filter_input(INPUT_GET, $filter);
        $filter = $this->FilteringFields($filter, $allowed);
        $filter = htmlspecialchars($filter, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        return $filter;
    }
    
    /**
     * Фильтр полученных данных от метода POST с защитой от XSS.
     *
     * @param string      $filter  Имя параметра запроса POST
     * @param string|null $allowed Разрешённые теги для strip_tags (например, '<p><a>')
     * @return string Отфильтрованное и экранированное значение
     */
    protected function FilterInputPost($filter, ?string $allowed = null) {
        $filter = filter_input(INPUT_POST, $filter);
        $filter = $this->FilteringFields($filter, $allowed);
        $filter = htmlspecialchars($filter, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        return $filter;
    }
}
?>