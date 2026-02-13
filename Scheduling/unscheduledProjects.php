<?php
require_once('../login/loginChecker.php');
require_once('../includes/class.Projects.php');

$projectsClass = new Projects();
$projects = $projectsClass->fetchActiveWithoutSchedule();

?>
<html>
	<head>
		<meta http-equiv="Content-Type" content="text/html; charset=utf-8"  />
		<script type="text/javascript" src="../script/schedulingScript.js"></script>
		<script src="../ProofReviewCenter/js/jquery-1.4.2.min.js"></script>
        <script src="../ProofReviewCenter/js/jquery-ui-1.8.1.custom.min.js"></script>
		<script type="text/javascript" src="../ProofReviewCenter/js/jquery.tablesorter.min.js"></script>
		<link rel="stylesheet" type="text/css" href="../css/styles.css"/>
        <link rel="stylesheet" type="text/css" href="ui/styles.css"/>
		<link rel="stylesheet" type="text/css" media="all" href="../ProofReviewCenter/js/media/css/demo_table.css"/>
		<link rel="stylesheet" type="text/css" media="all" href="../ObjectManagementTools/ui/styles.css"/>
        <link rel="stylesheet" type="text/css" media="all" href="../css/task_report.css"/>
		<title>Unscheduled Projects</title>
		<style type="text/css">
            .no_project_milestones a { color: #646476 !important; }
		</style>
	</head>
	<body>
		<div id="contatiner"style="width:1240px;">
			<?php include('../includes/header.php'); ?>
			<?php include('../includes/menu.php');?>
			<div id="content" style="width:1200px;">
                <h3>Unscheduled Projects</h3>
                <table id="unscheduled_projects_table">
                    <thead>
                        <tr>
                            <th>Code</th>
                            <th>Name</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php
                        while($project_row = mysql_fetch_assoc($projects)) {
                            $row_classes = '';

                            $res_project_milestones = mysql_query("SELECT id FROM project_milestones WHERE project_id={$project_row['id']}");
                            if(!mysql_num_rows($res_project_milestones))
                                $row_classes .= 'no_project_milestones ';

                            echo "
                                <tr class='{$row_classes}'>
                                    <td><a href='manageProjectSchedule.php?projectID={$project_row['id']}&btnSubmit=Show Schedule'>{$project_row['code']}</a></td>
                                    <td>{$project_row['name']}</td>
                                </tr>
                            ";
                        }
                    ?>
                    </tbody>
                </table>
			</div>
		</div>
		<?php include('../includes/footer.php'); ?>
		<script type="text/javascript">
		    $(document).ready(function() {
                $('#unscheduled_projects_table').tablesorter();
		    });
		</script>
	</body>
</html>