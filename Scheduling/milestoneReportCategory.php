<?php
require_once('../login/loginChecker.php');
require_once('../includes/class.MilestoneResolutionFunctions.php');
require_once('../includes/class.Users.php');

$milestoneResolutionClass = new MilestoneResolutionFunctions();
$projectsClass = new Projects();
$usersClass = new Users();
$result = null;
$categoryID = "";
$can_close = false;
$User_to_imitate = $User;
$imitate_user = null;
$show_admin_controls = null;

$my_projects = array();

if ($User->has_perm('Imitate User Controls')) {
    $show_admin_controls = true;

    if (isset($_REQUEST['imitate_user']) && !empty($_REQUEST['imitate_user'])) {
        $imitate_user = $_REQUEST['imitate_user'];
        $User_to_imitate = $usersClass->fetchById($imitate_user);
    }

    $admin_managers_to_imitate = $usersClass->getUsersByRole('Topps Coordinator');
}

if (!empty($_REQUEST["category"])) {
    $categoryID = $_REQUEST["category"];
    $projects_list = array();

    foreach ($projectsClass->fetchActiveWithScheduleZ($categoryID) as $projectForList) {
        $projects_list[] = $projectForList;
    }

    $result = $milestoneResolutionClass->getUserMilestoneStatusQuickLookup(
        null,
        null,
        $User_to_imitate,
        $projects_list,
        null,
        true
    );
}

$all_categories = mysql_query("SELECT pc.*
                                   FROM project_categories pc
                                   INNER JOIN projects pr ON pc.id = pr.project_category_id
                                   WHERE
                                       pr.production_coordinator={$User_to_imitate->id}
                                       OR pr.production_coordinator_topps={$User_to_imitate->id}
                                       OR pr.brand_manager={$User_to_imitate->id}
                                       OR pr.assistant_brand_manager={$User_to_imitate->id}
                                       OR pr.art_director={$User_to_imitate->id}
                                       OR pr.lead_designer={$User_to_imitate->id}
                                       OR pr.designer={$User_to_imitate->id}
                                       OR pr.mastered_by={$User_to_imitate->id}
                                       OR pr.subject_list_editor={$User_to_imitate->id}
                                   GROUP BY pc.id");

$is_topps_coord = ($User_to_imitate->has_perm('Topps Coordinating')) ? true : false;
?>
<html>
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <script type="text/javascript" src="../script/schedulingScript.js?v=5"></script>
    <script src="../ProofReviewCenter/js/jquery-1.4.2.min.js"></script>
    <script src="../ProofReviewCenter/js/jquery-ui-1.8.1.custom.min.js"></script>
    <script src="../ProofReviewCenter/js/media/js/jquery.dataTables.js"></script>
    <script type="text/javascript" src="../ProofReviewCenter/js/jquery.tablesorter.min.js"></script>
    <script type="text/javascript" src="../ProofReviewCenter/js/fancybox/jquery.fancybox-1.3.1.pack.js"></script>
    <script type="text/javascript" src="../ProofReviewCenter/js/fancybox/jquery.easing-1.3.pack.js"></script>
    <link rel="stylesheet" href="../ProofReviewCenter/js/fancybox/jquery.fancybox-1.3.1.css" type="text/css"
          media="screen"/>
    <link rel="stylesheet" type="text/css" href="../css/styles.css"/>
    <link rel="stylesheet" type="text/css" media="all" href="../ProofReviewCenter/js/media/css/demo_table.css"/>
    <link rel="stylesheet" type="text/css" media="all" href="../ObjectManagementTools/ui/styles.css"/>
    <link rel="stylesheet" type="text/css" media="all" href="../css/task_report.css?v=5"/>
    <link rel="stylesheet" type="text/css" media="all" href="../css/page_full_width_flow.css"/>

    <script type="text/javascript" src="../script/schedule_date_range.js"></script>
    <script type="text/javascript" src="../script/date.js"></script>
    <script type="text/javascript" src="../script/jquery.datePicker.js"></script>
    <link rel="stylesheet" href="../css/datePicker.css" type="text/css" media="screen" title="custom" charset="utf-8"/>
    <link rel="stylesheet" href="../css/schedule_displays.css" media="all"/>

    <title>Team Task View</title>
    <style type="text/css">
        #admin_controls {
            position: absolute;
            right: 45px;
            top: 15px;
        }

        .dropdown_filters_button {
            float: none;
            margin-right: 10px;
        }

        .sched-wrap-head-filters-wrap {
            padding-top: 5px;
        }
    </style>
</head>
<body>
<div id="contatiner">
    <?php include('../includes/header.php'); ?>
    <?php include('../includes/menu.php'); ?>
    <div id="content">
        <div id="main_content" class="fullwidth">
            <div>
                <form name="frmMilestoneReport" method="GET" action="" class="basic_filter">
                    <label>My Teams</label>
                    <select name="category" id="user">
                        <option value="">Teams</option>
                        <?php
                        while ($category = mysql_fetch_assoc($all_categories)) {
                            echo "<option value=\"" . $category["id"] . "\"";

                            if ($category["id"] == $categoryID)
                                echo " selected";

                            echo ">{$category["name"]}</option>";
                        }
                        ?>
                    </select>
                    <input type="submit" style="margin-top: 5px; margin-bottom: 5px; margin-left: 15px;"
                           value="Show Tasks" name="btnSubmit" id="btnSubmit" class="button2">
                    <input type="hidden" name="rows" id="rows" value="">
                </form>
            </div>
            <?php
            echo $result;
            ?>
            <?php if (!empty($result)) {
                echo "<div id='date_range_wrapper'></div>";
            } ?>
            <?php if ($show_admin_controls) { ?>
                <div id="admin_controls">
                    <select id="imitate_user">
                        <?php
                        echo "<option value=''>Imitate a user</option>";
                        while ($a_bm = mysql_fetch_assoc($admin_managers_to_imitate)) {
                            $selected = '';
                            if ($imitate_user && $imitate_user == $a_bm['id'])
                                $selected = "selected='selected'";

                            echo "<option {$selected} value='{$a_bm['id']}'>{$a_bm['username']}</option>";
                        }
                        ?>
                    </select>
                </div>
            <?php } ?>
        </div>
    </div>
</div>
<?php
if ($result !== null) {
    ?>
    <script type="text/javascript">
        var show_all_my_projects = true;
        hideRows();
    </script>
    <?php
}
?>
<?php include('../includes/footer.php'); ?>
<script type="text/javascript">
    var user_id = <?php echo $User_to_imitate->id; ?>;
    var is_topps_coord = <?php echo ($is_topps_coord) ? 'true' : 'false'; ?>;

    var any_id_object = null;
    var any_id_object_tbody = null;
    var any_id_object_tbody_rows = null;
    var any_id_object_tbody_rows_visible = null;
    var any_id_object_tbody_rows_visible_starred = null;

    $(document).ready(function () {
        any_id_object = $("#anyid");
        any_id_object_tbody = any_id_object.find('tbody');
        any_id_object_tbody_rows = any_id_object_tbody.find('tr');
        any_id_object_tbody_rows_visible = any_id_object_tbody_rows.filter(':visible');
        any_id_object_tbody_rows_visible_starred = any_id_object_tbody_rows_visible.find('img.pg_starred');

        any_id_object.tablesorter({
            sortList: [[4, 0], [5, 0], [3, 0], [1, 0], [0, 0]],
            textExtraction: {
                4: function (node) { // date column
                    var node_ = $(node);

                    var find_font = node_.find('font');
                    if (find_font.length == 1) {
                        return find_font.text().replace(' !', '');
                    } else {
                        return node_.text();
                    }
                }
            }
        });

        setup_ps_container();

        add_dispute_task_links();
        $('td.priority_column, th.priority_column').hide();
        put_starred_first();
        set_date_range_first_last_dates();
    });

    $('#imitate_user').change(function () {
        var user_id = $(this).val();
        window.location = "milestoneReportCategory.php?imitate_user=" + user_id;
    });
</script>
</body>
<script type="text/javascript" src="../script/scheduling_handlers.js"></script>
<script type="text/javascript" src="../script/schedule_export_to_excel.js"></script>
<script type="text/javascript" src="../script/schedule_displays.js"></script>
<script type="text/javascript" src="../script/scheduling_filters.js"></script>
</html>