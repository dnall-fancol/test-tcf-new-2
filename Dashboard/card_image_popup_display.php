<?php
// this script will return a string of html that is used to display image information

if(!isset($_REQUEST['ident']) || !isset($_REQUEST['type'])) die('Need ident and type.');

require_once("../includes/config.inc.php");
require_once("../Dashboard/class.CardImagesNoZ.php");

$ident = $_REQUEST['ident'];
$type = $_REQUEST['type'];
$side = (!isset($_REQUEST['side']) || empty($_REQUEST['side'])) ? null : strtoupper($_REQUEST['side']);
if($side) $side = ($side == 'FR' || $side == 'F' || $side == 'FRONT') ? 'F' : 'B';

$cp_where = "";

if($type == 'panel_id')
    $cp_where .= " cp.id={$ident} ";
else if($type == 'image_name') {
    $cp = array();
    $img_nm_arr_ = explode('_', $ident);
    $cp['project_code'] = $img_nm_arr_[0];
    $cp['topps_card_id'] = substr($img_nm_arr_[1], 0, 4);
    $cp['panel_code'] = substr($img_nm_arr_[1], 4, 1);
    $side = substr($img_nm_arr_[1], 5, 1);
}

if(!empty($cp_where)) {
    $res_cps = mysql_query("SELECT sp.panel_code, ca.topps_card_id, pr.code AS project_code
                        FROM card_panels cp
                        INNER JOIN cards ca ON cp.card_id = ca.id
                        INNER JOIN subset_panels sp ON cp.subset_panel_id = sp.id
                        INNER JOIN subsets su ON ca.subset_id = su.id
                        INNER JOIN components co ON su.component_id = co.id
                        INNER JOIN projects pr ON co.project_id = pr.id
                        WHERE {$cp_where}");

    $cp = mysql_fetch_assoc($res_cps);
}

$images = array();
$html = "<div id='card_image_popup_display_wrapper'>";

if($type == 'image_name') {
    $img = CardImagesNoZ::fetchByImageName($ident);
    if($img) $images[] = $img;
} else if($type == 'panel_id') {
    if($side) $images = CardImagesNoZ::fetchByCardPanelIdAndSide($ident, $side);
    else $images = CardImagesNoZ::fetchByCardPanelId($ident);
    $sd = ($side) ? $side : '';
    $html .= "<span class='card_image_popup_display_image_header_disp'>{$cp['topps_card_id']}-{$cp['panel_code']}-{$sd}</span>";
} else {
    die('Need a type to group by. (panel_id, image_id, image_name)');
}

if(mysql_num_rows($images) == 0) {
    $html .= "No images found.";
} else {
    while($image_ = mysql_fetch_assoc($images)) {
        $image = new CardImagesNoZ($image_);
        $image->build_dependent(substr($image->image_name, 0, 6));
        $image->get_cropster_status();

        $source_subset = $image->get_source_subset_name();
        $source_subset_short = substr($source_subset, 0, 20);

        $html .= "<div class='card_image_popup_display_image'>";

            $html .= "<div class='card_image_popup_display_image_left'>";
                $image_url = "http://toppscardfactory.rex3.com/api/getCropsterImage.php?imageName={$image->image_name}";
                $html .= "<span class='card_image_popup_display_image_thumb'><img width='200' src='{$image_url}'></span>";
            $html .= "</div>";

            $html .= "<div class='card_image_popup_display_image_right'>";
                $html .= "<span class='card_image_popup_display_image_name'>{$image->image_name}</span>";
                $html .= "<span class='card_image_popup_display_image_status'>{$image->rex_status}</span>";
                if($image->is_pickup) {
                    $html .= "<div class='card_image_popup_display_image_pickup_wrapper'>";
                        $html .= "<span class='card_image_popup_display_pickup_info'>PICKUP INFO: {$image->source_rex_status}</span>";
                    $html .= "</div>";
                }
            $html .= "</div>";

        $html .= "</div>";
    }
}

$html .= "</div>";

echo $html;
