<?php

require_once('class.DailyDataAbs.php');

class DailyProofsCPSInfo extends DailyDataAbs {
    protected function load() {

    }

    public static function load_aggregate_cps_proof_date($column, $time1, $time2,
                                                         $status_filter = null, $group_by_week = false) {
        $date_stamp1 = date("m-d-Y", strtotime($time1));
        $date_stamp2 = date("m-d-Y", strtotime($time2));
        $proofs = array();

        if($status_filter)
            $status_join = " AND psp.status='{$status_filter}'";
        else
            $status_join = '';

        if($group_by_week) {
            $date_sel = "
                CONCAT(DATE_FORMAT(STR_TO_DATE(CONCAT(YEAR(ps.{$column}),WEEK(ps.{$column}),' Sunday'), '%X%V %W'),'%m/%d/%Y'),
                ' - ',
                DATE_FORMAT(STR_TO_DATE(CONCAT(YEAR(ps.{$column}),WEEK(ps.{$column}),' Saturday'), '%X%V %W'),'%m/%d/%Y'))
                AS `date`,";
            $group_by = "CONCAT(YEAR(ps.{$column}), '/', WEEK(ps.{$column}))";
        } else {
            $date_sel = "ps.{$column} AS `date`,";
            $group_by = "YEAR(ps.{$column}), MONTH(ps.{$column}), DAY(ps.{$column})";
        }

        $res = mysql_query("SELECT
                                {$date_sel}
                                COUNT(*) AS num
                            FROM proof_set_pages psp
                            INNER JOIN proof_sets ps ON psp.proof_set_id = ps.id
                                                     AND ps.licensor_num=0
                                                     AND ps.robot_round_letter=''
                                                     AND ps.date_published!='0000-00-00 00:00:00'
                            WHERE
                                psp.is_blank=0
                                {$status_join}
                                AND DATE(ps.{$column}) BETWEEN
                                STR_TO_DATE('{$date_stamp1}','%m-%d-%Y') AND STR_TO_DATE('{$date_stamp2}','%m-%d-%Y')
                            GROUP BY {$group_by}
                            ORDER BY ps.{$column}");

        while($row = mysql_fetch_assoc($res)) {
            $cr = new DailyProofsCPSInfo(null, $time1, $time2, true);

            $cr->num = $row['num'];

            if($group_by_week)
                $cr->time_disp = $row['date'];
            else
                $cr->time_disp = date("m/d/Y", strtotime($row['date']));

            $proofs[] = $cr;
        }

        return $proofs;
    }
}

?>
