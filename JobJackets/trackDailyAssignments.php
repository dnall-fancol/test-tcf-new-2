<?php

require_once('../login/loginChecker.php');
require_once('../includes/class.JobJackets.php');

$jobJacketsT = new JobJackets();
$startDate = date('Y-m-d');
$endDate = $startDate;
$selectedUser = null;
$filtered = false;
$rows = array();
$userList = assignmentChoices('FL');
$userList = $userList['VDS']['users'];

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

    $usersT = new Users();
    $selectedUser = $usersT->fetchById((int)$_GET['Filters']['user']);

    $jjActivityQ = "SELECT
                        pr.code AS project_code,
                        jj.name_description AS job_jacket_name,
                        jj.card_panel_side,
                        jj.id,
                        jj.is_rush,
                        jja.id AS activity_id,
                        jja.created_at,
                        jja.highest_proof_set_page_version,
                        jja.correction_quantity AS activity_cq,
                        u_jja_to.username AS assigned_to_username,
                        u_jja_from.username AS assigned_from_username,
                        u_jja_by.username AS created_by_username,
                        dep_jja.name AS department_name
    FROM projects pr
    INNER JOIN pace_jobs pj ON pr.id = pj.project_id
    INNER JOIN job_jackets jj ON pj.id = jj.pace_job_id
    LEFT JOIN job_jacket_activities jja ON jja.job_jacket_id = jj.id
                                          AND jja.operation = 'assign'
                                          AND jja.created_at >= '{$startDate} 00:00:00'
                                          AND jja.created_at <= '{$endDate} 23:59:59'
    LEFT JOIN users u_jja_to ON jja.assigned_user_id = u_jja_to.id
    LEFT JOIN users u_jja_from
            ON CAST(jja.previous_value AS UNSIGNED) = u_jja_from.id
    LEFT JOIN users u_jja_by ON jja.created_by = u_jja_by.id
    LEFT JOIN departments dep_jja ON jja.department_id = dep_jja.id
    WHERE
        pr.active = 1
        AND jj.is_archived = 0
        AND (jj.assigned_user_id = {$selectedUser->id}
            OR jja.assigned_user_id = {$selectedUser->id}
            OR jja.previous_value = '{$selectedUser->id}')
    ORDER BY
        jja.created_at DESC";

    $jjActivityRes = mysql_query($jjActivityQ);

    while ($jobJacketActivityRow = mysql_fetch_assoc($jjActivityRes)) {
        if (!$jobJacketActivityRow['activity_id']) {
            $resActivity = mysql_query("SELECT
                        jja.id AS activity_id,
                        jja.created_at,
                        jja.highest_proof_set_page_version,
                        jja.correction_quantity AS activity_cq,
                        u_jja_to.username AS assigned_to_username,
                        u_jja_from.username AS assigned_from_username,
                        u_jja_by.username AS created_by_username,
                        dep_jja.name AS department_name
                FROM job_jacket_activities jja
                LEFT JOIN users u_jja_to ON jja.assigned_user_id = u_jja_to.id
                LEFT JOIN users u_jja_from
                        ON CAST(jja.previous_value AS UNSIGNED) = u_jja_from.id
                LEFT JOIN users u_jja_by ON jja.created_by = u_jja_by.id
                LEFT JOIN departments dep_jja ON jja.department_id = dep_jja.id
                WHERE 
                    jja.job_jacket_id = {$jobJacketActivityRow['id']}
                    AND jja.operation = 'assign'
                    AND jja.assigned_user_id = {$selectedUser->id}
                ORDER BY jja.id DESC
                LIMIT 1");

            $rowActivity = mysql_fetch_assoc($resActivity);

            if ($rowActivity && $rowActivity['activity_id']) {
                foreach ($rowActivity as $raK => $raV) {
                    $jobJacketActivityRow[$raK] = $raV;
                }
            }
        }

        $rows[] = $jobJacketActivityRow;
    }
}

?>
    <!DOCTYPE html
            PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
    <html xmlns="http://www.w3.org/1999/xhtml">
    <head>
        <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
        <title>JJ Track User Assignments</title>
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
                    <h5 style="display: inline;">Job Jacket Daily Assignments</h5>
                </div>
            </div>
            <div>
                <div>
                    <div class="filters">
                        <form action="trackDailyAssignments.php" method="get">
                            <table class="pcr_layout no-bottom-pad-tds">
                                <tbody>
                                <tr>
                                    <td><label>Date Range</label></td>
                                    <td><label>User</label></td>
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
                                        <select name="Filters[user]" tabindex="2">
                                            <option value="">Select User</option>
                                            <?php foreach ($userList as $vdsUser) { ?>
                                                <option value="<?php echo $vdsUser['id']; ?>"
                                                        <?php if ($selectedUser && $vdsUser['id'] == $selectedUser['id']) { ?>selected="selected"<?php } ?>>
                                                    <?php echo $vdsUser['username']; ?>
                                                </option>
                                            <?php } ?>
                                        </select>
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
                                <th>Date</th>
                                <th>Project</th>
                                <th>Group</th>
                                <th>Side</th>
                                <th>Department</th>
                                <th>Proof Version</th>
                                <th>CQ</th>
                                <th>Rush</th>
                                <th>Assigned To</th>
                                <th>Assigned From</th>
                                <th>Assigned By</th>
                            </tr>
                            </thead>
                            <tbody>
                            <?php foreach ($rows as $row) { ?>
                                <tr>
                                    <td><?php echo $row['created_at']; ?></td>
                                    <td><?php echo $row['project_code']; ?></td>
                                    <td><?php echo $row['job_jacket_name']; ?></td>
                                    <td><?php echo $row['card_panel_side']; ?></td>
                                    <td><?php echo $row['department_name']; ?></td>
                                    <td><?php echo $row['highest_proof_set_page_version']; ?></td>
                                    <td><?php echo $row['activity_cq']; ?></td>
                                    <td><?php echo JobJacketRushEnum::description($row['is_rush']); ?></td>
                                    <td><?php echo $row['assigned_to_username']; ?></td>
                                    <td><?php echo $row['assigned_from_username']; ?></td>
                                    <td><?php echo $row['created_by_username']; ?></td>
                                </tr>
                            <?php } ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            <?php } else { ?>
                <b>Please select a date range and user to display.</b>
            <?php } ?>
        </div>
    </div>

    <script type="text/javascript" src="DataTables/datatables.min.js"></script>
    <script src="//cdn.jsdelivr.net/npm/flatpickr"></script>
    <script type="text/javascript" src="assets/moment.min.js"></script>
    <script type="text/javascript" src="assets/datetime-moment.js"></script>

    <script type="text/javascript">
        let mainTable;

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
                "order": [[0, "desc"],],
                "paging": false,
                "dom": 'Blfrtip',
            })
        })
    </script>
<?php include('../includes/footer.php'); ?>