<?php

require_once('../login/loginChecker.php');
require_once('../includes/class.Projects.php');
require_once('../Dashboard/DashMiscInfo.php');

if(isset($_REQUEST['showAllProjects']))
{
	$checked = 'checked';
	$active_where = "";
}
else
{
	$checked = '';
	$active_where = " pr.active=1 AND ";
}

$res_pr = mysql_query("SELECT
                            pr.id AS project_id,
                            pr.code AS project_code,
                            SUM(ss.dash_cropster_pending_total) AS cropster_pending,
                            SUM(ss.front_images_expected) AS front_images_expected,
                            SUM(ss.back_images_expected) AS back_images_expected,
                            SUM(ss.front_pickups) AS front_pickups,
                            SUM(ss.back_pickups) AS back_pickups,
                            SUM(ss.front_images_received) AS front_images_received,
                            SUM(ss.back_images_received) AS back_images_received,
                            SUM(ss.front_images_missing) AS front_images_missing,
                            SUM(ss.back_images_missing) AS back_images_missing,
                            SUM(ss.dash_cropster_pending_f) AS dash_cropster_pending_f,
                            SUM(ss.dash_cropster_pending_b) AS dash_cropster_pending_b
                       FROM projects pr
                       INNER JOIN project_status ps
                            ON pr.code = ps.project_code
                       INNER JOIN components co
                            ON pr.id = co.project_id
                       INNER JOIN subsets su
                            ON co.id = su.component_id
                       INNER JOIN subset_status ss
                            ON su.id = ss.subset_id
                       WHERE
                            {$active_where}
                            pr.code!='99ZZZZ'
                            AND pr.shipped_product=0
                       GROUP BY pr.id
                       ORDER BY pr.code");

$projectsTable = new Projects();

if(isset($_GET['showMyProjects']))
{
	$showMyProjects = $projectsTable->getUsersMyProjects($_SESSION['Login']['UserID']);
}
else
{
	$showMyProjects = null;
}

$projectsUserSubscribedTo = GetMiscInfo::getProjectsUserSubscribed($_SESSION['Login']['UserID']);

if(stripos($User['company'], 'Rex') !== false) {
    $user_type = 'rex';
} else {
    $user_type = 'topps';
}

?>
<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">
	<head>
		<meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
		<title>TCF :: Main Image View</title>
        <script src="../ProofReviewCenter/js/jquery-1.4.2.min.js"></script>
        <link rel="stylesheet" type="text/css" media="all" href="../css/styles.css"/>
        <script src="../ProofReviewCenter/js/media/js/jquery.dataTables.js"></script>
        <script src="../script/dash_main_view_header_handler.js"></script>
        <script src="subscribe_project.js"></script>
        <link rel="stylesheet" type="text/css" media="all" href="../ProofReviewCenter/js/media/css/demo_table.css"/>
        <style type="text/css">
            table thead tr th { font-weight: 900; font-size: 10px; line-height: 15px; }
            #project_image_stats { clear: both; }
            #project_image_stats a { color: #666; text-decoration: none; border-bottom: 1px dotted #666;  }
            #project_image_stats a:hover { border-bottom: 1px solid #666; }
            .cropster_ready:hover { cursor: pointer; }
            #project_image_stats_length, #project_image_stats_info, #project_image_stats_paginate { display: none; }
            .sorting { background: none }
            #project_image_stats_filter { margin-bottom: 10px; display: inline; }
            h5 { text-transform: none; margin: 0px; padding: 0px 0px 10px 0px; display: block; border-bottom: 1px solid #ccc;}
            .header_label { font-size: 11px; font-weight: 300; }
            .dataTables_wrapper { margin-top: 10px; }
            table tbody td { line-height: 13px; }
            .rex_link_image { border-bottom: 0 !important; }
            .rex_link_image img { width: 16px; }
        </style>
	</head>
<body>
 <div id="contatiner">
<?php include('../includes/header.php'); ?>
<?php include('../includes/menu.php'); ?>
<div id="content">
    <div id="main_content" class="fullwidth">
        <h5>
            Image View - Topps
            <!--<input style="margin-left: 140px;" type="checkbox" <?php echo $checked; ?> id="showAllProjects"/>
            <span class="header_label">Include inactive projects</span>-->
            <input style="margin-left: 140px;" type="checkbox" <?php if($showMyProjects) echo "checked='checked'"; ?> id="showMyProjects"/>
            <span class="header_label">Show my projects</span>

            <select style="margin-left: 50px;" id="dashboardView"></select>
        </h5>
        <table id="project_image_stats">
            <thead>
                <th width="60">Project</th>
                <th>Crop Pend</th>
                <th>Images Expected FR</th>
                <th>PU FR</th>
                <th>Images Received FR</th>
                <th>Images Missing FR</th>
                <th>Cropster Ready FR</th>
                <th>Images Expected BK</th>
                <th>PU BK</th>
                <th>Images Received BK</th>
                <th>Images Missing BK</th>
                <th>Cropster Ready BK</th>
                <th></th>
            </thead>
            <tbody>
            <?php

                $cropster_pending_t = 0;
                $front_images_expected_t = 0;
                $front_pickups_t = 0;
                $front_images_received_t = 0;
                $front_images_missing_t = 0;
                $cropster_ready_f_t = 0;
                $back_images_expected_t = 0;
                $back_pickups_t = 0;
                $back_images_received_t = 0;
                $back_images_missing_t = 0;
                $cropster_ready_b_t = 0;

                while($project = mysql_fetch_assoc($res_pr)) {
                    if($showMyProjects && !in_array($project['project_id'], $showMyProjects))
                        continue;

                    if(!$showMyProjects) {
                        if(in_array($project['project_id'], $projectsUserSubscribedTo)) {
                            $star = "<a href='javascript:;' class='subscribe' title='Unsubscribe from project' id='project_unsubscribe_{$project['project_id']}'>
                                <img src='../Messaging/images/on_star.png'/></a>";
                        } else {
                            $star = "<a href='javascript:' class='subscribe' title='Subscribe to project' id='project_subscribe_{$project['project_id']}'>
                                <img src='../Messaging/images/off_star.gif'/></a>";
                        }
                    } else {
                        $star = '';
                    }

                    echo "<tr id='project_{$project['project_id']}'>";
                        echo "<td>{$star}<a href='DashProjectDetails.php?projectId={$project['project_id']}&dashboardView=20' target='_blank'>{$project['project_code']}</a></td>
                              <td>{$project['cropster_pending']}</td>
                              <td>{$project['front_images_expected']}</td>
                              <td>{$project['front_pickups']}</td>
                              <td>{$project['front_images_received']}</td>
                              <td>{$project['front_images_missing']}</td>
                              <td class='cropster_ready'>{$project['dash_cropster_pending_f']}</td>
                              <td>{$project['back_images_expected']}</td>
                              <td>{$project['back_pickups']}</td>
                              <td>{$project['back_images_received']}</td>
                              <td>{$project['back_images_missing']}</td>
                              <td class='cropster_ready'>{$project['dash_cropster_pending_b']}</td>
                              <td><a class='rex_link_image' href='SubsetImagesInfo.php?project_id={$project['project_id']}' target='_blank'><img title='Rex Image View' src='../images/camera3.png'/></a></td>";
                    echo "</tr>";

                    $cropster_pending_t += $project['cropster_pending'];
                    $front_images_expected_t += $project['front_images_expected'];
                    $front_pickups_t += $project['front_pickups'];
                    $front_images_received_t += $project['front_images_received'];
                    $front_images_missing_t += $project['front_images_missing'];
                    $cropster_ready_f_t += $project['dash_cropster_pending_f'];
                    $back_images_expected_t += $project['back_images_expected'];
                    $back_pickups_t += $project['back_pickups'];
                    $back_images_received_t += $project['back_images_received'];
                    $back_images_missing_t += $project['back_images_missing'];
                    $cropster_ready_b_t += $project['dash_cropster_pending_b'];
                }

                echo "<tr>";
                    echo "<td>Totals</td>
                          <td>{$cropster_pending_t}</td>
                          <td>{$front_images_expected_t}</td>
                          <td>{$front_pickups_t}</td>
                          <td>{$front_images_received_t}</td>
                          <td>{$front_images_missing_t}</td>
                          <td>{$cropster_ready_f_t}</td>
                          <td>{$back_images_expected_t}</td>
                          <td>{$back_pickups_t}</td>
                          <td>{$back_images_received_t}</td>
                          <td>{$back_images_missing_t}</td>
                          <td>{$cropster_ready_b_t}</td>
                          <td></td>";
                echo "</tr>";
            ?>
            </tbody>
        </table>
    </div>
</div>
<script type="text/javascript">
    var user_type = '<?php echo $user_type; ?>';
    var user_id = <?php echo $_SESSION['Login']['UserID']; ?>;
    var selectedViewId = "0";
    var current_view_name = "image_view";
    var show_my_projects = <?php echo ($showMyProjects) ? 'true' : 'false'; ?>;

    $(document).ready(function() {

        $('.cropster_ready').click(function() {
            window.open("../Cropster/topps.php?projectId="+$(this).parent().attr('id').split('_').pop());
        });

        $('#project_image_stats').dataTable({
            "aaSorting": [],
            "iDisplayLength": 9999,
            "aoColumns": [
			    null,
				null,
                null,
                null,
                null,
                null,
                { "sType": "numeric" },
                null,
				null,
                null,
                null,
                { "sType": "numeric" },
                null
            ],
            "bAutoWidth": false
        });

        get_dash_views(selectedViewId, false);
    });
</script>
<?php include('../includes/footer.php'); ?>