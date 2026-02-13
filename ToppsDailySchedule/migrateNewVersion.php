<?php
require_once('../includes/config.inc.php');
require_once('../includes/class.ToppsDailyScheduleRows.php');

mysql_query("UPDATE topps_daily_schedule_cells SET cache_html = NULL");

$tdsRowsT = new ToppsDailyScheduleRows();

foreach($tdsRowsT->fetchAllFrequent() as $tdsRow) {
    foreach($tdsRow->get_cells() as $tdsCell) {
        $tdsCell->getHTML($tdsRow);
    }
}
