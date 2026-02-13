<?php

require_once('../login/loginChecker.php');

$project_id = mysql_real_escape_string($_REQUEST['projectId']);
$res_pr = mysql_query("SELECT code FROM projects WHERE id={$project_id}");
$project = mysql_fetch_assoc($res_pr);

?>
<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">
	<head>
		<meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
		<title>TCF :: Download Latest SL</title>
        <link rel="stylesheet" type="text/css" media="all" href="../css/styles.css"/>
        <link rel="stylesheet" type="text/css" media="all" href="../ObjectManagementTools/ui/styles.css"/>
        <script src="../ProofReviewCenter/js/jquery-1.4.2.min.js"></script>
        <style type="text/css">
		h6 { font-size: 12px; text-transform: none; display: block; margin-bottom: 0px !important; }
		h5 { margin-bottom: 0px !important; color: #067EBD; text-transform: none; }
        h5.osle { color: green; }
        a { color: #067EBD; text-decoration: none; }
        a:hover { text-decoration: underline; }
        h5 a { color: inherit; }
		</style>
	</head>
<body>
 <div id="contatiner">
<?php include('../includes/header.php'); ?>
<?php include('../includes/menu.php'); ?>
    <div id="content">
    <div id="main_content" class="fullwidth">
	    <h4><?php echo "{$project['code']}"; ?> Subject List</h4>
        <p id="desc_txt"><img src="../images/spinner.gif" width="16"/></p>
    </div>
</div>
<script type="text/javascript">

    function send_req(req_additional) {
        $.ajax({
            type: "POST",
            url: "class.SyncChangesToList.php",
            data: "projectId=<?php echo $project_id; ?>"+req_additional,
            dataType: "json",
            cache: false,
            success: function (data) {
                //console.log(data);
                if(data && data['file_name']) {
                    $('#desc_txt').empty().text('The SL did not require merging and has been downloaded.');
                    window.location = "../Excel_V2/excel-files/"+data['file_name'];
                } else if(data && data['requires_merge']) {
                    $('#desc_txt').empty().text('Your Subject List is merging. It will be emailed to you when ready.');
                    send_req('&email_when_done=1&FORCE_email_when_done=1&FORCE_user_id=<?php echo $User->id; ?>');
                } else {
                    
                }
            }
        });
    }

    $(document).ready(function() {
        send_req('&email_when_done=1&FORCE_user_id=<?php echo $User->id; ?>');
    });
</script>
<?php include('../includes/footer.php'); ?>