<?php require_once('../login/loginChecker.php'); ?>
<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">
	<head>
		<meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
		<title>TCF :: Schedule Queries</title>
        <script src="../ProofReviewCenter/js/jquery-1.4.2.min.js"></script>
        <link rel="stylesheet" type="text/css" media="all" href="../css/styles.css"/>
        <style type="text/css">
            h5 { text-transform: none; }
            #run_query { padding: 0px 0px; }
            .radio_choice { margin-right: 7px; }
            #loading_spinner { width: 14px; }
            .warning_result { color: red; }
            #loading_spinner_wrap { display: block; margin-top: 15px; }
        </style>
	</head>
<body>
 <div id="contatiner">
<?php include('../includes/header.php'); ?>
<?php include('../includes/menu.php'); ?>
<div id="content">
    <div id="main_content" class="fullwidth">
        <h5>Schedule Queries</h5>
        <div class="query_choice"><input type="radio" name="radio_choice" class="radio_choice" value="R1PostedIncompletePreviousComplete"> R1 Published milestone is incomplete, but all previous milestones are complete</div>
        <a href="javascript:;" id="run_query" class="button2">Run</a>
        <div id="loading_spinner_wrap"></div>
    </div>
</div>
<script type="text/javascript">
    $(document).ready(function() {

    });

    function spinner_status(turn_on_or_off, message) {
        message = message || '';

        if(turn_on_or_off === true) {
            $('#loading_spinner_wrap').empty().append('<img id="loading_spinner" src="../images/spinner.gif"/> '+message);
        } else {
            $('#loading_spinner_wrap').empty().append(message);
        }
    }

    $('#run_query').click(function() {
        var radio = $('input[name=radio_choice]:radio:checked');
        var query_to_run = '';

        if(radio.length) {
            query_to_run = radio.val();
        } else {
            alert('Please select a query to run.');
            return;
        }

        spinner_status(false, '<span class="warning_result">The query results will be emailed to you when ready.</span>');

        $.ajax({
            type: "GET",
            dataType: "text",
            url: "class.ScheduleQueries.php",
            data: "api_req=1&"+query_to_run+"=1&user_id=<?php echo $User->id; ?>",
            success: function(data) {
                console.log(data);
            }
        });
    });
</script>
<?php include('../includes/footer.php'); ?>