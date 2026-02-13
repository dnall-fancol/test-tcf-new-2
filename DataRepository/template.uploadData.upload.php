<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">
<head>
<meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
<title>Upload Data to Repository</title>
<style>
body {
	background-color: #f5f5f5;
	font-family:Arial, Helvetica, sans-serif;
	font-size: 12px;
}
.formLabel
{
	clear: left;
	float: left;
	padding: 2px 2px;
	width: 75px;
	text-align: right;
}
#projectIdInputContainer
{
	float: left;
}
#projectIdInputContainer label
{
	margin: 0px;
	padding: 0px 5px;
}
#dataTypeInputContainer
{
	float: left;
}
#dataTypeInputContainer label
{
	margin: 0px;
	padding: 0px 5px;
}
#dataFormatInputContainer
{
	float: left;
}
#dataFormatInputContainer label
{
	margin: 0px;
	padding: 0px 5px;
	width: auto;
}
#dataNoteInputContainer
{
	clear: left;
}
#dataNoteInputContainer label
{
	margin: 0px;
	padding: 0px 5px;
}
#dataContentInputContainer
{

}
#dataContentInputContainer label
{
	margin: 0px;
	padding: 0px 5px;
}
#submitForReviewInputContainer
{
	padding-top: 15px;
	width: 100%;
	text-align: center;
}
#errorsContainer
{
	color: red;
	font-weight: bold;
	margin: 10px 90px;;
}
#warningsContainer
{
	color: blue;
	font-weight: bold;
	margin: 10px 90px;;
}
#messagesContainer
{
	color: green;
	font-weight: bold;
	margin: 10px 90px;;
}
.instructionsContainer
{
	padding-left: 90px;
}
</style>
<link rel="stylesheet" type="text/css" media="all" href="../css/styles.css"/>
<link href="../script/attention-box-final/css/attention_box.css" media="screen" rel="stylesheet" />
<script src="//ajax.googleapis.com/ajax/libs/jquery/1.4.2/jquery.min.js"></script>
<script src="//ajax.googleapis.com/ajax/libs/jqueryui/1.8.1/jquery-ui.min.js"></script>
<script src="../script/attention-box-final/js/attention_box-min.js"></script>
</head>

<body>
<div id="contatiner">
<?php include('../includes/header.php'); ?>
<?php include('../includes/menu.php');?>
<div id="content">
<div class="instructionsContainer">
    <p>Choose a project, data type, and data format.</p>
    <p>Enter a note or description if necessary. </p>
    <p>Enter your data into the "DATA" field.</p>
</div>
<div id="errorsContainer">
<?php
foreach ($errors as $error)
{
	echo htmlentities($error) . '<br>';
}
?>
</div>
<div id="warningsContainer">
<?php
foreach ($warnings as $warning)
{
	echo htmlentities($warning) . '<br>';
}
?>
</div>
<div id="messagesContainer">
<?php
foreach ($messages as $message)
{
	echo htmlentities($message) . '<br>';
}
?>
</div>
<div id="uploadFormContainer">
<form id="form1" name="form1" method="post" action="">
  <div id="projectIdInputContainer">
    <label for="projectId" class="formLabel">Project</label>
    <select name="projectId" id="projectId">
      <option value="">Select a Project</option>
      <?php
	  foreach ($activeProjects as $activeProject)
	  {
			echo '<option ';
			if ($activeProject["id"] == $projectId)
			{
				echo ' selected ';
			}
			echo ' value="';
			echo htmlentities($activeProject["id"]);
			echo '">';
			echo htmlentities($activeProject["code"] . ' - ' . $activeProject["name"]);
			echo '</option>';
	  }
	  ?>
    </select>
  </div>
  <div id="dataTypeInputContainer">
    <label for="dataType" class="formLabel">Data Type</label>
    <select name="dataType" id="dataType">
      <option value="1" <?php if ($dataType == 1) { echo ' selected '; } ?> >Text</option>
      <option value="2" <?php if ($dataType == 2) { echo ' selected '; } ?> >Stats</option>
      <option value="3" <?php if ($dataType == 3) { echo ' selected '; } ?> >Vitals</option>
    </select>
  </div>
  <div id="dataFormatInputContainer">
    <label for="dataFormat" class="formLabel">Data Format</label>
    <select name="dataFormat" id="dataFormat">
      <option value="plain" <?php if ($dataFormat == 'plain') { echo ' selected '; } ?> >Plain</option>
      <option value="csv" <?php if ($dataFormat == 'csv') { echo ' selected '; } ?> >CSV</option>
    </select>
  </div>
  <?php if($User->is_rex_user()) { ?>
  <div id='notifyUsersContainer'>
	<label for='notify_users'>Notify?</a>
	<input type='checkbox' name='notify_users' >
  </div>
  <?php } ?>
  <div id="dataNoteInputContainer">
    <label for="dataNote" class="formLabel">Note</label>
    <textarea name="dataNote" id="dataNote" cols="100" rows="2"><?php echo htmlentities($dataNote); ?></textarea>
  </div>
  <div id="dataContentInputContainer">
    <label for="dataContent" class="formLabel">Data</label>
    <textarea name="dataContent" id="dataContent" cols="100" rows="10"><?php echo htmlentities($dataContent); ?></textarea>
  </div>
  <div id="submitForReviewInputContainer">
    <input type="submit" name="submitForReview" id="submitForReview" value="Submit for Review" />
  </div>
</form>
</div>
</div>
</div>
<script type="text/javascript">
    $(document).ready(function() {
        var lastSubmitQaApproved = false;
        $('#form1').submit(function() {
            if(lastSubmitQaApproved === false) {
                AttentionBox.showMessage('Has QA reviewed the data you are uploading?',
                {
                    buttons :
                        [
                            { caption : "No", cancel: true, important: true },
                            { caption : "Yes" }
                        ],
                    callback: function(action)
                    {
                        if (action == "CANCELLED")
                        {
                            AttentionBox.showMessage('Data cannot be uploaded until it is reviewed by QA.');
                            lastSubmitQaApproved = false;
                        }
                        else
                        {
                            lastSubmitQaApproved = true;
                            $('#submitForReview').click();
                        }
                    }
                });
                return false;
            } else {
                return true;
            }
        });
		
		$('#dataType').change(function(e){
			$('#dataFormat').children('[value="csv"]').attr('selected', !($(this).val() == 1));
		});
		
		$('#dataContent').bind('input propertychange', function() {

			var dataInput = $(this).val().trim().replace(/[\r\n]{1,}/gm,'\n');
			dataLines = dataInput.split('\n');
			  
			if(dataLines[0].indexOf('rex_id') != -1){
				var header = dataLines[0];
				if(/\,HT|\,HGT|\,HEIGHT/i.test(header)
				|| /\,WT|\,WGT|\,WEIGHT/i.test(header)
				|| /\,BT|\,BATS/.test(header)
				|| /\,TH|\,THROWS/.test(header)
				|| /\,DRL|\,DRAFT/.test(header)){
					$('#dataType').children('[value="3"]').attr('selected', true).trigger('change');
				}else{
					$('#dataType').children('[value="2"]').attr('selected', true).trigger('change');
				}
			}
		});
    });
</script>
</body>
</html>