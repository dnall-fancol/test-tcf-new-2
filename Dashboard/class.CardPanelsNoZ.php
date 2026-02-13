<?php

require_once(PATH_APPLICATION_BASE.'includes/class.PickupHelper.php');

class CardPanelsNoZ {
    public $id;
    public $topps_card_id;
    public $panel_code;
    public $subset_name;
    public $subset_id;
    public $to_display_name_str;
    public $project_code;

    public $pickup_variable_front;
    public $pickup_variable_back;
    public $has_pickup_variables;
    public $has_pickup_variable_front = false;
    public $has_pickup_variable_back = false;

    public $pickup_card_front;
    public $pickup_card_back;
    public $has_pickup_cards;
    public $has_pickup_card_front = false;
    public $has_pickup_card_back = false;

    public $called_get_pickup_info = false;

    public $pickup_variable_front_card_panel;
    public $pickup_variable_back_card_panel;

    public function __construct($cp_row = null) {
        if($cp_row && is_array($cp_row)) {
            foreach($cp_row as $cp_k => $cp_v) {
                if(property_exists($this, $cp_k))
                    $this->{$cp_k} = $cp_v;
            }
        }

        $this->to_display_name_str = "{$this->topps_card_id}-{$this->panel_code}";
    }

    public function get_pickup_info($override_already_called = false) {
        if($this->called_get_pickup_info && !$override_already_called)
            return;

        $res = mysql_query("SELECT
                                TRIM(pickup_variable_front) pickup_variable_front,
                                TRIM(pickup_variable_back) pickup_variable_back,
                                TRIM(pickup_card_front) pickup_card_front,
                                TRIM(pickup_card_back) pickup_card_back
                            FROM card_subjects
                            WHERE card_panel_id = {$this->id}");

        while($row = mysql_fetch_assoc($res)) {
            if(!empty($row['pickup_variable_front']) && !$this->has_pickup_variable_front) {
                $this->pickup_variable_front = $row['pickup_variable_front'];
                $this->has_pickup_variable_front = true;
                $this->get_pickup_variable_source('F');
            }

            if(!empty($row['pickup_variable_back']) && !$this->has_pickup_variable_back) {
                $this->pickup_variable_back = $row['pickup_variable_back'];
                $this->has_pickup_variable_back = true;
                $this->get_pickup_variable_source('B');
            }

            if(!empty($row['pickup_card_front']) && !$this->has_pickup_card_front) {
                $this->pickup_card_front = $row['pickup_card_front'];
                $this->has_pickup_card_front = true;
            }

            if(!empty($row['pickup_card_back']) && !$this->has_pickup_card_back) {
                $this->pickup_card_back = $row['pickup_card_back'];
                $this->has_pickup_card_back = true;
            }
        }

        if($this->has_pickup_variable_front || $this->has_pickup_variable_back)
            $this->has_pickup_variables = true;

        if($this->has_pickup_card_front || $this->has_pickup_card_back)
            $this->has_pickup_cards = true;

        $this->called_get_pickup_info = true;
    }

    public function get_pickup_variable_source($side) {
        $side_disp = PickupHelper::get_side_from_str($side, 'full');
        $is_side_pickup_variable = "has_pickup_variable_{$side_disp}";

        if($this->{$is_side_pickup_variable}) {
            $pickup_variable_prop = "pickup_variable_{$side_disp}";
            $pickup_variable_val = $this->{$pickup_variable_prop};
            $pu_info_arr = PickupHelper::parse_pickup_column($pickup_variable_val);
            if($pu_info_arr['topps_card_id']) {
                $pr_code = ($pu_info_arr['project_code']) ? $pu_info_arr['project_code'] : $this->project_code;
                $panel_code = ($pu_info_arr['panel_code']) ? $pu_info_arr['panel_code'] : $this->panel_code;

                $panel_ = PickupHelper::get_cp_id_from_card_group($pr_code, $pu_info_arr['topps_card_id'], $panel_code);

                if($panel_) {
                    $cp = CardPanelsNoZ::fetchById($panel_['id']);
                    $pu_var_side_cp_str = "pickup_variable_{$side_disp}_card_panel";
                    $this->{$pu_var_side_cp_str} = $cp;
                    return $this->{$pu_var_side_cp_str};
                }
            }
        }

        return null;
    }

    public function is_pickup_variable_source_pickup_card($side) {
        $side_disp = PickupHelper::get_side_from_str($side, 'full');
        $pu_var_side_cp_str = "pickup_variable_{$side_disp}_card_panel";

        if($this->{$pu_var_side_cp_str})
            return $this->{$pu_var_side_cp_str}->is_pickup_card($side);
        else
            return false;
    }

    public function is_pickup_card($side = null) {
        $this->get_pickup_info();

        if($side) {
            $side_disp = PickupHelper::get_side_from_str($side, 'full');
            $is_side_pickup_variable = "has_pickup_card_{$side_disp}";
            return $this->{$is_side_pickup_variable};
        } else {
            return $this->has_pickup_cards;
        }
    }

    public function display_pu_var_source_is_pu_card_warning_row($side) {
        $side_disp = PickupHelper::get_side_from_str($side, 'full');
        $pickup_variable_prop = "pickup_variable_{$side_disp}";
        $pu_var_side_cp_str = "pickup_variable_{$side_disp}_card_panel";
        $pickup_card_prop = "pickup_card_{$side_disp}";

        $str = "
            <tr>
                <td class='target' id='cpmult_target_{$side}_{$this->id}'>{$this->to_display_name_str}-{$side}</td>
                <td class='source'>{$this->{$pickup_variable_prop}}</td>
                <td class='sources_source'>{$this->{$pu_var_side_cp_str}->{$pickup_card_prop}}</td>
            </tr>
        ";

        return $str;
    }

    protected static $to_select = "
        pr.code project_code,
        su.name subset_name,
        su.id subset_id,
        ca.topps_card_id,
        cp.*,
        sp.panel_code
    ";

    protected static $to_join = "
        FROM projects pr
        INNER JOIN components co ON pr.id = co.project_id
        INNER JOIN subsets su ON co.id = su.component_id
        INNER JOIN cards ca ON su.id = ca.subset_id
        INNER JOIN card_panels cp ON ca.id = cp.card_id
        INNER JOIN subset_panels sp ON cp.subset_panel_id = sp.id
        INNER JOIN card_subjects cs ON cp.id = cs.card_panel_id
    ";

    public static function fetchById($id) {
        $to_sel = self::$to_select;
        $to_join = self::$to_join;

        return self::load_res (
            mysql_query("
                    SELECT
                        {$to_sel}
                    {$to_join}
                    WHERE
                        cp.id = {$id}
                    GROUP BY cp.id
            "),
            true
        );
    }

    public static function fetchBySubsetWithPickupVariables($subset_id) {
        $to_sel = self::$to_select;
        $to_join = self::$to_join;

        return self::load_res (
            mysql_query("
                    SELECT
                        {$to_sel}
                    {$to_join}
                    WHERE
                        ca.active = 1
                        AND ca.subset_id = {$subset_id}
                        AND (TRIM(cs.pickup_variable_front) != '' OR TRIM(cs.pickup_variable_back) != '')
                    GROUP BY cp.id
                    ORDER BY ca.topps_card_id, sp.panel_code
            ")
        );
    }

    public static function fetchByProjectWithPickupVariables($project_id) {
        $to_sel = self::$to_select;
        $to_join = self::$to_join;

        return self::load_res (
            mysql_query("
                    SELECT
                        {$to_sel}
                    {$to_join}
                    WHERE
                        pr.id = {$project_id}
                        AND ca.active = 1
                        AND (TRIM(cs.pickup_variable_front) != '' OR TRIM(cs.pickup_variable_back) != '')
                    GROUP BY cp.id
                    ORDER BY su.name, ca.topps_card_id, sp.panel_code
            ")
        );
    }

    public static function load_res($res, $single = false) {
        $c_panels = array();
        while($cp_row = mysql_fetch_assoc($res)) {
            if($single)
                return new CardPanelsNoZ($cp_row);
            else
                $c_panels[] = new CardPanelsNoZ($cp_row);
        }
        return $c_panels;
    }
}

?>
