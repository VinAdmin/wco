<?php
/**
 * Описание класса: Класс генерации заголовка head.
 *
 * @package    kernel
 * @author     Ольхин Виталий <volkhin@texnoblog.uz>
 * @copyright  (C) 2019-2026
 */
namespace wco\kernel;
use app\Assets\AssetsCite;
use wco\kernel\WCO;

class Heder
{
    public $title = '';
    public $description = null;
    public $keywords = null;
    public $image = false;
    public $siteName = false;

    /**
     * Выводит теги <link rel="stylesheet"> для ассетов приложения.
     *
     * Список ассетов получается через app\Assets\AssetsCite::IncludeAssets().
     * Требует наличия класса AssetsCite в приложении.
     *
     * @return void
     */
    static public function Link()
    {
        $assets = new AssetsCite();
        $arrayAssets = $assets->IncludeAssets();
        
        foreach($arrayAssets AS $css)
        {
            echo '<link rel="stylesheet" type="text/css"  href="'.$css['link'].'">'.PHP_EOL;
        }
    }
    
    /**
     * Формирует и выводит HTML для блока <head>.
     *
     * Очищает $title, $description и $keywords, добавляет canonical,
     * meta-теги приложения, Open Graph/Twitter, og:image/og:url
     * и результат WCO::getHeder() с подключёнными CSS/JS.
     *
     * @return void
     */
    public function Seo()
    {
        $httpDomain = WCO::$config['protocol'] . filter_input(INPUT_SERVER, 'SERVER_NAME') . filter_input(INPUT_SERVER, 'REQUEST_URI');
        $httpDomain = htmlspecialchars($httpDomain, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $search = array("\r\n", "\r", "\n"); 
        $this->title = strip_tags(str_replace($search,'', WCO::safe_strip_tags($this->title)));
        $this->description = strip_tags(str_replace($search,'', WCO::safe_strip_tags($this->description)));
        $this->keywords = strip_tags(str_replace($search,'', WCO::safe_strip_tags($this->keywords)));
        
        $head = $this->getTitle();
        $head .= "\t\t<link data-vue-meta=\"ssr\" href=\"$httpDomain\" rel=\"canonical\" data-vmid=\"canonical\">".PHP_EOL;
        if(isset(WCO::$config['site_name'])){
            $head .= $this->metaProperty('og:site_name', WCO::$config['site_name']);
            $head .= $this->meta("application-name", WCO::$config['site_name']);
            $head .= $this->metaSsr('og:site_name', WCO::$config['site_name']);
        }
        $head .= $this->metaProperty('og:title', $this->title);
        $head .= $this->metaSsr('og:title', $this->title);
        if(!empty($this->description)){
            $head .= $this->metaSsr('og:description', WCO::truncateText($this->description, 122));
            $head .= $this->metaSsr('twitter:description', $this->description);
        }
        $head .= ($this->image != false) ? $this->metaProperty('og:image', $this->image) : '';
        $head .= $this->metaProperty('og:url', $httpDomain);
        $head .= "\t\t".WCO::getHeder();
        echo $head;
    }
    
    /**
     * Формирует HTML для блока <head>: <title> и meta-теги description/keywords.
     *
     * Значения свойств $title, $description и $keywords должны быть заданы до вызова.
     * Очистка значений выполняется в Seo(), сам метод только собирает HTML.
     *
     * @return string HTML-строка с заголовком и meta-тегами.
     */
    public function getTitle() {
        $head = '<title>'. $this->title.'</title>'.PHP_EOL;
        $head .= $this->meta('description', $this->description);
        $head .= $this->meta('keywords', $this->keywords);
        return $head;
    }
    
    /**
     * Формирует HTML-тег <meta name="..." content="...">.
     *
     * @param string $name Имя meta-тега (например, description или keywords).
     * @param string|null $value Значение атрибута content.
     * @return string HTML-строка с завершающим переводом строки.
     */
    public function meta($name, $value) {
        $head = "\t\t<meta name=\"$name\" content=\"$value\">".PHP_EOL;
        return $head;
    }
    
    /**
     * Формирует HTML-тег <meta> для Vue SSR.
     *
     * @param string $meta Имя метаданных для атрибута data-vmid (например, og:title).
     * @param string|null $value Значение атрибута content.
     * @return string HTML-строка с завершающим переводом строки.
     */
    public function metaSsr($meta, $value) {
        return "\t\t<meta data-vue-meta=\"ssr\" content=\"$value\" data-vmid=\"$meta\">".PHP_EOL;
    }
    
    /**
     * Формирует HTML-тег <meta property="..." content="...">.
     *
     * @param string $meta Имя свойства для атрибута property (например, og:image или og:url).
     * @param string|null $value Значение атрибута content.
     * @return string HTML-строка с завершающим переводом строки.
     */
    public function metaProperty($meta, $value) {
        return "\t\t<meta property=\"$meta\" content=\"$value\">".PHP_EOL;
    }
}
?>