<?php
require_once('../login/loginChecker.php');
require_once('../includes/class.Subsets.php');
require_once('../includes/class.DesignTask.php');

$subsetsT = new Subsets();

$subsetsQ = $subsetsT->select()
    ->where("design_dropped_for_mastering_due_at != '0000-00-00 00:00:00'")
    ->where("design_dropped_for_mastering_satisfied_at = '0000-00-00 00:00:00'")
    ->order('name');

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
            .achieved { font-weight: bold; color: green; }
            .past_due { font-weight: bold; color: red; }

            #subset_name_search { width: 200px; }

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
                    <h3>All subsets with designs dropped for mastering set and not satisfied.</h3>
                </div>
                <div>
                    <form id="search" action="">
                        <input type="text" id="project_code_search" placeholder="Project code"/>
                        <input type="text" id="subset_name_search" placeholder="Subset name"/>

                        <button>Search</button>
                    </form>
                </div>
                <div>
                    <table>
                        <thead>
                        <tr>
                            <th>Project</th>
                            <th>Subset</th>
                            <?php
                            foreach(DesignTask::$design_milestones as $design_milestone) {
                                echo "<th>{$design_milestone['name']}</th>";
                            }
                            ?>
                        </tr>
                        </thead>
                        <tbody id="subset_rows_wrap">
                            <?php
                            foreach ($subsets as $subset) {
                                $project = $subset->getComponent()->getProject();

                                echo "<tr data-subset-name='{$subset->name}' data-project-code='{$project->code}'>";

                                echo "<td>{$project->code}</td>";
                                echo "<td>{$subset->name}</td>";

                                foreach(DesignTask::$design_milestones as $design_milestone) {
                                    $designTask = new DesignTask($subset, $design_milestone['estimated_date']);

                                    echo "<td>{$designTask->get_display_date_HTML()}</td>";
                                }

                                echo "</tr>";
                            }
                            ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <script type="text/javascript" src="../script/jquery-1.9.1.min.js"></script>
    <script type="text/javascript" src="../script/tablesorter-2.17.3/js/jquery.tablesorter.min.js"></script>
    <script type="text/javascript" src="../script/tablesorter-2.17.3/js/jquery.tablesorter.widgets.min.js"></script>

    <script type="text/javascript">
        $(document).ready(function() {
            var $subsetNameSearch = $('#subset_name_search');
            var $projectCodeSearch = $('#project_code_search');
            var $subsetRows = $('#subset_rows_wrap').find('tr');

            $('#search').submit(function(e) {
                e.preventDefault();

                var subsetName = $subsetNameSearch.val().toLowerCase();
                var projectCode = $projectCodeSearch.val().toLowerCase();

                $subsetRows.show();

                $subsetRows.each(function() {
                    var $row = $(this);
                    var hide = false;

                    if(projectCode) {
                        var rowProjectCode = $row.data('project-code').toLowerCase();

                        if(rowProjectCode.indexOf(projectCode) === -1) {
                            hide = true;
                        }
                    }

                    if(subsetName) {
                        var rowSubsetName = $row.data('subset-name').toLowerCase();

                        if(rowSubsetName.indexOf(subsetName) === -1) {
                            hide = true;
                        }
                    }

                    if(hide === true) {
                        $row.hide();
                    }
                });

                return false;
            });
        });
    </script>
<?php include('../includes/footer.php'); ?>