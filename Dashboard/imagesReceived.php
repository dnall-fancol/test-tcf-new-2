<?php
require_once('../login/loginChecker.php');
require_once('../includes/class.Projects.php');

$load_start_time = microtime(true);
$projectsT = new Projects();
$projects_ = $projectsT->fetchActiveAndNotShipped('code');

$startInput = date("m/d/Y");
$start = strtotime($startInput . ' 00:00:00');
$startDisplay = $startInput;

$endInput = date("m/d/Y");
$end = strtotime($endInput . ' 23:59:59');
$endDisplay = $endInput;

$projectType = 'myProjects';
$res = null;
$projects = array();

if (isset($_GET['submit'])) {
    $start = date('Y-m-d', strtotime($_GET['start']));
    $startDisplay = date("m/d/Y", strtotime($_GET['start']));
    $startInput = $startDisplay;

    $end = date('Y-m-d', strtotime($_GET['end']));
    $endDisplay = date("m/d/Y", strtotime($_GET['end']));
    $endInput = $endDisplay;

    $projectType = $_GET['projectType'];

    if ($projectType === 'myProjects') {
        // get all project ids from active and not shipped projects to which
        // the current user is assigned in some way
        $user_id_for = $User->id;
        if(!empty($_GET['force_user_my_projects'])) {
            $user_id_for = $_GET['force_user_my_projects'];
        }
        foreach ($projects_ as $project__) {
            if ($project__->production_coordinator == $user_id_for
                || $project__->production_coordinator_topps == $user_id_for
                || $project__->assistant_brand_manager == $user_id_for
                || $project__->brand_manager == $user_id_for
                || $project__->art_director == $user_id_for
                || $project__->lead_designer == $user_id_for
                || $project__->designer == $user_id_for
                || $project__->mastered_by == $user_id_for
                || $project__->production_assistant == $user_id_for
                || $project__->subject_list_editor == $user_id_for
            ) {
                $projects[] = $project__->id;
            }
        }
    }
    else {
        if ($project___ = $projectsT->fetchById($projectType)) {
            $projects = array($project___->id);
        }
        else {
            die('Error locating project.');
        }
    }

    $num_proj = count($projects);

    if (!$num_proj) {
        die('No projects selected');
    }

    $images_breakdown = array();

    foreach ($projects as $project_id) {
        $q = "SELECT su.id subset_id, su.name subset_name, pr.code project_code
            FROM card_images ci
            INNER JOIN card_panels cp ON ci.card_panel_id = cp.id
            INNER JOIN cards ca ON cp.card_id = ca.id
            INNER JOIN subsets su ON ca.subset_id = su.id
            INNER JOIN components co ON su.component_id = co.id
            INNER JOIN projects pr ON co.project_id = pr.id
            WHERE
                pr.id = {$project_id}
                AND ci.image_received BETWEEN '{$start} 00:00:00' AND '{$end} 23:59:59'";

        $res = mysql_query($q);

        while ($image_row = mysql_fetch_assoc($res)) {
            if (isset($images_breakdown[$image_row['subset_id']])) {
                $images_breakdown[$image_row['subset_id']]['num_images']++;
            }
            else {
                $images_breakdown[$image_row['subset_id']] = array(
                    'num_images' => 1,
                    'subset_name' => $image_row['subset_name'],
                    'project_code' => $image_row['project_code']
                );
            }
        }
    }
}
?>
    <!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN"
        "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">
    <head>
        <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
        <title>TCF :: Images Received</title>
        <script src="../ProofReviewCenter/js/jquery-1.4.2.min.js"></script>
        <script src="../ProofReviewCenter/js/jquery-ui-1.8.4.custom.js"></script>
        <script src="../ProofReviewCenter/js/jquery.tablesorter2mot.js"></script>
        <link rel="stylesheet" type="text/css" media="all" href="../css/styles.css"/>
        <link rel="stylesheet" type="text/css" media="all" href="../ObjectManagementTools/ui/styles.css"/>
        <link rel="stylesheet" type="text/css" media="all" href="../ProofReviewCenter/css/jquery-ui-1.8.2.custom.css"/>
        <link rel="stylesheet" type="text/css" media="all" href="DashStyle.css"/>
        <style type="text/css">
            table th {
                font-weight: 300 !important;
                font-size: 10px !important;
            }

            #start, #end {
                margin-right: 20px;
                margin-left: 10px;
            }

            #startLabel {
                margin-left: 20px;
            }
        </style>
    </head>
<body>
<div id="contatiner">
<?php include('../includes/header.php'); ?>
<?php include('../includes/menu.php'); ?>
    <div id="content">
        <div id="main_content" class="fullwidth">
            <div id="DashFilters">
                <form method="get" action="">
                    <select name="projectType">
                        <option <?php if ($projectType == 'myProjects') echo "selected='selected'"; ?>
                            value="myProjects">My Projects
                        </option>
                        <?php
                        foreach ($projects_ as $project__) {
                            $sel__ = ($project__->id == $projectType) ? 'selected="selected"' : '';
                            echo "<option {$sel__} value='{$project__->id}'>{$project__->code}</option>";
                        }
                        ?>
                    </select>

                    <label id="startLabel">Start</label><input name="start" type="text" id="start"
                                                               value="<?php echo $startInput; ?>"/>
                    <label>End</label><input type="text" name="end" id="end" value="<?php echo $endInput; ?>"/>
                    <input type="submit" id="submit" value="Submit" name="submit"/>
                    &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;
                    <a class="back" title="Cumulus Queue" href="http://192.168.14.200:9955/queue" target="_blank">
                        Cumulus Queue
                    </a>
                </form>
            </div>
            <div>
                <table id="details-tbl">
                    <thead>
                    <tr>
                        <th>Project</th>
                        <th>Subset</th>
                        <th>Num Images</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php if ($res) {
                        foreach ($images_breakdown as $subset_id => $su_info) {
                            ?>
                            <tr>
                                <td><?php echo $su_info['project_code']; ?></td>
                                <td><a title="Rex Image View"
                                       href="SubsetImagesInfo.php?subset_id=<?php echo $subset_id; ?>"
                                       target="_blank">
                                        <img src="../images/camera2.png" style="opacity: .85; width: 18px;"/></a>
                                    &nbsp;&nbsp;&nbsp;
                                    <a href="DashSubsetDetails.php?subsetId=<?php echo $subset_id; ?>"
                                       target="_blank"><?php echo $su_info['subset_name']; ?></a></td>
                                <td><?php echo $su_info['num_images']; ?></td>
                            </tr>
                        <?php
                        }
                    } ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <div>
        <?php
        $load_end_time = microtime(true) - $load_start_time;
        echo 'Generated in: '.round($load_end_time, 2).'s';
        ?>
    </div>
    <script type="text/javascript">
        $(document).ready(function() {
            $("#start").datepicker();
            $("#end").datepicker();

            $('#details-tbl').tablesorter({
                sortList: [
                    [0,0],
                    [1,0]
                ]
            });
        });
    </script>
<?php include('../includes/footer.php'); ?>