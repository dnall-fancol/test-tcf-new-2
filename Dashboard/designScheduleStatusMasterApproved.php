<?php
require_once('../login/loginChecker.php');
require_once('../includes/class.Subsets.php');
require_once('../includes/class.DesignTask.php');

$subsetsT = new Subsets();

$subsetsQ = $subsetsT->select()
    ->where("design_dropped_for_mastering_due_at != '0000-00-00 00:00:00'")
    ->where("design_dropped_for_mastering_satisfied_at = '0000-00-00 00:00:00'");

/**
 * @var Subset[] $subsets
 */
$subsets = $subsetsT->fetchAll($subsetsQ);

?>
    <!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN"
        "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
    <html xmlns="http://www.w3.org/1999/xhtml">
    <head>
        <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
        <title>TCF :: Master Dropped View</title>
        <link rel="stylesheet" type="text/css" media="all" href="../css/styles.css"/>
        <link rel="stylesheet" type="text/css" media="all" href="../css/design_schedule.css"/>
        <link rel="stylesheet" type="text/css" media="all" href="../css/page_full_width_flow.css"/>
        <style type="text/css">
            .green { font-weight: bold; color: green; }
            .red { font-weight: bold; color: red; }

            #main_content, #content {  width: 99% !important; }
        </style>
    </head>
<body>
<div id="contatiner">
<?php include('../includes/header.php'); ?>
<?php include('../includes/menu.php'); ?>
    <div id="content">
        <div id="main_content" class="fullwidth">
            <div>
                <div>
                    <table>
                        <thead>
                        <tr>
                            <th>Subset</th>
                            <?php
                            foreach(DesignTask::$design_milestones as $design_milestone) {
                                echo "<th>{$design_milestone['name']}</th>";
                            }
                            ?>
                        </tr>
                        </thead>
                        <tbody>
                        <tr>
                            <?php
                            foreach ($subsets as $subset) {
                                echo "<tr>";

                                echo "<td>{$subset->name}</td>";

                                foreach(DesignTask::$design_milestones as $design_milestone) {
                                    $designTask = new DesignTask($subset, $design_milestone['estimated_date']);

                                    echo "<th>{$designTask->get_display_date_HTML()}</th>";
                                }

                                echo "</tr>";
                            }
                            ?>
                        </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <script type="text/javascript" src="../script/jquery-1.9.1.min.js"></script>
    <script type="text/javascript" src="../script/tablesorter-2.17.3/js/jquery.tablesorter.min.js"></script>
    <script type="text/javascript" src="../script/tablesorter-2.17.3/js/jquery.tablesorter.widgets.min.js"></script>
<?php include('../includes/footer.php'); ?>