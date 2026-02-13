<?php

function checkBothCPSApproved($card_panel_id) {
	$res = mysql_query("SELECT psp.card_panel_side, psp.status
						FROM proof_set_pages psp
						INNER JOIN proof_sets ps ON psp.proof_set_id = ps.id
						WHERE
						   psp.card_panel_id={$card_panel_id}
						   AND psp.is_blank=0
						   AND ps.licensor_num=0
						   AND ps.date_published!='0000-00-00 00:00:00'
						ORDER BY psp.id ASC");

	$front_approved = false;
	$back_approved = false;

	while($row = mysql_fetch_assoc($res)) {
		if($row['card_panel_side'] == 'F') {
            if($row['status'] == 'A') {
                $front_approved = true;
            } else {
                $front_approved = false;
            }
		} else if($row['card_panel_side'] == 'B') {
            if($row['status'] == 'A') {
                $back_approved = true;
            } else {
                $back_approved = false;
            }
		}
	}
    
	if($front_approved && $back_approved) {
		return "1";
	} else {
		return "";
	}
}

?>