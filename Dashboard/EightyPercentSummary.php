<?php
ini_set("max_execution_time", "160");
set_time_limit(160);

require_once('../login/loginChecker.php');
require_once('class.EightyPercentImages.php');

$reportRes = EightyPercentImages::summaryReportQuery();

$coordinatorFilterList = array();
$projectCodeFilterList = array();
$sideFilterList = array();
?>
    <!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN"
            "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
    <html xmlns="http://www.w3.org/1999/xhtml">
    <head>
        <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
        <title>TCF 80% Images Summary</title>
        <link rel="stylesheet" type="text/css" media="all" href="../css/styles.css"/>
        <link rel="stylesheet" type="text/css" media="all" href="../css/page_full_width_flow.css"/>
        <link rel="stylesheet" type="text/css" media="all" href="../css/subset_images_styles.css"/>
        <link rel="stylesheet" type="text/css" media="all" href="../script/tablesorter-2.17.3/css/theme.default.css"/>
        <style type="text/css">
            #main_content {
                width: 99% !important;
            }

            .summary-wrap {
                margin-top: 10px;
            }

            .summary-table {
                width: auto;
            }

            .filters {
                margin-top: 10px;
            }

            .filters .filter-inline {
                display: inline;
                float: left;
                margin-right: 15px;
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
<body>
<div id="contatiner">
<?php include('../includes/header.php'); ?>
<?php include('../includes/menu.php'); ?>
    <div id="content">
        <div id="main_content" class="fullwidth">
            <h5>80% Images Summary</h5>
            <div class="filters">
                <div class="filter-inline">
                    <label for="coordinator_filter">Coordinator</label>
                    <select id="coordinator_filter"></select>
                </div>
                <div class="filter-inline">
                    <label for="project_code_filter">Project</label>
                    <select id="project_code_filter"></select>
                </div>
                <div class="filter-inline">
                    <label for="side_filter">Side</label>
                    <select id="side_filter"></select>
                </div>
            </div>
            <div class="clearfix"></div>
            <div class="summary-wrap">
                <table class="summary-table">
                    <thead>
                    <tr>
                        <th>Added</th>
                        <th>Coordinator</th>
                        <th>Project</th>
                        <th>Subset/Board</th>
                        <th>Side</th>
                        <th>Expected</th>
                        <th>Ready</th>
                        <th>%</th>
                        <th>Received</th>
                        <th>Pickups</th>
                        <th>Missing</th>
                        <th>Notified</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php while ($row = mysql_fetch_assoc($reportRes)) { ?>
                        <tr class="summary-row"
                            data-project-code="<?php echo $row['code']; ?>"
                            data-coordinator="<?php echo $row['username']; ?>"
                            data-side="<?php echo $row['side']; ?>">
                            <td><?php echo $row['created_at']; ?></td>
                            <td><?php echo $row['username']; ?></td>
                            <td><?php echo $row['code']; ?></td>
                            <td><?php echo $row['name']; ?></td>
                            <td><?php echo $row['side']; ?></td>
                            <td><?php echo $row['images_expected']; ?></td>
                            <td><?php echo $row['images_ready']; ?></td>
                            <td>
                                <?php echo EightyPercentImages::calculatePercentage($row['images_expected'], $row['images_ready']); ?>
                                %
                            </td>
                            <td><?php echo $row['images_received']; ?></td>
                            <td><?php echo $row['images_pickups']; ?></td>
                            <td><?php echo $row['images_missing']; ?></td>
                            <td><?php echo $row['notifier_sent']; ?></td>
                        </tr>

                        <?php
                        if (!in_array($row['code'], $projectCodeFilterList)) {
                            $projectCodeFilterList[] = $row['code'];
                        }

                        if (!in_array($row['username'], $coordinatorFilterList)) {
                            $coordinatorFilterList[] = $row['username'];
                        }

                        if (!in_array($row['side'], $sideFilterList)) {
                            $sideFilterList[] = $row['side'];
                        }
                        ?>
                    <?php } ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <script src="../script/jquery-1.9.1.min.js"></script>
    <script src="../script/jquery-migrate-1.2.1.min.js"></script>
    <script type="text/javascript">
        $(document).ready(function () {
            var $summaryRows = $('.summary-row');
            var $coordinatorFilter = $("#coordinator_filter");
            var $projectCodeFilter = $("#project_code_filter");
            var $sideFilter = $("#side_filter");

            var coordinatorFilterList = <?php echo json_encode($coordinatorFilterList); ?>;
            var projectCodeFilterList = <?php echo json_encode($projectCodeFilterList); ?>;
            var sideFilterList = <?php echo json_encode($sideFilterList); ?>;

            $coordinatorFilter.append("<option value=''>All</option>");
            $projectCodeFilter.append("<option value=''>All</option>");
            $sideFilter.append("<option value=''>All</option>");

            coordinatorFilterList.forEach(function (ele) {
                $coordinatorFilter.append("<option value='" + ele + "'>" + ele + "</option>");
            });

            projectCodeFilterList.forEach(function (ele) {
                $projectCodeFilter.append("<option value='" + ele + "'>" + ele + "</option>");
            });

            sideFilterList.forEach(function (ele) {
                $sideFilter.append("<option value='" + ele + "'>" + ele + "</option>");
            });

            $coordinatorFilter.change(function () {
                filter();
            });

            $projectCodeFilter.change(function () {
                filter();
            });

            $sideFilter.change(function () {
                filter();
            });

            function filter() {
                $summaryRows.show();

                var filterCoordinator = $coordinatorFilter.val();
                var filterProjectCode = $projectCodeFilter.val();
                var filterSide = $sideFilter.val();

                $summaryRows.each(function () {
                    var $row = $(this);
                    var coordinator = $row.data('coordinator');
                    var projectCode = $row.data('project-code');
                    var side = $row.data('side');
                    var show = true;

                    if (filterCoordinator && filterCoordinator !== coordinator) {
                        show = false;
                    }

                    if (filterProjectCode && filterProjectCode !== projectCode) {
                        show = false;
                    }

                    if (filterSide && filterSide !== side) {
                        show = false;
                    }

                    if (!show) {
                        $row.hide();
                    }
                });
            }
        });
    </script>
<?php include('../includes/footer.php'); ?>