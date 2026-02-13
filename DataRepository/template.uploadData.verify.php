<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">
<head>
<meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
<title>Verify Data for Repository</title>
<link rel="stylesheet" type="text/css" href="css/csvTable.css" />
<style>
body {
	background-color: #f5f5f5;
	font-family:Arial, Helvetica, sans-serif;
	font-size: 12px;
}
.cards
{

}

.cardId
{
	clear: left;
	float: left;
	padding: 2px 5px;
	font-weight: bold;
	background-color: black;
	color: white;
}
.cardGroup
{
	border: solid 1px #999;
	padding: 2px 3px;
	font-family: Arial, Helvetica, sans-serif;
	background-color: #F5F5F5;
}
.cardData
{
	margin-bottom: 20px;
	float: left;
	border: solid 1px black;
	background-color: white;
}
.cardRow
{
	padding: 2px 5px;
}
.formSubmit
{
	clear: left;
}
.cardData
{
	width: 100%;	
}
#warningsContainer
{
	color: blue;
	font-weight: bold;
	margin: 10px 90px;;
}
.instructionsContainer
{
	padding-left: 90px;
}
</style>
<link rel="stylesheet" type="text/css" media="all" href="../css/styles.css"/>
</head>

<body>
<div id="contatiner">
<?php include('../includes/header.php'); ?>
<?php include('../includes/menu.php');?>
<div id="content">
<div class="instructionsContainer">
    <p>Please review the text you've have submitted to ensure that it was parsed as expected. </p>
    <p>If so, please press the "Submit to Repository" button at the bottom of this screen. </p>
    <p>If not, please press your browser's "BACK" button.</p>
</div>
<div id="verifyFormContainer">
<div id="warningsContainer">
<?php
foreach ($warnings as $warning)
{
	echo htmlentities($warning) . '<br>';	
}
?>
</div>
<form id="form1" name="form1" method="post" action="">
<div class="cards">
<?php
foreach ($dup->getParsedData() as $cardId => $groups)
{
foreach ($groups as $groupKey => $values)
{
?>
    	<div class="cardId"><?php echo htmlentities($cardId); ?></div>
        <div class="cardData">
<?php
	if ($dup->getFormat() == "plain")
	{
?>
    	<div class="cardGroup"><?php     echo htmlspecialchars($dup->getGroupName($cardId, $groupKey));//echo htmlentities($dup->getGroupName($cardId, $groupKey), ENT_COMPAT | ENT_HTML401, "UTF-8"); ?></div>
<?php
	}

	foreach ($values as $value)
	{
?>
		<div class="cardRow">
<?php 
		if ($dup->getFormat() == "csv")
		{
			include("template.uploadData.verify.csv.php");
		}
		else
		{
			// echo htmlentities($value, ENT_COMPAT | ENT_HTML401, "UTF-8");
			echo htmlspecialchars($value);
		}
?>
		</div>
<?php
	}
?>
		</div>
<?php 
}
}
?>
</div>
<div class="formSubmit">
	<input type="hidden" name="projectId" value="<?php echo htmlentities($projectId); ?>" />
	<input type="hidden" name="dataContent" value="<?php echo htmlspecialchars($dataContent);//echo htmlentities($dataContent, ENT_COMPAT | ENT_HTML401, "UTF-8"); ?>" />
	<input type="hidden" name="dataFormat" value="<?php echo htmlentities($dataFormat); ?>" />
	<input type="hidden" name="dataType" value="<?php echo htmlentities($dataType); ?>" />
	<input type="hidden" name="dataNote" value="<?php echo htmlentities($dataNote); ?>" />
	<?php if(isset($_POST['notify_users'])){
		echo '<input type="hidden" name="notify_users" value="'.$_POST['notify_users'].'" />';
	}?>
  <input type="submit" name="submitToRepository" id="submitToRepository" value="Submit to Repository" />
</div>
</form>
</div>
</div>
</div>
</body>
</html>