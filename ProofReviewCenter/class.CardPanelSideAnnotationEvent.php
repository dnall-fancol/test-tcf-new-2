<?php

require_once('class.CardPanelSideAnnotationEventMap.php');

class CardPanelSideAnnotationEvent {
    public $id;
    public $name;
    public $description;
    public $event_class;
    public $group_with_similar;

    public static $event_cache = array();

    public function __construct($arr) {
        foreach($arr as $k=>$v) {
            if(property_exists($this, "{$k}"))
                $this->{$k} = $v;
        }
    }

    public static function fetch_by_id($id, $use_cache = false) {
        if($use_cache) {
            if(isset(self::$event_cache[$id]))
                return self::$event_cache[$id];
        }

        $res = mysql_query("SELECT ev.*
                            FROM proof_set_page_annotation_category_template_events ev
                            WHERE ev.id={$id}");

        $event = new CardPanelSideAnnotationEvent(mysql_fetch_assoc($res));

        if($use_cache)
            self::$event_cache[$id] = $event;

        return $event;
    }
}

?>
