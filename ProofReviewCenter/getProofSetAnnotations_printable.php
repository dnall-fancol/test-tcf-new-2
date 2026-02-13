<?php

    require_once('../includes/config.inc.php');
    $proof_set_id = mysql_real_escape_string($_REQUEST['proof_set_id']);

    function chk($val) {
        $checked = (empty($val)) ? '': 'checked';
        return "<input type='checkbox' {$checked} disabled/>";
    }

    $res = mysql_query("SELECT
                            ps.id AS proof_set_id,
                            ps.file_name,
                            ps.version AS proof_version,
                            ps.proof_priority,
                            ps.robot_round_letter,
                            psar.id AS additional_request_id,
                            psar.request AS additional_request,
                            psar.is_addressed AS additional_request_is_addressed,
                            u_req.username AS additional_request_updated_by,
                            psp.id AS proof_set_page_id,
                            psp.project_code,
                            psp.topps_card_id,
                            psp.card_panel_code,
                            psp.card_panel_side,
                            CONCAT(psp.topps_card_id, '_', psp.card_panel_code, '_', psp.card_panel_side) AS full_cps_str,
                            psp.version AS page_version,
                            pspa.id AS annotation_id,
                            pspa.annotation,
                            pspa.is_stetted,
                            u_anno.username AS annotation_updated_by,
                            pspa.pickup,
                            pspa.retouch,
                            pspa.unlock_cropping,
                            pspa.recrop,
                            pspa.pip,
                            pspa.staged,
                            pspa.data,
                            pspa.xmpie,
                            pspa.is_ok_with_corx,
                            pspac.comment AS annotation_comment,
                            pspac.id AS comment_id,
                            u_comm.username AS comment_updated_by,
                            pspan.id AS stet_id,
                            pspan.note AS stet_note,
                            u_stet.username AS stet_updated_by,
                            psp.status
                        FROM proof_sets ps
                        LEFT JOIN proof_set_additional_requests psar ON ps.id = psar.proof_set_id
                        LEFT JOIN proof_set_pages psp ON ps.id = psp.proof_set_id
                        LEFT JOIN proof_set_page_annotations pspa ON psp.id = pspa.proof_set_page_id
                        LEFT JOIN proof_set_page_annotation_comments pspac ON pspac.annotation_id = pspa.id
                        LEFT JOIN proof_set_page_annotation_notes pspan ON pspan.annotation_id = pspa.id
                        LEFT JOIN users u_anno ON pspa.updated_by = u_anno.id
                        LEFT JOIN users u_comm ON pspac.user_id = u_comm.id
                        LEFT JOIN users u_stet ON pspan.updated_by = u_stet.id
                        LEFT JOIN users u_req ON psar.updated_by = u_req.id
                        WHERE
                            ps.id={$proof_set_id}
                            AND psp.is_blank=0");

    //echo mysql_num_rows($res);
    $proof_info_array = array();
    while($row = mysql_fetch_assoc($res)) {
        $proof_info_array['proof_set_id'] = $row['proof_set_id'];
        $proof_info_array['file_name'] = $row['file_name'];
        $proof_info_array['proof_priority'] = $row['proof_priority'];
        $proof_info_array['project_code'] = $row['project_code'];
        $proof_info_array['card_panel_code'] = $row['card_panel_code'];
        $proof_info_array['card_panel_side'] = $row['card_panel_side'];
        $proof_info_array['version'] = $row['proof_version'];

        $proof_info_array['additional_requests'][$row['additional_request_id']]['additional_request_id'] = $row['additional_request_id'];
        $proof_info_array['additional_requests'][$row['additional_request_id']]['additional_request'] = $row['additional_request'];
        $proof_info_array['additional_requests'][$row['additional_request_id']]['updated_by'] = $row['additional_request_updated_by'];
        $proof_info_array['additional_requests'][$row['additional_request_id']]['is_addressed'] = chk($row['additional_request_is_addressed']);

        if($row['status'] != 'R') { continue; }

        $proof_info_array['pages'][$row['proof_set_page_id']]['proof_set_page_id'] = $row['proof_set_page_id'];
        $proof_info_array['pages'][$row['proof_set_page_id']]['project_code'] = $row['project_code'];
        $proof_info_array['pages'][$row['proof_set_page_id']]['topps_card_id'] = $row['topps_card_id'];
        $proof_info_array['pages'][$row['proof_set_page_id']]['card_panel_code'] = $row['card_panel_code'];
        $proof_info_array['pages'][$row['proof_set_page_id']]['card_panel_side'] = $row['card_panel_side'];
        $proof_info_array['pages'][$row['proof_set_page_id']]['full_cps_str'] = $row['full_cps_str'];
        $proof_info_array['pages'][$row['proof_set_page_id']]['page_version'] = $row['page_version'];

        $proof_info_array['pages'][$row['proof_set_page_id']]['annotations'][$row['annotation_id']]['annotation_id'] = $row['annotation_id'];
        $proof_info_array['pages'][$row['proof_set_page_id']]['annotations'][$row['annotation_id']]['annotation'] = $row['annotation'];
        $proof_info_array['pages'][$row['proof_set_page_id']]['annotations'][$row['annotation_id']]['annotation_updated_by'] = $row['annotation_updated_by'];

        $proof_info_array['pages'][$row['proof_set_page_id']]['annotations'][$row['annotation_id']]['robot_round_letter'] = $row['robot_round_letter'];
        $proof_info_array['pages'][$row['proof_set_page_id']]['annotations'][$row['annotation_id']]['is_ok_with_corx'] = $row['is_ok_with_corx'];

        $proof_info_array['pages'][$row['proof_set_page_id']]['annotations'][$row['annotation_id']]['is_stetted'] = chk($row['is_stetted']);
        $proof_info_array['pages'][$row['proof_set_page_id']]['annotations'][$row['annotation_id']]['pickup'] = chk($row['pickup']);
        $proof_info_array['pages'][$row['proof_set_page_id']]['annotations'][$row['annotation_id']]['retouch'] = chk($row['retouch']);
        $proof_info_array['pages'][$row['proof_set_page_id']]['annotations'][$row['annotation_id']]['unlock_cropping'] = chk($row['unlock_cropping']);
        $proof_info_array['pages'][$row['proof_set_page_id']]['annotations'][$row['annotation_id']]['recrop'] = chk($row['recrop']);
        $proof_info_array['pages'][$row['proof_set_page_id']]['annotations'][$row['annotation_id']]['pip'] = chk($row['pip']);
        $proof_info_array['pages'][$row['proof_set_page_id']]['annotations'][$row['annotation_id']]['staged'] = chk($row['staged']);
        $proof_info_array['pages'][$row['proof_set_page_id']]['annotations'][$row['annotation_id']]['data'] = chk($row['data']);
        $proof_info_array['pages'][$row['proof_set_page_id']]['annotations'][$row['annotation_id']]['xmpie'] = chk($row['xmpie']);

        $proof_info_array['pages'][$row['proof_set_page_id']]['annotations'][$row['annotation_id']]['comments'][$row['comment_id']]['comment_id'] = $row['comment_id'];
        $proof_info_array['pages'][$row['proof_set_page_id']]['annotations'][$row['annotation_id']]['comments'][$row['comment_id']]['comment'] = $row['annotation_comment'];
        $proof_info_array['pages'][$row['proof_set_page_id']]['annotations'][$row['annotation_id']]['comments'][$row['comment_id']]['updated_by'] = $row['comment_updated_by'];

        $proof_info_array['pages'][$row['proof_set_page_id']]['annotations'][$row['annotation_id']]['stets'][$row['stet_id']]['stet_id'] = $row['stet_id'];
        $proof_info_array['pages'][$row['proof_set_page_id']]['annotations'][$row['annotation_id']]['stets'][$row['stet_id']]['stet'] = $row['stet_note'];
        $proof_info_array['pages'][$row['proof_set_page_id']]['annotations'][$row['annotation_id']]['stets'][$row['stet_id']]['updated_by'] = $row['stet_updated_by'];
    }

    require_once('../includes/class.ProofSets.php');
    $proofSets = new ProofSets();
    $proofing_by = $proofSets->get_proofed_by_ps($proof_set_id);
    $res_ps = mysql_query("select * from proof_sets where id={$proof_set_id}");
    $ps = mysql_fetch_assoc($res_ps);

    if(!empty($ps['licensor_num']) || !empty($ps['imposition_id'])  || !empty($ps['robot_round_letter'])) {
        $include_robot = false;
    } else {
        $include_robot = true;
    }

    if($include_robot) {
        $proof_set_robot_children = $proofSets->get_robot_children($proof_info_array['project_code'], $proof_info_array['card_panel_code'],
                                                               $proof_info_array['card_panel_side'], $proofing_by['by'], $proofing_by['ident'], $proof_info_array['version']);

        foreach($proof_set_robot_children['robots'] as $robot) {
            foreach($robot['pages'] as $page) {
                if($page['status'] != 'R') { continue; }
                foreach($page['annotations'] as $annotation) {
                    $proof_info_array['pages'][$page['proof_set_page_id']]['proof_set_page_id'] = $page['proof_set_page_id'];
                    $proof_info_array['pages'][$page['proof_set_page_id']]['project_code'] = $page['project_code'];
                    $proof_info_array['pages'][$page['proof_set_page_id']]['topps_card_id'] = $page['tcid'];
                    $proof_info_array['pages'][$page['proof_set_page_id']]['card_panel_code'] = $page['cpc'];
                    $proof_info_array['pages'][$page['proof_set_page_id']]['card_panel_side'] = $page['cps'];
                    $proof_info_array['pages'][$page['proof_set_page_id']]['full_cps_str'] = $page['full_cps_str'];
                    $proof_info_array['pages'][$page['proof_set_page_id']]['page_version'] = $page['page_version'];

                    $proof_info_array['pages'][$page['proof_set_page_id']]['annotations'][$annotation['annotation_id']]['annotation_id'] = $annotation['annotation_id'];
                    $proof_info_array['pages'][$page['proof_set_page_id']]['annotations'][$annotation['annotation_id']]['annotation'] = $annotation['annotation'];
                    $proof_info_array['pages'][$page['proof_set_page_id']]['annotations'][$annotation['annotation_id']]['annotation_updated_by'] = $annotation['annotation_updated_by'];

                    $proof_info_array['pages'][$page['proof_set_page_id']]['annotations'][$annotation['annotation_id']]['robot_round_letter'] = $annotation['robot_round_letter'];
                    $proof_info_array['pages'][$page['proof_set_page_id']]['annotations'][$annotation['annotation_id']]['is_ok_with_corx'] = $annotation['is_ok_with_corx'];

                    $proof_info_array['pages'][$page['proof_set_page_id']]['annotations'][$annotation['annotation_id']]['is_stetted'] = chk($annotation['is_stetted']);
                    $proof_info_array['pages'][$page['proof_set_page_id']]['annotations'][$annotation['annotation_id']]['pickup'] = chk($annotation['pickup']);
                    $proof_info_array['pages'][$page['proof_set_page_id']]['annotations'][$annotation['annotation_id']]['retouch'] = chk($annotation['retouch']);
                    $proof_info_array['pages'][$page['proof_set_page_id']]['annotations'][$annotation['annotation_id']]['unlock_cropping'] = chk($annotation['unlock_cropping']);
                    $proof_info_array['pages'][$page['proof_set_page_id']]['annotations'][$annotation['annotation_id']]['recrop'] = chk($annotation['recrop']);
                    $proof_info_array['pages'][$page['proof_set_page_id']]['annotations'][$annotation['annotation_id']]['pip'] = chk($annotation['pip']);
                    $proof_info_array['pages'][$page['proof_set_page_id']]['annotations'][$annotation['annotation_id']]['staged'] = chk($annotation['staged']);
                    $proof_info_array['pages'][$page['proof_set_page_id']]['annotations'][$annotation['annotation_id']]['data'] = chk($annotation['data']);
                    $proof_info_array['pages'][$page['proof_set_page_id']]['annotations'][$annotation['annotation_id']]['xmpie'] = chk($annotation['xmpie']);

                    $proof_info_array['pages'][$page['proof_set_page_id']]['annotations'][$annotation['annotation_id']]['robot_round_letter'] = $annotation['robot_round_letter'];

                    foreach($annotation['comments'] as $comment) {
                        $proof_info_array['pages'][$page['proof_set_page_id']]['annotations'][$annotation['annotation_id']]['comments'][$comment['proof_set_comment_id']]['comment_id'] = $comment['proof_set_comment_id'];
                        $proof_info_array['pages'][$page['proof_set_page_id']]['annotations'][$annotation['annotation_id']]['comments'][$comment['proof_set_comment_id']]['comment'] = $comment['comment'];
                        $proof_info_array['pages'][$page['proof_set_page_id']]['annotations'][$annotation['annotation_id']]['comments'][$comment['proof_set_comment_id']]['updated_by'] = $comment['comment_updated_by'];
                    }

                    foreach($annotation['notes'] as $note) {
                        $proof_info_array['pages'][$page['proof_set_page_id']]['annotations'][$annotation['annotation_id']]['stets'][$note['proof_set_note_id']]['stet_id'] = $note['proof_set_note_id'];
                        $proof_info_array['pages'][$page['proof_set_page_id']]['annotations'][$annotation['annotation_id']]['stets'][$note['proof_set_note_id']]['stet'] = $note['note'];
                        $proof_info_array['pages'][$page['proof_set_page_id']]['annotations'][$annotation['annotation_id']]['stets'][$note['proof_set_note_id']]['updated_by'] = $note['stet_updated_by'];
                    }
                }
            }
        }
    }

    //echo mysql_error();
    //echo "<pre>"; print_r($proof_set_robot_children['robots']); echo "</pre>";
?>
<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">
	<head>
		<meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
		<title>TCF</title>
        <link rel="stylesheet" type="text/css" href="../css/styles.css"/>
        <script src="../ProofReviewCenter/js/jquery-1.4.2.min.js"></script>
        <script type="text/javascript" src="../ProofReviewCenter/js/jquery.tablesorter.min.js"></script>
        <style type="text/css">
        html, body {
            background: white none;
            table-layout: auto;
        }
        </style>
	</head>
<body>

<?php

    if(count($proof_info_array) > 0) {
        echo "<b>File Name:</b> {$proof_info_array['file_name']}";
        echo "&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp; <b>Priority:</b> ";
        echo (empty($proof_info_array['proof_priority'])) ? "Not set": "{$proof_info_array['proof_priority']}";
        echo "<br/>";

        echo "<table id='printable_' style='border-collapse: unset !important;'>";
            echo "<thead>";
                echo "<tr>";
                    echo "<th>User</th>";
                    echo "<th>PU</th>";
                    echo "<th>Retouch</th>";
                    echo "<th>Level</th>";
                    echo "<th>Unlock Crop</th>";
                    echo "<th>Recrop</th>";
                    echo "<th>Pip</th>";
                    echo "<th>Staged</th>";
                    echo "<th>Data</th>";
                    echo "<th>XMPie</th>";
                    echo "<th>Card</th>";
                    echo "<th>Ver</th>";
                    echo "<th>R</th>";
                    echo "<th>Annotation</th>";
                    echo "<th>Com/Stet</th>";
                echo "</tr>";
            echo "</thead>";
            echo "<tbody>";
            if(array_key_exists('pages', $proof_info_array)) {
                foreach($proof_info_array['pages'] AS $proof_set_page) {
                    foreach($proof_set_page['annotations'] AS $proof_set_page_annotation) {
                        echo "<tr>";
                            echo "<td>{$proof_set_page_annotation['annotation_updated_by']}</td>";
                            echo "<td>{$proof_set_page_annotation['pickup']}</td>";
                            echo "<td>{$proof_set_page_annotation['retouch']}</td>";
                            echo "<td></td>";
                            echo "<td>{$proof_set_page_annotation['unlock_cropping']}</td>";
                            echo "<td>{$proof_set_page_annotation['recrop']}</td>";
                            echo "<td>{$proof_set_page_annotation['pip']}</td>";
                            echo "<td>{$proof_set_page_annotation['staged']}</td>";
                            echo "<td>{$proof_set_page_annotation['data']}</td>";
                            echo "<td>{$proof_set_page_annotation['xmpie']}</td>";
                            echo "<td>{$proof_set_page['full_cps_str']}</td>";
                            echo "<td>{$proof_set_page['page_version']}</td>";
                            if(isset($proof_set_page_annotation['robot_round_letter']) && !empty($proof_set_page_annotation['robot_round_letter'])) {
                                echo "<td>{$proof_info_array['version']}{$proof_set_page_annotation['robot_round_letter']}</td>";
                            } else {
                                echo "<td>{$proof_info_array['version']}</td>";
                            }

                            if(!empty($proof_set_page_annotation['is_ok_with_corx'])) {
                                $proof_set_page_annotation['annotation'] = "*{$proof_set_page_annotation['annotation']}* Approved with corrections";
                            }

                            echo "<td>{$proof_set_page_annotation['annotation']}</td>";
                            echo "<td>";
                                foreach($proof_set_page_annotation['comments'] as $comment) {
                                    if(!empty($comment['comment_id'])) echo "<b>Comment:</b> Per {$comment['updated_by']}: {$comment['comment']} <br/>";
                                }

                                foreach($proof_set_page_annotation['stets'] as $stet) {
                                    if(!empty($stet['stet_id'])) echo "<b>STET:</b> {$stet['stet']} <br/>";
                                }
                            echo "</td>";
                        echo "</tr>";
                    }
                }
            } else {
                echo "<tr><td>This proofset has no annotated/rejected pages.</td></tr>";
            }
            echo "</tbody>";
        echo "</table>";

        echo "<b>Additional Requests</b><br/>";
        foreach($proof_info_array['additional_requests'] as $req) {
            if(!empty($req['additional_request_id'])) echo "Per {$req['updated_by']}: {$req['additional_request']} {$req['is_addressed']} <br/>";
        }
    } else {
        echo "This proofset has no annotated/rejected pages.";
    }

?>
<script type="text/javascript">
    $(document).ready(function() {
        $("#printable_").tablesorter({sortList: [[10,0]]});
    });
</script>
</body>
</html>