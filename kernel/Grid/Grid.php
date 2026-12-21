<?php
namespace wco\kernel\Grid;

use wco\kernel\Grid\Inquiries;
use wco\kernel\Grid\Table;
use wco\kernel\Grid\TableProperties;
use wco\kernel\WCO;
use wco\db\Model\ModelSelect;
use wco\db\DB;

/**
 * Построитель HTML-таблиц на основе PDO: выборка, сортировка, фильтры и пагинация.
 *
 * Наследуется от {@see Table}, использует {@see ModelSelect} для запросов
 * и {@see TableProperties} для настройки столбцов/фильтров.
 * Порядок использования: setColumn() → FromTable() → Render().
 *
 * @package    WCO
 * @subpackage Grid
 * @author     Ольхин Виталий <volkhin@texnoblog.uz, ovvitalik@gmail.com>
 * @link       http://texnoblog.uz/
 * @copyright  (C) 2022 - 2026
 * @property int         $rows Количество строк на странице (по умолчанию 25).
 * @property int         $offset Смещение выборки.
 * @property string|null $uri Адрес страницы для ссылок сортировки, пагинации и действий.
 */
class Grid extends Table{
    public int $rows = 25;

    private $count = null;
    private $render_table = null;
    protected $columns = null;
    private $Inquiries = null;
    private $getCol;
    private $getSort;
    private bool $sortFromRequest = true;
    public int $offset = 0;
    
    /**
     * @param array $options array('get'=>'','action_edit'=>'name')
     */
    function __construct($options=array()) {
        WCO::setCss([
            '/default/css/grid.css',
            '/default/font-awesome-4.7.0/css/font-awesome.css'
        ]);
        
        $this->getCol = WCO::safe_strip_tags(filter_input(INPUT_GET, 'col'));
        $this->getSort = WCO::safe_strip_tags(filter_input(INPUT_GET, 'sort'));
        if($this->getSort == 'DESC' || $this->getSort == 'ASC') {
            $this->column = $this->getCol;
            $this->sort = $this->getSort;
        }
        
        parent::__construct($options);
    }
    
    /**
     * Выборка записей из таблицы.
     *
     * Вызывать после setColumn(): сортировка из GET-параметра col
     * применяется, только если столбец объявлен через setColumn().
     *
     * @param string $count Записей в таблице
     * @param string $model Модель формирования запроса.
     */
    public function FromTable($count, ModelSelect $model) {
        $params = [];
        if(is_array(self::$_column)){
            $i = 0;
            foreach (self::$_column as $key => $filt){
                $search = str_replace(['+'], [''],
                    strip_tags(filter_input(INPUT_GET, $this->FixForm($key))));
                if(!empty($search)){
                    // Значение фильтра передаём через bind-параметр PDO,
                    // а не конкатенацией в SQL, чтобы исключить SQL-инъекцию.
                    $placeholder = ':grid_filter_'.$i++;
                    $where[] = " ". strip_tags($key) . " LIKE " . $placeholder;
                    $params[$placeholder] = '%'.$search.'%';
                }
            }

            if(isset($where)){
                $str_where = implode(' AND ', $where);
                $model->where($str_where);
            }
        }

        $this->Inquiries = new Inquiries($model);
        $this->Inquiries->offset = $this->offset;


        // Колонка сортировки из GET попадает в ORDER BY как идентификатор,
        // bind-параметром её не передать, поэтому пропускаем только колонки,
        // объявленные через setColumn(). Иначе сортировку не применяем.
        if($this->sortFromRequest && !in_array($this->getCol, $this->allowedSortColumns(), true)){
            $this->getCol = null;
            $this->getSort = null;
        }
        $this->Inquiries->setSort($this->getCol, $this->getSort);

        $this->count = $count;
        if(DB::$config_db['default']['db'] == 'postgresql'){
            $start = $this->paginations->Start($this->count,$this->rows);

            // $params с значениями фильтров уходит в FatchTable() -> fetchAll(),
            // где PDO биндит их через execute($params).
            $this->render_table = $this->Inquiries->FatchTable(
                $this->rows,
                $start,
                $params
            );
        }else{
            // $params с значениями фильтров уходит в FatchTable() -> fetchAll(),
            // где PDO биндит их через execute($params).
            $this->render_table = $this->Inquiries->FatchTable(
                $this->paginations->Start($this->count,$this->rows),
                $this->rows,
                $params
            );
        }

        $this->paginations->num = $this->rows;
    }
    
    /**
     * Устанавливает вывод одного указаного столбца а также алиас столбца.
     * @param string $column Запись столбца таблицы
     * @param string $aliace Альтернативное насвоние столбца.
     * @param string $width Ширина столбца.
     * @param array  $list Список
     * @return TableProperties
     */
    public function setColumn(string $column, ?string $aliace = null, $width = false, array $list = []) {
        if(is_null($aliace)){
            $aliace = $column;
        }
        $this->columns[] = [
            'col'   => $column,
            'name'  => $aliace,
            'width' => $width,
            'list'  => $list,
        ];
        
        return new TableProperties($column, $aliace);
    }
    
    /**
     * Генерирует таблицу, из полученых параметров.
     * @return string 
     */
    public function Render($option = array()) {
        $this->setHeader($this->columns);
        $this->setBody($this->render_table, $option);
        
        $html_table = $this->RenderTable();
        
        return $html_table;
    }
    
    public function getRows() {
        return $this->render_table;
    }
    
    /**
     * Задаёт сортировку из кода.
     *
     * В отличие от GET-параметра col, столбец не проверяется по списку
     * setColumn(), поэтому не передавайте сюда данные пользователя.
     *
     * @param string $column  Столбец сортировки (например, 't1.id').
     * @param string $sorting Направление: ASC или DESC.
     */
    public function setSort($column, $sorting) {
        $this->getCol = $column;
        $this->getSort = $sorting;
        // Сортировку задал разработчик в коде, а не пользователь через URL.
        $this->sortFromRequest = false;
    }

    /**
     * Список колонок, по которым разрешена сортировка из URL.
     * @return array
     */
    private function allowedSortColumns(): array {
        $allowed = [];
        if(is_array($this->columns)){
            foreach ($this->columns as $column){
                $allowed[] = $column['col'];
            }
        }
        return $allowed;
    }
}
