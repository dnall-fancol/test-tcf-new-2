<?php

require_once('../includes/config.inc.php');
require_once('../Dashboard/get_licensor_image.php');

class SubjectRelationships {

    public $tree = Array();

    protected static $image_to_sel = "ci.id, ci.image_name, ci.pickup_image, ci.image_position";

    protected static $fetch_image_by_cache = array();
    protected static $get_children_q_cache = array();

    public function __construct($searched_image_id) {
        $img_row = self::fetchImageBy($searched_image_id);
        $img_row = $this->get_image($img_row);
        $this->get_root($img_row);
    }

    protected function get_root($img_row) {
        $is_root = null;
        $previous_img_row = $img_row;

        while(!$is_root) {
            if(empty($img_row['pickup_image'])) {
                $is_root = true;
            } else {
                $img_row = $this->get_parent($img_row);
                if($img_row) {
                    if(empty($img_row['pickup_image'])) {
                        $is_root = true;
                        $img_row = $this->get_image($img_row);
                    }
                } else {
                    $is_root = true;
                    // sell sheets should be displayed in the tree as the root
                    if(stripos($previous_img_row['pickup_image'], '_9') !== false) {
                        $img_row = array(
                            'image_name'=>str_replace("*", '', $previous_img_row['pickup_image']),
                            'licensor'=>'',
                            'active'=>1,
                            'pickup_image'=>'',
                            'id'=>rand(99999,120000)
                        );
                    }
                }
            }

            $previous_img_row = $img_row;
        }

        $this->tree[$img_row['id']] = $img_row;
        $this->get_children($this->tree[$img_row['id']]);
    }

    protected function get_parent($img_row) {
        $img_row['pickup_image'] = self::strip_star($img_row['pickup_image']);
        return self::fetchImageBy($img_row['pickup_image'], 'image_name');
    }

    protected function get_children(&$img_row) {
        if(!$img_row || empty($img_row['image_name'])) return null;

        $imgs_r = $this->get_children_q($img_row);

        if(!$imgs_r) return null;

        while($img_row_c = mysql_fetch_assoc($imgs_r)) {
            $active = $img_row_c['active'];
            $img_row_c = $this->get_image($img_row_c);
            $img_row_c['active'] = $active;
            $img_row['branches'][$img_row_c['id']] = $img_row_c;

            if(!empty($img_row_c['image_name']))
                $this->get_children($img_row['branches'][$img_row_c['id']]);
        }
    }

    protected function get_image($img_row) {
        $split = self::split_image_name($img_row['image_name']);
        $lic = new GetLicensorImage($split['project_code'], $split['topps_card_id'], $split['panel_code'], $split['card_panel_side']);
        $img_row['licensor'] = $lic->html_str;
        return $img_row;
    }

    protected static function fetchImageBy($id, $by_str = 'id') {
        $cache_str = "{$id}_{$by_str}";

        if(isset(self::$fetch_image_by_cache[$cache_str]))
            return self::$fetch_image_by_cache[$cache_str];

        if(!is_numeric($id))
            $search = "'{$id}'";
        else
            $search = $id;

        $to_sel = self::$image_to_sel;
        $res = mysql_query("SELECT {$to_sel} FROM card_images ci WHERE ci.{$by_str}={$search}");
        $assoc = mysql_fetch_assoc($res);
        self::$fetch_image_by_cache[$cache_str] = $assoc;
        return $assoc;
    }

    public static function strip_star($pu) {
        return str_replace("*", '', $pu);
    }

    protected function get_children_q($img_row) {
        if(isset(self::$get_children_q_cache[$img_row['image_name']]))
            return self::$get_children_q_cache[$img_row['image_name']];

        $to_sel = self::$image_to_sel;

        $res = mysql_query("SELECT
                                ca.topps_card_id,
                                ca.active,
                                {$to_sel},
                                pr.code AS project_code,
                                sp.panel_code
                            FROM cards ca
                            INNER JOIN card_panels cp ON ca.id = cp.card_id
                            INNER JOIN card_images ci ON cp.id = ci.card_panel_id
                            INNER JOIN subsets su ON ca.subset_id = su.id
                            INNER JOIN components co ON su.component_id = co.id
                            INNER JOIN projects pr ON co.project_id = pr.id
                            INNER JOIN subset_panels sp ON cp.subset_panel_id = sp.id
                            WHERE
                                ci.pickup_image LIKE '{$img_row['image_name']}%'");

        if(mysql_num_rows($res) > 0)
            $to_return = $res;
        else
            $to_return = null;

        self::$get_children_q_cache[$img_row['image_name']] = $to_return;
        return $to_return;
    }

    public static function get_images_from_subset($subset_id) {
        $res = mysql_query("SELECT
                                ca.topps_card_id,
                                ci.id,
                                ci.image_name
                            FROM cards ca
                            INNER JOIN card_panels cp ON ca.id = cp.card_id
                            INNER JOIN card_images ci ON cp.id = ci.card_panel_id
                            WHERE
                                ca.subset_id={$subset_id}
                                AND ca.active=1
                                AND ci.pickup_image != ''");

        $imgs = Array();
        $i = 0;
        while($row = mysql_fetch_assoc($res)) {
            $imgs[$row['topps_card_id']][$i]['target_image'] = $row['image_name'];
            $imgs[$row['topps_card_id']][$i]['id'] = $row['id'];
            $i++;
        }
        echo json_encode($imgs);
    }

    public static  function split_image_name($img) {
        $arr = Array();
        $arr['project_code'] = substr($img, 0, 6);
        $arr['topps_card_id'] = substr($img, 7, 4);
        $arr['panel_code'] = substr($img, 11, 1);
        $arr['card_panel_side'] = substr($img, 12, 1);
        $arr['image_position'] = substr($img, 13, 1);
        return $arr;
    }
}

if(isset($_REQUEST['get_images_from_subset'])) {
    SubjectRelationships::get_images_from_subset($_REQUEST['get_images_from_subset']);
} else if(isset($_REQUEST['get_relationship_tree'])) {
    $tree = new SubjectRelationships($_REQUEST['get_relationship_tree']);
    echo json_encode($tree->tree);
} else if(isset($_REQUEST['test'])) {
    $tree = new SubjectRelationships($_REQUEST['test']);
    echo "<pre>"; print_r($tree->tree); echo "</pre>";
}

?>