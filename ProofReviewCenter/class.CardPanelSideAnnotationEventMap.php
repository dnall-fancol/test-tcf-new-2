<?php

class CardPanelSideAnnotationEventMap {
    public $id;
    public $template_id;
    public $category_id;
    public $event_id;
    public $order;
    public $dt_added;
    public $user_id;

    public $event = null;

    public function __construct($arr, $get_event = true) {
        foreach($arr as $k=>$v) {
            if(property_exists($this, "{$k}"))
                $this->{$k} = $v;
        }

        if($get_event)
            $this->event = CardPanelSideAnnotationEvent::fetch_by_id($this->event_id, true);
    }

    public static function fetch_maps($id, $type) {
        $res = mysql_query("SELECT map.*
                            FROM proof_set_page_annotation_category_template_event_map map
                            WHERE {$type}_id={$id}
                            ORDER BY map.order ASC");

        $maps = array();
        while($row = mysql_fetch_assoc($res)) {
            $maps[] = new CardPanelSideAnnotationEventMap($row);
        }
        return $maps;
    }
}

?>
