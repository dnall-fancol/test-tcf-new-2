<?php

ini_set("max_execution_time", "200");
set_time_limit(200);

require_once('../login/loginChecker.php');
require_once('../includes/class.Projects.php');
require_once('../includes/class.Components.php');
require_once('../includes/class.Subsets.php');
require_once('../includes/class.SubsetPanels.php');
require_once('../includes/class.ImagePlates.php');
require_once('class.CardImagesNoZ.php');

$projectsTable = new Projects();
$componentsTable = new Components();
$subsetsTable = new Subsets();

$load_images = false;
$load_subset = false;
$components = array();
$preload_component = 0;
$load_by_board = 0;
$existing_plates = array();
$component_id = '';
$subset_board_id = '';
$project_id = '';
$positions_json = '';
$search_image_name = '';
$image_list = array();
$board_id = null;

if (isset($_GET['image'])) {
    $search_image_name = $_GET['image'];
    $image_list = explode(" ", $search_image_name);
} elseif (isset($_GET['subset_id']) && isset($_GET['project_id'])) {
    $subset_id = $_GET['subset_id'];
    $project_id = $_GET['project_id'];
    $project = $projectsTable->fetchById($project_id);
    $components = $componentsTable->fetchByProject($project_id, 'name ASC');
    $subset_board_id = $subset_id;

    if (strpos($subset_id, 'board_') === false) {
        $sub_aux = str_replace('subset_', '', $subset_id);
        $subset = $subsetsTable->fetchById(intval($sub_aux));
        $images = CardImagesNoZ::getImageLicensorDisplay(intval($sub_aux));
    } else {
        $sub_aux = str_replace('board_', '', $subset_id);
        $images = CardImagesNoZ::getImageLicensorByBoard($project_id, $sub_aux);
        $board_id = $sub_aux;
        $load_by_board = 1;
    }

    $load_images = true;
    $load_subset = true;
    $preload_component = 1;
} else if (isset($_GET['project_id']) && is_numeric($_GET['project_id'])) {
    $project = $projectsTable->fetchById($_GET['project_id']);
    $preload_component = 1;
}

$projects = $projectsTable->fetchActive('code ASC');

?>
    <!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN"
            "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
    <html xmlns="http://www.w3.org/1999/xhtml">
    <head>
        <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
        <title>TCF :: Download Image</title>
        <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.3.1/css/bootstrap.min.css"
              integrity="sha384-ggOyR0iXCbMQv3Xipma34MD+dH/1fQ784/j6cY/iJTQUOhcWr7x9JvoRxT2MZw1T"
              crossorigin="anonymous">
        <link rel="stylesheet" type="text/css" media="all" href="../css/styles.css"/>
        <link rel="stylesheet" type="text/css" media="all" href="../css/page_full_width_flow.css"/>
        <link rel="stylesheet" type="text/css" media="all" href="../css/subset_images_styles.css"/>
        <link rel="stylesheet" href="../ProofReviewCenter/js/fancybox/jquery.fancybox-1.3.1.css" type="text/css"
              media="screen"/>
        <link rel="stylesheet" type="text/css" media="all" href="../script/tablesorter-2.17.3/css/theme.default.css"/>
        <link rel="stylesheet" href="https://use.fontawesome.com/releases/v5.8.1/css/all.css"
              integrity="sha384-50oBUHEmvpQ+1lW4y57PTFmhCaXp0ML5d60M1M7uH2+nqUivzIebhndOJK28anvf"
              crossorigin="anonymous">

        <link href="../css/html5tooltips.css" rel="stylesheet">
        <link href="../css/html5tooltips.animation.css" rel="stylesheet">
        <link href="../css/download_image.css?v1=1" rel="stylesheet">
    </head>

    <div class="loader dnone"></div>
<body>
<div id="contatiner">
<?php include('../includes/header.php'); ?>
<?php include('../includes/menu.php'); ?>
    <div id="content">
        <div id="main_content" class="fullwidth">
            <h5>Download Image
                <?php include_once('_project_licensor_selects_display_helper.php'); ?>
                <div id="image_filters"></div>
                <span id="right_top_menu"></span>
            </h5>
            <div id="action_buttons">
                <div class="alert-message d-none"></div>
            </div>

            <div class="container-fluid">
                <?php if ($load_images || count($image_list) > 0) { ?>
                    <div class="row">
                        <div class="col-sm-9" style="margin: 10px; text-align: center;">
                            <a id="downloadSelect" class="btn btn-dark" style="margin-left: 20px;">
                                <img src='../images/download_xls.png' title='Download Selected'
                                     style='width: 20px; vertical-align: sub;'/>
                                Download for Selected
                            </a>
                        </div>
                    </div>
                    <div class="row ">
                        <?php
                        $image_s = array();

                        if (count($image_list) > 0) {
                            $image_s = $image_list;
                        } else {
                            while ($images_ = mysql_fetch_assoc($images)) {
                                array_push($image_s, $images_);
                            }
                        }

                        if (count($image_s) > 0){
                        ?>
                        <table class="img-down">
                            <thead>
                            <tr>
                                <th>
                                    <input id="selectall" type="checkbox"/>
                                    <span class="image_name"> Select / Deselect All</span>
                                </th>
                                <th>Image Name</th>
                                <th>Download</th>
                            </tr>
                            </thead>
                            <tbody>
                            <?php
                            }
                            foreach ($image_s as $image_) {
                                $status = "";
                                $catalog = "_topps_production";
                                $image = (!is_string($image_)) ? $image_["image_name"] : $image_;

                                if (strlen($image) < 11) {
                                    echo "<tr class='tr-down'>";
                                    echo "  <td>";
                                    echo "  </td>";
                                    echo "  <td>";
                                    echo $image;
                                    echo "  </td>";
                                    echo "  <td>";
                                    echo '  Image not found';
                                    echo "  </td></tr>";
                                    continue;
                                } else if (strlen($image) == 11) {
                                    $image = $image . "AF1";
                                }

                                $status = getStatusImageCIP($image);

                                echo "<tr class='tr-down tr-image'>";
                                echo "  <td>";
                                if (is_array($status) && $status[0] != "") {
                                    echo "      <input type='checkbox' id='img_{$image}' class='checkbox-case'/> ";
                                }
                                echo "  </td>";
                                echo "  <td>";
                                echo $image;
                                echo "  </td>";

                                echo "  <td>";

                                if (is_array($status) && $status[0] != "") {
                                    echo '  <a href="https://dam.rex3.com/CIP/asset/download/' . $status[1] . '/' . $status[0] . '" class="btn btn-dark" style="margin-left: 20px;" id="d_' . $image . '" download="' . $image . '.psd"><img src="../images/download_xls.png" title="Download Image"  style="width: 20px; vertical-align: sub;"/>Download</a>';
                                } else {
                                    echo 'Image not found';
                                }
                                echo "  </td>";
                                echo "</tr>";
                            }
                            if (count($image_s) > 0){
                            ?>
                            </tbody>
                        </table>
                    <?php
                    }

                    ?>
                    </div>
                <?php }

                function getStatusImageCIP($imageName)
                {

                    $q = 'https://dam.rex3.com/CIP/metadata/search/_topps_production?querystring=';
                    $qq = '"{af4b2e00-5f6a-11d2-8f20-0000c0e166dc}:Record Name" == "' . $imageName . '.psd"';

                    $res = quickPostCIP($q . urlencode($qq));
                    $result = json_decode($res, true);
                    $catalog = '_topps_production';

                    if (count($result["ids"]) == 0) {
                        $catalog = '_topps_archive_20' . substr($imageName, 0, 2);
                        $q = 'https://dam.rex3.com/CIP/metadata/search/' . $catalog . '?querystring=';
                        $res = quickPostCIP($q . urlencode($qq));
                        $result = json_decode($res, true);
                    }

                    $q = 'https://dam.rex3.com/CIP/metadata/search/_topps_archive_2015?querystring=';
                    if (isset($result["ids"][0])) {
                        return array($result["ids"][0], $catalog);
                    } else {
                        return "";
                    }
                }


                function quickPostCIP($url, $fields = array())
                {
                    $ch = curl_init($url);
                    curl_setopt($ch, CURLOPT_POST, 1);
                    curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($fields));
                    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
                    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, 0);
                    $server_output = curl_exec($ch);
                    curl_close($ch);
                    return $server_output;
                }

                ?>
            </div>

            <div id="images_num_wrap"></div>
        </div>
    </div>

    <script src="../script/jquery-1.9.1.min.js"></script>
    <script src="../script/jquery-migrate-1.2.1.min.js"></script>
    <script type="text/javascript" src="../ProofReviewCenter/js/fancybox/jquery.fancybox-1.3.1.js"></script>
    <script type="text/javascript" src="../ProofReviewCenter/js/fancybox/jquery.easing-1.3.pack.js"></script>
    <script src="../script/tablesorter-2.17.3/js/jquery.tablesorter.min.js"></script>
    <script src="../script/tablesorter-2.17.3/js/jquery.tablesorter.widgets.min.js"></script>
    <script src="../script/view_licensor_popup.js"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/jquery-confirm/3.3.2/jquery-confirm.min.css">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery-confirm/3.3.2/jquery-confirm.min.js"></script>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/sweetalert/1.1.3/sweetalert-dev.js"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/sweetalert/1.1.3/sweetalert.css"/>

    <script type="text/javascript">
        var _project_id = '<?php echo $project_id; ?>';
        var _component_id = '<?php echo $component_id; ?>';
        var _subset_board_id = '<?php echo $subset_board_id; ?>';
        var _preload_component = <?php echo $preload_component; ?>;
        var load_by_board = <?php echo $load_by_board; ?>;
    </script>

    <script src="../script/download_image.js?v1=1"></script>
    <script src="../script/project_licensor_selects.js?v2=2"></script>
    <script src="../script/html5tooltips.js"></script>
<?php include('../includes/footer.php'); ?>