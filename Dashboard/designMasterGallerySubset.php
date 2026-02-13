<?php
ini_set("max_execution_time", "60");
set_time_limit(60);

require_once('../login/loginChecker.php');
require_once('../includes/class.Projects.php');
require_once('../includes/class.Components.php');
require_once('../includes/class.Subsets.php');
require_once('../includes/class.Cards.php');
require_once('../ProofReviewCenter/class.CardPanelSide.php');

$subsetsTable = new Subsets();
$subset = null;

if(isset($_GET['subset_id']) && is_numeric($_GET['subset_id'])) {
    $subset_id = $_GET['subset_id'];
    $subset = $subsetsTable->fetchById($subset_id);
}

if(!$subset) {
    die('ERROR: No subset provided.');
}

if(!$subset->has_design_master()) {
    die('ERROR: No design masters found.');
}

?>
<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">
	<head>
		<meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
		<title>TCF :: Design Master Subset Images</title>
        <script src="../ProofReviewCenter/js/jquery-1.4.2.min.js"></script>
        <link rel="stylesheet" type="text/css" media="all" href="../css/styles.css"/>
        <script type="text/javascript" src="../ProofReviewCenter/js/fancybox/jquery.fancybox-1.3.1.js"></script>
        <script type="text/javascript" src="../ProofReviewCenter/js/fancybox/jquery.easing-1.3.pack.js"></script>
        <link rel="stylesheet" href="../ProofReviewCenter/js/fancybox/jquery.fancybox-1.3.1.css" type="text/css" media="screen" />
        <style type="text/css">
            .image_dm_lightbox_wrap, .image_dm_lightbox_wrap img, .image_dm_lightbox_wrap a { display: inline; }
        </style>
	</head>
<body>
 <div id="contatiner">
<?php include('../includes/header.php'); ?>
<div id="content">
    <div id="main_content" class="fullwidth">
        <span id="subsetid_<?php echo $subset_id; ?>" class="show_lightbox_dm_images" style="display: none;">DMs</span>
        <div id="subset_<?php echo $subset_id; ?>"></div>
    </div>
</div>
<script type="text/javascript">
    var page_name_title = 'dm_list';
    $(document).ready(function() {
        $('.show_lightbox_dm_images').trigger('click');
    });
</script>
<script type="text/javascript" src="../script/show_dm_images_for_subset.js"></script>
<?php include('../includes/footer.php'); ?>