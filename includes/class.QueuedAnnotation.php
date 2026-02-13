<?php

require_once('config.inc.php');
require_once('class.Projects.php');
require_once('../ProofReviewCenter/class.CardPanelSide.php');

class QueuedAnnotation {
    public $id;
    public $project_code;
    public $topps_card_id;
    public $card_panel_code;
    public $card_panel_side;
    public $card_panel_side_two;
    public $card_subject_id;
    public $annotation;
    public $has_flowed;
    public $date_added;
    public $comment;
    public $user_id;
    public $flowed_by_user_id;
    public $flowed_date;
    public $is_stetted;
    public $comments;
    public $category_id;

    public $display_name = '';
    public $status_str = '';

    public $user_o = null;
    public $user_arr = null;
    public $cps_o = null;

    public static $projectsClass = null;
    public static $usersClass = null;
    public static $to_select = " aq.* ";

    public function __construct($d = null) {
        if($d) {
            if(is_array($d)) {
                $this->load_from_arr($d);
            } else if(is_numeric($d)) {
                $this->load_from_arr($this->fetch_arr_by_id($d));
            }

            $this->load_dependent();
        }
    }

    protected function load_dependent() {
        $this->load_cps();

        if(!self::$usersClass)
            self::$usersClass = new Users();

        if($this->user_id)
            $this->user_o = self::$usersClass->fetchById($this->user_id, true);

        if($this->user_o)
            $this->user_arr = $this->user_o->toArray();

        if($this->cps_o) {
            $this->display_name = $this->cps_o->get_subject_for_printable_page();
            $this->status_str = $this->cps_o->status_str;
        }

        if($this->card_panel_side === 'F')
            $this->card_panel_side_two = 'FR';
        else
            $this->card_panel_side_two = 'BK';
    }

    protected function load_cps() {
        $this->cps_o = CardPanelSide::get_card_panel_side_loader(
            $this->project_code,
            $this->topps_card_id,
            $this->card_panel_code,
            $this->card_panel_side
        );
    }

    public function load_from_arr($arr) {
        foreach($arr as $k=>$v) {
            if(property_exists($this, $k))
                $this->{$k} = $v;
        }
    }

    public function fetch_arr_by_id($id) {
        $res = mysql_query("SELECT ".self::$to_select."
                            FROM annotation_queue aq
                            WHERE aq.id={$id}");

        return mysql_fetch_assoc($res);
    }

    public static function fetch_by_id($id) {
        return new QueuedAnnotation($id);
    }

    public static function fetch_by_proof_group($project_code,
                                                $group_type,
                                                $group_type_ident,
                                                $card_panel_code,
                                                $card_panel_side,
                                                $include_flowed = false,
                                                $include_inactive = true) {

        $queued_annos = array();

        if($include_flowed)
            $flowed_where = '';
        else
            $flowed_where = ' AND aq.has_flowed=0 ';

        if($group_type == 'subset')
            $where_group = " su.id={$group_type_ident} ";
        else
            $where_group = " pr.code='{$project_code}' AND cp.board={$group_type_ident} ";

        if($include_inactive) {
            $inactive_where = '';
        } else {
            $inactive_where = ' AND ca.active=1 ';
        }

        $res = mysql_query("SELECT
                                ".self::$to_select."
                            FROM annotation_queue aq
                            INNER JOIN projects pr ON aq.project_code = pr.code
                            INNER JOIN components co ON pr.id = co.project_id
                            INNER JOIN subsets su ON co.id = su.component_id
                            INNER JOIN cards ca ON su.id = ca.subset_id
                                                AND ca.topps_card_id = aq.topps_card_id
                            INNER JOIN card_panels cp ON cp.card_id = ca.id
                            WHERE
                                {$where_group}
                                AND aq.card_panel_code='{$card_panel_code}'
                                AND aq.card_panel_side='{$card_panel_side}'
                                {$flowed_where}
                                {$inactive_where}
                            GROUP BY aq.id
                            ORDER BY aq.topps_card_id, aq.card_panel_code, aq.card_panel_side");

        if(is_resource($res)) {
            while($row = mysql_fetch_assoc($res)) {
                $queued_annos[] = new QueuedAnnotation($row);
            }
        }

        return $queued_annos;
    }

    public static function fetch_by_subset_id($subset_id, $include_flowed = false) {
        $queued_annos = array();

        if($include_flowed)
            $flowed_where = '';
        else
            $flowed_where = ' AND aq.has_flowed=0 ';

        $res = mysql_query("SELECT
                                ".self::$to_select."
                            FROM annotation_queue aq
                            INNER JOIN projects pr ON aq.project_code = pr.code
                            INNER JOIN components co ON pr.id = co.project_id
                            INNER JOIN subsets su ON co.id = su.component_id
                            INNER JOIN cards ca ON su.id = ca.subset_id
                                                AND ca.topps_card_id = aq.topps_card_id
                            WHERE
                                su.id={$subset_id}
                                {$flowed_where}");

        while($row = mysql_fetch_assoc($res)) {
            $queued_annos[] = new QueuedAnnotation($row);
        }

        return $queued_annos;
    }

    public static function fetch_by_project($project, $include_flowed = false) {
        $queued_annos = array();
        $project_code = null;

        if(is_numeric($project)) {
            if(!self::$projectsClass) self::$projectsClass = new Projects();
            $project = self::$projectsClass->fetchById($project);
            if($project) $project_code = $project['code'];
        } else if($project instanceof Project) {
            $project_code = $project['code'];
        } else if($project) {
            $project_code = $project;
        }

        if(!$project_code) return $queued_annos;

        if($include_flowed)
            $flowed_where = '';
        else
            $flowed_where = ' AND aq.has_flowed=0 ';

        $res = mysql_query("SELECT
                                ".self::$to_select."
                            FROM annotation_queue aq
                            WHERE
                                aq.project_code='{$project_code}'
                                {$flowed_where}");

        while($row = mysql_fetch_assoc($res)) {
            $queued_annos[] = new QueuedAnnotation($row);
        }

        return $queued_annos;
    }
}

if(isset($_REQUEST) && isset($_REQUEST['api_req'])) {
    if(isset($_REQUEST['get_queued_annos_for_group'])) {
        $queued_annos = QueuedAnnotation::fetch_by_proof_group(
            $_REQUEST['project_code'],
            $_REQUEST['group_type'],
            $_REQUEST['group_type_ident'],
            $_REQUEST['card_panel_code'],
            $_REQUEST['card_panel_side'],
            false,
            false
        );

        echo json_encode($queued_annos);
    }
}

?>