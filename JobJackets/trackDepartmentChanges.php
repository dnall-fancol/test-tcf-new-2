<?php

require_once('../login/loginChecker.php');
require_once('../includes/class.JobJackets.php');

$departmentToFromMap = array(
    array('from' => 'VDS', 'to' => 'QC', 'enabled' => false),
    array('from' => 'QC', 'to' => 'Production', 'enabled' => false),
    array('from' => 'VDS', 'to' => 'Retouching', 'enabled' => false),
    array('from' => 'QC', 'to' => 'VDS', 'enabled' => false),
    array('from' => 'VDS', 'to' => 'CTP', 'enabled' => true),
    array('from' => 'QC', 'to' => 'CTP', 'enabled' => true),
    array('from' => 'Retouching', 'to' => 'VDS', 'enabled' => false),
    array('from' => 'Assembly', 'to' => 'QC', 'enabled' => false),
);

$jobJacketsT = new JobJackets();
$departmentsT = new Departments();
$allDepartments = $departmentsT->fetchAll($departmentsT->select()->order('name'));
$departmentNameIdMap = array();
$departmentIdNameMap = array();

foreach ($allDepartments as $allDepartment) {
    $departmentNameIdMap[$allDepartment['name']] = (int)$allDepartment['id'];
    $departmentIdNameMap[(int)$allDepartment['id']] = $allDepartment['name'];
}

$startDate = date('Y-m-d');
$endDate = $startDate;
$splitByRound = true;
$splitByRush = false;
$splitByJJType = false;
$filtered = false;
$rows = array();
$assignmentLogs = array();
$fetchUserTo = false;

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

    if (empty($_GET['Filters']['splitByRound'])) {
        $splitByRound = false;
    }

    if (!empty($_GET['Filters']['splitByRush'])) {
        $splitByRush = true;
    }

    if (!empty($_GET['Filters']['splitByJJType'])) {
        $splitByJJType = true;
    }

    if (!empty($_GET['Filters']['fetchUserTo'])) {
        $fetchUserTo = true;
    }

    foreach ($departmentToFromMap as $deptToFrMK => &$deptToFrM) {
        if (array_key_exists($deptToFrMK, $_GET['Filters']['departmentToFromMap'])) {
            $deptToFrM['enabled'] = true;
        } else {
            $deptToFrM['enabled'] = false;
        }
    }

    $toDepartmentIds = array();
    $fromDepartmentIds = array();

    foreach ($departmentToFromMap as $departmentToFrom) {
        if ($departmentToFrom['enabled']) {
            $toDepartmentIds[] = $departmentNameIdMap[$departmentToFrom['to']];
            $fromDepartmentIds[] = $departmentNameIdMap[$departmentToFrom['from']];
        }
    }

    $impToDepartmentIds = implode(',', $toDepartmentIds);
    $impFromDepartmentIds = implode(',', $fromDepartmentIds);

    $jjActivityQ = "SELECT 
                        pr.code AS project_code,
                        jja.id,
                        jja.created_at,
                        jja.created_by as activity_created_by,
                        jja.job_jacket_id,
                        jja.department_id,
                        jja.highest_proof_set_page_version,
                        jja.previous_value AS prev_department_id,
                        jj.name_description AS job_jacket_name, 
                        jj.card_panel_side,
                        jj.is_rush,
                        u_jja_by.username AS created_by_username,
                        jjt.name AS job_jacket_type_name,
                        jja.correction_quantity AS activity_cq
    FROM projects pr
    INNER JOIN pace_jobs pj ON pr.id = pj.project_id
    INNER JOIN job_jackets jj ON pj.id = jj.pace_job_id
    INNER JOIN job_jacket_activities jja ON jja.job_jacket_id = jj.id 
                                          AND jja.operation = 'move' 
                                          AND jja.created_at >= '{$startDate} 00:00:00'
                                          AND jja.created_at <= '{$endDate} 23:59:59'
                                          AND jja.department_id IN ({$impToDepartmentIds})
                                          AND jja.previous_value IN ({$impFromDepartmentIds})
    LEFT JOIN users u_jja_by ON jja.created_by = u_jja_by.id
    LEFT JOIN job_jacket_types jjt ON jj.job_jacket_type_id = jjt.id
    WHERE pr.active = 1
    ORDER BY 
        jja.created_at DESC";

    $jjActivityRes = mysql_query($jjActivityQ);

    while ($jobJacketActivityRow = mysql_fetch_assoc($jjActivityRes)) {
        $fromDepartmentName = $departmentIdNameMap[(int)$jobJacketActivityRow['prev_department_id']];
        $toDepartmentName = $departmentIdNameMap[(int)$jobJacketActivityRow['department_id']];

        if (in_array(array('from' => $fromDepartmentName, 'to' => $toDepartmentName, 'enabled' => true), $departmentToFromMap, true)) {
            $userTo = '';

            if ($fetchUserTo) {
                $qAssigns = "select 
                                   u_jja_by.username as moved_to
                            from job_jacket_activities jja
                                     LEFT JOIN users u_jja_by ON jja.assigned_user_id = u_jja_by.id
                            where 
                              jja.job_jacket_id = {$jobJacketActivityRow['job_jacket_id']}  
                              and jja.id > {$jobJacketActivityRow['id']}
                              and jja.operation = 'assign'
                              and jja.created_by = {$jobJacketActivityRow['activity_created_by']}
                              and (jja.created_at >= '{$jobJacketActivityRow['created_at']}' AND jja.created_at <= DATE_ADD('{$jobJacketActivityRow['created_at']}', INTERVAL 5 SECOND))
                            order by jja.id
                            limit 1";

                $resAssigns = mysql_query($qAssigns);
                $rowAssign = mysql_fetch_assoc($resAssigns);

                if ($rowAssign && $rowAssign['moved_to']) {
                    $userTo = $rowAssign['moved_to'];
                }
            }

            $createdDate = date('Y-m-d', strtotime($jobJacketActivityRow['created_at']));
            $unqKey = "{$createdDate}_{$fromDepartmentName}_{$toDepartmentName}";

            if ($splitByRound) {
                if ($jobJacketActivityRow['highest_proof_set_page_version'] && $jobJacketActivityRow['highest_proof_set_page_version'] >= 2) {
                    $jobJacketActivityRow['highest_proof_set_page_version'] = '2+';
                }

                $unqKey .= "_{$jobJacketActivityRow['highest_proof_set_page_version']}";
            }

            if ($splitByRush) {
                $unqKey .= "_{$jobJacketActivityRow['is_rush']}";
            }

            if ($splitByJJType) {
                $unqKey .= "_{$jobJacketActivityRow['job_jacket_type_name']}";
            }

            if (!array_key_exists($unqKey, $rows)) {
                $rows[$unqKey] = array(
                    'date' => $createdDate,
                    'department_from' => $fromDepartmentName,
                    'department_to' => $toDepartmentName,
                    'quantity' => 0,
                    'proof_version' => $jobJacketActivityRow['highest_proof_set_page_version'],
                    'is_rush' => $jobJacketActivityRow['is_rush'],
                    'job_jacket_type_name' => $jobJacketActivityRow['job_jacket_type_name'],
                );
            }

            $rows[$unqKey]['quantity'] += 1;

            $assignmentLogs[] = array(
                'date' => $jobJacketActivityRow['created_at'],
                'project_code' => $jobJacketActivityRow['project_code'],
                'job_jacket_name' => $jobJacketActivityRow['job_jacket_name'],
                'card_panel_side' => $jobJacketActivityRow['card_panel_side'],
                'is_rush' => $jobJacketActivityRow['is_rush'],
                'department_from' => $fromDepartmentName,
                'department_to' => $toDepartmentName,
                'by' => $jobJacketActivityRow['created_by_username'],
                'to' => $userTo,
                'cq' => $jobJacketActivityRow['activity_cq'],
                'job_jacket_id' => $jobJacketActivityRow['job_jacket_id'],
                'proof_version' => $jobJacketActivityRow['highest_proof_set_page_version'],
                'job_jacket_type_name' => $jobJacketActivityRow['job_jacket_type_name'],
            );
        }
    }
}
?>
    <!DOCTYPE html
            PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
    <html xmlns="http://www.w3.org/1999/xhtml">
    <head>
        <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
        <title>JJ Track Department Changes</title>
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
                    <h5 style="display: inline;">Job Jacket Department Change Report</h5>
                </div>
            </div>
            <div>
                <div>
                    <div class="filters">
                        <form action="trackDepartmentChanges.php" method="get">
                            <table class="pcr_layout no-bottom-pad-tds">
                                <tbody>
                                <tr>
                                    <td><label>Date Range</label></td>
                                    <td><label>Split By Round</label></td>
                                    <td><label>Split By Rush</label></td>
                                    <td><label>Split By JJ Type</label></td>
                                    <td><label>Fetch User To</label></td>
                                    <td><label>Tracking</label></td>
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
                                    <td><input type="checkbox" id="splitByRound" name="Filters[splitByRound]" value="1"
                                            <?php if ($splitByRound) echo 'checked="checked"'; ?>
                                               tabindex="2"/></td>
                                    <td><input type="checkbox" id="splitByRush" name="Filters[splitByRush]" value="1"
                                            <?php if ($splitByRush) echo 'checked="checked"'; ?>
                                               tabindex="3"/></td>
                                    <td><input type="checkbox" id="splitByJJType" name="Filters[splitByJJType]"
                                               value="1"
                                            <?php if ($splitByJJType) echo 'checked="checked"'; ?>
                                               tabindex="4"/></td>
                                    <td><input type="checkbox" id="fetchUserTo" name="Filters[fetchUserTo]"
                                               value="1"
                                            <?php if ($fetchUserTo) echo 'checked="checked"'; ?>
                                               tabindex="5"/></td>
                                    <td>
                                        <?php foreach ($departmentToFromMap as $deptToFrMK_ => $deptToFrM_) { ?>
                                            <div>
                                                <input type="checkbox"
                                                       name="Filters[departmentToFromMap][<?php echo $deptToFrMK_; ?>]"
                                                       value="<?php echo $deptToFrMK_; ?>"
                                                    <?php if ($deptToFrM_['enabled']) echo 'checked="checked"'; ?>/>
                                                <?php echo "{$deptToFrM_['from']} to {$deptToFrM_['to']}"; ?>
                                            </div>
                                        <?php } ?>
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
                        <h3>Totals</h3>

                        <table id="main-table">
                            <thead>
                            <tr>
                                <th>Date</th>
                                <th>Department From</th>
                                <th>Department To</th>

                                <?php if ($splitByRound) { ?>
                                    <th>R#</th>
                                <?php } ?>

                                <?php if ($splitByRush) { ?>
                                    <th>Rush</th>
                                <?php } ?>

                                <?php if ($splitByJJType) { ?>
                                    <th>JJ Type</th>
                                <?php } ?>

                                <th>Assignments</th>
                            </tr>
                            </thead>
                            <tbody>
                            <?php foreach ($rows as $row) { ?>
                                <tr>
                                    <td><?php echo $row['date']; ?></td>
                                    <td><?php echo $row['department_from']; ?></td>
                                    <td><?php echo $row['department_to']; ?></td>

                                    <?php if ($splitByRound) { ?>
                                        <td><?php echo $row['proof_version']; ?></td>
                                    <?php } ?>

                                    <?php if ($splitByRush) { ?>
                                        <td><?php echo JobJacketRushEnum::description($row['is_rush']); ?></td>
                                    <?php } ?>

                                    <?php if ($splitByJJType) { ?>
                                        <td><?php echo $row['job_jacket_type_name']; ?></td>
                                    <?php } ?>

                                    <td><?php echo $row['quantity']; ?></td>
                                </tr>
                            <?php } ?>
                            </tbody>
                        </table>
                    </div>
                </div>
                <div>
                    <div style="">
                        <h3>Log</h3>

                        <table id="log-table">
                            <thead>
                            <tr>
                                <th>Datetime</th>
                                <th>Project</th>
                                <th>Group</th>
                                <th>Department From</th>
                                <th>Department To</th>
                                <th>R#</th>
                                <th>User From</th>
                                <?php if ($fetchUserTo) { ?><th>User To</th> <?php } ?>
                                <th>CQ</th>
                                <th>Rush</th>
                                <th>JJ Type</th>
                            </tr>
                            </thead>
                            <tbody>
                            <?php foreach ($assignmentLogs as $assignmentLog) { ?>
                                <tr>
                                    <td><?php echo $assignmentLog['date']; ?></td>
                                    <td><?php echo $assignmentLog['project_code']; ?></td>
                                    <td>
                                        <a href="show.php?id=<?php echo $assignmentLog['job_jacket_id']; ?>"
                                           target="_blank">
                                            <?php echo $assignmentLog['job_jacket_name']; ?> -
                                            <?php echo $assignmentLog['card_panel_side']; ?>
                                        </a>
                                    </td>
                                    <td><?php echo $assignmentLog['department_from']; ?></td>
                                    <td><?php echo $assignmentLog['department_to']; ?></td>
                                    <td><?php echo $assignmentLog['proof_version']; ?></td>
                                    <td><?php echo $assignmentLog['by']; ?></td>
                                    <?php if ($fetchUserTo) { ?><td><?php echo $assignmentLog['to']; ?></td><?php } ?>
                                    <td><?php echo $assignmentLog['cq']; ?></td>
                                    <td><?php echo JobJacketRushEnum::description($assignmentLog['is_rush']); ?></td>
                                    <td><?php echo $assignmentLog['job_jacket_type_name']; ?></td>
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
        let logTable;

        $(document).ready(function () {
            let tomorrow = new Date();
            tomorrow.setDate(tomorrow.getDate() + 1);

            flatpickr("#start", {
                altInput: true,
                altFormat: "F j, Y",
                dateFormat: "Y-m-d",
                minDate: '2024-09-26',
                maxDate: tomorrow,
            })

            flatpickr("#end", {
                altInput: true,
                altFormat: "F j, Y",
                dateFormat: "Y-m-d",
                minDate: '2024-09-26',
                maxDate: tomorrow,
            })

            $.fn.dataTable.moment('MM/DD/YYYY h:mm A')

            mainTable = $('#main-table').DataTable({
                "fixedHeader": true,
                "order": [[0, "desc"], [1, "asc"], [2, "asc"], [3, "asc"]],
                "paging": true,
                "lengthMenu": [[25, 50, 100, -1], [25, 50, 100, "All"]],
                "dom": 'Blfrtip',
            })

            logTable = $('#log-table').DataTable({
                "fixedHeader": true,
                "order": [[0, "desc"], [1, "asc"], [2, "asc"], [3, "asc"], [4, "asc"], [5, "asc"]],
                "paging": true,
                "lengthMenu": [[25, 50, 100, -1], [25, 50, 100, "All"]],
                "dom": 'Blfrtip',
            })
        })
    </script>
<?php include('../includes/footer.php'); ?>