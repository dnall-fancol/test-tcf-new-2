<?php
require_once('../login/loginChecker.php');
require_once('../Dashboard/DashMiscInfo.php');

$project_id = mysql_real_escape_string($_REQUEST['project_id']);
$sl_error = false;

$res_sl = mysql_query("SELECT
                            sl.id,
                            sl.file_name,
                            sl.inserted,
                            sl.list_version,
                            sl.notes,
                            u.username,
                            sl.sheets_to_use,
                            sl.import_log,
                            sl.osle_sync,
                            sl.osle_download,
                            sl.faulty,
                            sl.project_id,
                            sl.uploaded_file_name
                       FROM
                            subject_lists sl
                       LEFT JOIN users u ON sl.user_id = u.id
                       WHERE
                            sl.project_id={$project_id}
                            AND sl.completed_upload=1
                       ORDER BY id DESC");

$res_pr = mysql_query("SELECT code FROM projects WHERE id={$project_id}");
$project = mysql_fetch_assoc($res_pr);

$res_check_error = mysql_query("SELECT id, file_name, uploaded_file_name, faulty FROM subject_lists
                                WHERE
                                    project_id={$project_id}
                                    AND started_upload=1
                                    AND completed_upload=0
                                ORDER BY id DESC
                                LIMIT 1");

$errored_sl = mysql_fetch_assoc($res_check_error);

?>
<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">
	<head>
		<meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
		<title>TCF :: Recent Subject List Upload Changes</title>
        <link rel="stylesheet" type="text/css" media="all" href="../css/styles.css"/>
        <script src="../ProofReviewCenter/js/jquery-1.4.2.min.js"></script>
        <script src="../ProofReviewCenter/js/media/js/jquery.dataTables.js"></script>
        <link rel="stylesheet" type="text/css" media="all" href="../ProofReviewCenter/js/media/css/demo_table.css"/>
        <script type="text/javascript" src="../script/date.js"></script>
        <script type="text/javascript" src="../script/jquery.datePicker.js"></script>
        <script src="../script/sl_error.js"></script>
        <link rel="stylesheet" href="../css/datePicker.css" type="text/css" media="screen" title="custom" charset="utf-8" />
        <style type="text/css">
        table thead tr th { font-weight: 900; font-size: 10px; line-height: 15px; }
        #project_image_stats a { color: #666; text-decoration: none; }
        #project_image_stats a:hover { border-bottom: 1px dotted #666; padding-bottom: 3px; }
        .cropster_ready:hover { cursor: pointer; }
        #project_image_stats_length, #project_image_stats_info, #project_image_stats_paginate { display: none; }
        .sorting { background: none }
        #project_image_stats_filter { margin-bottom: 10px; display: inline; }
        h5 { text-transform: none; margin: 0px; padding: 0px; display: inline; position: absolute; }
        #stats_holder { max-height: 350px; overflow: auto; }
        h6 { margin-top: 8px; margin-bottom: 2px; text-transform: none; display: block; color: #666; }
        .view_details { width: 18px; }
        .view_details:hover { cursor: pointer; }
        .date-pick { width: 80px !important; }
        .dp-choose-date { margin-right: 10px !important; }
        .range_label { float: left; margin-right: 12px; padding-top: 3px; }
        .button2 { display: inline; padding: 2px 5px; margin-top: 5px; }
        #settings_wrapper { margin-top: 10px; }
        #loading_spinner { display: none; clear: both; }
        #details_holder, #loading_spinner { margin-top: 20px; }
        .osle_err_holder { display: none; }
        .show_osle_locks:hover { cursor: pointer; }
        .display-file-name { font-size: 11px; margin-left: 10px; }
        .display-uploaded-file-name { font-size: 12px; font-weight: bold; }
		</style>
	</head>
<body>
 <div id="contatiner">
<?php include('../includes/header.php'); ?>
<?php include('../includes/menu.php'); ?>
    <div id="content">
    <div id="main_content" class="fullwidth">
			<h5><?php echo "{$project['code']}"; $i = 0; ?> Subject Lists</h5>
            <div id="stats_holder">
                <table id="project_image_stats">
                    <thead>
                        <th width="15"></th>
                        <th>Name</th>
                        <th width="55">Type</th>
                        <th>User</th>
                        <th width="60">Date</th>
                        <th width="50">Time</th>
                        <th width="20">Ver</th>
                        <th width="35">Note</th>
                        <th width="35">Details</th>
                        <!--<th width="35">Info</th>-->
                    </thead>
                    <tbody>
                        <?php while($subjectList = mysql_fetch_assoc($res_sl)) { ?>
                        <?php if($i === 0 && $errored_sl && $errored_sl['id'] > $subjectList['id']) { echo "<br/><br/>Upload \"{$errored_sl['uploaded_file_name']}\" is currently in progress for this project. Please check back for the latest version."; break; } ?>
                        <?php
                            $is_from_osle = ($subjectList['osle_download'] == 1) ? true : false;

                            if($subjectList['osle_sync'] == 1)
                                $sl_action_type = 'Sync';
                            else if($is_from_osle)
                                $sl_action_type = 'Download';
                            else
                                $sl_action_type = 'Upload';

                            if($i === 0 && $is_from_osle && !$subjectList['faulty']) {
                                $last_sl_uploaded = GetMiscInfo::getSubjectList($subjectList['project_id'], true);
                                if($last_sl_uploaded && $last_sl_uploaded->faulty)
                                    $subjectList['faulty'] = 1;
                            }

                            $sl_faulty_class = ($subjectList['faulty']) ? 'sl_error' : '';
                        ?>
                        <tr class="<?php echo ($is_from_osle) ? 'osle': ''; ?>" id="sl_<?php echo $subjectList['id']; ?>">
                            <td><input type="checkbox" class="select_sl"/></td>
                            <td>
                                <?php
                                $displayFileName = $subjectList['file_name'];

                                if ($subjectList['uploaded_file_name'] && $subjectList['file_name'] !== $subjectList['uploaded_file_name']) {
                                    $displayFileName = "<span class='display-uploaded-file-name'>{$subjectList['uploaded_file_name']}</span><br/><span class='display-file-name'>{$subjectList['file_name']}</span>";
                                }
                                ?>
                                <a class='<?php echo $sl_faulty_class; ?>'
                                   href="../Excel_V2/excel-files/<?php echo $subjectList['file_name']; ?>"><?php echo $displayFileName; ?></a>
                                <?php if ($subjectList['faulty']) echo "<img width='18' src='../images/excla2.png' title='Last upload with errors'/>"; ?>
                            </td>
                            <td><?php echo $sl_action_type; ?></td>
                            <td><?php echo $subjectList['username']; ?></td>
                            <td>
                                <?php
                                    $date = date("m-d-Y", strtotime($subjectList['inserted']));
                                    echo ($date == "12-31-1969") ? '' : $date;
                                ?>
                            </td>
                            <td>
                                <?php
                                    $time = date("g:i A", strtotime($subjectList['inserted']));
                                    echo ($date == "12-31-1969") ? '' : $time;
                                ?>
                            </td>
                            <td><?php echo $subjectList['list_version']; ?></td>
                            <td><?php if(!empty($subjectList['notes'])) { ?><img style="width: 17px;" src="../images/postit.png" title="<?php echo str_replace('"', "'", urldecode($subjectList['notes'])); ?>"/><?php } ?></td>
                            <td><img src="../images/eye2.png" title="View upload details" class="view_details"/></td>
                            <!--<td><a href="recentUploads.php?slId=<?php echo $subjectList['id']; ?>"><img style="width: 16px;" src="../images/info.png" title="View info page"/></a></td>-->
                        </tr>
                    <?php $i++; } ?>
                    </tbody>
                </table>
            </div>
            <div id="settings_wrapper"><a href="javascript:;" id="submit_selected" class="button2">View Changes for Selected Lists</a></div>
            <div date_range_wrapper>
                <h6>Or select a date range</h6>
                <span class="range_label">From</span> <input value='' name='date_range_1' id='date_range_1' class='date-pick' />
                <span class="range_label">To</span> <input value='' name='date_range_2' id='date_range_2' class='date-pick' />
                <a href="javascript:;" id="submit_date_range" class="button2">Submit</a>
            </div>
            <img id="loading_spinner" src="../images/spinner.gif"/>
            <div id="details_holder">
                <div id="generic_errors"></div>
                <div id="PickupImageErrors"></div>
                <div id="CardSubjects"></div>
                <div id="CardInactiveSubjects"></div>
                <div id="PickupImages"></div>
                <div id="PickupCards"></div>
                <div id="rex_vars"></div>
                <div id="SubjectLockedErrors"></div>
                <div id="hid_comps_on_verification"></div>
            </div>
    </div>
</div>
<script type="text/javascript">

    var project_id = <?php echo $project_id; ?>;

    $(document).ready(function() {

        $('#project_image_stats').dataTable({
            "aaSorting": [],
            "iDisplayLength": 9999,
            "aoColumns": [
                null,
			    null,
				null,
                null,
                null,
                null,
                { "sType": "numeric" },
                null,
                null/*,
                null*/
            ],
            "bAutoWidth": false
        });

        Date.firstDayOfWeek = 0;
        Date.format = 'mm-dd-yyyy';
        $('.date-pick').datePicker({startDate:'03/15/2011', endDate: (new Date()).asString()});
    });

    $('.view_details').live('click', function() {
        var sl_id = $(this).parent().parent().attr('id').split('_').pop();
        get_changes("get_sl_change_details_by_id="+sl_id);
    });

    $('#submit_date_range').live('click', function() {
        var range_1 = $('#date_range_1').val();
        var range_2 = $('#date_range_2').val();

        if(!range_1 || range_1 == "" || !range_2 || range_2 == "") {
            alert("Please enter two dates to compare.");
            return;
        }

        get_changes("get_sl_change_details_by_date_range="+project_id+"&date_range_1="+range_1+"&date_range_2="+range_2);
    });

    $('#submit_selected').live('click', function() {
        var ids = "";

        $('.select_sl:checked').each(function() {
            ids += $(this).parent().parent().attr('id').split('_').pop() + ',';
        });

        ids = ids.substring(0, ids.length-1);
        get_changes("get_sl_change_details_by_multiple_ids="+ids);
    });

    $('.show_osle_locks').live('click', function() {
        $(this).parent().find('.osle_err_holder').toggle('slow', function() {

        });
    });

    function get_changes(query_str) {

        $('#loading_spinner').css({display: 'block'});

        $('#details_holder div').each(function() {
            $(this).empty();
        });

        $.ajax({
            type: "POST",
            url: "class.SLMisc.php",
            data: query_str,
            dataType: "json",
            success: function(data) {
                //console.log(data);

                $('#details_holder div').each(function() {
                    $(this).empty();
                });

                if(data.hid_comps_on_verification && data.hid_comps_on_verification.length > 0) {
                    $('#hid_comps_on_verification').append(data.hid_comps_on_verification+"<br/>");
                    $('#hid_comps_on_verification').prepend("<h6>Hidden Components</h6>");
                }

                if(data.generic_errors && data.generic_errors.length > 0) {
                    $.each(data.generic_errors, function() {
                        $('#generic_errors').append(this+"<br/>");
                    });

                    $('#generic_errors').prepend("<h6>Generic Errors</h6>");
                }

                if(data.rex_vars && Object.size(data.rex_vars) > 0) {
                    var errorsTable = $('<table><thead><th>Subset</th><th>Rex Var</th><th>Card</th><th>Old</th><th>New</th></thead></table>');
                    var errorsTableTbody = $('<tbody/>');
                    $.each(data.rex_vars, function(var_name, var_val) {
                        $.each(var_val, function() {
                            errorsTableTbody.append('<tr><td>'+this.subset_name+'</td><td>'+var_name+'</td><td>'+this.target+'</td><td>'+this.old+'</td><td>'+this.new+'</td><tr>');
                        });
                    });

                    errorsTable.append(errorsTableTbody);

                    $('#rex_vars').append(errorsTable);
                    $('#rex_vars').prepend("<h6>Rex Var Changes</h6>");
                }

                if(data.PickupImageErrors && Object.size(data.PickupImageErrors) > 0) {
                    var errorsTable = $('<table><thead><th>Subset</th><th>Panel</th><th>Side</th></thead></table>');
                    var errorsTableTbody = $('<tbody></tbody>');
                    $.each(data.PickupImageErrors, function() {
                        $(errorsTableTbody).append('<tr><td>'+this.subset_name+'</td><td>'+this.panel+'</td><td>'+this.side+'</td><tr>');
                    });

                    errorsTable.append(errorsTableTbody);

                    $('#PickupImageErrors').append(errorsTable);
                    $('#PickupImageErrors').prepend("<h6>Pickup image errors</h6>");
                }

                if(data.SubjectLockedErrors && data.SubjectLockedErrors.length > 0) {
                    var inner_sle = $('<div class="osle_err_holder"></div>');
                    var errorsTable = $('<table><thead><th>Card</th><th>Subset</th><th>Panel</th><th>Subject</th><th>Column</th><th>User</th></thead></table>');
                    var errorsTableTbody = $('<tbody></tbody>');
                    $.each(data.SubjectLockedErrors, function() {
                        $(errorsTableTbody).append('<tr><td>'+this.topps_card_id+'</td><td>'+this.subset_name+'</td><td>'+this.panel_code+'</td><td>'+this.subject_id+'</td><td>'+this.locked_column+'</td><td>'+this.user+'</td><tr>');
                    });

                    errorsTable.append(errorsTableTbody);

                    inner_sle.append(errorsTable);
                    inner_sle.prepend("<h6>OSLE Locks: The following OSLE changes have not been synced and may have prevented an intended update</h6>");

                    $('#SubjectLockedErrors').append("<a class='show_osle_locks href='javascript:;'>Toggle OSLE Locks</a>");
                    $('#SubjectLockedErrors').append(inner_sle);
                }

                if(data.CardSubjects && data.CardSubjects.length > 0) {
                    var errorsTable = $('<table><thead><th>Card</th><th>Subset</th><th>Panel</th><th>Subject</th><th>Plate</th><th>Player</th></thead></table>');
                    var errorsTableTbody = $('<tbody></tbody>');
                    $.each(data.CardSubjects, function() {
                        $(errorsTableTbody).append('<tr><td>'+this.topps_card_id+'</td><td>'+this.subset_name+'</td><td>'+this.panel_code+'</td><td>'+this.subject_id+'</td><td>'+this.plate_id+'</td><td>'+this.player_first_name+' '+this.player_last_name+'</td><tr>');
                    });

                    errorsTable.append(errorsTableTbody);

                    $('#CardSubjects').append(errorsTable);
                    $('#CardSubjects').prepend("<h6>New card subjects</h6>");
                }

                if(data.CardInactiveSubjects && data.CardInactiveSubjects.length > 0) {
                    var errorsTable = $('<table><thead><th>Card</th><th>Subset</th><th>Changed To</th></thead></table>');
                    var errorsTableTbody = $('<tbody></tbody>');
                    $.each(data.CardInactiveSubjects, function() {
                        $(errorsTableTbody).append('<tr><td>'+this.topps_card_id+'</td><td>'+this.subset_name+'</td><td>'+this.inactive+'</td><tr>');
                    });

                    errorsTable.append(errorsTableTbody);

                    $('#CardInactiveSubjects').append(errorsTable);
                    $('#CardInactiveSubjects').prepend("<h6>Card status changes</h6>");
                }

                if(data.PickupImages && data.PickupImages.length > 0) {
                    var errorsTable = $('<table><thead><th>Card</th><th>Subset</th><th>Target</th><th>Prev</th><th>New</th></thead></table>');
                    var errorsTableTbody = $('<tbody></tbody>');
                    $.each(data.PickupImages, function() {
                        $(errorsTableTbody).append('<tr><td>'+this.topps_card_id+'</td><td>'+this.subset_name+'</td><td>'+this.target+'</td><td>'+this.changePickupOld+'</td><td>'+this.changePickup+'</td><tr>');
                    });

                    errorsTable.append(errorsTableTbody);

                    $('#PickupImages').append(errorsTable);
                    $('#PickupImages').prepend("<h6>Pickup image changes</h6>");
                }

                if(data.PickupCards && data.PickupCards.length > 0) {
                    var errorsTable = $('<table><thead><th>Card</th><th>Subset</th><th>Prev</th><th>New</th></thead></table>');
                    var errorsTableTbody = $('<tbody></tbody>');
                    $.each(data.PickupCards, function() {
                        $(errorsTableTbody).append('<tr><td>'+this.target+'</td><td>'+this.subset_name+'</td><td>'+this.old+'</td><td>'+this.new+'</td><tr>');
                    });

                    errorsTable.append(errorsTableTbody);

                    $('#PickupCards').append(errorsTable);
                    $('#PickupCards').prepend("<h6>Pickup card changes</h6>");
                }

                $('#loading_spinner').hide();
            }
        });

        Object.size = function(obj) {
            var size = 0, key;
            for (key in obj) {
                if (obj.hasOwnProperty(key)) size++;
            }
            return size;
        };
    }
</script>
<?php include('../includes/footer.php'); ?>