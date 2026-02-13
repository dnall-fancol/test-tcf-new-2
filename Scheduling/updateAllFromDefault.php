<?php

require_once('../login/loginChecker.php');

?>
<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">
	<head>
		<meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
		<title>TCF :: Update estimated milestones from default</title>
        <script src="../ProofReviewCenter/js/jquery-1.4.2.min.js"></script>
        <link rel="stylesheet" type="text/css" media="all" href="../css/styles.css"/>
        <style type="text/css">
            h5 { text-transform: none; }
        </style>
	</head>
<body>
 <div id="contatiner">
<?php include('../includes/header.php'); ?>
<?php include('../includes/menu.php'); ?>
<div id="content">
    <div id="main_content" class="fullwidth">
        <h5>Update estimated milestones from default</h5>
        <div id="estimating">
            Updating...
            <img id="loading_spinner" style="width: 16px; margin-left: 10px;" src="../images/spinner.gif"/>
        </div>
    </div>
</div>
<script type="text/javascript">
    $(document).ready(function() {
        $.ajax({
            type: "GET",
            dataType: "text",
            url: "_updateAllProofGroupsFromDefaultMilestones.php",
            data: "",
            success: function(msg) {
                console.log(msg);
                $('#estimating').remove();
                $('#main_content').append('Estimated project milestones have been updated.');
            }
        });
    });
</script>
<?php include('../includes/footer.php'); ?>