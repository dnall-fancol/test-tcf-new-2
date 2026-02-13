<?php

require_once('class.DailyDataAbs.php');

class DailyCropped extends DailyDataAbs {
    protected function load() {
        $date_stamp = date("m-d", strtotime($this->time_str));

        if(!$this->project) {
            $where = "DATE_FORMAT(ci.cropster_dt,'%m-%d') = '{$date_stamp}'";
        } else {
            $where = "c.project_id={$this->project['id']}
                      AND DATE_FORMAT(ci.cropster_dt,'%m-%d') = '{$date_stamp}'";
        }

        $res = mysql_query("SELECT
                                ci.*
                            FROM cards ca
                            INNER JOIN card_panels cp ON ca.id = cp.card_id
                            INNER JOIN card_images ci ON cp.id = ci.card_panel_id
                            INNER JOIN subsets s ON ca.subset_id = s.id
                            INNER JOIN components c ON s.component_id = c.id
                            WHERE
                                {$where}");
        
        $this->num = mysql_num_rows($res);
    }

    public static function load_aggregate($time1, $time2, $group_by_week = false) {
        $date_stamp1 = date("m-d-Y", strtotime($time1));
        $date_stamp2 = date("m-d-Y", strtotime($time2));
        $cropped = array();

        if($group_by_week) {
            $date_sel = "
                CONCAT(DATE_FORMAT(STR_TO_DATE(CONCAT(YEAR(ci.cropster_dt),WEEK(ci.cropster_dt),' Sunday'), '%X%V %W'),'%m/%d/%Y'),
                ' - ',
                DATE_FORMAT(STR_TO_DATE(CONCAT(YEAR(ci.cropster_dt),WEEK(ci.cropster_dt),' Saturday'), '%X%V %W'),'%m/%d/%Y'))
                 AS `cropster_dt`,";
            $group_by = "CONCAT(YEAR(ci.cropster_dt), '/', WEEK(ci.cropster_dt))";
        } else {
            $date_sel = "ci.cropster_dt,";
            $group_by = "YEAR(ci.cropster_dt), MONTH(ci.cropster_dt), DAY(ci.cropster_dt)";
        }

        $res = mysql_query("SELECT
                                {$date_sel}
                                COUNT(*) AS num_cropped
                            FROM card_images ci
                            WHERE
                                DATE(ci.cropster_dt) BETWEEN
                                STR_TO_DATE('{$date_stamp1}','%m-%d-%Y') AND STR_TO_DATE('{$date_stamp2}','%m-%d-%Y')
                            GROUP BY {$group_by}
                            ORDER BY ci.cropster_dt");

        while($row = mysql_fetch_assoc($res)) {
            $cr = new DailyCropped(null, $time1, $time2, true);
            $cr->num = $row['num_cropped'];

            if($group_by_week)
                $cr->time_disp = $row['cropster_dt'];
            else
                $cr->time_disp = date("m/d/Y", strtotime($row['cropster_dt']));

            $cropped[] = $cr;
        }

        return $cropped;
    }
}

?>
