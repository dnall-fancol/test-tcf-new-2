<?php

require_once('../login/loginChecker.php');
require_once('../includes/class.RampageToppsJobs.php');

$scatter_id = mysql_real_escape_string($_GET['scatter_id']);
$side = mysql_real_escape_string($_GET['side']);

$scattersTable = new RampageToppsJobs();
$scatter = $scattersTable->fetchById($scatter_id);
$scatter->get_card_panel_sides();
$currentProjectId = $scatter->project_id;
$res_p = mysql_query("SELECT id, name, code FROM projects WHERE id={$currentProjectId}");
$currentProject = mysql_fetch_assoc($res_p);

$has_proofset = $scatter->has_proofset($side);

if($side == 'F')
    $side_disp_l = 'FR';
else
    $side_disp_l = 'BK';

?>
<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">
	<head>
		<meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
		<title>TCF :: Scatter Details</title>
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
                <span style="margin-left: 40px;"><?php echo "{$scatter->job_name}"; ?></span>
                
                <span id="linkHolder" style="float: right;">
                    <?php echo "<a style='margin-right: 10px; text-decoration: none;' target='_blank' title=\"View Annotation Center\" href=\"../ProofReviewCenter/AnnotationCenter.php?preload=1&project_id={$currentProject['id']}&display_by=scatter&scatter_id={$scatter->id}&panel_side={$side}\">"; ?>
                        <img style="width: 16px;" title="View Annotation Center" src="../images/annotation_center.png">
                    </a>
                    <a style="margin-right: 10px;" class="back" title="Messaging Center" href="../Messaging/message_send.php">
                        <img style="width: 22px;" title="Messaging Center" src="../images/messages_center.png"/>
                    </a>
                    <a class="back" title="Administration" href="../ObjectManagementTools/specificProject.php?projectId=<?php echo $currentProjectId; ?>">
                    <img title="Administration" src="../ObjectManagementTools/ui/edit.png"/></a></span></h4>
            <div id="DashFilters">
            </div>
            <div id="impo_left">

            </div>
            <div id="impo_right">
                <table cellpadding="0" cellspacing="0" id="cardListTable">
                    <thead>
                        <tr>
                            <th>Card</th>
                            <th>Proofgroup</th>
                            <th>Ver</th>
                            <th>Name</th>
                            <th>Current Status</th>
                        </tr>
                    </thead>
                    <tbody id="table_body" style='font-size: 10px'>
                        <?php foreach($scatter->card_panel_sides[$side] as $slot) {
                            $panel_side_disp = ($slot->card_panel_side == 'F') ? 'FR': 'BK';
                        ?>
                            <tr class='<?php echo "group_{$slot->proof_group_name_no_space} status_{$slot->status_no_space}"; ?> <?php if(!$slot->card_active) echo "status_Inactive"; ?>'>
                                <td><?php echo "<a target='_blank' href='DashPageHistory.php?cardId={$slot->card_id}&panelCode={$slot->card_panel_code}&panelSide={$panel_side_disp}'>{$slot->topps_card_id}-{$slot->card_panel_code}-{$slot->card_panel_side}</a>"; ?></td>
                                <td><?php echo "{$slot->group_link_to_anno_center}"; ?></td>
                                <td><?php if($slot->latest_proof_set_page) echo "{$slot->latest_proof_set_page['version']}"; ?></td>
                                <td><?php echo $slot->get_subject_for_printable_page(); ?></td>
                                <td><?php echo "{$slot->status_str}"; ?></td>
                            </tr>
                        <?php } ?>
                    </tbody>
                </table>
            </div>
        </div>
</div>
<script type="text/javascript">

</script>
<?php include('../includes/footer.php'); ?>