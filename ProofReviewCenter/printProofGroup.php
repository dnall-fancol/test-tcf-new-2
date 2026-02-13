<?php

    require_once('../includes/config.inc.php');
    require_once('../includes/class.ProofSets.php');
    $proofSets = new ProofSets();
    $project_id = mysql_real_escape_string($_REQUEST['project_id']);
    $card_panel_code = mysql_real_escape_string($_REQUEST['card_panel_code']);
    $card_panel_side = mysql_real_escape_string($_REQUEST['card_panel_side']);
    $proofed_by_type = mysql_real_escape_string($_REQUEST['proofed_by_type']);
    $proofed_by_ident = mysql_real_escape_string($_REQUEST['proofed_by_ident']);

    function chk($val) {
        $checked = (empty($val)) ? '': 'checked';
        return "<input type='checkbox' {$checked} disabled/>";
    }

    $to_sel_ = "ps.id AS proof_set_id,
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
                ca.topps_card_id,
                sp.panel_code AS card_panel_code,
                psp.card_panel_side,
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
                pspa.is_ok_with_corx,
                pspa.data,
                pspa.xmpie,
                pspac.comment AS annotation_comment,
                pspac.id AS comment_id,
                u_comm.username AS comment_updated_by,
                pspan.id AS stet_id,
                pspan.note AS stet_note,
                u_stet.username AS stet_updated_by,
                psp.status,
                s.name AS subset_name";

    $add_joins = "LEFT JOIN proof_set_additional_requests psar ON ps.id = psar.proof_set_id
                  LEFT JOIN proof_set_page_annotations pspa ON psp.id = pspa.proof_set_page_id
                  LEFT JOIN proof_set_page_annotation_comments pspac ON pspac.annotation_id = pspa.id
                  LEFT JOIN proof_set_page_annotation_notes pspan ON pspan.annotation_id = pspa.id
                  LEFT JOIN users u_anno ON pspa.updated_by = u_anno.id
                  LEFT JOIN users u_comm ON pspac.user_id = u_comm.id
                  LEFT JOIN users u_stet ON pspan.updated_by = u_stet.id
                  LEFT JOIN users u_req ON psar.updated_by = u_req.id";

    // get the latest proof of every active cps in the group
    if(strtolower($proofed_by_type) == 'board') {
        $res = mysql_query("SELECT
                                {$to_sel_}
                            FROM projects p
                            INNER JOIN components c ON p.id = c.project_id
                            INNER JOIN subsets s ON c.id = s.component_id
                                                 AND s.proof_by_board='1'
                            INNER JOIN subset_panels sp ON s.id = sp.subset_id
                                                        AND sp.panel_code='{$card_panel_code}'
                            INNER JOIN card_panels cp ON cp.subset_panel_id = sp.id
                                                      AND cp.board='{$proofed_by_ident}'
                            INNER JOIN cards ca ON cp.card_id = ca.id
                            LEFT JOIN proof_set_pages psp ON psp.id = (SELECT psp_in.id
                                                                       FROM proof_set_pages psp_in
                                                                       INNER JOIN proof_sets ps_in
                                                                                ON psp_in.proof_set_id = ps_in.id
                                                                       WHERE
                                                                            psp_in.project_code = p.code
                                                                            AND psp_in.topps_card_id = ca.topps_card_id
                                                                            AND psp_in.card_panel_side='{$card_panel_side}'
                                                                            AND psp_in.card_panel_code = sp.panel_code
                                                                            AND psp_in.is_blank='0'
                                                                            AND ps_in.licensor_num='0'
                                                                            AND ps_in.date_published!='0000-00-00 00:00:00'
                                                                            AND ps_in.date_checked_in!='0000-00-00 00:00:00'
                                                                       ORDER BY psp_in.id DESC
                                                                       LIMIT 1)
                            LEFT JOIN proof_sets ps ON psp.proof_set_id = ps.id
                            {$add_joins}
                            WHERE
                                p.id='{$project_id}'
                                AND ca.active=1
                            ORDER BY ca.topps_card_id ASC");

    } else {
        $res = mysql_query("SELECT
                                {$to_sel_}
                            FROM cards ca
                            INNER JOIN card_panels cp ON ca.id = cp.card_id
                            INNER JOIN subset_panels sp ON cp.subset_panel_id = sp.id
                                                        AND sp.panel_code='{$card_panel_code}'
                            INNER JOIN subsets s ON ca.subset_id = s.id
                                                 AND s.proof_by_board='0'
                            INNER JOIN components c ON s.component_id = c.id
                            INNER JOIN projects p ON c.project_id = p.id
                            LEFT JOIN proof_set_pages psp ON psp.id = (SELECT psp_in.id
                                                                       FROM proof_set_pages psp_in
                                                                       INNER JOIN proof_sets ps_in
                                                                                ON psp_in.proof_set_id = ps_in.id
                                                                       WHERE
                                                                            psp_in.project_code = p.code
                                                                            AND psp_in.topps_card_id = ca.topps_card_id
                                                                            AND psp_in.card_panel_side='{$card_panel_side}'
                                                                            AND psp_in.card_panel_code = sp.panel_code
                                                                            AND psp_in.is_blank='0'
                                                                            AND ps_in.licensor_num='0'
                                                                            AND ps_in.date_published!='0000-00-00 00:00:00'
                                                                            AND ps_in.date_checked_in!='0000-00-00 00:00:00'
                                                                       ORDER BY psp_in.id DESC
                                                                       LIMIT 1)
                            LEFT JOIN proof_sets ps ON psp.proof_set_id = ps.id
                            {$add_joins}
                            WHERE
                                s.id='{$proofed_by_ident}'
                                AND ca.active=1
                            ORDER BY ca.topps_card_id ASC");
    }

    $proof_info_array = array();
    $structure_proof_info_array = array();
    $latest_proof_round = 0;
    $rejected_cps = array();

    while($row = mysql_fetch_assoc($res)) {
        
        // if the latest was a robot, get all annotations for this ps round, not just the robots annotations
        if(!empty($row['robot_round_letter'])) {

            $unq_str = "{$row['topps_card_id']}-{$row['card_panel_code']}-{$row['card_panel_side']}";

            if($row['status'] == 'R') {
                $rejected_cps[] = $unq_str;
            }

            // get all previous rejected versions of this cps's version
            $proof_set_robot_children_res = $proofSets->get_robot_children_query($row['project_code'], $row['card_panel_code'], $row['card_panel_side'], $proofed_by_type, $proofed_by_ident, $row['proof_version'], $to_sel_, $row['topps_card_id']);

            while($row_new = mysql_fetch_assoc($proof_set_robot_children_res)) {

                if(in_array("{$row_new['topps_card_id']}-{$row_new['card_panel_code']}-{$row_new['card_panel_side']}", $rejected_cps)
                        && !empty($row_new['annotation'])) {
                    $row_new['status'] = 'R';
                }

                $structure_proof_info_array[] = $row_new;
            }
        } else {
            $structure_proof_info_array[] = $row;
        }
    }

    foreach($structure_proof_info_array as $row) {

        $proof_info_array['proof_set_id'] = $row['proof_set_id'];
        $proof_info_array['file_name'] = $row['file_name'];
        $proof_info_array['proof_priority'] = $row['proof_priority'];
        $proof_info_array['project_code'] = $row['project_code'];
        $proof_info_array['card_panel_code'] = $row['card_panel_code'];
        $proof_info_array['card_panel_side'] = $card_panel_side;
        $proof_info_array['version'] = $row['proof_version'];

        if(strtolower($proofed_by_type) == 'subset') {
            $proof_info_array['proof_by_str'] = "<b>Subset:</b> {$row['subset_name']}";
        } else {
            $proof_info_array['proof_by_str'] = "<b>Board:</b> {$proofed_by_ident}";
        }

        if($row['proof_version'] > $latest_proof_round)
            $latest_proof_round = $row['proof_version'];

        $proof_info_array['additional_requests'][$row['additional_request_id']]['additional_request_id'] = $row['additional_request_id'];
        $proof_info_array['additional_requests'][$row['additional_request_id']]['additional_request'] = $row['additional_request'];
        $proof_info_array['additional_requests'][$row['additional_request_id']]['updated_by'] = $row['additional_request_updated_by'];
        $proof_info_array['additional_requests'][$row['additional_request_id']]['is_addressed'] = chk($row['additional_request_is_addressed']);
        $proof_info_array['additional_requests'][$row['additional_request_id']]['proof_round'] = $row['proof_version'];

        if(!empty($row['status']) && $row['status'] != 'R') {
            continue;
        }

        if(empty($row['proof_set_page_id']))
            $row['proof_set_page_id'] = rand();

        $proof_info_array['pages'][$row['proof_set_page_id']]['proof_set_page_id'] = $row['proof_set_page_id'];
        $proof_info_array['pages'][$row['proof_set_page_id']]['project_code'] = $row['project_code'];
        $proof_info_array['pages'][$row['proof_set_page_id']]['topps_card_id'] = $row['topps_card_id'];
        $proof_info_array['pages'][$row['proof_set_page_id']]['card_panel_code'] = $row['card_panel_code'];
        $proof_info_array['pages'][$row['proof_set_page_id']]['card_panel_side'] = $card_panel_side;
        $proof_info_array['pages'][$row['proof_set_page_id']]['full_cps_str'] = "{$row['topps_card_id']}_{$row['card_panel_code']}_{$card_panel_side}";
        $proof_info_array['pages'][$row['proof_set_page_id']]['page_version'] = $row['page_version'];

        $proof_info_array['pages'][$row['proof_set_page_id']]['annotations'][$row['annotation_id']]['annotation_id'] = $row['annotation_id'];
        $proof_info_array['pages'][$row['proof_set_page_id']]['annotations'][$row['annotation_id']]['annotation'] = $row['annotation'];
        $proof_info_array['pages'][$row['proof_set_page_id']]['annotations'][$row['annotation_id']]['annotation_updated_by'] = $row['annotation_updated_by'];
        $proof_info_array['pages'][$row['proof_set_page_id']]['annotations'][$row['annotation_id']]['is_ok_with_corx'] = $row['is_ok_with_corx'];

        $proof_info_array['pages'][$row['proof_set_page_id']]['annotations'][$row['annotation_id']]['robot_round_letter'] = $row['robot_round_letter'];
        $proof_info_array['pages'][$row['proof_set_page_id']]['annotations'][$row['annotation_id']]['proof_version'] = $row['proof_version'];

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

        if(empty($row['proof_set_id'])) {
            $proof_info_array['pages'][$row['proof_set_page_id']]['annotations'][$row['annotation_id']]['annotation'] = "This CPS has not been proofed";
        }
    }

    $res_pr = mysql_query("SELECT * FROM projects WHERE id={$project_id}");
    $project = mysql_fetch_assoc($res_pr);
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
        echo "<b>Project:</b> {$project['code']} &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;  {$proof_info_array['proof_by_str']} &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;  <b>Panel:</b> {$card_panel_code} &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;  <b>Side:</b> {$card_panel_side}";
        echo "&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp; <b>Priority:</b> ";
        echo (empty($proof_info_array['proof_priority'])) ? "Not set": "{$proof_info_array['proof_priority']}";
        echo "<br/>";

        echo "<table id='printable_'>";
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
                                echo "<td>{$proof_set_page_annotation['proof_version']}{$proof_set_page_annotation['robot_round_letter']}</td>";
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
            if(!empty($req['additional_request_id']) && $req['proof_round'] == $latest_proof_round) {
                echo "Per {$req['updated_by']}: {$req['additional_request']} {$req['is_addressed']} <br/>";
            }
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