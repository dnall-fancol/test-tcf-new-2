<?php

abstract class DailyDataAbs {
    public $project = null;
    public $time_str;
    public $time_disp = '';
    public $time_2_str;
    public $num;

    public function __construct($project = null, $time_str = 'now', $time2_str = '-7 day', $already_loaded = false) {
        $this->time_disp = date("Y-m-d", strtotime($time_str));
        $this->project = $project;
        $this->time_str = $time_str;
        $this->time_2_str = $time2_str;

        if(!$already_loaded)
            $this->load();
    }

    public static function load_aggregate_proof_date($column, $time1, $time2, $group_by_week = false) {
        $date_stamp1 = date("m-d-Y", strtotime($time1));
        $date_stamp2 = date("m-d-Y", strtotime($time2));
        $proofs = array();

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
                            FROM
                                (SELECT psp.proof_set_id
                                 FROM proof_set_pages psp
                                 WHERE
                                     psp.is_blank=0
                                 GROUP by psp.proof_set_id) psp
                            INNER JOIN proof_sets ps ON psp.proof_set_id = ps.id
                                                     AND ps.licensor_num=0
                                                     AND ps.robot_round_letter=''
                                                     AND ps.date_published!='0000-00-00 00:00:00'
                            WHERE
                                DATE(ps.{$column}) BETWEEN
                                STR_TO_DATE('{$date_stamp1}','%m-%d-%Y') AND STR_TO_DATE('{$date_stamp2}','%m-%d-%Y')
                            GROUP BY {$group_by}
                            ORDER BY ps.{$column}");

        while($row = mysql_fetch_assoc($res)) {
            if($column == 'date_checked_in')
                $cr = new DailyProofsReturned(null, $time1, $time2, true);
            else
                $cr = new DailyProofsPublished(null, $time1, $time2, true);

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
