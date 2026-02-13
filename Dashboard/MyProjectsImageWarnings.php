<?php
exit();
ini_set("max_execution_time", "120");
set_time_limit(120);

require_once('../login/loginChecker.php');
require_once('class.CardImagesNoZ.php');

$time_start = microtime(true);

if(stripos($User->company, 'rex') === false)
    exit();

if(isset($_GET['web_view'])) {
    $imagesWithWarnings = CardImagesNoZ::buildForImageWarningsMyProjects($User->id);
}

?>
<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">
	<head>
		<meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
		<title>TCF :: Subset Image View</title>
        <script src="../ProofReviewCenter/js/jquery-1.4.2.min.js"></script>
        <link rel="stylesheet" type="text/css" media="all" href="../css/styles.css"/>
        <link rel="stylesheet" type="text/css" media="all" href="../css/page_full_width_flow.css"/>
        <link rel="stylesheet" type="text/css" media="all" href="../css/subset_images_styles.css"/>
        <style type="text/css">
            #main_content li { font-size: 12px; }
            .image_name_disp { margin-right: 10px; font-weight: 900; }
            .button2 { padding: 1px 5px !important; }
        </style>
	</head>
<body>
 <div id="contatiner">
<?php include('../includes/header.php'); ?>
<?php include('../includes/menu.php'); ?>
<div id="content">
    <div id="main_content" class="fullwidth">
        <h5>My Projects Image View Warnings</h5>
            <span id="right_top_menu">
                 
            </span>
        <?php if(isset($imagesWithWarnings)) { ?>
            <h5 style="display:block; margin-top: 20px;">Images that PU self</h5>
            <?php
                echo "<ul>";
                    if(count($imagesWithWarnings['buildImagesThatPUSelf']) == 0) {
                        echo "<li>None</li>";
                    } else {
                        foreach($imagesWithWarnings['buildImagesThatPUSelf'] as $image) {
                            echo "<li><span class='image_name_disp'>{$image->image_name}</span></li>";
                        }
                    }
                echo "</ul>";
            ?>

            <h5 style="display:block; margin-top: 20px;">Images with multiple PU levels</h5>
            <?php
                echo "<ul>";
                    if(count($imagesWithWarnings['buildImagesWithMultiplePULevels']) == 0) {
                        echo "<li>None</li>";
                    } else {
                        foreach($imagesWithWarnings['buildImagesWithMultiplePULevels'] as $image) {
                            echo "<li><span class='image_name_disp'>{$image->image_name}</span>";
                            while($image && $image->is_pickup) {
                                echo "&raquo;<span style='margin-left: 10px;' class='image_name_disp'>{$image->pickup_image_name}</span>";

                                if($image->image_name != $image->pickup_image_name)
                                    $image = $image->get_pu_child();
                                else
                                    $image = null;
                            }
                            echo "</li>";
                        }
                    }
                echo "</ul>";

                $time_end = microtime(true);
                echo round($time_end - $time_start, 2);
            ?>
        <?php } else { ?>
            <div id="option_buttons">
                <a class="button2" href="MyProjectsImageWarnings.php?web_view=1">View in CF</a>
                <a id="email_excel_doc" class="button2" href="javascript:;">Email Excel doc</a>
            </div>
        <?php } ?>
    </div>
</div>
<script type="text/javascript">
    $(document).ready(function() {

    });

    $('#email_excel_doc').click(function() {
        $('#option_buttons').empty().append('<p>The Excel document will be emailed to you.</p>');
        $.ajax({
            type: "POST",
            url: "_myprojects_image_warnings_exporter.php",
            data: "user_id=<?php echo $User->id;?>",
            success: function (r) {
                //console.log(r);
            }
        });
    });
</script>
<?php include('../includes/footer.php'); ?>