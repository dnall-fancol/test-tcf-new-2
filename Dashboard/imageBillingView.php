<?php
require_once('../login/loginChecker.php');

$hasValidPermissions = (
        ($User->is_rex_user() && $User->has_perm('Rex Coordinating'))
        || $User->hasRole('Topps Image Billing')
);

if(!$hasValidPermissions) {
    die('Invalid user permissions for page.');
}

require_once('ImageBillingHelper.php');
require_once('../includes/class.Projects.php');

if(isset($_GET['project_id']))
{
    $project_id = $_GET['project_id'];
    $filtered_project_exists = false;
}
else
{
    $project_id = null;
    $filtered_project_exists = true;
}

if(isset($_GET['force_archive']) && !empty($_GET['force_archive'])) {
    $force_archive = true;
    $cdb = 'cumulus_mirror_topps_archive';
} else {
    $force_archive = false;
    $cdb = 'cumulus_mirror_topps_production';
}

if(isset($_GET['opened_from_popup_window']) && !empty($_GET['opened_from_popup_window'])) {
    $opened_from_popup_window = true;
} else {
    $opened_from_popup_window = false;
}

$currentProject = null;
$projectsTable = new Projects();

if($project_id)
{
    if($force_archive) {
        ImageBillingHelper::get_billings($project_id, true);
    } else {
        ImageBillingHelper::get_billings($project_id);
    }

    ImageBillingHelper::setup_billing_summary('normal');
    ImageBillingHelper::parse_billing_summary('normal');
    $currentProject = $projectsTable->fetchById($project_id);
}

$res_filter_projects = mysql_query("SELECT
                                        pr.id,
                                        pr.code
                                    FROM topps_card_factory.projects pr
                                    LEFT JOIN {$cdb}.image_billing ib
                                        ON pr.code = ib.project_code
                                    GROUP BY pr.id
                                    ORDER BY pr.code");
$filter_projects = array();
while($row = mysql_fetch_assoc($res_filter_projects)) {
    $filter_projects[$row['code']] = $row;
}

?>
<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">
	<head>
		<meta http-equiv="Content-Type" content="text/html; charset=UTF-8" />
		<title>TCF :: Billing View</title>
        <script src="../ProofReviewCenter/js/jquery-1.4.2.min.js"></script>
        <script type="text/javascript" src="../ProofReviewCenter/js/fancybox/jquery.fancybox-1.3.1.pack.js"></script>
        <script type="text/javascript" src="../ProofReviewCenter/js/fancybox/jquery.easing-1.3.pack.js"></script>
        <script type="text/javascript" src="../ProofReviewCenter/js/jquery.tablesorter2mot.js"></script>
        <link rel="stylesheet" type="text/css" media="all" href="../css/styles.css"/>
        <link rel="stylesheet" type="text/css" media="all" href="../ObjectManagementTools/ui/styles.css"/>
        <link rel="stylesheet" type="text/css" media="all" href="DashStyle.css"/>
        <link rel="stylesheet" type="text/css" media="all" href="../css/page_full_width_flow.css"/>
        <link rel="stylesheet" href="../ProofReviewCenter/js/fancybox/jquery.fancybox-1.3.1.css" type="text/css" media="screen" />
        <script type="text/javascript" src="../script/class.Budget.js"></script>
        <script type="text/javascript" src="../script/project_billed.js"></script>
        <style type="text/css">
            #main_content, #content { width: 99% !important; }
            table th { font-weight: 300 !important; font-size: 10px !important; }
			h5 {
				font-size: 11px;
				margin-bottom: 0px;
				padding-bottom: 0px;
			}
            .next_filters {
                display: block;
                clear: both;
                padding: 10px 0;
            }
            a {
                text-decoration: none;
                color: #067EBD;
            }
            a:hover {
                text-decoration: underline
            }
            #fancybox-left-ico {
             left: 20px;
            }
            #fancybox-right-ico {
             right: 20px;
             left: auto;
            }
            h4 {
                margin-bottom: 5px !important;
                display: block;
            }
            #retouch_billing_project_div, #retouch_billing_subset_div, #image_detail_report {
                display: none;
            }
            .project_code_summary, .subset_name_summary, .image_detail_summary {
                text-decoration: underline;
                cursor: pointer;
            }
            #retouch_billing_subset_div {
                width: 520px;
                float: left;
            }
            #image_detail_report {
                width: 390px;
                float: left;
                margin-left: 30px;
            }
            .max {
                height: 14px;
                display: none;
            }
            #subset_table_holder {
                max-height: 400px;
                overflow: auto;
            }
            #annotations_holder {
                max-height: 250px;
                overflow: auto;
            }
            .total_column {
                color: red;
            }
            .total_column, .total_h, .single_column, .single_h {
                display: none;
            }
            #views {
                position: absolute;
                right: 22px;
                top: 26px;
                cursor: pointer;
            }
            #views a {
                margin-left: 20px;
            }
            #show_all_in_detail_report {
                cursor: pointer;
                position: absolute;
                right: 22px;
                bottom: 26px;
            }
            table thead tr .header {
                padding-left: 6px;
            }
            table thead tr th {
                font-weight: 900 !important;
            }
            .additional_levels { display: none; }
            .levels_sum { display: none }
            .snapshot_link { display: <?php echo ($project_id) ? 'inline' : 'none'; ?>; }
            .snapshot_link img { width: 16px !important; height: 16px !important; }
            <?php
            if(!$project_id) echo "#retouch_billing_summary { display: none; }";
            ?>
            <?php if($opened_from_popup_window) { ?>
                #contatiner { margin: 0px; footer: margin 0px; }
            <?php } ?>
        </style>
	</head>
<body>
 <div id="contatiner">
<?php if(!$opened_from_popup_window) include('../includes/header.php'); ?>
<?php include('../includes/menu.php'); ?>
    <div id="content">
        <div id="main_content" class="fullwidth">
            <div id="retouch_billing_div">
                <h4>Billing View <img id='maximize_project' src='../images/maximize.png' class='max'/></h4>
                <?php
                if(!$project_id) echo "<span style='font-weight: 900; color: red;'>Please select a project</span>";
                ?>
                <table cellpadding="0" cellspacing="0" id="retouch_billing_summary">
                    <thead>
                        <tr>
                            <th>Project</th>
                            <th class="normal_h">L4</th>
                            <th class="normal_h">L3</th>
                            <th class="normal_h">L2</th>
                            <th class="normal_h">L1</th>
                            <th class="normal_h">SILO</th>
                            <th title='Pickups'>PUs</th>
                            <th>Effects</th>
                            <th title='PIPed'>PIP</th>
                            <th title='Image Reduction Operations'>Img Red</th>
                            <th title='Compositions'>Comps</th>
                            <th>Forms</th>
                            <th>Imposed Proof Sets</th>

                            <th class='additional_levels'>NEW</th>
                            <th class='additional_levels'>NEW1</th>
                            <th class='additional_levels'>NEW2</th>
                            <th class='additional_levels'>NEW3</th>

                            <th class='additional_levels'>REP</th>
                            <th class='additional_levels'>REP1</th>
                            <th class='additional_levels'>REP2</th>
                            <th class='additional_levels'>REP3</th>

                            <th class='additional_levels'>PU1</th>
                            <th class='additional_levels'>PU2</th>
                            <th class='additional_levels'>PU3</th>

                            <th title='Composition Templates - Simple'>CT Simple</th>
                            <th title='Composition Templates - Complex'>CT Complex</th>
                            <th title='Composition Templates - Variations'>CT Variations</th>
                            <th title='Composition Templates - Manual'>CT Manual</th>

                            <th title='Plate Sticker Hours'>Sticker Hours</th>

                            <th class='project_pu_card_fr'>PU Card FR</th>
                            <th class='project_pu_card_bk'>PU Card BK</th>
                        </tr>
                    </thead>
                    <tbody>
                    </tbody>
                </table>
            </div>

            <div id="retouch_billing_project_div">
                <h4>Billing Project Details <img id='maximize_subset' src='../images/maximize.png' class='max'/></h4>
                <div id="project_details_info"></div>
                <table cellpadding="0" cellspacing="0" id="retouch_billing_project" class="tableWithFloatingHeader">
                    <thead>
                        <tr>
                            <th>Subset</th>
                            <th title="Total Active Project Images">Active Images</th>
                            <th title="Total Project Images w/ Inactive">All Images</th>
                            <th>New</th>
                            <th>Rep</th>
                            <th>Pickups</th>
                            <th class="normal_h">L4</th>
                            <th class="normal_h">L3</th>
                            <th class="normal_h">L2</th>
                            <th class="normal_h">L1</th>
                            <th class="normal_h">SILO</th>
                            <th>Effects</th>
                            <th>PIPed</th>
                            <th title='Image Reduction Operations'>Img Red</th>

                            <th title='Composition Templates - Simple'>CT Simple</th>
                            <th title='Composition Templates - Complex'>CT Complex</th>
                            <th title='Composition Templates - Variations'>CT Variations</th>
                            <th title='Composition Templates - Manual'>CT Manual</th>

                            <th title='Plate Sticker Hours'>Sticker Hours</th>

                            <th title='Compositions - Including Imposed'>Compositions</th>

                            <th class='subset_pu_card_fr'>PU Card FR</th>
                            <th class='subset_pu_card_bk'>PU Card BK</th>
                        </tr>
                    </thead>
                    <tbody></tbody>
                </table>
            </div>

            <div id="retouch_billing_subset_div">
                <h4>Retouch Billing Subset Details <img id='maximize_card' src='../images/maximize.png' class='max'/></h4>
                <div id="subset_details_info"></div>
                <div id="subset_table_holder">
                    <table cellpadding="0" cellspacing="0" id="retouch_billing_subset">
                        <thead>
                            <tr>
                                <th>Card</th>
                                <th>File</th>
                                <th>Files</th>
                                <th class="normal_h">L1</th>
                                <th class="normal_h">L2</th>
                                <th class="normal_h">L3</th>
                                <th class="normal_h">L4</th>
                                <th class="normal_h">SILO</th>
                                <th>Effects</th>
                                <th>PIPed</th>
                                <th>Img Red</th>
                                <th>PU's</th>
                                <th>New</th>
                                <th>Rep</th>
                            </tr>
                        </thead>
                        <tbody>
                        </tbody>
                    </table>
                </div>
                <div id="images_holder"></div>
            </div>

            <div id="image_detail_report">
                <h4>Image Detail Report</h4>
                <div id="image_detail_info"></div>
                <table cellpadding="0" cellspacing="0" id="image_detail">
                    <thead>
                        <tr>
                            <th></th>
                            <th width="65">Date</th>
                            <th>Action</th>
                            <th>User</th>
                        </tr>
                    </thead>
                    <tbody>
                    </tbody>
                </table>
                <div id="annotations_holder">
                    <table cellpadding="0" cellspacing="0" id="annotations">
                        <thead>
                            <tr>
                                <th width="65">Date</th>
                                <th>Annotations</th>
                                <th>User</th>
                            </tr>
                        </thead>
                        <tbody>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div id="views">
            <select id="project_filter">
            <option value="0">Project</option>
            <?php
            foreach($filter_projects as $project) {
                if($project['id'] == $project_id) {
                    $filtered_project_exists = true;
                    $selected = "selected='selected'";
                } else {
                    $selected = "";
                }

                echo "<option {$selected} value='{$project['id']}'>{$project['code']}</option>";
            }
            ?>
            </select>
            <?php
                if($project_id)
                    $extra_link = "&project_id={$project_id}";
                else
                    $extra_link = "";

                if($force_archive)
                    echo "<a href=\"imageBillingView.php?{$extra_link}\" title=\"View billing details from production\">View Production</a>";
                else
                    echo"<a href=\"imageBillingView.php?force_archive=1{$extra_link}\" title=\"View billing details from archive\">View Archive</a>";
            ?>

            <?php
            if($project_id && $currentProject) {
                if($currentProject->billed) $billedChecked = "checked='checked'";
                else $billedChecked = '';
                echo "<span style='margin-left: 15px; color: red;'>Final Bill? <input type='checkbox' {$billedChecked} id='project_billed'/>";
            }
            ?>
            <span style='margin-left: 15px; display: none;'>Hide Shipped? <input type="checkbox" id="hide_shipped_chk"/></span>

            <img id="printable" src="../images/print_blue.gif" style="padding-left: 15px;"/>
            <?php if($project_id) { if($force_archive) $archive_link = '&from_archive=1'; else $archive_link = ''; ?>
            <a target="_blank" title='Take a snapshot' href='billingViewSnapshots.php?take_snapshot=1&project_id=<?php echo $project_id; echo $archive_link; ?>' class='snapshot_link'><img src='../images/single-snapshot.png'/></a>
            <a target="_blank" title='View snapshots' href='billingViewSnapshots.php?project_id=<?php echo $project_id; echo $archive_link; ?>' class='snapshot_link'><img src='../images/camera3.png'/></a>
            <?php } ?>
        </div>

        <a id="show_all_in_detail_report" title="Show all in detail report">AD</a>
        <form style="display: none" id="printable_form" action="imageBillingView_printable.php" method="post">
            <input id="printable_html" name="table_json" type="hidden" value=""/>
        </form>
</div>
<script type="text/javascript">
    var billing_summary_normal = <?php echo json_encode(ImageBillingHelper::$billing_summary); ?>;
    var current_numbers, force_archive = <?php if($force_archive) echo "true"; else echo "false"; ?>, filtered_project_exists = <?php if($filtered_project_exists) echo "true"; else echo "false"; ?>;
    var userViewing = <?php echo json_encode($User->toArray()); ?>;

    $(document).ready(function() {
        <?php if($project_id) { ?>
        if(!billing_summary_normal[<?php echo ($project_id) ?>].files) {
            if(!force_archive)
                var not_found_msg = 'Project images not found in production database.'
            else
                var not_found_msg = 'Project images not found in archive database.'

            $('#retouch_billing_div').append(not_found_msg);
        }
        <?php } ?>
    });

    $('#project_filter').change(function() {
        var project_id = $(this).val();
        var extra_link = "";

        if(force_archive)
            extra_link = "&force_archive=1";

        if(!project_id || project_id == "0")
            window.location="imageBillingView.php?"+extra_link;
        else
            window.location="imageBillingView.php?project_id="+project_id+extra_link;
    });

    $('#printable').click(function() {
        var retouch_billing_div = $('#main_content');
        $('#printable_html').val(retouch_billing_div.html());
        $('#printable_form').submit();
    });
</script>
<?php if($project_id) { ?>
<script type="text/javascript" src="../script/image_billing.js"></script>
<?php } ?>
<script type="text/javascript" src="../script/floating_table_header.js"></script>
<script type="text/javascript" src="../script/shipped_product_toggler.js"></script>
<?php include('../includes/footer.php'); ?>