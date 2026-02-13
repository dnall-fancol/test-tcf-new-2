<?php
function removeDeletedSubsetsFromTDS() {
    $tdsRowsT = new ToppsDailyScheduleRows();
    $q = "SELECT tds_row.*
        FROM topps_daily_schedule_rows tds_row
        LEFT JOIN subsets su ON tds_row.subset_id = su.id
        WHERE
            tds_row.subset_id > 0
            AND su.id IS NULL
        ";
    $res = mysql_query($q);
    $removed_i = 0;
    while($row = mysql_fetch_assoc($res)) {
        if($tdsRow = $tdsRowsT->fetchById($row['id'])) {
            $tdsRow->manuallyHide(68);
        }
        $removed_i++;
    }
    return $removed_i;
}
