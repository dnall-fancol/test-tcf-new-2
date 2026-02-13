<?php

require_once('../login/loginChecker.php');

?>
<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">
	<head>
		<meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
		<title>TCF :: Annotation Groups</title>
        <script src="../ProofReviewCenter/js/jquery-1.4.2.min.js"></script>
        <link rel="stylesheet" type="text/css" media="all" href="../css/styles.css"/>

        <script type="text/javascript" src="../script/date.js"></script>
        <script type="text/javascript" src="../script/jquery.datePicker.js"></script>
        <link rel="stylesheet" href="../css/datePicker.css" type="text/css" media="screen" title="custom" charset="utf-8" />

        <style type="text/css">
            #date_range_wrapper { display: inline; }
            #withstringenable, #withstring { margin-left: 10px; }
            .date-pick { width: 80px !important; margin-left: 10px; }
            .range_label { margin-left: 10px; float: left; }
            #submitgroup { padding: 1px 4px; }
        </style>
	</head>
<body>
 <div id="contatiner">
<?php include('../includes/header.php'); ?>
<?php include('../includes/menu.php'); ?>
<div id="content">
    <div id="main_content" class="fullwidth">
        <h5>Annotation Group Exporter</h5>
        <div id='date_range_wrapper'></div> <br/><br/>
        <input id="withstringenable" type="checkbox" name="withstringenable"/> Annotation contains string: <input type="text" id="withstring"/> <br/>
        <a id="submitgroup" href="javascript:;" class="button2">Submit</a>
    </div>
</div>
<script type="text/javascript">
    $(document).ready(function() {
        var date_display_wrapper = $("#date_range_wrapper");
        var wrap = $('<div id="date_range_wrapper"></div>')
            .append("<span class='range_label'>From</span> <input value='' name='date_range_1' id='date_range_1' class='date-pick' />")
            .append("<span class='range_label'>To</span> <input value='' name='date_range_2' id='date_range_2' class='date-pick' />");
        date_display_wrapper.replaceWith(wrap);

        Date.firstDayOfWeek = 0;
        Date.format = 'yyyy-mm-dd';

        var today=new Date();

        var month,day,year
        year=today.getFullYear();
        month=today.getMonth();
        var date=today.getDate();

        var backdate = new Date(year,month-1,date);
        var mdisp_ = backdate.getMonth()+1;
        var disp = ''+backdate.getFullYear()+'-'+mdisp_+'-'+backdate.getDate();

        $('.date-pick').datePicker({startDate:'2010-01-01'});

        $('#date_range_1').val(disp);

        var mdisp_ = today.getMonth()+1;
        var todaydisp = ''+today.getFullYear()+'-'+mdisp_+'-'+today.getDate();
        $('#date_range_2').val(todaydisp);
    });

    $("#submitgroup").click(function() {
        var reqs = '';
        var range = $('input[name=dt_range]:checked').val();

        reqs += '&fromYmd='+$('#date_range_1').val()+'&toYmd='+$('#date_range_2').val();

        if($('#withstringenable').is(':checked')) {
            var withstring = $.trim($('#withstring').val());
            if(withstring)
                reqs += '&with_string='+withstring;
        }
        //console.log(reqs);
        window.open("_annotation_group_exporter.php?"+reqs);
    });
</script>
<?php include('../includes/footer.php'); ?>