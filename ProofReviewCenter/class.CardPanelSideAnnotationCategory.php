<?php

require_once('class.CardPanelSideAnnotationTemplate.php');

class CardPanelSideAnnotationCategory {
    public $id;
    public $name;
    public $full_path_name;
    public $keyword;
    public $keyword2;
    public $keyword3;
    public $keyword4;
    public $keyword5;

    public $retouch_required;

    public $templates = array();
    public $is_being_used = null;
    public $times_used = 0;
    public $active = 1;

    public function __construct($arr) {
        foreach($arr as $k=>$v) {
            if(property_exists($this, "{$k}"))
                $this->{$k} = $v;
        }

        $this->retouch_required = intval($this->retouch_required);
    }

    public static function load_res($res, $id_index = false, $get_templates = false, $check_being_used = false) {
        $cats = array();
        while($row = mysql_fetch_assoc($res)) {
            $cat = new CardPanelSideAnnotationCategory($row);

            if($get_templates)
                $cat->get_templates($check_being_used);

            if($check_being_used)
                $cat->is_being_used = $cat->is_being_used();

            if($id_index)
                $cats[$cat->id] = $cat;
            else
                $cats[] = $cat;
        }
        return $cats;
    }

    public function is_being_used() {
        $res = mysql_query("SELECT id
                            FROM proof_set_page_annotations
                            WHERE category_id={$this->id}");

        $num = mysql_num_rows($res);
        $this->is_being_used = ($num) ? true : false;
        $this->times_used = $num;
        return $this->is_being_used;
    }

    public function get_templates($check_being_used = false) {
        $this->templates = CardPanelSideAnnotationTemplate::fetch_by_category($this->id, $check_being_used);
    }

    public static function fetch_all($id_index = false, $get_templates = false, $check_being_used = false, $active_only = false) {
        $where = '';

        if($active_only) {
            if(empty($where))
                $where .= "WHERE ";

            $where .= "cat.active=1 ";
        }

        $res = mysql_query("SELECT cat.*
                            FROM proof_set_page_annotation_categories cat
                            {$where}
                            ORDER BY name");

        return self::load_res($res, $id_index, $get_templates, $check_being_used);
    }

    public static function put_normal_first($anno_cats) {
        $new = array();
        $found_normal = false;

        foreach($anno_cats as $anno_key => $anno_cat) {
            if($anno_cat->name == 'Normal') {
                $normal = array('key'=>$anno_key,'cat'=>$anno_cat);
                $found_normal = true;
                unset($anno_cats[$anno_key]);
            }
        }

        if($found_normal) {
            $new[$normal['key']] = $normal['cat'];
            foreach($anno_cats as $k=>$v) {
                $new[$k] = $v;
            }
        } else {
            $new = $anno_cats;
        }

        return $new;
    }

    protected static $_fetchByIdCache = array();

    public static function fetch_by_id($id, $useCache = false) {
        $id = (int)$id;

        if ($useCache && array_key_exists($id, self::$_fetchByIdCache)) {
            return self::$_fetchByIdCache[$id];
        }

        $res = mysql_query("SELECT cat.*
                            FROM proof_set_page_annotation_categories cat
                            WHERE cat.id={$id}");

        $cpsCat = new CardPanelSideAnnotationCategory(mysql_fetch_assoc($res));

        if ($useCache) {
            self::$_fetchByIdCache[$id] = $cpsCat;
        }

        return $cpsCat;
    }

    public static function fetch_row_by($by, $search) {
        if($by === 'keyword') {
            $where = "(cat.keyword='{$search}'
                        OR cat.keyword2='{$search}'
                        OR cat.keyword3='{$search}'
                        OR cat.keyword4='{$search}'
                        OR cat.keyword5='{$search}')";
        } else {
            $where = "cat.{$by}='{$search}'";
        }

        $res = mysql_query("SELECT cat.*
                            FROM proof_set_page_annotation_categories cat
                            WHERE {$where}");

        if($row = mysql_fetch_assoc($res)) {
            return new CardPanelSideAnnotationCategory($row);
        } else {
            return null;
        }
    }
}
