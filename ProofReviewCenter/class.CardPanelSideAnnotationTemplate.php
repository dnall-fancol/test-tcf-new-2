<?php
 
class CardPanelSideAnnotationTemplate {
    public $id;
    public $category_id;
    public $name;
    public $keyword;
    public $keyword2;
    public $keyword3;
    public $keyword4;
    public $keyword5;
    public $times_used = 0;
    public $is_being_used = null;
    public $active = 1;

    public function __construct($arr) {
        foreach($arr as $k=>$v) {
            if(property_exists($this, "{$k}"))
                $this->{$k} = $v;
        }
    }

    public static function fetch_by_id($id) {
        $res = mysql_query("SELECT temp.*
                            FROM proof_set_page_annotation_templates temp
                            WHERE temp.id={$id}");

        return new CardPanelSideAnnotationTemplate(mysql_fetch_assoc($res));
    }

    public function is_being_used() {
        $res = mysql_query("SELECT id FROM proof_set_page_annotations WHERE template_id={$this->id}");
        $num = mysql_num_rows($res);
        $this->is_being_used = ($num) ? true : false;
        $this->times_used = $num;
        return $this->is_being_used;
    }

    protected static function load_res($res, $check_is_being_used = false) {
        $arr = array();
        while($row = mysql_fetch_assoc($res)) {
            $temp = new CardPanelSideAnnotationTemplate($row);

            if($check_is_being_used)
                $temp->is_being_used = $temp->is_being_used();

            $arr[] = $temp;
        }
        return $arr;
    }

    public static function fetch_by_category($category_id, $check_is_being_used = false) {
        if(empty($category_id))
            return self::fetch_all();
        
        $res = mysql_query("SELECT temp.*
                            FROM proof_set_page_annotation_templates temp
                            WHERE temp.category_id={$category_id}
                            ORDER BY name");

        return self::load_res($res, $check_is_being_used);
    }

    public static function fetch_all($active_only = false) {
        $where = '';

        if($active_only) {
            if(empty($where))
                $where .= "WHERE ";

            $where .= "temp.active=1 ";
        }

        $res = mysql_query("SELECT temp.*
                            FROM proof_set_page_annotation_templates temp
                            {$where}
                            ORDER BY name");

        return self::load_res($res);
    }

    public static function order_by_id_key($arr) {
        $new_arr = array();
        foreach($arr as $template) {
            $new_arr[$template->id] = $template;
        }
        return $new_arr;
    }

    public static function search_templates_str($str) {
        $res = mysql_query("SELECT temp.*
                            FROM proof_set_page_annotation_templates temp
                            WHERE temp.name LIKE '%{$str}%'
                            ORDER BY name");

        return self::load_res($res);
    }

    public static function search_templates_str_keyword($str) {
        $res = mysql_query("SELECT temp.*
                            FROM proof_set_page_annotation_templates temp
                            WHERE
                                temp.keyword='{$str}'
                                OR temp.keyword2='{$str}'
                                OR temp.keyword3='{$str}'
                                OR temp.keyword4='{$str}'
                                OR temp.keyword5='{$str}'
                            ORDER BY name");

        return array_shift(self::load_res($res));
    }

    public static function search_templates_str_and_keyword($str) {
        $res = mysql_query("SELECT temp.*
                            FROM proof_set_page_annotation_templates temp
                            WHERE
                                temp.name LIKE '%{$str}%'
                                OR temp.keyword='{$str}'
                                OR temp.keyword2='{$str}'
                                OR temp.keyword3='{$str}'
                                OR temp.keyword4='{$str}'
                                OR temp.keyword5='{$str}'
                            ORDER BY temp.times_used DESC, temp.`name`");

        return array_shift(self::load_res($res));
    }
}

?>
