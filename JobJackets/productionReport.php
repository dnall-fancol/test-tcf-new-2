<?php

require_once('../login/loginChecker.php');
require_once('../includes/class.JobJackets.php');

$jobJacketsT = new JobJackets();
$departmentsT = new Departments();
$productionDepartment = $departmentsT->fetchByName('Production');
$startTime = null;
$endTime = null;
$assignedUserId = null;

if (!empty($_GET['userId'])) {
    $assignedUserId = (int)$_GET['userId'];
}

if (!$assignedUserId) {
    $assignedUserId = $User->id;
}

if (!empty($_GET['Filters'])) {
    $startTime = strtotime($_GET['start']);
    $endTime = strtotime($_GET['end']);
}

if (!$startTime) {
    $startTime = strtotime('yesterday');
}

if (!$endTime) {
    $endTime = strtotime('yesterday');
}

$startDate = date('Y-m-d', $startTime);
$endDate = date('Y-m-d', $endTime);

$query = "SELECT jj.id job_jacket_id, jja.created_at activity_created_at
    FROM job_jackets jj
    INNER JOIN job_jacket_activities jja ON jj.id = jja.job_jacket_id
    WHERE
        jj.assigned_user_id = {$assignedUserId}
        AND jj.department_id = {$productionDepartment->id}
        AND jja.department_id = {$productionDepartment->id}
        AND jja.operation = 'move'
        AND DATE(jja.created_at) >= '{$startDate}' 
        AND DATE(jja.created_at) <= '{$endDate}'
    ORDER BY 
        jja.created_at DESC";
//echo $query;
$res = mysql_query($query);
?>
    <!DOCTYPE html
            PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
    <html xmlns="http://www.w3.org/1999/xhtml">
    <head>
        <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
        <title>Job Jackets Production Assignment Report</title>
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
        </style>
    </head>
<body class="pcr_index">
<div id="contatiner">
<?php include('../includes/header.php'); ?>
<?php include('../includes/menu.php'); ?>
    <div id="content">
        <div id="main_content" class="fullwidth">
            <div style="margin-bottom: 10px;">
                <h5 style="display: inline;">Job Jacket Production Assignment Report</h5>
            </div>
            <div>
                <div>
                    <div class="filters">
                        <form action="productionReport.php" method="get">
                            <table class="pcr_layout no-bottom-pad-tds">
                                <tbody>
                                <tr>
                                    <td><label>Start</label></td>
                                    <td><label>End</label></td>
                                    <td></td>
                                </tr>
                                <tr>
                                    <td>
                                        <input type="text" id="start" name="start" tabindex="0"
                                               value="<?php echo $startDate; ?>">
                                    </td>
                                    <td>
                                        <input type="text" id="end" name="end" tabindex="1"
                                               value="<?php echo $endDate; ?>">
                                    </td>
                                    <td>
                                        <input type="submit" name="Filters" value="Search" id="filters_submit"
                                               tabindex="2">
                                    </td>
                                </tr>
                                </tbody>
                            </table>
                        </form>
                    </div>
                </div>
            </div>
            <div>
                <div>
                    <table id="main-table">
                        <thead>
                        <tr>
                            <th>Project</th>
                            <th>Description</th>
                            <th>Side</th>
                            <th>Moved Time</th>
                            <th>Note</th>
                        </tr>
                        </thead>
                        <tbody>
                        <?php
                        $reviewedJobJackets = array();
                        ?>
                        <?php while ($row = mysql_fetch_assoc($res)) { ?>
                            <?php
                            if (in_array($row['job_jacket_id'], $reviewedJobJackets, true)) {
                                continue;
                            }

                            $reviewedJobJackets[] = $row['job_jacket_id'];
                            $jobJacket = $jobJacketsT->fetchById($row['job_jacket_id']);
                            $activityCreated = date('m/d/Y g:i A', strtotime($row['activity_created_at']));
                            ?>
                            <tr>
                                <td><?php echo $jobJacket->paceJob()->project()->code; ?></td>
                                <td><?php echo $jobJacket->paceJobPart()->getGroupName(); ?></td>
                                <td><?php echo $jobJacket->card_panel_side; ?></td>
                                <td><?php echo $activityCreated; ?></td>
                                <td><?php echo nl2br($jobJacket->note); ?></td>
                            </tr>
                        <?php } ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <script type="text/javascript" src="DataTables/datatables.min.js"></script>
    <script src="//cdn.jsdelivr.net/npm/flatpickr"></script>
    <script type="text/javascript" src="assets/moment.min.js"></script>
    <script type="text/javascript" src="assets/datetime-moment.js"></script>

    <script type="text/javascript">
        let mainTable;

        $(document).ready(function () {
            flatpickr("#start", {
                altInput: true,
                altFormat: "F j, Y",
                dateFormat: "Y-m-d",
            })

            flatpickr("#end", {
                altInput: true,
                altFormat: "F j, Y",
                dateFormat: "Y-m-d",
            })

            $.fn.dataTable.moment('MM/DD/YYYY h:mm A')

            mainTable = $('#main-table').DataTable({
                "fixedHeader": true,
                "order": [[3, "desc"]],
                "paging": false,
                "dom": 'Blfrtip',
            })
        })
    </script>
<?php include('../includes/footer.php'); ?>