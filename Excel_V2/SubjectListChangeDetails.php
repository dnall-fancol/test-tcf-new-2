<?php

require_once('../includes/config.inc.php');
require_once('../includes/class.SubjectListChangeDetails.php');

if(!isset($_REQUEST['sl_id']) || empty($_REQUEST['sl_id']) || !is_numeric($_REQUEST['sl_id']))
    die('Please provide a SL id to fetch.');

$SLChangeDetailsClass = new SubjectListChangeDetails();
$sl_id = $_REQUEST['sl_id'];
$SLChangeDetails = $SLChangeDetailsClass->fetchBySubjectListId($sl_id);
if(!$SLChangeDetails) die('Cannot fetch SL upload change details.');

//echo "<pre>"; print_r($SLChangeDetails->detailed_change_tracker);

?>
<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">
	<head>
		<meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
		<title>TCF :: SL Upload Details</title>
        <script src="../ProofReviewCenter/js/jquery-1.4.2.min.js"></script>
        <link rel="stylesheet" type="text/css" media="all" href="../css/styles.css"/>
        <script src="../ProofReviewCenter/js/media/js/jquery.dataTables.js"></script>
        <link rel="stylesheet" type="text/css" media="all" href="../ProofReviewCenter/js/media/css/demo_table.css"/>
        <link rel="stylesheet" type="text/css" media="all" href="../css/subset_images_styles.css"/>
        <script type="text/javascript" src="../script/table_to_csv.js"></script>
        <style type="text/css">
            .sl_title { float: right;  margin-right: 30px; }
            #sl_change_details { margin-top: 10px; }
            #top_nav_main { width: 974px; }
            .dl_excel { float: right; }
            #export_schedule_to_excel:hover { cursor: pointer; }
            .overview_link { float: right; margin-right: 50px; }
        </style>
	</head>
<body>
 <div id="contatiner">
<?php include('../includes/header.php'); ?>
<?php include('../includes/menu.php'); ?>
<div id="content">
    <div id="main_content" class="fullwidth">
        <h5>SL Upload Details</h5>
        <span class='overview_link'><a target="_blank" href="recentUploads.php?slId=<?php echo $sl_id; ?>">Upload Overview</a></span>
        <span class='sl_title'><?php echo $SLChangeDetails->subject_list->file_name; ?></span>
        <span class='dl_excel'><img id='export_schedule_to_excel' title='Export to excel' src='../images/blue-down-arrow.png'/></span>

        <table id='sl_change_details'>
            <thead>
                <tr>
                    <th title='Component / Sheet Name'>Comp</th>
                    <th>Card</th>
                    <th title='Panel Code'>Pan</th>
                    <th title='Subject Number'>Sub</th>
                    <th>Column</th>
                    <th title='Previous Value'>Previous</th>
                    <th title='Current Value'>Current</th>
                </tr>
            </thead>
            <tbody>
            <?php
                foreach($SLChangeDetails->detailed_change_tracker as $cs_id => $a) {
                    foreach($a['changes'] as $cs_change) {
                        $cs_change_info = SubjectListChangeDetail::get_detailed_info_from_cs_id($cs_id);
                        if(!$cs_change_info) continue;

                        echo "
                            <tr>
                                <td>{$cs_change_info['component_name']}</td>
                                <td>{$cs_change_info['topps_card_id']}</td>
                                <td>{$cs_change_info['panel_code']}</td>
                                <td>{$cs_change_info['subject_number']}</td>
                                <td>{$cs_change['c']}</td>
                                <td>{$cs_change['p']}</td>
                                <td>{$cs_change['n']}</td>
                            </tr>
                        ";
                    }
                }
            ?>
            </tbody>
        </table>
    </div>
</div>
<script type="text/javascript">
    $(document).ready(function() {
        $('#sl_change_details').dataTable({
            "aaSorting": [[0,'asc'], [1, 'asc'], [2, 'asc'], [3, 'asc'], [4, 'asc']],
            "iDisplayLength": 99999,
            "bAutoWidth": false,
            "oLanguage": {
                "sLengthMenu": 'Display <select>'+
                    '<option selected="selected" value="99999">All</option>'+
                    '<option value="20">20</option>'+
                    '<option value="60">60</option>'+
                    '<option value="100">100</option>'+
                    '</select> records'
            }
        });
    });

    $('#export_schedule_to_excel, .export_schedule_to_excel').click(function() {
        table_to_excel($('#sl_change_details'), <?php echo $SLChangeDetails->subject_list->project_id; ?>, 'SubjectListChanges', 'project_id');
    });
</script>
<?php include('../includes/footer.php'); ?>