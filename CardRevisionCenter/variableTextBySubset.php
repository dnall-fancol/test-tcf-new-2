<?php
	require_once('../includes/config.inc.php');
	$projectId = NULL;
	require_once('../includes/class.DocumentParser.php');

	if(!isset($_REQUEST["subsetId"]) || empty($_REQUEST["subsetId"]))
	{
		 throw new Exception("Missing Parameter: subsetId");
	}
	$variable_exists = TRUE;
	if(empty($_POST))
	{
		$documentParserClass = new DocumentParser();
		$variable_exists = $documentParserClass->nonSourcedVariablesExists($_REQUEST["subsetId"]);	
	}
?>
<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">
<head>
	<meta http-equiv="Content-Type" content="text/html; charset=UTF-8" />
	<title>Upload Variable Text</title>
	<script type="text/javascript" src="../script/mootools-1.2.4-core-nc.js"></script>
	<script type="text/javascript" src="../script/script.js"></script>
	<script type="text/javascript" src="../script/alertBox.js"></script>
	<link rel="stylesheet" type="text/css" media="all" href="../css/alertBox.css"/>
	<link rel="stylesheet" type="text/css" media="all" href="../css/styles.css"/>
	<style>
		fieldset span{float:left;}
	</style>
</head>
<body>    
	<div id="contatiner"> 
		<?php include('../includes/header.php'); ?>
		<?php include('../includes/menu.php'); ?>
		<div id="content"> 
					<div id="main_content" class="fullwidth"> 
		<?php
			if(!$variable_exists)
			{
				echo "<br/><br/><div align=\"center\"><font color=\"#FF0000\"><strong>No Non-Sourced variables exists for this subset</strong></fomt></div>";
			}
			else
			{
				$response = "";
				if(isset($_POST) && !empty($_POST) && isset($_POST["button"]) && $_POST["button"]=="Upload Text")
				{
					$parser = new DocumentParser();
					$response = $parser->uploadVariableText($_POST);
					$_SESSION["DocumentParser"] = serialize($parser);
				}
				if(isset($_POST) && !empty($_POST) && isset($_POST["button2"]) && $_POST["button2"]=="Submit")
				{
					$parser = unserialize($_SESSION["DocumentParser"]);
					if(!($parser instanceof DocumentParser))
					{
						header("Location: uploadVariableText.php");
					}
					$response = $parser->insertParsedData($_POST);
				}
				$projectsTable = new Projects();
				$projects = $projectsTable->fetchActive();
				?>
						<?php if(!empty($response)) { ?>
							<h1>Verify Variable Text Content</h1><br />
							<form name="variableTextForm" method="post" action="">
								<fieldset style="border: 2px solid #781351;width: 83em;align:left;">
									<legend style="background: #ffa20c;border: 2px solid #781351;padding: 2px 6px"><strong>Instruction for Variable Text</strong></legend>
										<label style="width:5%;float:left;"></label>
											<span>
												<ul class="nothing">
													<li>Select a variable to place a line of text into the variable</li>
													<li>When a variable is selected, all unselected variables for the same line will be selected for each card with the same variable</li>
													<li>To ignore a line of text, leave the variable unselected</li>
													<li>If the same variable selected more than once on a card, each line will be placed into the variable on its own line</li>
													<li>Changing selected variable will not force changing of variable in same line of other card</li>
												</ul>
											</span>
								</fieldset>
								<br/>
								<input type="hidden" name="subsetId" id="subsetId" value="<?php echo $_REQUEST["subsetId"]; ?>"/>
								<div align="left" id="divTextVerify">
									<?php echo $response; ?>
									<br />    
									<input type="submit" name="button2" id="button2" value="Submit" onclick="return validateVariableTextForm();"/>
									<input type="button" name="back" id="back" value="Back" onclick="backToVariableText()"/>
								</div>
							</form>
						<?php } else { ?>
							<form id="form" name="frmUploadText" method="post" action="">
								<input type="hidden" name="subsetId" id="subsetId" value="<?php echo $_REQUEST["subsetId"]; ?>">
								<div>
									<h3>Enter Variable Text</h3>
									<fieldset style="border: 2px solid #781351;width: 74em;align:left;">
										<legend style="background: #ffa20c;border: 2px solid #781351;padding: 2px 6px"><strong>Instruction for Variable Text</strong></legend>
											<label style="width:5%;float:left;"></label>
												<span>
													<ul class="nothing">
														<li>Each text block must begin with a card ID</li>
														<li>All card IDs must be part of the current subset</li>
														<li>There must be at least one blank line between each text block</li>
														<li>There can not be a blank line within a text block</li>
														<li>If a line begins with ">>>", it will be ignored</li>
													</ul>
												</span>
									</fieldset>
									<label>Text</label>
									<textarea name="text" id="text" cols="100" rows="20" style="color: #781351;background: #fee3ad;border: 1px solid #781351"></textarea>
									<br /><br />
									<input type="submit" name="button" id="button" value="Upload Text" onclick="return valiadateVariableUploadForm('variable_text');"/>
								</div>
							</form>  
						<?php } ?>   
						<?php
						if(isset($_POST) && !empty($_POST) && isset($_POST["button"]))
						{
							echo "<script>document.getElementById('divTextVerify').focus();</script>";
						}
						?>
		<?php
			}		
		?>
			</div>
		</div> 
		<?php include('../includes/footer.php'); ?>
	</div>
</body>
</html>