<?php
	require_once('../login/loginChecker.php');
	require_once('../includes/class.PaceJobs.php');
	$projectsClass = new Projects();
	$paceJobsClass = new PaceJobs();
	$projects = $projectsClass->fetchActive('code');
	$project_array = array();
	foreach($projects as $project)
	{
		$project_array[$project->id] = $project->code." - ".$project->name;
	}

	if(!empty($_POST["btnSubmit"]))
	{
		$newPaceJob = $paceJobsClass->fetchNewPaceJobForm($_POST, $User);
	}
	if(!empty($_POST["btnCreate"]))
	{
		$createNewJobResult = $paceJobsClass->createNewJob($_POST);
	}
?>
<html>
	<head>
		<meta http-equiv="Content-Type" content="text/html; charset=utf-8"  />
		<script type="text/javascript" src="../script/script.js?v5=5"></script>
		<script type="text/javascript" src="../script/mootools-1.2.4-core-nc.js"></script>
		<script type="text/javascript" src="../script/mootools-1.2.4.4-more.js"></script>
		<script type="text/javascript" src="../script/alertBox.js"></script>
		<link rel="stylesheet" type="text/css" media="all" href="../css/alertBox.css"/>
		<link rel="stylesheet" type="text/css" media="all" href="../ObjectManagementTools/ui/styles.css"/>
        <link rel="stylesheet" type="text/css" media="all" href="../css/styles.css"/>
		<title>Manage Pace Jobs</title>
		<style type="text/css">
			select, label, #component_div, #type, #btnSubmit { display: inline !important; }
			label {
				text-transform: none !important;
				font-size: 11px !important;
				margin-right: 5px;
				margin-left: 10px;
			}
			form fieldset {
                border-color: #000;
                border-color: #666666;

                border-width: 1px;
                border-style: solid;
                padding: 10px;        /* padding in fieldset support spotty in IE */
                margin: 0;
            }
            form fieldset legend {
                font-size:1.1em; /* bump up legend font size, not too large or it'll overwrite border on left */
                                   /* be careful with padding, it'll shift the nice offset on top of border  */
            }
		</style>
		<style type="text/css"> .border_none, .no_border { border: none !important; padding:2px !important; } </style>
	</head>
	<body>
		<div id="contatiner">
			<?php include('../includes/header.php'); ?>
			<?php include('../includes/menu.php');?>
			<div id="content">
				<form name="frmManagePaceJobs" method="post" action="" class="basic_filter">
					<input type="hidden" name="userID" value="<?php echo $_SESSION["Login"]["UserID"]; ?>">
					<label>Project</label>
					<select name="projectID" id="project">
						<option value="">Select Project</option>
						<?php
							foreach($project_array as $project_id => $project_name)
							{
								echo "<option value=\"".$project_id."\"";
								if(!empty($_POST["projectID"]) && $_POST["projectID"]==$project_id)
								{
									echo " selected";
								}
								echo ">".$project_name."</option>";
							}
						?>
					</select>
					<input type="submit" style="margin-top: 5px; margin-bottom: 5px; margin-left: 15px;" value="Show Job" name="btnSubmit" id="btnSubmit" class="button2" onClick="return validateFrmManagePaveJobs();"/>
				</form>
				<?php
					if(!empty($_POST["btnSubmit"]))
					{
						echo $newPaceJob;
					}
					if(!empty($_POST["btnCreate"]))
					{
						echo $createNewJobResult;
					}
				?>
			</div>
		</div>
		<?php include('../includes/footer.php'); ?>
        <script type="text/javascript">
            $('job_number').addEvent('keyup', function(e) {
                var job_number_input = e.target;
                var link_to_epace = $('epace_manage_link_to_epace');
                var link = link_to_epace.get('href');
                var link_split = link.split('/');
                link_split.pop();
                link_split.push(job_number_input.value);
                link_to_epace.set('href', link_split.join('/'));
                return true;
            });
        </script>
	</body>
</html>