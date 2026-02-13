<?php
include('../includes/config.inc.php');
$subset_id = $_REQUEST['subset_id'];

$res = mysql_query("SELECT
						card_images.pickup_image,
						card_images.card_panel_side,
						card_images.image_position,
						cards.topps_card_id,
						subset_panels.panel_code,
						subset_panels.num_images_front,
						subset_panels.num_images_back
					FROM card_images
					INNER JOIN card_panels ON card_images.card_panel_id = card_panels.id
					INNER JOIN subset_panels ON card_panels.subset_panel_id = subset_panels.id
					INNER JOIN cards ON card_panels.card_id = cards.id
					INNER JOIN subsets ON cards.subset_id = subsets.id
					WHERE
						subsets.id={$subset_id}
					   AND cards.active=1");
		
while($row = mysql_fetch_assoc($res)) {
	if(empty($row['pickup_image'])) {
		echo trim("{$row['topps_card_id']}{$row['panel_code']}{$row['card_panel_side']}{$row['image_position']}");
	} else {
		echo trim("{$row['topps_card_id']}{$row['panel_code']}{$row['card_panel_side']}{$row['image_position']}*");
	}
	echo ' ';
}
?>