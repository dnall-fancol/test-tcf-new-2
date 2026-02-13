<?php

require_once('../login/loginChecker.php');
require_once('../includes/class.JobJackets.php');

$jobJacketsT = new JobJackets();
$startDate = date('Y-m-d');
$endDate = $startDate;
$filtered = false;
$totals = array();
$rows = array();
$assChoices = assignmentChoices(null, false);
$vdsUserList = $assChoices['VDS']['users'];
$qcUserList = $assChoices['QC']['users'];
$userIdsToInclude = array();

foreach ($vdsUserList as $vdsUser) {
    $userIdsToInclude[] = $vdsUser['id'];
}

$userIdsToIncludeStr = implode(',', $userIdsToInclude);

$qcUserIds = array();

foreach ($qcUserList as $qcUser) {
    $qcUserIds[] = (int)$qcUser['id'];
}

if (!empty($_GET['Filters']) && is_array($_GET['Filters'])) {
    $filtered = true;
    $startTime = strtotime($_GET['Filters']['start']);
    $endTime = strtotime($_GET['Filters']['end']);

    if ($startTime) {
        $startDate = date('Y-m-d', $startTime);
    }

    if ($endTime) {
        $endDate = date('Y-m-d', $endTime);
    }

    $jjActivityQ = "SELECT
                        pr.code AS project_code,
                        jj.name_description AS job_jacket_name,
                        jj.card_panel_side,
                        jj.id,
                        jja.id AS activity_id,
                        jja.created_at,
                        jja.assigned_user_id,
                        jja.correction_quantity,
                        u_jja_to.username AS assigned_to_username
    FROM projects pr
    INNER JOIN pace_jobs pj ON pr.id = pj.project_id
    INNER JOIN job_jackets jj ON pj.id = jj.pace_job_id
    INNER JOIN job_jacket_activities jja ON jja.job_jacket_id = jj.id
                                          AND jja.operation = 'assign'
                                          AND jja.created_at >= '{$startDate} 00:00:00'
                                          AND jja.created_at <= '{$endDate} 23:59:59'
                                          AND jja.assigned_user_id IN ({$userIdsToIncludeStr})
    INNER JOIN users u_jja_to ON jja.assigned_user_id = u_jja_to.id
    ORDER BY
        jja.id";

    $jjActivityRes = mysql_query($jjActivityQ);

    while ($jobJacketActivityRow = mysql_fetch_assoc($jjActivityRes)) {
        $qAssigns = "select 
                            jja.created_at,
                            jja.assigned_user_id,
                            u_jja_to.username as assigned_to_qc_username
                            from job_jacket_activities jja
                            INNER JOIN users u_jja_to ON jja.assigned_user_id = u_jja_to.id
                            where 
                              jja.job_jacket_id = {$jobJacketActivityRow['id']}
                              and jja.id > {$jobJacketActivityRow['activity_id']}
                              and (jja.operation = 'assign' and jja.assigned_user_id != {$jobJacketActivityRow['assigned_user_id']})
                            order by jja.id
                            limit 1";

        $resAssigns = mysql_query($qAssigns);
        $rowAssign = mysql_fetch_assoc($resAssigns);

        if (!array_key_exists($jobJacketActivityRow['assigned_to_username'], $totals)) {
            $totals[$jobJacketActivityRow['assigned_to_username']] = array(
                    'seconds' => 0,
                    'assignments' => 0,
                    'total' => 0,
            );
        }

        $jobJacketActivityRow['qc_username'] = '';
        $jobJacketActivityRow['created_at_end'] = '';
        $jobJacketActivityRow['time_with'] = '';

        if ($rowAssign) {
            if (in_array((int)$rowAssign['assigned_user_id'], $qcUserIds, true)) {
                $jobJacketActivityRow['qc_username'] = $rowAssign['assigned_to_qc_username'];
                $createdStart = strtotime($jobJacketActivityRow['created_at']);
                $createdEnd = strtotime($rowAssign['created_at']);
                $secondsWith = $createdEnd - $createdStart;

                if ($secondsWith) {
                    $jobJacketActivityRow['created_at_end'] = $rowAssign['created_at'];
                    $jobJacketActivityRow['time_with'] = secondsToHumanReadable($secondsWith);

                    $totals[$jobJacketActivityRow['assigned_to_username']]['seconds'] += $secondsWith;
                    $totals[$jobJacketActivityRow['assigned_to_username']]['assignments']++;

                    $rows[] = $jobJacketActivityRow;
                    $totals[$jobJacketActivityRow['assigned_to_username']]['total']++;
                }
            }
        } else {
            $rows[] = $jobJacketActivityRow;
            $totals[$jobJacketActivityRow['assigned_to_username']]['total']++;
        }
    }
}

function secondsToHumanReadable($secondsWith)
{
    $time_with_readable = '';
    $days = floor($secondsWith / 86400);
    $hours = floor(($secondsWith % 86400) / 3600);
    $minutes = floor(($secondsWith % 3600) / 60);
    $seconds = $secondsWith % 60;

    if ($days > 0) {
        $time_with_readable .= $days . ' day' . ($days != 1 ? 's' : '') . ' ';
    }

    if ($hours > 0) {
        $time_with_readable .= $hours . ' hour' . ($hours != 1 ? 's' : '') . ' ';
    }

    if ($minutes > 0) {
        $time_with_readable .= $minutes . ' minute' . ($minutes != 1 ? 's' : '') . ' ';
    }

    if ($seconds > 0 || $time_with_readable == '') {
        $time_with_readable .= $seconds . ' second' . ($seconds != 1 ? 's' : '');
    }

    return trim($time_with_readable);
}

?>
    <!DOCTYPE html
            PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
    <html xmlns="http://www.w3.org/1999/xhtml">
    <head>
        <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
        <title>JJ Track User Assignment Time</title>
        <link rel="stylesheet" type="text/css" media="all" href="../css/styles.css"/>
        <link rel="stylesheet" type="text/css" media="all" href="../css/page_full_width_flow.css"/>
        <link rel="stylesheet" href="//cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
        <link rel="stylesheet" href="../css/product_change_request.css"/>
        <link rel="stylesheet" href="job_jackets.css"/>
        <link rel="stylesheet" type="text/css" href="DataTables/datatables.min.css"/>

        <style type="text/css">
            #content {
                width: 97%;
                padding-right: 35px !important;
            }

            table {
                height: auto;
                width: auto;
            }

            #main-table_filter {
                display: block;
            }

            .clearfix:after {
                content: ".";
                visibility: hidden;
                display: block;
                height: 0;
                clear: both;
            }
        </style>
    </head>
<body class="pcr_index">
<div id="contatiner">
<?php include('../includes/header.php'); ?>
<?php include('../includes/menu.php'); ?>
    <div id="content">
        <div id="main_content" class="fullwidth">
            <div style="margin-bottom: 10px;" class="">
                <div style="">
                    <h5 style="display: inline;">Job Jacket User Assignment Timings</h5>
                </div>
            </div>
            <div>
                <div>
                    <div class="filters">
                        <form action="trackAssignmentTime.php" method="get">
                            <table class="pcr_layout no-bottom-pad-tds">
                                <tbody>
                                <tr>
                                    <td><label>Date Range</label></td>
                                    <td></td>
                                </tr>
                                <tr>
                                    <td>
                                        <input type="text" id="start" name="Filters[start]" tabindex="0"
                                               value="<?php echo $startDate; ?>">

                                        <div style="font-weight: bold; margin-top: 5px; margin-bottom: 5px; margin-left: 5px;">
                                            to
                                        </div>

                                        <input type="text" id="end" name="Filters[end]" tabindex="1"
                                               value="<?php echo $endDate; ?>">
                                    </td>
                                    <td>
                                        <input type="submit" name="Filters[submit]" value="Search" id="filters_submit"
                                               tabindex="6">
                                    </td>
                                </tr>
                                </tbody>
                            </table>
                        </form>
                    </div>
                </div>
            </div>
            <?php if ($filtered) { ?>
                <div>
                    <div style="width: 600px !important;">
                        <table id="main-table">
                            <thead>
                            <tr>
                                <th>VDS User</th>
                                <th>Total Seconds</th>
                                <th>Num Sent Qc</th>
                                <th>Average Time (to qc)</th>
                                <th>Num Total (including not reassigned yet)</th>
                            </tr>
                            </thead>
                            <tbody>
                            <?php foreach ($totals as $totalUser => $totalData) { ?>
                                <tr>
                                    <td><?php echo $totalUser; ?></td>
                                    <td><?php echo $totalData['seconds']; ?></td>
                                    <td><?php echo $totalData['assignments']; ?></td>
                                    <?php
                                    $totalAvg = ceil($totalData['seconds'] / $totalData['assignments']);
                                    ?>
                                    <td><?php echo secondsToHumanReadable($totalAvg); ?></td>
                                    <td><?php echo $totalData['total']; ?></td>
                                </tr>
                            <?php } ?>
                            </tbody>
                        </table>
                    </div>
                </div>
                <div style="margin-top: 20px;">
                    <div style="width: 600px !important;">
                        <table id="main-table2">
                            <thead>
                            <tr>
                                <th>Initial Assignment</th>
                                <th>End Assignment</th>
                                <th>Project</th>
                                <th>Group</th>
                                <th>Side</th>
                                <th>CQ</th>
                                <th>Assigned To</th>
                                <th>Time With</th>
                                <th>Assigned to QC User</th>
                            </tr>
                            </thead>
                            <tbody>
                            <?php foreach ($rows as $row) { ?>
                                <tr>
                                    <td><?php echo $row['created_at']; ?></td>
                                    <td><?php echo $row['created_at_end']; ?></td>
                                    <td><?php echo $row['project_code']; ?></td>
                                    <td><?php echo $row['job_jacket_name']; ?></td>
                                    <td><?php echo $row['card_panel_side']; ?></td>
                                    <td><?php echo $row['correction_quantity']; ?></td>
                                    <td><?php echo $row['assigned_to_username']; ?></td>
                                    <td><?php echo $row['time_with']; ?></td>
                                    <td><?php echo $row['qc_username']; ?></td>
                                </tr>
                            <?php } ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            <?php } else { ?>
                <b>Please select a date range to display.</b>
            <?php } ?>
        </div>
    </div>

    <script type="text/javascript" src="DataTables/datatables.min.js"></script>
    <script src="//cdn.jsdelivr.net/npm/flatpickr"></script>
    <script type="text/javascript" src="assets/moment.min.js"></script>
    <script type="text/javascript" src="assets/datetime-moment.js"></script>

    <script type="text/javascript">
        let mainTable;
        let mainTable2;

        $(document).ready(function () {
            let tomorrow = new Date();
            tomorrow.setDate(tomorrow.getDate() + 1);

            flatpickr("#start", {
                altInput: true,
                altFormat: "F j, Y",
                dateFormat: "Y-m-d",
                minDate: '2025-01-01',
                maxDate: tomorrow,
            })

            flatpickr("#end", {
                altInput: true,
                altFormat: "F j, Y",
                dateFormat: "Y-m-d",
                minDate: '2025-01-02',
                maxDate: tomorrow,
            })

            $.fn.dataTable.moment('MM/DD/YYYY h:mm A')

            mainTable = $('#main-table').DataTable({
                "fixedHeader": true,
                "order": [[0, "asc"],],
                "paging": false,
                "dom": 'Blfrtip',
            })

            mainTable2 = $('#main-table2').DataTable({
                "fixedHeader": true,
                "order": [[0, "asc"],],
                "paging": false,
                "dom": 'Blfrtip',
            })
        })
    </script>
<?php include('../includes/footer.php'); ?>