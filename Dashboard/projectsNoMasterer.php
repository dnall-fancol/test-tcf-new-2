<?php

require_once('../login/loginChecker.php');

//$notRequiredId = 1005;
$notAssignedId = 68;

$query = "SELECT pr.id, 
                 pr.code, 
                 pr.name,
                 users_mastered_by.username mastered_by_username,
                 users_production_coordinator.username production_coordinator_username
                FROM projects pr
                LEFT JOIN users users_mastered_by ON pr.mastered_by = users_mastered_by.id
                LEFT JOIN users users_production_coordinator ON pr.production_coordinator = users_production_coordinator.id
                WHERE 
                    ((pr.mastered_by IS NULL OR pr.mastered_by = {$notAssignedId} OR pr.mastered_by = 0)
                        OR (pr.production_coordinator IS NULL OR pr.production_coordinator = {$notAssignedId} OR pr.production_coordinator = '' OR pr.production_coordinator = '0'))
                    AND pr.active = 1
                    AND pr.shipped_product = 0
                    AND pr.is_test_project = 0
                    AND pr.code NOT LIKE 'T%'
                ORDER BY pr.code";

$resProjects = mysql_query($query);
$numProjects = mysql_num_rows($resProjects);
$numNoMasterer = 0;
$numNoCoordinator = 0;
?>
    <!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN"
            "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
    <html xmlns="http://www.w3.org/1999/xhtml">
    <head>
        <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
        <title>TCF :: Projects No Mastering/Coord</title>
        <link rel="stylesheet" type="text/css" media="all" href="../css/styles.css"/>
        <link rel="stylesheet" type="text/css" media="all" href="../script/tablesorter-2.17.3/css/theme.default.css"/>

        <style>
            table {
                width: auto;
            }

            #filter_coordinator {
                margin-top: 5px;
            }

            table tbody tr td a {
                text-decoration: none;
            }

            table tbody tr td img.table-td-icon {
                width: 16px;
            }
        </style>
    </head>
<body>
<div id="contatiner">
<?php include('../includes/header.php'); ?>
<?php include('../includes/menu.php'); ?>
    <div id="content">
        <div id="main_content" class="fullwidth">
            <h2>Projects with no mastering or coordinator assignment</h2>

            <div id="top_stats_table"></div>

            <div id="filters">
                <div>
                    <select id="filter_masterer">
                        <option value="all">Any Masterer</option>
                        <option value="none">No Masterer</option>
                        <option value="has">Has Masterer</option>
                    </select>
                </div>
                <div>
                    <select id="filter_coordinator">
                        <option value="all">Any Coordinator</option>
                        <option value="none">No Coordinator</option>
                        <option value="has">Has Coordinator</option>
                    </select>
                </div>
            </div>

            <div>
                <table id="no_masterer_table">
                    <thead>
                    <tr>
                        <th>Project Code</th>
                        <th>Project Name</th>
                        <td>Total Design QT</td>
                        <th>Masterer</th>
                        <th>Coordinator</th>
                        <th class="date-sort master-col">Earliest Master</th>
                        <th class="date-sort r1-col">Earliest R1</th>
                        <th class="date-sort printer-col">Earliest Printer</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php
                    function pgmDateOutput($projectId, $milestoneSystemName, &$hasEstimatedDate)
                    {
                        $resMasterDue = mysql_query("SELECT pgm.estimated_date
                            FROM proofgroup_milestones pgm
                            INNER JOIN project_milestones pm ON pgm.project_milestone_id = pm.id
                            INNER JOIN milestones m ON pm.milestone_id = m.id
                            LEFT JOIN subsets su ON pgm.subset_id = su.id
                            WHERE
                                pm.project_id = {$projectId}
                                AND m.system_name = '{$milestoneSystemName}'
                                AND pgm.estimated_date IS NOT NULL
                                AND pgm.applicable = 1
                                AND (su.id is null OR su.name not like 'zzz%')
                            ORDER BY pgm.estimated_date
                            LIMIT 1");

                        $rowMasterDue = mysql_fetch_assoc($resMasterDue);
                        $masterDueTimestamp = '';
                        $masterDueDate = '';

                        if ($rowMasterDue) {
                            $masterDueTimestamp = strtotime($rowMasterDue['estimated_date']);

                            if ($masterDueTimestamp) {
                                $masterDueDate = date('m/d/Y', $masterDueTimestamp);
                                $hasEstimatedDate = true;
                            } else {
                                $masterDueTimestamp = '';
                            }
                        }

                        $td = "<td data-timestamp='{$masterDueTimestamp}'>";
                        $td .= $masterDueDate;
                        $td .= "</td>";
                        return $td;
                    }

                    while ($rowProject = mysql_fetch_assoc($resProjects)) {
                        if ($rowProject['mastered_by_username'] === 'not_assigned') {
                            $rowProject['mastered_by_username'] = null;
                        }

                        if ($rowProject['production_coordinator_username'] === 'not_assigned') {
                            $rowProject['production_coordinator_username'] = null;
                        }

                        if (!$rowProject['mastered_by_username']) {
                            $numNoMasterer++;
                            $hasMasterer = 0;
                        } else {
                            $hasMasterer = 1;
                        }

                        if (!$rowProject['production_coordinator_username']) {
                            $numNoCoordinator++;
                            $hasCoordinator = 0;
                        } else {
                            $hasCoordinator = 1;
                        }

                        $hasEstimatedDate = false;
                        $dmUpOutput = pgmDateOutput($rowProject['id'], 'dm_up', $hasEstimatedDate);

                        echo "<tr data-has-masterer='{$hasMasterer}' data-has-coordinator='{$hasCoordinator}'>";

                        echo "<td>";
                        echo $rowProject['code'];
                        echo "<a target=\"_blank\" title=\"Edit Project Configuration\" href=\"../ObjectManagementTools/specificProject.php?projectId={$rowProject['id']}\">
                                <img title=\"Edit Project Configuration\" class='table-td-icon' src=\"../ObjectManagementTools/ui/edit.png\"/></a>";
                        echo "</td>";

                        echo "<td>";
                        echo $rowProject['name'];

                        if ($hasEstimatedDate) {
                            echo "<a target=\"_blank\" title=\"View Project Schedule\" href=\"../Scheduling/projectScheduleStatus.php?projectID={$rowProject['id']}&btnSubmit=Show+Status&rows=\">
                                <img title=\"View Project Schedule\" class='table-td-icon' src=\"../images/calendar2.png\"/></a>";
                        } else {
                            echo "<a target=\"_blank\" title=\"Edit Project Schedule\" href=\"../Scheduling/manageProjectSchedule.php?projectID={$rowProject['id']}&btnSubmit=Show+Status&rows=\">
                                <img title=\"Edit Project Schedule\" class='table-td-icon' src=\"../images/calendar2.png\"/></a>";
                        }

                        echo "</td>";

                        echo "<td>";

                        $designCountQ = "SELECT
                                count(*) as total_design_qt
                            FROM projects pr
                            INNER JOIN components c ON c.project_id = pr.id
                            INNER JOIN subsets s ON c.id = s.component_id
                            WHERE
                                pr.id = {$rowProject['id']}
                                AND s.design_not_required = 0
                                AND s.name NOT IN ('PACKAGING', 'SELL SHEET')";

                        $designCountRes = mysql_query($designCountQ);
                        $designCountRow = mysql_fetch_assoc($designCountRes);

                        if ($designCountRow) {
                            echo $designCountRow['total_design_qt'];
                        }

                        echo "</td>";

                        echo "<td>{$rowProject['mastered_by_username']}</td>";
                        echo "<td>{$rowProject['production_coordinator_username']}</td>";
                        echo $dmUpOutput;
                        echo pgmDateOutput($rowProject['id'], 'r1_proofs', $hasEstimatedDate);
                        echo pgmDateOutput($rowProject['id'], 'files_print', $hasEstimatedDate);
                        echo "</tr>";
                    }
                    ?>
                    </tbody>
                </table>
            </div>

            <div id="stats_table">
                <table>
                    <tbody>
                    <tr>
                        <th>Total</th>
                        <td><?php echo $numProjects; ?></td>
                    </tr>
                    <tr>
                        <th>No Masterer</th>
                        <td><?php echo $numNoMasterer; ?></td>
                    </tr>
                    <tr>
                        <th>No Coordinator</th>
                        <td><?php echo $numNoCoordinator; ?></td>
                    </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <script type="text/javascript" src="../script/jquery-1.9.1.min.js"></script>
    <script type="text/javascript" src="../script/tablesorter-2.17.3/js/jquery.tablesorter.min.js"></script>
    <script type="text/javascript" src="../script/tablesorter-2.17.3/js/jquery.tablesorter.widgets.min.js"></script>
    <script>
        $(document).ready(function () {
            $.tablesorter.addParser({
                id: 'scheduledate',
                is: function (s) {
                    return false;
                },
                format: function (s, table, cell) {
                    var $td = $(cell);
                    var ts = $td.data('timestamp');
                    if (!ts) {
                        return '';
                    }
                    return +ts;
                },
                type: 'numeric'
            });

            function get_table_headers($tbl) {
                var headers = {};
                $tbl.find('thead').find('th').each(function () {
                    var $th = $(this);
                    if ($th.hasClass('no-sort')) {
                        headers[$th.index()] = {sorter: false};
                    } else if ($th.hasClass('date-sort')) {
                        headers[$th.index()] = {sorter: 'designscheduledate', empty: 'bottom'};
                    }
                });
                return headers;
            }

            var $ds_tbl = $('#no_masterer_table');
            var ds_headers = get_table_headers($ds_tbl);
            var master_col_i = $ds_tbl.find('thead').find('th.master-col').index();

            $ds_tbl.tablesorter({
                sortList: [[master_col_i, 0]],
                widgets: ["zebra"],
                headers: ds_headers,
                emptyTo: 'bottom'
            });

            let $stats_tbl = $('#stats_table');
            let $top_stats_tbl = $('#top_stats_table');
            $top_stats_tbl.replaceWith($stats_tbl);

            let $mainTable = $('#no_masterer_table')
            let $mainBody = $mainTable.find('tbody');
            let $filterMasterer = $('#filter_masterer');
            let $filterCoordinator = $('#filter_coordinator');

            $filterMasterer.change(filter);
            $filterCoordinator.change(filter);

            function filter() {
                let $trs = $mainBody.find('tr')
                $trs.show()
                let filterMastererVal = $filterMasterer.val()
                let filterCoordinatorVal = $filterCoordinator.val()

                $trs.each(function () {
                    let $tr = $(this)
                    let hideRow = false
                    let hasMasterer = +$tr.data('has-masterer')
                    let hasCoordinator = +$tr.data('has-coordinator')

                    if (filterMastererVal === 'none' && hasMasterer === 1) {
                        hideRow = true
                    } else if (filterMastererVal === 'has' && hasMasterer === 0) {
                        hideRow = true
                    }

                    if (filterCoordinatorVal === 'none' && hasCoordinator === 1) {
                        hideRow = true
                    } else if (filterCoordinatorVal === 'has' && hasCoordinator === 0) {
                        hideRow = true
                    }

                    if (hideRow) {
                        $tr.hide()
                    }
                })

                $mainTable.trigger('update')
            }
        });
    </script>
<?php include('../includes/footer.php'); ?>