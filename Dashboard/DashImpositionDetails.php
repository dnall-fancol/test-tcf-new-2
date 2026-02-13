<?php

require_once('../login/loginChecker.php');
require_once('../includes/class.Impositions.php');

$imposition_id = mysql_real_escape_string($_GET['imposition_id']);
$side = mysql_real_escape_string($_GET['side']);
$impositions = Imposition::get_by_id($imposition_id, false, $side);
$imposition = $impositions[0];
$currentProjectId = $imposition->project_id;
$res_p = mysql_query("SELECT id, name, code FROM projects WHERE id={$currentProjectId}");
$currentProject = mysql_fetch_assoc($res_p);

$user_can_approve_entire_impositions = (array_key_exists("Imposition Approval", $_SESSION["user_permissions"])) ? true : false;
$has_proofset = $imposition->has_proofset($side);

if(isset($_REQUEST['focus_status'])) {
    $focus_status = $_REQUEST['focus_status'];
} else {
    $focus_status = null;
}

if($side == 'F')
    $side_disp_l = 'FR';
else
    $side_disp_l = 'BK';

?>
<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">
	<head>
		<meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
		<title>TCF :: Dashboard</title>
        <link href="../ProofReviewCenter/css/attention_box.css" media="screen" rel="stylesheet" />
        <link href="../ProofReviewCenter/css/tooltip.css" media="screen" rel="stylesheet" />
        <script src="../ProofReviewCenter/js/jquery-1.4.2.min.js"></script>
        <script src="../ProofReviewCenter/js/jquery-ui-1.8.4.custom.js"></script>
        <script src="../ProofReviewCenter/js/attention_box.js"></script>
        <script src="../ProofReviewCenter/js/jquery.tablesorter.min.js"></script>
        <script src="../ProofReviewCenter/js/media/js/jquery.dataTables.js"></script>
        <script type="text/javascript" src="../ProofReviewCenter/js/fancybox/jquery.fancybox-1.3.1.pack.js"></script>
        <script type="text/javascript" src="../ProofReviewCenter/js/fancybox/jquery.easing-1.3.pack.js"></script>
        <script type="text/javascript" src="../script/imposition_approval.js"></script>
        <link rel="stylesheet" type="text/css" media="all" href="../css/styles.css"/>
        <link rel="stylesheet" type="text/css" media="all" href="../ObjectManagementTools/ui/styles.css"/>
        <link rel="stylesheet" type="text/css" media="all" href="../ProofReviewCenter/css/jquery-ui-1.8.2.custom.css"/>
        <link rel="stylesheet" type="text/css" media="all" href="DashStyle.css"/>
        <link rel="stylesheet" type="text/css" media="all" href="../ProofReviewCenter/js/media/css/demo_table.css"/>
        <link rel="stylesheet" href="../ProofReviewCenter/js/fancybox/jquery.fancybox-1.3.1.css" type="text/css" media="screen" />
        <style type="text/css">
            table th { font-weight: 300 !important; font-size: 10px !important; }
			h4 a {
				border: none !important;
				padding-left: 10px;
			}
			#linkHolder {
				margin-top: -7px !important;
			}
			table tbody tr.inactive-row td {
				color: #c0c0c0 !important;
			}
			table tbody tr.inactive-row:hover td {
				color: #666 !important;
			}
            #impo_left {
                width: 180px;
                float: left;
            }
            #impo_right {
                margin-top: 10px;
                margin-left: 20px;
                float: left;
            }
            .status_Inactive td {
                background-color: #ffdad8;
            }
        </style>
	</head>
<body>
 <div id="contatiner">
<?php include('../includes/header.php'); ?>
<?php include('../includes/menu.php'); ?>
    <div id="content">
        <div id="main_content" class="fullwidth">
            <h4 style="margin-bottom: 5px !important;">
                <?php echo $currentProject['name']; ?>
                <span style="margin-left: 40px;"><?php echo "{$imposition->name}"; ?></span>
                
                <span id="linkHolder" style="float: right;">
                    <?php echo "<a style='margin-right: 10px; text-decoration: none;' target='_blank' title=\"View Annotation Center\" href=\"../ProofReviewCenter/AnnotationCenter.php?preload=1&project_id={$currentProject['id']}&display_by=imposition&imposition_id={$imposition->imposition_id}&panel_side={$side}\">"; ?>
                        <img style="width: 16px;" title="View Annotation Center" src="../images/annotation_center.png">
                    </a>
                    <?php echo "<a style='margin-right: 10px;' target='_blank' title='View in Grid' href='DashMain_V2.php?filter_project_id={$currentProject['id']}&filter_side={$side_disp_l}&filter_status=&filter_categories=&showByImposition={$imposition->imposition_id}'><img src='../images/grid.png'/></a>"; ?>
                    <a style="margin-right: 10px;" class="back" title="Messaging Center" href="../Messaging/message_send.php">
                        <img style="width: 22px;" title="Messaging Center" src="../images/messages_center.png"/>
                    </a>
                    <a class="back" title="Administration" href="../ObjectManagementTools/specificProject.php?projectId=<?php echo $currentProjectId; ?>">
                    <img title="Administration" src="../ObjectManagementTools/ui/edit.png"/></a>
                    <a class="back" href="DashProjectDetails.php?projectId=<?php echo $currentProjectId; ?>&showByImposition=1">Back</a></span></h4>

            <div id="DashFilters">
            </div>
            <div id="impo_left">
                <table cellpadding="0" cellspacing="0" id="groupListTable">
                    <thead>
                        <tr>
                            <th>Proofgroup</th>
                            <th>Num Cards</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($imposition->proof_groups_in_imposition[$side] as $group_nm => $groups_Arr) { ?>
                            <tr>
                                <td><?php echo "{$group_nm}"; ?></td>
                                <td><a href='javascript:;' id='group_<?php echo ImpositionSlot::no_space($group_nm); ?>' class='group_filter'><?php echo count($groups_Arr); ?></a></td>
                            </tr>
                        <?php } ?>
                    </tbody>
                </table>
                <table cellpadding="0" cellspacing="0" id="approvedListTable">
                    <thead>
                        <tr>
                            <th>Card Statuses (this form)</th>
                            <th>Num Cards</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($imposition->cps_statuses_in_imposition[$side] as $status_nm => $statuses_Arr) { ?>
                            <tr>
                                <td><?php echo "{$status_nm}"; ?></td>
                                <td><a href='javascript:;' id='status_<?php echo ImpositionSlot::no_space($status_nm); ?>' class='status_filter'><?php echo count($statuses_Arr); ?></a></td>
                            </tr>
                        <?php } ?>
                    </tbody>
                </table>
                <a href='javascript:;' id='remove_filters' style='display: none;'>Clear filters</a>
                <br/><br/><b><span id="showing"></span></b><br/>
                <?php if($user_can_approve_entire_impositions && false) { ?>
                    <label style='font-family: Verdana; font-size: 10px; font-weight: 900; padding-bottom: 5px;'>Approve ALL CPS in Imposition</label>
                    <div id='approve_all_holder'>
                        <textarea id="approve_all_cps_note"></textarea>
                        <button style='margin-top: 10px;' id="approve_all_cps">Approve all CPS</button>
                    </div>
                <?php } ?>
                <label style='font-family: Verdana; font-size: 10px; font-weight: 900; padding-bottom: 5px;'>Create Imposition Proofset</label>
                <?php if($has_proofset) {
                    echo "<p><a target='_blank' href='../ProofReviewCenter/ProofReviewCenter.php?id={$has_proofset}'>Proofset already exists for this imposition</a></p>";
                } else if(!$imposition->is_scatter) { ?>
                    <textarea id="ps_note"></textarea>
                    <button style='margin-top: 10px;' id="create_ps">Create PS</button>
                <?php } else if($imposition->is_scatter) { echo "Cannot create a scatter proof set."; } ?>
            </div>
            <div id="impo_right">
                <table cellpadding="0" cellspacing="0" id="cardListTable">
                    <thead>
                        <tr>
                            <th>Card</th>
                            <th>Num <br/> Up</th>
                            <th>Proofgroup</th>
                            <th>Ver</th>
                            <th>Name</th>
                            <th>Current Status</th>
                            <!--<th>Last <br/> PS</th>-->
                        </tr>
                    </thead>
                    <tbody id="table_body" style='font-size: 10px'>
                        <?php foreach($imposition->slots[$side] as $slot) {
                            if($slot->is_dupe_in_impo || is_null($slot->topps_card_id)) { continue; }
                            $panel_side_disp = ($slot->panel_side == 'F') ? 'FR': 'BK';
                        ?>
                            <tr class='<?php echo "group_{$slot->proof_group_name_no_space} status_{$slot->status_no_space}"; ?> <?php if(!$slot->card_active) echo "status_Inactive"; ?>'>
                                <td><?php echo "<a target='_blank' href='DashPageHistory.php?cardId={$slot->card_id}&panelCode={$slot->panel_code}&panelSide={$panel_side_disp}'>{$slot->topps_card_id}-{$slot->panel_code}-{$slot->panel_side}</a>"; ?></td>
                                <td><?php echo "{$slot->times_up_in_impo}"; ?></td>
                                <td><?php echo "{$slot->group_link_to_anno_center}"; ?></td>
                                <td><?php echo "{$slot->proof_version}"; ?></td>
                                <td><?php echo "{$slot->subject_name}"; ?></td>
                                <td><?php echo "{$slot->status}"; ?></td>
                                <!--<td><?php echo "<a href='../ProofReviewCenter/getProofSetAnnotations.php?id={$slot->proof_set_id}'>{$slot->proof_set_id}</a>"; ?></td>-->
                            </tr>
                        <?php } ?>
                    </tbody>
                </table>
            </div>
        </div>
</div>
     <script type="text/javascript">
         imposition_ids = ['<?php echo $imposition->imposition_id; ?>_<?php echo $side; ?>'];
         is_single_imposition = true;
         imposition_ident = '<?php echo $imposition_id; ?>';
         imposition_side_ = '<?php echo $side; ?>';

         var total = 0;
         var showing = 0;

         $(".group_filter").click(function() {
             search_for($(this).attr('id'));
         });

         $(".status_filter").click(function() {
             search_for($(this).attr('id'));
         });

         function search_for(filter_class) {
             $('#remove_filters').click();
             total = 0;
             showing = 0;
             $('#table_body').find('tr').each(function() {
                 if(!$(this).hasClass(filter_class)) {
                    $(this).hide();
                 } else {
                    showing++;
                 }
                 total++;
             });
             $('#remove_filters').show();
             $('#showing').text('Showing '+showing+'/'+total+' card panels').show();
         }

         $('#remove_filters').click(function() {
             $('#table_body').find('tr').each(function() {
                 $(this).show();
             });

             $('#showing').hide();
             $(this).hide();
         });

         $('#create_ps').live('click', function() {
            var note = $('#ps_note').val().trim();

            $.ajax({
                type: "POST",
                url: "class.CreatePSFromImpo.php",
                data: "create_from_impo=<?php echo $imposition_id; ?>&side=<?php echo $side; ?>&ps_note="+encodeURIComponent(note),
                dataType: "json",
                success: function(data) {
                    //console.log(data);
                    window.location = "../ProofReviewCenter/ProofReviewCenter.php?id="+data.id;
                }
            });
         });
         
         $(document).ready(function() {
            <?php if($focus_status) {
                echo "search_for('{$focus_status}'); \n";
            } ?>
         });
    </script>
<?php include('../includes/footer.php'); ?>