<?php

require_once('config.inc.php');
require_once('class.Users.php');

class LicensorSchedule {
    public $subset_id;
    public $side;
    public $status = 'US';
    public $updated_by = null;
    public $dt_updated = null;
    public $dt_updated_str = '';
    public $status_display = '';
    public $status_display_long = '';
    public $status_display_short = '';
    public $status_display_short_w_tooltip = '';
    public $status_select_box = '';
    public $exists_in_db = true;
    public $for_history = false;
    public $status_display_info = null;

    public $user = null;

    public static $to_sel = "ls.subset_id,
                             ls.side,
                             ls.status,
                             ls.updated_by,
                             ls.dt_updated";

    public static $status_displays = array(
        'US'=>array('long'=>'Unsubmitted','short'=>'UNS','color'=>'#f28e9f'),
        'S'=>array('long'=>'Submitted','short'=>'SUB','color'=>'#a5c7fd'),
        'AC'=>array('long'=>'Approved with changes','short'=>'AWC','color'=>'#afeed7'),
        'A'=>array('long'=>'Approved','short'=>'APP','color'=>'#60b660'),
        'RR'=>array('long'=>'Resubmit required','short'=>'RSR','color'=>'#f2af7d'),
    );

    public static $usersTable = null;

    public function __construct($arr = null) {
        foreach($arr as $k=>$v) {
            if(property_exists($this, "{$k}"))
                $this->{$k} = $v;
        }

        $this->get_status_display();
        $this->build_status_select_box();

        $this->dt_updated_str = date("n/j/y g:iA", strtotime($this->dt_updated));

        if(!self::$usersTable)
            self::$usersTable = new Users();

        if($this->updated_by && $this->for_history)
            $this->user = self::$usersTable->fetchById($this->updated_by, true)->toArray();
    }

    public function save() {
        @session_start();
        $updated_by = (isset($_SESSION['Login']['UserID'])) ? $_SESSION['Login']['UserID'] : 0;

        $insert_query_set = "SET
                             subset_id={$this->subset_id},
                             side='{$this->side}',
                             status='{$this->status}',
                             updated_by={$updated_by},
                             dt_updated=NOW()";

        if($this->exists_in_db) {
            mysql_query("UPDATE licensor_schedule
                         SET
                             status='{$this->status}',
                             updated_by={$updated_by},
                             dt_updated=NOW()
                         WHERE
                             subset_id={$this->subset_id}
                             AND side='{$this->side}'");
        } else {
            mysql_query("INSERT INTO licensor_schedule
                         {$insert_query_set}");

            $this->exists_in_db = true;
        }

        mysql_query("INSERT INTO licensor_schedule_history
                     {$insert_query_set}");

        $this->get_status_display();
    }

    protected function get_status_display() {
        $this->status_display = self::$status_displays[$this->status]['short'];
        $this->status_display_long = self::$status_displays[$this->status]['long'];
        $this->status_display_short = self::$status_displays[$this->status]['short'];

        $this->status_display_info = self::$status_displays[$this->status];
        $this->status_display_short_w_tooltip = "<span title='{$this->status_display_long}'>{$this->status_display_short}</span>";
    }

    public function build_status_select_box() {
        $this->status_select_box = "<select class='licensorSchedStatus'>";
        foreach(self::$status_displays as $status_key=>$status_display) {
            $selected = '';

            if($this->status == $status_key)
                $selected = " selected='selected'";

            $this->status_select_box .= "<option value='{$status_key}'{$selected}>{$status_display['long']}</option>";
        }
        $this->status_select_box .= "</select>";
    }

    public static function find($subset_id, $side = 'F', $for_history = false) {
        if($for_history) {
            $table_name = 'licensor_schedule_history';
            $order = 'ORDER BY ls.dt_updated DESC';
        } else {
            $table_name = 'licensor_schedule';
            $order = '';
        }

        $res = mysql_query("SELECT ".self::$to_sel."
                            FROM
                                {$table_name} ls
                            WHERE
                                ls.subset_id={$subset_id}
                                AND ls.side='{$side}'
                            {$order}");

        $num_rows_res = mysql_num_rows($res);

        if($num_rows_res && !$for_history) {
            return array_shift(self::load_res($res));
        } else if($num_rows_res && $for_history) {
            return self::load_res($res, true);
        } else if(!$for_history) {
            $arr = array(
                'subset_id'=>$subset_id,
                'side'=>$side,
                'exists_in_db'=>false
            );
            return new LicensorSchedule($arr);
        } else {
            return array();
        }
    }

    protected static function load_res($res, $for_history = false) {
        $arr = array();
        while($row = mysql_fetch_assoc($res)) {
            if($for_history)
                $row['for_history'] = true;

            $arr[] = new LicensorSchedule($row);
        }
        return $arr;
    }
}

if(isset($_POST) && isset($_POST['ajax_req'])) {
    if(isset($_POST['update_licensor_status'])) {
        $licensor_schedule = LicensorSchedule::find($_POST['subset_id'], $_POST['side']);
        $licensor_schedule->status = $_POST['update_licensor_status'];
        $licensor_schedule->save();
    } else if(isset($_POST['get_licensor_status_history'])) {
        $licensor_schedules = LicensorSchedule::find($_POST['subset_id'], $_POST['side'], true);
        echo json_encode($licensor_schedules);
    }
}

?>
