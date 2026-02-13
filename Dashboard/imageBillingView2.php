<?php
header("Location: imageBillingView.php");
exit();
require_once('../login/loginChecker.php');

if(!$User->is_rex_user() || !$User->has_perm('Rex Coordinating')) {
    die('Invalid user permissions for page');
    exit();
}

require_once('ImageBillingHelper.php');

if(isset($_GET['force_archive']) && !empty($_GET['force_archive'])) {
    ImageBillingHelper::get_billings(null, true);
    $force_archive = true;
} else {
    ImageBillingHelper::get_billings();
    $force_archive = false;
}

ImageBillingHelper::setup_billing_summary('low');
ImageBillingHelper::parse_billing_summary('low');
$low_summary = json_encode(ImageBillingHelper::$billing_summary);

ImageBillingHelper::setup_billing_summary('normal');
ImageBillingHelper::parse_billing_summary('normal');
$normal_summary = json_encode(ImageBillingHelper::$billing_summary);

?>
<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">
	<head>
		<meta http-equiv="Content-Type" content="text/html; charset=UTF-8" />
		<title>TCF :: Billing View</title>
        <script src="../ProofReviewCenter/js/jquery-1.4.2.min.js"></script>
        <script type="text/javascript" src="../ProofReviewCenter/js/fancybox/jquery.fancybox-1.3.1.pack.js"></script>
        <script type="text/javascript" src="../ProofReviewCenter/js/fancybox/jquery.easing-1.3.pack.js"></script>
        <script type="text/javascript" src="../ProofReviewCenter/js/jquery.tablesorter.min.js"></script>
        <link rel="stylesheet" type="text/css" media="all" href="../css/styles.css"/>
        <link rel="stylesheet" type="text/css" media="all" href="../ObjectManagementTools/ui/styles.css"/>
        <link rel="stylesheet" type="text/css" media="all" href="DashStyle.css"/>
        <link rel="stylesheet" href="../ProofReviewCenter/js/fancybox/jquery.fancybox-1.3.1.css" type="text/css" media="screen" />
        <style type="text/css">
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
                right: 57px;
                top: 26px;
                cursor: pointer;
            }
            #views a {
                margin-left: 20px;
            }
            #show_all_in_detail_report {
                cursor: pointer;
                position: absolute;
                right: 57px;
                bottom: 26px;
            }
        </style>
	</head>
<body>
 <div id="contatiner">
<?php include('../includes/header.php'); ?>
<?php include('../includes/menu.php'); ?>
    <div id="content">
        <div id="main_content" class="fullwidth">
            <div id="retouch_billing_div">
                <h4>Retouch Billing Summary <img id='maximize_project' src='../images/maximize.png' class='max'/></h4>
                <table cellpadding="0" cellspacing="0" id="retouch_billing_summary">
                    <thead>
                        <tr>
                            <th width='50'>Project</th>
                            <th>Actual vs Budget</th>
                            <th class="single_h">Level 3</th>
                            <th class="total_h">Level 3</th>
                            <th class="normal_h">Level 3</th>
                            <th class="single_h">Level 2</th>
                            <th class="total_h">Level 2</th>
                            <th class="normal_h">Level 2</th>
                            <th class="single_h">Level 1</th>
                            <th class="total_h">Level 1</th>
                            <th class="normal_h">Level 1</th>
                            <th>Pickups</th>
                        </tr>
                    </thead>
                    <tbody>
                    </tbody>
                </table>
            </div>

            <div id="retouch_billing_project_div">
                <h4>Retouch Billing Project Details <img id='maximize_subset' src='../images/maximize.png' class='max'/></h4>
                <div id="project_details_info"></div>
                <table cellpadding="0" cellspacing="0" id="retouch_billing_project">
                    <thead>
                        <tr>
                            <th>Subset</th>
                            <th title="Total Project Images (w inactive)">Project Images</th>
                            <th>Uploads</th>
                            <th>Pickups</th>
                            <th class="single_h">Level 3</th>
                            <th class="total_h">Level 3</th>
                            <th class="normal_h">Level 3</th>
                            <th class="single_h">Level 2</th>
                            <th class="total_h">Level 2</th>
                            <th class="normal_h">Level 2</th>
                            <th class="single_h">Level 1</th>
                            <th class="total_h">Level 1</th>
                            <th class="normal_h">Level 1</th>
                            <th>Effects</th>
                        </tr>
                    </thead>
                    <tbody>
                    </tbody>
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
                                <th class="single_h">L1</th>
                                <th class="total_h">L1</th>
                                <th class="normal_h">L1</th>
                                <th class="single_h">L2</th>
                                <th class="total_h">L2</th>
                                <th class="normal_h">L2</th>
                                <th class="single_h">L3</th>
                                <th class="total_h">L3</th>
                                <th class="normal_h">L3</th>
                                <th class="single_h">L4</th>
                                <th class="total_h">L4</th>
                                <th class="normal_h">L4</th>
                                <th>Effects</th>
                                <th>PU's</th>
                                <th>Uploads</th>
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
            <a id="toggle_low" title="">Low</a>
            <a id="toggle_normal" title="">Normal</a>
            <a id="toggle_totals" title="Bill for ALL retouching instances">All</a>
            <?php
                if($force_archive)
                    echo '<a href="imageBillingView2.php" title="View billing details from production">View Production</a>';
                else
                    echo '<a href="imageBillingView2.php?force_archive=1" title="View billing details from archive">View Archive</a>';
            ?>
        </div>

        <a id="show_all_in_detail_report" title="Show all in detail report">AD</a>
</div>
<script type="text/javascript">
    var billing_summary = $.parseJSON('<?php echo $low_summary; ?>');
    var billing_summary_normal = $.parseJSON('<?php echo $normal_summary; ?>');
</script>
<script type="text/javascript" src="../script/image_billing2.js"></script>
<?php include('../includes/footer.php'); ?>