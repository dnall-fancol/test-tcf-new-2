<?php

require_once('../login/loginChecker.php');
$projectId = NULL;
require_once('../includes/class.DocumentParser.php');

if(isset($_GET['projectId']) && !empty($_GET['projectId'])) {
	$projectId = $_GET['projectId'];
}
?>
<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">
	<head>
		<meta http-equiv="Content-Type" content="text/html; charset=UTF-8" />
		<title>Upload Variable Text</title>
		<link rel="stylesheet" type="text/css" media="all" href="../css/styleSheet.css"/>
		<script type="text/javascript" src="../script/mootools-1.2.4-core-nc.js"></script>
		<script type="text/javascript" src="../script/script.js"></script>
		<script type="text/javascript" src="../script/alertBox.js"></script>
		<link rel="stylesheet" type="text/css" media="all" href="../css/alertBox.css"/>
        <link rel="stylesheet" type="text/css" media="all" href="../css/styles.css"/>
	</head>
	<body>

 <!-- START CONTAINER -->
 <div id="contatiner">

    <?php include('../includes/header.php'); ?>

	<?php

		$response = "";
		if(isset($_POST) && !empty($_POST) && isset($_POST["button"]) && $_POST["button"]=="Upload File")
		{
			//echo "<pre>".print_r($_POST)."</pre>";
			$parser = new DocumentParser();
			$projectId = $_REQUEST['projectId'];
			$response = $parser->uploadFile($_POST);
			$_SESSION["DocumentParser"] = serialize($parser);
			//echo "<br>".$_SESSION["DocumentParser"];
		}
		if(isset($_POST) && !empty($_POST) && isset($_POST["button"]) && $_POST["button"]=="Upload Text")
		{
			//echo "<pre>".print_r($_POST)."</pre>";
			$parser = new DocumentParser();
			$projectId = $_REQUEST['projectId_text'];
			$response = $parser->uploadText($_POST);
			$_SESSION["DocumentParser"] = serialize($parser);
			//echo "<br>".$_SESSION["DocumentParser"];
		}
		if(isset($_POST) && !empty($_POST) && isset($_POST["button2"]) && $_POST["button2"]=="Submit")
		{
			//echo "<br>".$_SESSION["DocumentParser"];
			$parser = unserialize($_SESSION["DocumentParser"]);
			if(!($parser instanceof DocumentParser))
			{
				//session_destroy();
				header("Location: uploadVariableText.php");
			}
			$response = $parser->insertParsedData($_POST, $User);
		}
		$projectsTable = new Projects();
		$projects = $projectsTable->fetchActiveAndNotShipped("code");

	?>

    <?php include('../includes/menu.php'); ?>

<!-- START CONTENT -->
    <div id="content">

<!-- START MAIN CONTEMT -->
    <div id="main_content" class="fullwidth">

    <?php if(!empty($response)) { ?>

    <h1>Verify Variable Text Content</h1><br />

		<form name="variableTextForm" method="post" action="">
			<input type="hidden" name="projectId" value="<?php echo $projectId; ?>"/>
			<input type="hidden" name="userID" value="<?php echo $_SESSION["Login"]["UserID"]; ?>">
			<div align="left" id="divTextVerify">

                                    <?php echo $response; ?>

                                <br />
								<input type="submit" name="button2" id="button2" value="Submit" onclick="return validateVariableTextForm();"/>
								<input type="button" name="back" id="back" value="Back" onclick="backToUploadvariableText()"/>

			</div>
		</form>

        <?php } else { ?>

        <h1>How would you like to upload the text?</h1>

		<form id="form" name="form" method="post" action="" enctype="multipart/form-data">
		<input type="hidden" name="userID" value="<?php echo $_SESSION["Login"]["UserID"]; ?>">
		<input type="hidden" name="type" value="file"/>
		<div>

				<h3>Upload Variable Text File</h3>
			<fieldset>
					<label>Project</label>
							<select name="projectId" id="projectId" style="color: #781351;background: #fee3ad;border: 1px solid #781351;">
								<option value="">Select Project</option>
								<?php
								$project_code_string = "";
								foreach ($projects as $project)
								{
									echo '<option ';
									if ($projectId == $project->id)
									{
										echo ' selected="selected" ';
									}
									echo ' value="' . $project->id . '">';
									echo htmlentities($project->code." - ".$project->name);
									echo '</option>';
									$project_code_string .= $project->code."|";
								}
								$project_code_string = substr($project_code_string, 0, -1);
								?>
							</select>
							<input type="hidden" name="project_code_string" id="project_code_string" value="<?php echo $project_code_string;?>"/>

					<label>File</label><input type="file" name="upload_file" id="file_name" style="color: #781351;background: #fee3ad;border: 1px solid #781351"/>
					<br /><br />
                    <input type="submit" name="button" id="button" value="Upload File" onclick="return valiadateVariableUploadForm('file');"/>

			</fieldset>
		</div>
		</form>
		<h3 style="padding: 15px 10px 15px 0;">OR</h3>
		<form id="form" name="frmUploadText" method="post" action="">
		<input type="hidden" name="type" value="text"/>
		<input type="hidden" name="userID" value="<?php echo $_SESSION["Login"]["UserID"]; ?>">
		<div>
				<h3>Enter Variable Text</h3>

						<label>Project</label>

							<select name="projectId_text" id="projectId_text" style="color: #781351;background: #fee3ad;border: 1px solid #781351;">
								<option value="">Select Project</option>
								<?php
								$project_code_string = "";
								foreach ($projects as $project)
								{
									echo '<option ';
									if ($projectId == $project->id)
									{
										echo ' selected="selected" ';
									}
									echo ' value="' . $project->id . '">';
									echo htmlentities($project->code." - ".$project->name);
									echo '</option>';
									$project_code_string .= $project->code."|";
								}
								$project_code_string = substr($project_code_string, 0, -1);
								?>
							</select>
							<input type="hidden" name="project_code_string" id="project_code_string" value="<?php echo $project_code_string;?>"/>


						<label>Text</label>
						<textarea name="text" id="text" cols="100" rows="20" style="color: #781351;background: #fee3ad;border: 1px solid #781351"></textarea>
				<br /><br />
					<input type="submit" name="button" id="button" value="Upload Text" onclick="return valiadateVariableUploadForm('text');"/>

		</div>
		</form>


       <?php } ?>


		<?php
			if(isset($_POST) && !empty($_POST) && isset($_POST["button"]))
			{
				echo "<script>document.getElementById('divTextVerify').focus();</script>";
			}
		?>


</div><!-- END MAIN CONTENT -->

</div>
<!-- END CONTENT -->

<?php include('../includes/footer.php'); ?>
</div>
</body>
</html>