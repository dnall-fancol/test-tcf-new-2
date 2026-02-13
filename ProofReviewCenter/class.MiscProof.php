<?php
if (!defined('CLI')) {
    require_once('../includes/config.inc.php');
}

require_once(PATH_APPLICATION_BASE . 'includes\\class.ProofSets.php');
require_once(PATH_APPLICATION_BASE . 'includes\\class.ProofSetPageAnnotations.php');
require_once(PATH_APPLICATION_BASE . 'includes\\class.Users.php');
require_once('class.CardPanelSide.php');
require_once('class.CardPanelSideAnnotation.php');
require_once('class.GlobalAnnotation.php');
require_once('class.CardPanelSideAnnotationComment.php');
require_once(PATH_APPLICATION_BASE . 'includes\\function.NoResponseCurlRequest.php');
require_once(PATH_APPLICATION_BASE . 'includes\\class.DashCronAPI.php');
require_once(PATH_APPLICATION_BASE . 'includes\\class.ToppsDailyScheduleRows.php');
require_once('Zend/Mail.php');
require_once('Zend/Mail/Transport/Smtp.php');

class MiscProof
{

    public static $proofSetsTable = null;
    public static $subset_panel_ink_max_version_cache = array();
    public static $subset_panel_cache = array();

    public static function create_instant_ps_from_anno_queue($str)
    {
        $proofSetsTable = new ProofSets();
        $cps_to_add = json_decode($str, true);
        $proofSetsTable->create_instant_ps_from_cps_arr($cps_to_add, true);
    }

    public static function get_queued_annos_for_group($proof_set_id)
    {
        self::$proofSetsTable = new ProofSets();
        $page = self::$proofSetsTable->get_first_cps_in_ps($proof_set_id);
        $proofed_by = self::$proofSetsTable->get_proofed_by($page);
        $card_panels_queue_res = self::$proofSetsTable->get_all_cps_group($page, $proofed_by, true);

        if (mysql_num_rows($card_panels_queue_res) == 0) {
            return array();
        }

        $cps = array();
        while ($row = mysql_fetch_assoc($card_panels_queue_res)) {
            $row['card_panel_side'] = $page['card_panel_side'];
            $row['proofed_by'] = $proofed_by;
            $cps[] = $row;
        }

        return $cps;
    }

    public static function create_instant_ps_on_return_from_anno_queue($proof_set_id)
    {
        $cps = self::get_queued_annos_for_group($proof_set_id);
        if (!$cps || !is_array($cps) || count($cps) == 0) {
            return;
        }
        self::$proofSetsTable->create_instant_ps_from_cps_arr($cps, true);
    }

    public static function send_retouch_email_after_ps_return($proof_set_id)
    {
        $proof = Proof::load($proof_set_id);
        $project_code = $proof->get_project_code_from_file_name();

        $retouch_category = CardPanelSideAnnotationCategory::fetch_row_by('name', 'Image Retouching');

        if (!$retouch_category)
            $retouch_category = CardPanelSideAnnotationCategory::fetch_row_by('keyword', 'retouch');

        $message = "<html><head></head><body>";

        $message .= "Proofset: <b>{$proof->file_name}</b> <br/><br/>\n\n";

        $message .= "CGI Retouching required for the above referenced Proofset recently returned to Rex.<br/>\n
                    This Proofset will remain on hold until all retouching has been completed and updated in our system.<br/>\n
                    Please replace ALL retouched images at the same time.<br/>\n
                    Thanks.<br/>\n
                    CF <br/><br/>\n\n";

        $message .= "View the annotation center by <a href='" . URL_APPLICATION_BASE . "Dashboard/routing.php?goto_anno_center_from_ps_id={$proof_set_id}'>Clicking here</a><br/><br/><br/>\n\n\n";

        if ($retouch_category) {
            $message .= "<b>Retouching annotations in this proofset</b> <br/><br/>\n\n";

            $message .= "<table cellspacing='0' align='left' style='font-size:12px;line-height:20px;font-family:Arial,sans-serif;color:#666666' width='530' cellpadding='0'>
                            <thead>
                                <tr>
                                    <th align='left' style='border-bottom:1px solid #d6d6d6' width='100'>CPS</th>
                                    <th align='left' style='border-bottom:1px solid #d6d6d6' width='100'>Subject</th>
                                    <th align='left' style='border-bottom:1px solid #d6d6d6' width='100'>Image</th>
                                    <th align='left' style='border-bottom:1px solid #d6d6d6' width='100'>Anno</th>
                                </tr>
                            </thead>
                            <tbody>";
            $proof->get_card_panel_sides();
            foreach ($proof->card_panel_sides as $cps_in_proof) {
                foreach ($cps_in_proof->annotations as $cps_anno) {
                    if ($cps_anno->category_id == $retouch_category->id) {
                        $infered_subject = $cps_anno->get_and_infer_subject(true);
                        $subject_info = ($infered_subject) ? "{$infered_subject['first_name']} {$infered_subject['last_name']}" : 'unspecified';

                        $infered_image = $cps_anno->get_and_infer_image(true);
                        $image_info = ($infered_image) ? "{$infered_image['image_name']}" : 'unspecified';

                        $message .= "<tr>
                                         <td align='left' style='border-bottom:1px solid #d6d6d6' width='100'>{$cps_in_proof->topps_card_id}-{$cps_in_proof->card_panel_code}-{$cps_in_proof->card_panel_side}</td>
                                         <td align='left' style='border-bottom:1px solid #d6d6d6' width='100'>{$subject_info}</td>
                                         <td align='left' style='border-bottom:1px solid #d6d6d6' width='100'>{$image_info}</td>
                                         <td align='left' style='border-bottom:1px solid #d6d6d6' width='100'>{$cps_anno->annotation}</td>
                                     </tr>";
                    }
                }
            }

            $message .= "</tbody></table>";
        }

        $message .= "</body></html>";
        $transport = new Zend_Mail_Transport_Smtp('192.168.14.244');
        Zend_Mail::setDefaultTransport($transport);

        $mail = new Zend_Mail();
        if (TCF_APP_ENV == 'PROD') {
            $res_p = mysql_query("SELECT
                                    utoppssle.username AS editor_username,
                                    utoppssle.email AS editor_email,
                                    utoppscoord.username AS topps_coord_username,
                                    utoppscoord.email AS topps_coord_email
                                  FROM projects pr
                                  LEFT JOIN users utoppssle ON pr.subject_list_editor = utoppssle.id
                                  LEFT JOIN users utoppscoord ON pr.production_coordinator_topps = utoppscoord.id
                                  WHERE pr.code='{$project_code}'");

            while ($p_r = mysql_fetch_assoc($res_p)) {
                if (!empty($p_r['editor_email']))
                    $mail->addTo($p_r['editor_email'], $p_r['editor_username']);

                if (!empty($p_r['topps_coord_email']) && $p_r['topps_coord_username'] != 'bross')
                    $mail->addTo($p_r['topps_coord_email'], $p_r['topps_coord_username']);
            }

            $mail->addTo("vsita@collectfanatics.com", "Vince Sita");
            $mail->addTo("bross@collectfanatics.com", "Brad Ross");
        }

        $mail->setFrom("noreply@rex3.com", "Proofset");
        $mail->setSubject("CGI Retouching required: {$proof->file_name}");

        $mail->setBodyHtml($message);

        try {
            $mail->send();
        } catch (Exception $e) {
            error_log($e);
            $notT = new Notifications();
            $notT->createFromZendMail($mail);
        }
    }

    public static function delete_annotations_from_queue($annos_arr)
    {
        foreach ($annos_arr as $anno_queue_id) {
            mysql_query("DELETE FROM annotation_queue WHERE id={$anno_queue_id}");
        }
    }

    public static function create_approved_with_corrections_ps($page_ids, $proof_set_id, $note = "")
    {
        if (empty($page_ids)) {
            echo 'No pages given.';
            return;
        }

        $res_ps = mysql_query("SELECT ps.*, pst.name AS proof_set_type_name
                               FROM proof_sets ps
                               INNER JOIN proof_set_types pst ON ps.proof_set_type = pst.id
                               WHERE ps.id={$proof_set_id}");
        $ps = mysql_fetch_assoc($res_ps);

        $psTable = new ProofSets();
        $round_serperator = 'R';

        // get the latest version # for this type of proof set
        if ($ps['proof_set_type_name'] == 'subset' || $ps['proof_set_type_name'] == 'board') {
            $proofed_by = $psTable->get_proofed_by_ps($proof_set_id);
            $res_psp_ = mysql_query("SELECT * FROM proof_set_pages WHERE id={$page_ids[0]}");
            $psp_ = mysql_fetch_assoc($res_psp_);
            $new_version = $psTable->get_latest_proof_version_for_group($psp_['project_code'], $psp_['card_panel_code'], $psp_['card_panel_side'], $proofed_by['by'], $proofed_by['ident']) + 1;
        } else if ($ps['proof_set_type_name'] == 'imposed') {
            $res_impo_r = mysql_query("SELECT ps.*
                                       FROM proof_sets ps
                                       INNER JOIN proof_set_types pst ON ps.proof_set_type = pst.id
                                       WHERE
                                           ps.imposition_id={$ps['imposition_id']}
                                           AND ps.imposition_revision={$ps['imposition_revision']}
                                           AND pst.name='imposed'
                                           ORDER BY ps.version DESC, ps.id DESC");
            $ps_ = mysql_fetch_assoc($res_impo_r);
            $new_version = $ps_['version'] + 1;
            $round_serperator = 'D';
        } else {
            return;
        }

        $new_file_name = str_replace("{$round_serperator}{$ps['version']}", "{$round_serperator}{$new_version}", $ps['file_name']);

        @session_start();
        $user_id = (empty($_SESSION['Login']['UserID'])) ? 0 : $_SESSION['Login']['UserID'];
        $user_r = mysql_query("SELECT * FROM users WHERE id={$user_id}");
        $user = mysql_fetch_assoc($user_r);

        $note = mysql_real_escape_string($note);

        $round_pos = stripos($new_file_name, "{$round_serperator}" . $new_version) + 1;
        $ext_pos = stripos($new_file_name, '.');
        $sub_pos = $ext_pos - $round_pos;

        if ($sub_pos > 1 && !is_numeric(substr($new_file_name, $ext_pos - 1)))
            $new_file_name = substr_replace($new_file_name, '', $ext_pos - 1, 1);

        mysql_query("INSERT INTO proof_sets SET
                        file_path='',
                        file_name='{$new_file_name}',
                        imposition_id={$ps['imposition_id']},
                        imposition_revision={$ps['imposition_revision']},
                        note='{$note}',
                        version={$new_version},
                        checked_in_by={$user_id},
                        checked_out_by={$user_id},
                        created_by={$user_id},
                        updated_by={$user_id},
                        date_checked_in=NOW(),
                        date_checked_out=NOW(),
                        date_published=NOW(),
                        closed=1,
                        proof_set_type={$ps['proof_set_type']}");

        $new_ps_id = mysql_insert_id();

        $ar_note = "The cards in this set were rejected in a previous round and Topps requested that we process them as: APPROVED WITH CORRECTIONS. {$note}";
        mysql_query("INSERT INTO proof_set_additional_requests SET proof_set_id={$new_ps_id}, request='{$ar_note}', updated_by={$user_id}");

        $page_num = 1;
        $cps_in_new_proof = "";
        $projects_in_new_proof = array();
        $tcid_comma = "";

        foreach ($page_ids as $page_id) {

            $res_psp = mysql_query("SELECT psp.*
                                    FROM proof_set_pages psp
                                    WHERE psp.id={$page_id}");
            mysql_query("UPDATE proof_set_page_annotations SET is_ok_with_corx=1, ok_with_corx_by={$user_id} WHERE proof_set_page_id={$page_id}");
            $psp = mysql_fetch_assoc($res_psp);

            $new_cps_version = $psp['version'] + 1;

            mysql_query("INSERT INTO proof_set_pages SET
                            proof_set_id={$new_ps_id},
                            page_number={$page_num},
                            project_code='{$psp['project_code']}',
                            topps_card_id='{$psp['topps_card_id']}',
                            card_panel_code='{$psp['card_panel_code']}',
                            card_panel_side='{$psp['card_panel_side']}',
                            status='A',
                            updated_by={$user_id},
                            status_updated_by={$user_id},
                            version={$new_cps_version},
                            alternate={$psp['alternate']},
                            common={$psp['common']}");

            $cps_in_new_proof .= "{$psp['topps_card_id']} <br/>\n";
            $projects_in_new_proof[] = $psp['project_code'];
            $page_num++;
            $tcid_comma .= "{$psp['topps_card_id']},";
        }

        if ($ps['proof_set_type_name'] == 'imposed') {
            // imposed proofs need to keep all the cards from the previous round in the new proof set copy them over
            $tcid_comma = substr($tcid_comma, 0, -1);

            $res_prev_psp = mysql_query("SELECT * FROM proof_set_pages
                                         WHERE
                                            proof_set_id={$proof_set_id}
                                            AND topps_card_id NOT IN ({$tcid_comma})");

            while ($prev_psp = mysql_fetch_assoc($res_prev_psp)) {
                mysql_query("INSERT INTO proof_set_pages SET
                            proof_set_id={$new_ps_id},
                            page_number={$page_num},
                            project_code='{$prev_psp['project_code']}',
                            topps_card_id='{$prev_psp['topps_card_id']}',
                            card_panel_code='{$prev_psp['card_panel_code']}',
                            card_panel_side='{$prev_psp['card_panel_side']}',
                            status='{$prev_psp['status']}',
                            updated_by={$prev_psp['updated_by']},
                            status_updated_by={$prev_psp['status_updated_by']},
                            version={$prev_psp['version']},
                            alternate={$prev_psp['alternate']},
                            common={$prev_psp['common']}");

                $new_psp_id = mysql_insert_id();
                $page_num++;

                $res_prev_anno = mysql_query("SELECT * FROM proof_set_page_annotations WHERE proof_set_page_id={$prev_psp['id']}");
                while ($prev_anno = mysql_fetch_assoc($res_prev_anno)) {
                    mysql_query("INSERT INTO proof_set_page_annotations SET
                                 proof_set_page_id={$new_psp_id},
                                 annotation='{$prev_anno['annotation']}',
                                 is_addressed={$prev_anno['is_addressed']},
                                 updated_by={$prev_anno['updated_by']},
                                 is_addressed={$prev_anno['is_addressed']},
                                 addressed_date=NOW(),
                                 dt_added=NOW(),
                                 flow_log='{$prev_anno['flow_log']}'");
                }
            }
        }

        $projects_in_new_proof = array_unique($projects_in_new_proof);

        $message = "<html><head></head><body>";

        $message .= "A special proofset has been created to approve some cards on the customer's behalf. <br/><br/>\n\n";

        $message .= "<b>{$new_file_name}</b> <br/><br/>\n\n";

        $message .= "This Proofset was created by {$user['first_name']} {$user['last_name']}.
                     The cards in this set were rejected in a previous round and
                     Topps requested that we process them as: APPROVED WITH CORRECTIONS. <br/><br/>\n\n";

        $message .= "{$cps_in_new_proof}";

        $message .= "<br/>\n These cards were approved and the Proofset was returned. No further action is required. <br/><br/>\n\n";

        //$prc_msg = "View the proof in the Proof Archive by";

        /*if(TCF_APP_ENV == 'DEV')
            $message .= "{$prc_msg} <a href='http://dev.rex3.com/Krio/ToppsCardFactory_NEW/ProofReviewCenter/getProofSetAnnotations.php?id={$new_ps_id}'>Clicking here</a> <br/>\n";
        else
            $message .= "{$prc_msg} <a href='http://toppscardfactory.rex3.com/ProofReviewCenter/getProofSetAnnotations.php?id={$new_ps_id}'>Clicking here</a> <br/>\n";*/

        $message .= "View the annotation center by <a href='" . URL_APPLICATION_BASE . "Dashboard/routing.php?goto_anno_center_from_ps_id={$new_ps_id}'>Clicking here</a>";

        $message .= "</body></html>";
        $transport = new Zend_Mail_Transport_Smtp('192.168.14.244');
        Zend_Mail::setDefaultTransport($transport);

        $mail = new Zend_Mail();
        if (TCF_APP_ENV == 'PROD') {
            $emails_sent_to = array();

            foreach ($projects_in_new_proof as $project_code) {
                $res_p = mysql_query("SELECT
                                        urexcoord.username AS rex_coord_username,
                                        urexcoord.email AS rex_coord_email,
                                        utoppscoord.username AS topps_coord_username,
                                        utoppscoord.email AS topps_coord_email
                                      FROM projects pr
                                      INNER JOIN users urexcoord ON pr.production_coordinator = urexcoord.id
                                      INNER JOIN users utoppscoord ON pr.production_coordinator_topps = utoppscoord.id
                                      WHERE pr.code='{$project_code}'");

                while ($p_r = mysql_fetch_assoc($res_p)) {
                    if (!in_array($p_r['rex_coord_email'], $emails_sent_to)) {
                        $mail->addTo($p_r['rex_coord_email'], $p_r['rex_coord_username']);
                        $emails_sent_to[] = $p_r['rex_coord_email'];
                    }

                    //$mail->addTo($p_r['topps_coord_email'], $p_r['topps_coord_username']);
                }
            }

            $mail->addTo("vsita@collectfanatics.com", "Vince Sita");
        }

        $mail->setFrom("noreply@rex3.com", "Proofset");
        $mail->setSubject("Special proofset: {$new_file_name}");

        $mail->setBodyHtml($message);
        try {
            $mail->send();
        } catch (Exception $e) {
            error_log($e);
            $notT = new Notifications();
            $notT->createFromZendMail($mail);
        }

        echo json_encode(array('id' => $new_ps_id));
    }

    public static function get_in_queue_for_group($project_code, $card_panel_code, $card_panel_side, $proofed_by, $proofed_by_ident)
    {
        $psT = new ProofSets();
        echo json_encode($psT->get_in_queue_for_group($project_code, $card_panel_code, $card_panel_side, $proofed_by, $proofed_by_ident));
    }

    public static function verify_annotation($id, $by, $verify, $return_cps = true)
    {

        $annos = explode(",", $id);
        $cps_objects = array();

        foreach ($annos as $anno_id) {
            $anno_id = trim($anno_id);
            $anno = CardPanelSideAnnotation::get_annotation($anno_id);
            $anno->verify($by, $verify);

            if ($return_cps)
                $cps_objects[] = CardPanelSide::get_card_panel_side($anno->card_panel_id, $anno->card_panel_side);
        }

        if ($return_cps) echo json_encode($cps_objects);
    }

    public static function add_comment($anno_id, $by, $comment)
    {
        $comm = CardPanelSideAnnotationComment::create($anno_id, $by, $comment);
        echo json_encode($comm);
    }

    public static function add_stet($anno_id, $by, $comment, $return_anno = false, $return_verify = false)
    {
        $stet = CardPanelSideAnnotationStetNote::create($anno_id, $by, $comment, $return_anno, $return_verify);
        $anno_obj = CardPanelSideAnnotation::get_annotation($anno_id);
        $cps = CardPanelSide::get_card_panel_side($anno_obj->card_panel_id, $anno_obj->card_panel_side, false);
        DashCronAPi::queueRefreshesForProjectCards($cps->project_code, array($cps->topps_card_id), 240);

        if ($return_verify) {
            $stet = array('verify_str' => $stet, 'anno_id' => $anno_id);
        }

        echo json_encode($stet);
    }

    public static function remove_all_stets_from_anno($anno_id)
    {
        $stets = CardPanelSideAnnotationStetNote::get_stet_note($anno_id, 'annotation_id');
        foreach ($stets as $stet) {
            $stet->remove_stet();
        }
    }

    public static function add_batch_comment($ids_ARR, $by, $comment)
    {
        $ids_ARR = json_decode($ids_ARR, true);
        $ids_ARR['for_annotations'] = trim($ids_ARR['for_annotations']);
        $coms_for_annotations = array();

        if (!empty($ids_ARR['for_annotations'])) {
            $ids_for_annotations = explode(",", $ids_ARR['for_annotations']);
            foreach ($ids_for_annotations as $anno_id) {
                $coms_for_annotations[] = CardPanelSideAnnotationComment::create($anno_id, $by, $comment);
            }
        }

        $coms_for_card_panel_sides = array();
        foreach ($ids_ARR['for_card_panel_sides'] as $for_cps) {
            $coms_for_card_panel_sides[] = CardPanelSideComment::create($for_cps['card_panel_id'], $for_cps['card_panel_side'], $comment, $by);
        }

        echo json_encode(array('for_annotations' => $coms_for_annotations, 'for_card_panel_sides' => $coms_for_card_panel_sides));
    }

    public static function flow_anno_to_last_impo($project_code, $card_panel_code, $card_panel_side, $topps_card_id, $proof_set_id)
    {
        $res = mysql_query("SELECT * FROM annotation_queue
                            WHERE
                                project_code='{$project_code}'
                                AND topps_card_id='{$topps_card_id}'
                                AND card_panel_code='{$card_panel_code}'
                                and card_panel_side='{$card_panel_side}'
                                AND has_flowed=0");

        $res_proof_pages = mysql_query("SELECT psp.id
                                        FROM proof_sets ps
                                        INNER JOIN proof_set_pages psp ON ps.id = psp.proof_set_id
                                        WHERE
                                            ps.id={$proof_set_id}
                                            AND psp.project_code='{$project_code}'
                                            AND psp.topps_card_id='{$topps_card_id}'
                                            AND psp.card_panel_code='{$card_panel_code}'
                                            and psp.card_panel_side='{$card_panel_side}'");

        $cps_psp = mysql_fetch_assoc($res_proof_pages);

        while ($row = mysql_fetch_assoc($res)) {

            $anno = mysql_real_escape_string($row['annotation']);

            mysql_query("INSERT INTO proof_set_page_annotations
                         SET
                            proof_set_page_id={$cps_psp['id']},
                            annotation='{$anno}',
                            dt_added=NOW(),
                            updated_by={$row['user_id']},
                            flow_log='add directly from anno Q to impo'");

            mysql_query("UPDATE annotation_queue SET has_flowed=1 WHERE id={$row['id']}");
        }
    }

    public static function all_in_ps_with_corx($ps_id, $by, $flip)
    {
        mysql_query("UPDATE proof_set_page_annotations pspa
                     INNER JOIN proof_set_pages psp ON pspa.proof_set_page_id = psp.id
                     SET
                        pspa.is_ok_with_corx={$flip},
                        pspa.ok_with_corx_by={$by}
                     WHERE psp.proof_set_id={$ps_id}");

        mysql_query("UPDATE proof_sets SET approved_with_corrections={$flip} WHERE id={$ps_id}");
    }

    public static function undo_batch_annotations_anno_center($anno_arr)
    {
        $new_cps_arr = array();
        $ann_arr = json_decode($anno_arr, true);

        foreach ($ann_arr as $anno) {
            mysql_query("DELETE FROM proof_set_page_annotations WHERE id={$anno['id']}");
        }

        foreach ($ann_arr as $anno) {
            $cps = CardPanelSide::get_card_panel_side($anno['card_panel_id'], $anno['card_panel_side']);
            $new_cps_arr[$cps->card_panel_id . '_' . $cps->card_panel_side] = $cps;
        }

        echo json_encode(array('new_cps_arr' => $new_cps_arr));
    }

    public static function undo_batch_comments_anno_center($coms_arr)
    {
        $new_cps_arr = array();
        $com = json_decode($coms_arr, true);

        foreach ($com as $com_) {
            mysql_query("DELETE FROM proof_set_page_annotation_comments WHERE id={$com_['id']}");
        }

        foreach ($com as $com_) {
            $anno = CardPanelSideAnnotation::get_annotation($com_['annotation_id']);
            $cps = CardPanelSide::get_card_panel_side($anno->card_panel_id, $anno->card_panel_side);
            $new_cps_arr[$cps->card_panel_id . '_' . $cps->card_panel_side] = $cps;
        }

        echo json_encode(array('new_cps_arr' => $new_cps_arr));
    }

    public static function undo_batch_stets_anno_center($stets_arr)
    {
        $new_cps_arr = array();
        $stets = json_decode($stets_arr, true);

        foreach ($stets as $stet) {
            $stet = CardPanelSideAnnotationStetNote::get_stet_note($stet['id']);
            $anno = $stet->remove_stet(true);
            $cps = CardPanelSide::get_card_panel_side($anno->card_panel_id, $anno->card_panel_side);
            $new_cps_arr[$cps->card_panel_id . '_' . $cps->card_panel_side] = $cps;
        }

        echo json_encode(array('new_cps_arr' => $new_cps_arr));
    }

    public static function add_batch_stet($anno_ids, $by, $comment)
    {
        $ids = explode(",", $anno_ids);
        $cps_objects = array();
        $stets_objects = array();
        $projectCardIds = array();

        foreach ($ids as $anno_id) {
            $stet_obj = CardPanelSideAnnotationStetNote::create($anno_id, $by, $comment);
            $stets_objects[] = $stet_obj;
            $anno_obj = CardPanelSideAnnotation::get_annotation($stet_obj->annotation_id);
            $cps = CardPanelSide::get_card_panel_side($anno_obj->card_panel_id, $anno_obj->card_panel_side);
            $cps_objects[] = $cps;
            $projectCardIds[$cps->project_code][$cps->topps_card_id] = true;
        }

        foreach ($projectCardIds as $projectCode => $projectCodeCardIds) {
            $toppsCardIds = array_keys($projectCodeCardIds);
            DashCronAPI::queueRefreshesForProjectCards($projectCode, $toppsCardIds, 240);
        }

        echo json_encode(array('new_cps_arr' => $cps_objects, 'new_stets_arr' => $stets_objects));
    }

    public static function add_batch_annotations_anno_center($cps_arr, $by, $annotation)
    {
        $new_cps_arr = array();
        $new_annotations_arr = array();
        $cps_to_add = array();
        $cps_arr = json_decode($cps_arr, true);
        $proofSetsTable = new ProofSets();
        $defaultAnno = $annotation;

        foreach ($cps_arr as $cps_) {
            $cps = CardPanelSide::get_card_panel_side($cps_['card_panel_id'], $cps_['card_panel_side']);
            $cps->build_dependant();

            if (isset($cps_['annotation_text'])) {
                $annotation =  $cps_['annotation_text'];
            } else {
                $annotation = $defaultAnno;
            }

            $categoryId = 1;

            if (!empty($cps_['category_id'])) {
                $categoryId = (int)$cps_['category_id'];
            }

            if ($cps->status == 'R' || $cps->status == 'P' || $cps->status == 'A') {
                $cps->create_annotation($annotation, $by, $categoryId);
            } else {
                $cps_to_add[] = array(
                    'topps_card_id' => $cps->topps_card_id,
                    'card_panel_code' => $cps->card_panel_code,
                    'card_panel_side' => $cps->card_panel_side,
                    'project_code' => $cps->project_code,
                    'annotation_text' => $annotation,
                    'category_id' => $categoryId,
                    'user_id' => $by,
                    'proofed_by' => array('ident' => $cps->group_type_unique, 'ident_disp' => $cps->proof_group_name_short, 'by' => $cps->group_type)
                );
            }

            $new_cps_arr[] = $cps;
        }

        if (count($cps_to_add) > 0)
            $proofSetsTable->create_instant_ps_from_cps_arr($cps_to_add, true, 'anno_center');

        $projectCardIds = array();

        foreach ($new_cps_arr as $k => $cps_) {
            $cps = CardPanelSide::get_card_panel_side($cps_->card_panel_id, $cps_->card_panel_side);
            $cps->build_dependant();
            $new_cps_arr[$k] = $cps;
            $projectCardIds[$cps->project_code][$cps->topps_card_id] = true;
        }

        foreach ($projectCardIds as $projectCode => $projectCodeCardIds) {
            $toppsCardIds = array_keys($projectCodeCardIds);
            DashCronAPI::queueRefreshesForProjectCards($projectCode, $toppsCardIds, 240);
        }

        echo json_encode(array('new_cps_arr' => $new_cps_arr, 'new_annotations_arr' => $new_annotations_arr));
    }

    public static function check_annotations_exist_from_page($page_id, $echo_result = false)
    {
        $cps = CardPanelSide::get_cps_from_page($page_id);
        if ($cps->has_open_annotations) {
            if ($echo_result) echo 'exists';
            return true;
        } else {
            if ($echo_result) echo 'doesnotexist';
            return false;
        }
    }

    public static function get_common_proof_sets_res($subset_id, $side, $panel_code = null)
    {
        if ($panel_code) {
            $panel_only = "AND psp.card_panel_code='{$panel_code}'";
        } else {
            $panel_only = '';
        }

        return mysql_query("SELECT
                                    ps.*,
                                    COUNT(*) AS num_cps,
                                    SUM(IF(psp.status='R', 1,0)) AS num_rejected,
                                    SUM(IF(psp.status='A', 1,0)) AS num_approved
                                FROM rdm_file_status rdm
                                INNER JOIN proof_set_pages psp ON
                                                       rdm.project_code = psp.project_code
                                                       AND rdm.topps_card_id=psp.topps_card_id
                                                       AND rdm.card_panel_code=psp.card_panel_code
                                                       AND rdm.card_panel_side=psp.card_panel_side
                                INNER JOIN proof_sets ps ON psp.proof_set_id = ps.id
                                WHERE
                                    rdm.subset_id={$subset_id}
                                    AND rdm.card_panel_side='{$side}'
                                    AND rdm.common=1
                                    AND psp.common=1
                                    AND psp.is_blank=0
                                    AND ps.date_published!='0000-00-00 00:00:00'
                                    {$panel_only}
                                GROUP BY ps.id
                                ORDER BY ps.version, ps.file_name");
    }

    public static function get_common_proof_sets($subset_id, $side, $panel_code = null)
    {
        $res = self::get_common_proof_sets_res($subset_id, $side, $panel_code);
        $ps_ = array();
        while ($row = mysql_fetch_assoc($res)) {
            $row['is_returned'] = ($row['date_checked_in'] != '0000-00-00 00:00:00') ? true : false;
            $ps_[] = $row;
        }
        return $ps_;
    }

    public static function get_commons_for_proof_sets($subset_id, $panel_code, $panel_side)
    {
        $res = mysql_query("SELECT
                                rdm.topps_card_id,
                                rdm.card_panel_code,
                                rdm.card_panel_side,
                                psp.status AS psp_status,
                                rdm.current_proof_set_page_status AS rdm_status,
                                pspa.annotation AS annotation_text,
                                pspa.id AS annotation_id,
                                CASE rdm.current_proof_set_page_status
                                    WHEN 'A' THEN 'Approved'
                                    WHEN 'R' THEN 'Rejected'
                                    WHEN 'P' THEN 'Pending'
                                    ELSE 'Never Proofed'
                                END as cps_status_str
                            FROM rdm_file_status rdm
                            LEFT JOIN proof_set_pages psp ON
                                           rdm.project_code = psp.project_code
                                           AND rdm.topps_card_id=psp.topps_card_id
                                           AND rdm.card_panel_code=psp.card_panel_code
                                           AND rdm.card_panel_side=psp.card_panel_side
                                           AND psp.common=1
                                           AND psp.is_blank=0
                            LEFT JOIN proof_set_page_annotations pspa ON
                                           psp.id = pspa.proof_set_page_id
                            WHERE
                                rdm.subset_id={$subset_id}
                                AND rdm.card_panel_code='{$panel_code}'
                                AND rdm.card_panel_side='{$panel_side}'
                                AND rdm.common=1
                            ORDER BY psp.id DESC");

        $card_panel_sides = array();

        while ($row = mysql_fetch_assoc($res)) {
            $unq_cps_str = "{$row['topps_card_id']}-{$row['card_panel_code']}-{$row['card_panel_side']}";
            if (!isset($card_panel_sides[$unq_cps_str])) {
                $card_panel_sides[$unq_cps_str] = array('topps_card_id' => $row['topps_card_id'], 'cps_status_str' => $row['cps_status_str'],
                    'card_panel_code' => $row['card_panel_code'], 'card_panel_side' => $row['card_panel_side'],
                    'psp_status' => $row['psp_status'], 'rdm_status' => $row['rdm_status'], 'annotations' => array());
            }
            if (!empty($row['annotation_id'])) {
                $annoO = CardPanelSideAnnotation::get_annotation($row['annotation_id']);
                if ($annoO && $annoO->status === 'open') {
                    $card_panel_sides[$unq_cps_str]['annotations'][] = array('id' => $row['annotation_id'], 'annotation' => $row['annotation_text']);
                }
            }
        }

        return $card_panel_sides;
    }

    public static function get_subjects_on_panel_for_prc($proof_set_page_id)
    {
        $cs_arr = array();
        $res = mysql_query("SELECT
                                cs.id AS card_subject_id,
                                cs.subject_number,
                                TRIM(CONCAT(cs.first_name, ' ', cs.last_name)) AS full_name,
                                pspa.id AS annotation_id,
                                pspa.annotation
                            FROM proof_set_pages psp
                            INNER JOIN card_subjects cs ON psp.card_panel_id = cs.card_panel_id
                            LEFT JOIN proof_set_page_annotations pspa ON cs.id = pspa.card_subject_id
                            WHERE psp.id={$proof_set_page_id}
                            ORDER BY cs.subject_number ASC");

        while ($row = mysql_fetch_assoc($res)) {
            if (!isset($cs_arr[$row['card_subject_id']])) {
                $cs_arr[$row['card_subject_id']] = array('card_subject_id' => $row['card_subject_id'],
                    'subject_number' => $row['subject_number'],
                    'full_name' => $row['full_name'],
                    'annotations' => array());
            }

            if (!empty($row['annotation_id'])) {
                $cs_arr[$row['card_subject_id']]['annotations'][] = array('annotation' => $row['annotation'],
                    'annotation_id' => $row['annotation_id']);
            }
        }
        echo json_encode($cs_arr);
    }

    public static function get_anno_templates_from_category($category_id)
    {
        $templates = CardPanelSideAnnotationTemplate::fetch_by_category($category_id);
        echo json_encode($templates);
    }

    public static function get_all_anno_templates()
    {
        $templates = CardPanelSideAnnotationTemplate::fetch_all();
        echo json_encode($templates);
    }

    public static function get_globals_for_proof($proof_set_id)
    {
        $globs = GlobalAnnotation::fetch_by_proof($proof_set_id);
        echo json_encode($globs);
    }

    public static function get_globals_for_all_proof_rounds($proof_rounds_array)
    {
        $globs = array();

        if (is_array($proof_rounds_array)) {
            foreach ($proof_rounds_array as $proof_set_id) {
                if (!$proof_set_id || !is_numeric($proof_set_id)) continue;

                $glob = GlobalAnnotation::fetch_by_proof($proof_set_id, true);
                $globs = array_merge($glob, $globs);
            }
        }

        echo json_encode($globs);
    }

    public static function delete_global_annotation_instance($glob_id)
    {
        mysql_query("DELETE FROM proof_set_page_annotations
                     WHERE global_annotation_id={$glob_id}");
        mysql_query("DELETE FROM proof_set_global_annotation_instance
                     WHERE id={$glob_id}");
    }

    public static function add_comment_to_global_annotation_instance($glob_id, $user_id, $comment)
    {
        $glob = GlobalAnnotation::fetch_by_id($glob_id);
        $glob->comment_instance($user_id, $comment);
    }

    public static function verify_global_annotation_instance($glob_id, $user_id, $verify)
    {
        $glob = GlobalAnnotation::fetch_by_id($glob_id);
        $glob->verify_instance($user_id, $verify);
    }

    public static function stet_global_annotation_instance($glob_id, $user_id, $note)
    {
        $glob = GlobalAnnotation::fetch_by_id($glob_id);
        $glob->stet_instance($user_id, $note);
        echo json_encode($glob);
    }

    public static function unstet_global_annotation_instance($glob_id)
    {
        $glob = GlobalAnnotation::fetch_by_id($glob_id);
        $glob->unstet_instance();
        echo json_encode($glob);
    }

    public static function get_subset_panel_ink_max_version($subset_panel_id, $side)
    {
        $side = strtoupper($side);
        $side = ($side == 'F' || $side == 'FR' || $side == 'FRONT') ? 'FR' : 'BK';

        if (isset(self::$subset_panel_ink_max_version_cache[$subset_panel_id][$side])) {
            $version = self::$subset_panel_ink_max_version_cache[$subset_panel_id][$side];
        } else {
            $side_disp_str = ($side == 'FR' || $side == 'F') ? 'front' : 'back';
            $res_version = mysql_query("SELECT MAX(si.num_lic_{$side_disp_str}) AS version
                                        FROM subset_inks si
                                        WHERE si.subset_id={$subset_panel_id}");

            $version_row = mysql_fetch_assoc($res_version);
            $version = $version_row['version'];
            self::$subset_panel_ink_max_version_cache[$subset_panel_id][$side] = $version;
        }

        return $version;
    }

    /* DO NOT USE THIS VERSION ANYMORE. Begin using the function in function.GetLicensorImageHTTP.php */
    public static function get_licensor_image_http($project_code, $topps_card_id, $panel_code, $side,
                                                   $version = null, $subset_panel_id = null, $check_archive = false)
    {
        $unq_sp_str = "{$project_code}-{$topps_card_id}-{$panel_code}";

        if (isset(self::$subset_panel_cache[$unq_sp_str]))
            $subset_panel_id = self::$subset_panel_cache[$unq_sp_str]['id'];

        $image_str = $project_code . '_' . $topps_card_id;

        if ($panel_code == 'A') {
            $res_card_type = mysql_query("SELECT ct.name
                                        FROM projects pr
                                        INNER JOIN components co ON pr.id = co.project_id
                                        INNER JOIN subsets su ON co.id = su.component_id
                                        INNER JOIN cards ca ON su.id = ca.subset_id
                                        INNER JOIN card_types ct ON su.card_type = ct.id
                                        WHERE
                                            pr.code='{$project_code}'
                                            AND ca.topps_card_id='{$topps_card_id}'
                                        ORDER BY ca.active DESC
                                        LIMIT 1");
            $row_card_type = mysql_fetch_assoc($res_card_type);
            if (!$row_card_type || $row_card_type['name'] != 'Normal') {
                $image_str .= $panel_code;
            }
        } else {
            $image_str .= $panel_code;
        }

        if ($side == 'F')
            $side = 'FR';

        if ($side == 'B')
            $side = 'BK';

        if ($side != 'FR' && $side != 'BK')
            $side = 'FR';

        $image_str .= '_' . $side;

        if (!$version) {
            if (!$subset_panel_id) {
                $res_subset_panel_id = mysql_query("SELECT sp.*
                                                    FROM projects pr
                                                    INNER JOIN components co ON pr.id = co.project_id
                                                    INNER JOIN subsets su ON co.id = su.component_id
                                                    INNER JOIN cards ca ON su.id = ca.subset_id
                                                    INNER JOIN card_panels cp ON ca.id = cp.card_id
                                                    INNER JOIN subset_panels sp ON cp.subset_panel_id = sp.id
                                                    WHERE
                                                        pr.code='{$project_code}'
                                                        AND ca.topps_card_id='{$topps_card_id}'
                                                        AND sp.panel_code='{$panel_code}'
                                                    ORDER BY ca.active DESC
                                                    LIMIT 1");

                $subset_panel = mysql_fetch_assoc($res_subset_panel_id);
                $subset_panel_id = $subset_panel['id'];
                self::$subset_panel_cache[$unq_sp_str] = $subset_panel;
            }

            $version = self::get_subset_panel_ink_max_version($subset_panel_id, $side);
        }

        /*if($version != 1)
            $image_str .= '_V'.$version;*/ // Todo: per Leo 5/5/14

        $image_str .= '.jpg';
        $licensor_file = "{$project_code}/{$project_code}_Forms/images/{$image_str}?" . uniqid();
        $production_file = 'http://170.55.134.215/' . $licensor_file;

        if (!$check_archive) return $production_file;

        if (!is_array(@getimagesize($production_file))) {
            return 'http://64.135.71.232:8010/' . $licensor_file; // archive server
        } else {
            return $production_file;
        }
    }

    public static function get_users_to_send_shipped_message_to($project_code, $echo_username_list = false)
    {
        @session_start();
        $user_id = (empty($_SESSION['Login']['UserID'])) ? 0 : $_SESSION['Login']['UserID'];
        $users = array();
        $usersTable = new Users();
        $usersAdded = array();

        if (TCF_APP_ENV === 'PROD') {
            $defaultUsernamesToAdd = array(
                'etanelli',
                'msmith',
                'rcannata',
                'chaworth',
                'eprevius',
                'fcastillo',
                'lrodriguez',
                'acastillo',
                'lkerlew',
                'pduffy',
                'jkellachan',
                'ldickson',
                'bchen',
                'ssong',
                'zbrooks',
                'mmcgowan',
                'kford',
                'jwanner',
                'agroner',
                'lveraslandron',
                'bhernandez',
                'Jcureton',
                'Kwaterhouse',
            );
        } else {
            $defaultUsernamesToAdd = array(
                'krio',
            );
        }

        foreach ($defaultUsernamesToAdd as $defaultUsernameToAdd) {
            $defaultU = $usersTable->fetchByUserName($defaultUsernameToAdd);

            if ($defaultU) {
                $users[] = $defaultU;
                $usersAdded[] = $defaultUsernameToAdd;
            }
        }

        if ($user_id) {
            $current_user = $usersTable->fetchById($user_id);

            if (!in_array($current_user['username'], $usersAdded)) {
                $users[] = $current_user;
                $usersAdded[] = $current_user['username'];
            }
        }

        $res_proj = mysql_query("SELECT * FROM projects WHERE code='{$project_code}'");
        $project = mysql_fetch_assoc($res_proj);

        if ($project) {
            if (!empty($project['production_coordinator'])) {
                $coord = $usersTable->fetchById($project['production_coordinator']);

                if ($coord && !in_array($coord['username'], $usersAdded)) {
                    $users[] = $coord;
                    $usersAdded[] = $coord['username'];
                }
            }

            if (!empty($project['production_coordinator_topps'])) {
                $topps_coord = $usersTable->fetchById($project['production_coordinator_topps']);

                if ($topps_coord && !in_array($topps_coord['username'], $usersAdded)) {
                    $users[] = $topps_coord;
                    $usersAdded[] = $topps_coord['username'];
                }
            }

            if (!empty($project['project_manager_topps'])) {
                $topps_coord = $usersTable->fetchById($project['project_manager_topps']);

                if ($topps_coord && !in_array($topps_coord['username'], $usersAdded)) {
                    $users[] = $topps_coord;
                    $usersAdded[] = $topps_coord['username'];
                }
            }

            if (!empty($project['associate_project_manager'])) {
                $assocpm = $usersTable->fetchById($project['associate_project_manager']);

                if ($assocpm && !in_array($assocpm['username'], $usersAdded)) {
                    $users[] = $assocpm;
                    $usersAdded[] = $assocpm['username'];
                }
            }

            if (!empty($project['production_assistant'])) {
                $prodAsst = $usersTable->fetchById($project['production_assistant']);

                if ($prodAsst && !in_array($prodAsst['username'], $usersAdded)) {
                    $users[] = $prodAsst;
                    $usersAdded[] = $prodAsst['username'];
                }
            }
        }

        if ($echo_username_list) {
            $emailAddressList = array();

            foreach ($users as $user_) {
                if (!empty($user_)) {
                    $emailAddressList[] = $user_['email'];
                }
            }

            sort($emailAddressList);
            echo "Default users: " . implode(", ", $emailAddressList);
        }

        foreach ($users as $k => $v) {
            if (empty($v)) {
                unset($users[$k]);
            }
        }

        return $users;
    }

    public static function send_printing_plate_sticker_notifier($imposition_id)
    {
        require_once('../includes/class.Impositions.php');

        $imposition = Imposition::get_by_id($imposition_id);
        $imposition = $imposition[0];

        if (!$imposition || !$imposition->project_id) {
            return;
        }

        $usersClass = new Users();
        $projectsClass = new Projects();
        $subsetsClass = new Subsets();
        $cardPanelsClass = new CardPanels();

        $project = $projectsClass->fetchById($imposition->project_id);

        $topps_apm_name = 'the associate project manager';
        $topps_coord = null;

        $transport = new Zend_Mail_Transport_Smtp('192.168.14.244');
        Zend_Mail::setDefaultTransport($transport);

        if ($project['production_coordinator_topps']) {
            $topps_coord = $usersClass->fetchById($project['production_coordinator_topps']);
        }

        if ($project['associate_project_manager']) {
            $topps_apm = $usersClass->fetchById($project['associate_project_manager']);
            if ($topps_apm)
                $topps_apm_name = "{$topps_apm['first_name']} {$topps_apm['last_name']}";
        }

        foreach ($imposition->subsets_in_impo as $subset_arr) {
            if ($subset_arr['printing_plate_stickers_required']) {
                $message = "<html><head></head><body>";
                $message .= "<b><u>Printing Plate Stickers Required</u></b> <br/><br/>\n\n";
                $subsetInImpo = $subsetsClass->fetchById($subset_arr['id']);
                $boardInfo = '';
                if ($subsetInImpo && $subsetInImpo->proof_by_board) {
                    $boardsInRequest = array();
                    foreach ($subset_arr['card_panels'] as $subsetImpoCardPanelId) {
                        $cardPanelInImpoSub = $cardPanelsClass->fetchById($subsetImpoCardPanelId);
                        if ($cardPanelInImpoSub->board) {
                            $boardsInRequest[] = $cardPanelInImpoSub->board;
                        }
                    }
                    $boardsInRequest = array_unique($boardsInRequest);
                    if (count($boardsInRequest) > 0) {
                        $boardInfo = ' (Boards: ' . implode(' | ', $boardsInRequest) . ')';
                    }
                }
                $message .= "The subset <b>{$project['code']}::{$subset_arr['name']}{$boardInfo}</b> has shipped and printing plates stickers are required.
                             Please produce printing plate stickers and ship PDF file to {$topps_apm_name}. <br/><br/>\n\n";

                $message .= "</body></html>";
                $mail = new Zend_Mail();

                if (TCF_APP_ENV == 'PROD') {
                    if ($topps_coord)
                        $mail->addTo($topps_coord['email'], $topps_coord['username']);

                    if ($topps_apm)
                        $mail->addTo($topps_apm['email'], $topps_apm['username']);

                    $mail->addTo("dnall@collectfanatics.com", "Dan Nall");
                    $mail->addTo("fharami@collectfanatics.com", "Fatima Harami");
                    $mail->addTo("meggleston@collectfanatics.com", "Mike Eggleston");
                    $mail->addTo("hmueller@collectfanatics.com", "Hadley Mueller");
                    $mail->addTo("mcifuentes@collectfanatics.com", "Maureen Cifuentes");
                    $mail->addTo("cgonzalez@collectfanatics.com", "Carlos Gonzalez");
                    $mail->addTo("fcisneros@collectfanatics.com", "Franc Cisneros");
                    $mail->addTo("abranco@collectfanatics.com", "Angelica Branco");
                    $mail->addTo("VBouchereau@collectfanatics.com", "Vanessa Bouchereau");
                    $mail->addTo("jtorres@collectfanatics.com", "Jose Torres");
                    $mail->addTo("CMarrero@collectfanatics.com", "Christian Marrero");
                    $mail->addTo("zbrooks@collectfanatics.com", "Zachary Brooks");
                    $mail->addTo("kford@collectfanatics.com", "Keri Ford");
                    $mail->addTo("agroner@fanatics.com", "Allyssa Groner");
                    //$mail->addTo("DFumagalli@collectfanatics.com", "Dario Fumagalli");
                    //$mail->addTo("chaworth@collectfanatics.com", "Charlie Haworth");
                } else {
                    $mail->addTo("krio@collectfanatics.com", "Kevin Rio");
                }

                $mail->setFrom("noreply@rex3.com", "TCF");
                $mail->setSubject("Printing Plate Stickers Required");

                $mail->setBodyHtml($message);

                try {
                    $mail->send();
                } catch (Exception $e) {
                    error_log($e);
                    $notT = new Notifications();
                    $notT->createFromZendMail($mail);
                }
            }
        }
    }

    public static function notify_imposition_shipped($proof_set_id, $extra_emails = '', $impo_shipped_img = '', $ship_note = '')
    {
        @session_start();
        $user_id = (empty($_SESSION['Login']['UserID'])) ? 0 : (int)$_SESSION['Login']['UserID'];
        $ship_note = mysql_real_escape_string($ship_note);

        mysql_query("UPDATE proof_sets
                     SET
                         imposition_shipped=1,
                         imposition_shipped_date=NOW(),
                         imposition_shipped_by={$user_id},
                         imposition_shipped_note='{$ship_note}'
                     WHERE id={$proof_set_id}");

        $proofSetsTable = new ProofSets();
        $proof_set = $proofSetsTable->fetchById($proof_set_id);
        $proof_ = Proof::load($proof_set['id']);
        $proof_->get_proofed_by();

        $logPath = PATH_APPLICATION_BASE . 'logs\\NotifyImpositionShipped.log';
        file_put_contents($logPath, "{$proof_set['file_name']} : " . date('m/d/Y H:i:s') . " : Start\n", FILE_APPEND | LOCK_EX);

        $users_to_send_to = self::get_users_to_send_shipped_message_to(substr($proof_set['file_name'], 0, 6));

        $message = "<html><head></head><body>";
        $message .= "<b>Topps File Delivery Notification</b> <br/><br/>\n\n";
        $message .= "Files have been sent to the printer for the following imposition. <br/><br/>\n\n";
        $message .= "<b>{$proof_set['file_name']}</b> <br/><br/>\n\n";

        $usersClass = new Users();

        if (!empty($user_id)) {
            $user_shipping_object = $usersClass->fetchById($user_id);
            if ($user_shipping_object) {
                $message .= "<b>Operator:</b> {$user_shipping_object->first_name} {$user_shipping_object->last_name} <br/><br/>\n\n";
            }
        }

        if (!empty($ship_note))
            $message .= "<b>Operator Note:</b> {$ship_note} <br/><br/>\n\n";

        $message .= "</body></html>";
        $transport = new Zend_Mail_Transport_Smtp('192.168.14.244');
        Zend_Mail::setDefaultTransport($transport);

        $mail = new Zend_Mail();

        file_put_contents($logPath, "{$proof_set['file_name']} : " . date('m/d/Y H:i:s') . " : Email transport setup\n", FILE_APPEND | LOCK_EX);

        $mail->setFrom("noreply@rex3.com", "TCF");
        $mail->setSubject("Files sent to print vendor for {$proof_set['file_name']}");

        if (TCF_APP_ENV == 'PROD') {
            foreach ($users_to_send_to as $user_to_send_to) {
                if (!empty($user_to_send_to)) {
                    $mail->addCc($user_to_send_to['email'], "{$user_to_send_to['first_name']} {$user_to_send_to['last_name']}");
                }
            }

            $mail->addCc("rdelong@collectfanatics.com", "Ryan Delong");
            $mail->addCc("lblackburn@collectfanatics.com", "Luke Blackburn");
            $mail->addCc("gendicott@collectfanatics.com", "Gena Endicott");
            $mail->addCc("psiy@collectfanatics.com", "Peter Siy");
            $mail->addCc("rmckenna@collectfanatics.com", "rmckenna@collectfanatics.com");
            $mail->addCc("mngreyes@collectfanatics.com", "mngreyes@collectfanatics.com");
            $mail->addCc("nmccormick@collectfanatics.com", "nmccormick@collectfanatics.com");
            $mail->addCc("pmcnally@collectfanatics.com", "pmcnally@collectfanatics.com");
            $mail->addCc("fcisneros@collectfanatics.com", "Franc Cisneros");
            $mail->addTo("dgolan@collectfanatics.com", "Daniel Golan");
            $mail->addCc("emurillo@collectfanatics.com", "Eric Murillo");
            $mail->addCc("nkelly@collectfanatics.com", "Nolan Kelly");
            $mail->addCc("jlee@collectfanatics.com", "Jason Lee");
            $mail->addCc("kward@collectfanatics.com", "Kerry Ward");
            $mail->addCc("cmacke@collectfanatics.com", "Cale Macke");
            $mail->addCc("kbatrz@collectfanatics.com", "Karen Bartz");
            $mail->addCc("jmoraglia@collectfanatics.com", "Jack Moraglia");
            $mail->addCc("ghurdle@collectfanatics.com", "Greg Hurdle");
            $mail->addCc("scabaniss@collectfanatics.com", "Shane Cabaniss");
            $mail->addCc("svives@collectfanatics.com", "Stephen Vives");
            $mail->addCc("initchovski@collectfanatics.com", "Ilko Nitchovski");
            $mail->addCc("rloffredo@collectfanatics.com", "Rheannon Loffredo");
            $mail->addCc("abarron@collectfanatics.com", "Anna Barron");
            $mail->addCc("lrobin@collectfanatics.com", "Lindsay Robin");
            $mail->addCc("Trauch@collectfanatics.com", "Tim Rauch");
            $mail->addCc("kcurtis@collectfanatics.com", "Kelly Curtis");
            $mail->addCc("kchisolm@collectfanatics.com", "Keith Chisolm");
            $mail->addCc("badams@collectfanatics.com", "Bryan Adams");
            $mail->addCc("rafernandez@collectfanatics.com", "Ramiro Fernandez");
            $mail->addCc("mgo@collectfanatics.com", "Matthew Go");
            $mail->addCc("fharami@collectfanatics.com", "Fatima Harami");
            $mail->addTo("cmiller@collectfanatics.com", "Cindy Miller");
            $mail->addTo("lrobin@collectfanatics.com", "Lindsey Robin");
            $mail->addTo("Arobles@collectfanatics.com", "Axel Robles");
            $mail->addTo("caguirre@collectfanatics.com", "Celia Aguirre");
            $mail->addTo("cmiller@collectfanatics.com", "Cindy Miller");
            $mail->addTo("Dfreeman@collectfanatics.com", "Daniel Freeman");
            $mail->addTo("eabella@collectfanatics.com", "Ethan Abella");
            $mail->addTo("Isampoll@collectfanatics.com", "Isamarie Falcon Sampoll");
            $mail->addTo("Mrothe@collectfanatics.com", "Mary Jean Rothe");
            $mail->addTo("rmckinnie@collectfanatics.com", "Richard McKinnie");
            $mail->addTo("Rhicks@collectfanatics.com", "Rob Hicks");
            $mail->addTo("gwilliams@collectfanatics.com", "Gina Williams");
        } else {
            $mail->addCc("kevinrio@gmail.com", "Kevin Rio");
        }

        $extra_emails_arr = explode(",", $extra_emails);
        foreach ($extra_emails_arr as $extra_email) {
            $extra_email = trim($extra_email);
            if (!empty($extra_email))
                $mail->addCc($extra_email, $extra_email);
        }

        $mail->setBodyHtml($message);

        file_put_contents($logPath, "{$proof_set['file_name']} : " . date('m/d/Y H:i:s') . " : Email setup\n", FILE_APPEND | LOCK_EX);

        try {
            $mail->send();
        } catch (Exception $e) {
            error_log($e);
            $notT = new Notifications();
            $notT->createFromZendMail($mail);
        }

        file_put_contents($logPath, "{$proof_set['file_name']} : " . date('m/d/Y H:i:s') . " : Email sent\n", FILE_APPEND | LOCK_EX);
        self::send_printing_plate_sticker_notifier($proof_set['imposition_id']);
        file_put_contents($logPath, "{$proof_set['file_name']} : " . date('m/d/Y H:i:s') . " : Plate sticker email sent or suppressed\n", FILE_APPEND | LOCK_EX);

        $subsets_updated = array();
        $subsets_num_cards_map = array();
        $boards_num_cards_map = array();
        $subsetsInImpo = array();
        $boardsInImpo = array();

        foreach ($proof_->card_panel_sides as $cps_) {
            $subsets_updated[$cps_->subset_id] = true;

            if ($cps_->group_type == 'board') {
                $boardsInImpo[$cps_->group_type_unique] = true;

                if (isset($boards_num_cards_map[$cps_->group_type_unique])) {
                    $boards_num_cards_map[$cps_->group_type_unique]++;
                } else {
                    $boards_num_cards_map[$cps_->group_type_unique] = 1;
                }
            } else {
                $subsetsInImpo[$cps_->group_type_unique] = true;

                if (isset($subsets_num_cards_map[$cps_->subset_id])) {
                    $subsets_num_cards_map[$cps_->subset_id]++;
                } else {
                    $subsets_num_cards_map[$cps_->subset_id] = 1;
                }
            }
        }

        $tdsRowsClass = new ToppsDailyScheduleRows();
        $tdsCellPartsUserClass = new ToppsDailyScheduleCellPartsUser();

        $first_side_in_proof_disp = ($proof_->card_panel_side == 'F') ? 'front' : 'back';

        foreach ($subsetsInImpo as $subset_id_updated => $nope) {
            $tds_row = $tdsRowsClass->fetchByGroup(null, $subset_id_updated);
            if ($tds_row) {
                $tdsCellPartsUserClass->insertNoteFor(
                    $tds_row,
                    $first_side_in_proof_disp,
                    $user_id,
                    $proof_->file_name . " was marked shipped " . date('m/d') . " ({$subsets_num_cards_map[$subset_id_updated]} cards)",
                    'ba3740',
                    $proof_->file_name . " was marked shipped "
                );
            }
        }

        foreach ($boardsInImpo as $boardNum => $nope) {
            $tds_row = $tdsRowsClass->fetchByGroup($proof_->project_id, null, null, null, $boardNum);
            if ($tds_row) {
                $tdsCellPartsUserClass->insertNoteFor(
                    $tds_row,
                    $first_side_in_proof_disp,
                    $user_id,
                    $proof_->file_name . " was marked shipped " . date('m/d') . " ({$boards_num_cards_map[$boardNum]} cards)",
                    'ba3740',
                    $proof_->file_name . " was marked shipped "
                );
            }
        }

        DashCronAPI::create_refresh_queue_entry_by_proof($proof_->id, 80);

        file_put_contents($logPath, "{$proof_set['file_name']} : " . date('m/d/Y H:i:s') . " : End\n", FILE_APPEND | LOCK_EX);
    }

    public static function search_template_str($str)
    {
        $temps = CardPanelSideAnnotationTemplate::search_templates_str($str);
        echo json_encode($temps);
    }

    public static function search_template_str_and_keyword($str)
    {
        $temps = CardPanelSideAnnotationTemplate::search_templates_str_and_keyword($str);
        echo json_encode($temps);
    }

    public static function search_template_str_keyword($str)
    {
        $temps = CardPanelSideAnnotationTemplate::search_templates_str_keyword($str);
        echo json_encode($temps);
    }

    public static function add_annotation_category($new_cat)
    {
        $new_cat['name'] = mysql_real_escape_string($new_cat['name']);

        mysql_query("INSERT INTO proof_set_page_annotation_categories SET
                     `name`='{$new_cat['name']}'");

        return CardPanelSideAnnotationCategory::fetch_by_id(mysql_insert_id());
    }

    public static function add_annotation_template($new_temp)
    {
        $new_temp['name'] = mysql_real_escape_string($new_temp['name']);

        mysql_query("INSERT INTO proof_set_page_annotation_templates SET
                     category_id={$new_temp['category_id']},
                     `name`='{$new_temp['name']}'");

        $new_temp_id = mysql_insert_id();
        $cat = CardPanelSideAnnotationCategory::fetch_by_id($new_temp['category_id']);

        if (!$cat->active)
            self::anno_template_toggle_active($new_temp_id, 0, false);

        $cat->get_templates();
        return $cat;
    }

    public static function edit_annotation_template_keyword($keyword, $keyword_num, $template_id)
    {
        $keyword = mysql_real_escape_string($keyword);

        if ($keyword_num == 1 || $keyword_num == 0)
            $keyword_num = '';

        mysql_query("UPDATE proof_set_page_annotation_templates SET
                     keyword{$keyword_num}='{$keyword}'
                     WHERE id={$template_id}");
    }

    public static function edit_annotation_category_keyword($keyword, $keyword_num, $category_id)
    {
        $keyword = mysql_real_escape_string($keyword);

        mysql_query("UPDATE proof_set_page_annotation_categories SET
                     keyword{$keyword_num}='{$keyword}'
                     WHERE id={$category_id}");
    }

    public static function delete_annotation_template($template_id)
    {
        mysql_query("DELETE FROM proof_set_page_annotation_templates WHERE id={$template_id}");
        self::reset_annotations_with_template($template_id);
    }

    public static function reset_annotations_with_template($template_id)
    {
        mysql_query("UPDATE proof_set_page_annotations SET template_id=NULL WHERE template_id={$template_id}");
    }

    public static function delete_annotation_category($category_id)
    {
        mysql_query("DELETE FROM proof_set_page_annotation_categories WHERE id={$category_id}");

        mysql_query("UPDATE proof_set_page_annotations
                     SET
                         category_id=1,
                         template_id=NULL
                     WHERE category_id={$category_id}");
    }

    public static function edit_annotation_category($category_id, $name)
    {
        mysql_query("UPDATE proof_set_page_annotation_categories
                     SET `name`='{$name}'
                     WHERE id={$category_id}");
    }

    public static function edit_annotation_template($template_id, $name)
    {
        mysql_query("UPDATE proof_set_page_annotation_templates
                     SET `name`='{$name}'
                     WHERE id={$template_id}");
    }

    public static function toggle_templates_prc($user_id, $toggle)
    {
        mysql_query("UPDATE message_preferences
                     SET `prc_show_templates`={$toggle}
                     WHERE user_id={$user_id}");
    }

    public static function anno_template_toggle_active($id, $toggle, $echo_temp = true)
    {
        mysql_query("UPDATE proof_set_page_annotation_templates SET active={$toggle} WHERE id={$id}");
        $temp = CardPanelSideAnnotationTemplate::fetch_by_id($id);

        if ($echo_temp)
            echo json_encode($temp);
    }

    public static function anno_category_toggle_active($id, $toggle)
    {
        mysql_query("UPDATE proof_set_page_annotation_categories SET active={$toggle} WHERE id={$id}");

        if ($toggle == 0) {
            mysql_query("UPDATE proof_set_page_annotation_templates SET active={$toggle} WHERE category_id={$id}");
        }

        $cat = CardPanelSideAnnotationCategory::fetch_by_id($id);
        echo json_encode($cat);
    }

    public static function verify_selected_annotations_admin($annos_json, $note_text = '', $return_cps = false)
    {
        $annotations_id_arr = json_decode($annos_json, true);
        $user_id = $_SESSION['Login']['UserID'];
        $edited_card_panel_sides = array();
        $projectToppsCardIds = array();
        $numVerified = 0;
        $numTotal = 0;

        foreach ($annotations_id_arr as $annotation_id) {
            $numTotal++;
            $annotation = CardPanelSideAnnotation::get_annotation($annotation_id);

            if ($annotation->status == 'open') {
                $cps = CardPanelSide::get_card_panel_side($annotation->card_panel_id, $annotation->card_panel_side);

                if ($cps->status === 'P'
                    && $cps->latest_proof_set_page
                    && $cps->latest_proof_set_page['id'] > $annotation->proof_set_page_id) {
                    $annotation->verify($user_id, 1, $note_text);
                    $numVerified++;
                    $cps = CardPanelSide::get_card_panel_side($annotation->card_panel_id, $annotation->card_panel_side);
                    $edited_card_panel_sides[] = $cps;
                    $projectToppsCardIds[$cps->project_code][$cps->topps_card_id] = true;
                }
            }
        }

        foreach ($projectToppsCardIds as $projectCode => $projToppsCardIds) {
            DashCronAPI::queueRefreshesForProjectCards($projectCode, array_keys($projToppsCardIds), 176);
        }

        if ($return_cps) {
            $messages = array();
            $messages[] = "{$numVerified} of {$numTotal} annotations verified.";

            if ($numVerified < $numTotal) {
                $messages[] = "Some annotations could not be verified. Confirm the CPS is out for proof on a new proof set and is not already verified.";
            }

            echo json_encode(
                array(
                    'messages' => $messages,
                    'card_panel_sides' => $edited_card_panel_sides
                )
            );
        }
    }

    public static function get_info_subject_search($project_code, $topps_card_id, $first_name, $last_name)
    {
        $res = mysql_query("SELECT ci.*
                            FROM projects pr
                            INNER JOIN components co ON pr.id = co.project_id
                            INNER JOIN subsets su ON co.id = su.component_id
                            INNER JOIN cards ca ON su.id = ca.subset_id
                            INNER JOIN card_panels cp ON ca.id = cp.card_id
                            INNER JOIN card_subjects cs ON cp.id = cs.card_panel_id
                                                        AND cs.first_name='{$first_name}'
                                                        AND cs.last_name='{$last_name}'
                            INNER JOIN card_images ci ON cs.card_panel_id = ci.card_panel_id
                            WHERE
                                pr.code='{$project_code}'
                                AND ca.active=1
                                AND ca.topps_card_id='{$topps_card_id}'
                            GROUP BY ci.id");

        $data = array(
            'images' => array()
        );

        $card_panel_ids = array();

        while ($row = mysql_fetch_assoc($res)) {
            $data['images'][] = $row;
            $card_panel_ids[$row['card_panel_id']] = true;
        }

        foreach ($card_panel_ids as $card_panel_id => $v) {
            $data['front_cps'] = CardPanelSide::get_card_panel_side($card_panel_id, 'F');
            $data['back_cps'] = CardPanelSide::get_card_panel_side($card_panel_id, 'N');
        }

        echo json_encode($data);
    }

    public static function set_category_on_annotations($subsets_comma, $by, $category_id)
    {
        $annotationsT = new ProofSetPageAnnotations();
        $categoriesT = new ProofSetPageAnnotationCategories();

        $imageRetouchingCat = $categoriesT->fetchByName('Image Retouching');

        $updatedAnnos = array();

        if (!empty($subsets_comma)) {
            $ids_for_annotations = explode(",", $subsets_comma);
            foreach ($ids_for_annotations as $anno_id) {
                if ($annotation = $annotationsT->fetchById($anno_id)) {
                    if ($imageRetouchingCat && $annotation->retouch_vendor) {
                        $currentCategory = $annotation->getCategory();

                        if ($currentCategory && $currentCategory->id == $imageRetouchingCat->id) {
                            $annotation->retouch_vendor = new Zend_Db_Expr('NULL');
                        }
                    }

                    $annotation->category_id = $category_id;
                    $annotation->save();

                    $updatedAnnos[$annotation->id] = $annotation->toArray();
                }
            }
        }

        echo json_encode($updatedAnnos);
    }

    public static function set_master_on_annotations($isMaster, $annotationIds)
    {
        $annotationsT = new ProofSetPageAnnotations();
        $updatedAnnos = array();
        $isMaster = (int)$isMaster;

        foreach ($annotationIds as $anno_id) {
            $anno_id = (int)$anno_id;

            if ($anno_id && $annotation = $annotationsT->fetchById($anno_id)) {
                $annotation->is_master = $isMaster;
                $annotation->save();

                $updatedAnnos[$annotation->id] = $annotation->toArray();
            }
        }

        echo json_encode($updatedAnnos);
    }

    public static function set_do_not_print_on_annotations($subsets_comma)
    {
        $annotationsT = new ProofSetPageAnnotations();
        $updatedAnnos = array();

        if (!empty($subsets_comma)) {
            $ids_for_annotations = explode(",", $subsets_comma);
            foreach ($ids_for_annotations as $anno_id) {
                if ($annotation = $annotationsT->fetchById($anno_id)) {
                    if ($annotation->do_not_print) {
                        $annotation->do_not_print = 0;
                    } else {
                        $annotation->do_not_print = 1;
                    }

                    $annotation->save();
                    $updatedAnnos[$annotation->id] = $annotation->toArray();
                }
            }
        }

        echo json_encode($updatedAnnos);
    }

    public static function set_topps_rejected_starred_query($annotation_id, $user_deleted_query)
    {
        $anno = CardPanelSideAnnotation::get_annotation($annotation_id);
        $anno->set_topps_rejected_starred_query($user_deleted_query);
    }

    public static function stet_annos_in_queue($annos, $user_id)
    {
        $annos = json_decode($annos, true);
        foreach ($annos as $anno_q_id) {
            mysql_query("UPDATE annotation_queue
                         SET
                             is_stetted = 1,
                             user_id = {$user_id}
                         WHERE id={$anno_q_id}");
        }
    }

    public static function delete_annotation_comment($comment_id)
    {
        $commentsT = new ProofSetPageAnnotationComments();
        $result = array();

        if ($comment = $commentsT->fetchById($comment_id)) {
            if ($comment->is_system) {
                $result['error'] = 'System comments cannot be deleted.';
            } else {
                $user_id = (empty($_SESSION['Login']['UserID'])) ? 0 : $_SESSION['Login']['UserID'];
                if ($user_id) {
                    if ($user_id == $comment->user_id) {
                        if ($annotation = $comment->getAnnotation()) {
                            if ($page = $annotation->getPage()) {
                                if ($page->card_panel_id) {
                                    $comment_created_time = strtotime($comment->date_added);
                                    $hasNewVersionBeenPublished = false;

                                    foreach ($page->getAllProofSetPagesForCardPanelId() as $pageForCPS) {
                                        if ($proof_set = $pageForCPS->getProofSet()) {
                                            if (strtotime($proof_set->date_published) > $comment_created_time) {
                                                $hasNewVersionBeenPublished = true;
                                                break;
                                            }
                                        }
                                    }

                                    if ($hasNewVersionBeenPublished) {
                                        $result['error'] = 'A CPS was published for this card after this comment was created. Comment cannot be deleted.';
                                    } else {
                                        $comment->delete();
                                    }
                                } else {
                                    $result['error'] = 'This proof set page does not have a CPS attached. Comment cannot be deleted.';
                                }
                            } else {
                                $result['error'] = 'Could not locate proof set page for comment. Cannot delete.';
                            }
                        } else {
                            $result['error'] = 'Could not locate annotation for comment. Cannot delete.';
                        }
                    } else {
                        $result['error'] = 'Users are only allowed to delete their own comments.';
                    }
                } else {
                    $result['error'] = 'Please log in and try again.';
                }
            }
        } else {
            $result['error'] = 'Comment could not be located.';
        }

        return $result;
    }

    public static function delete_cps_comment($comment_id)
    {
        mysql_query("DELETE FROM card_panel_side_comments WHERE id={$comment_id}");
    }
}

if (isset($_POST)) {
    if (isset($_POST['search_template_str_and_keyword'])) {
        MiscProof::search_template_str_and_keyword($_POST['search_template_str_and_keyword']);
    } else if (isset($_POST['search_template_str'])) {
        MiscProof::search_template_str($_POST['search_template_str']);
    } else if (isset($_POST['search_template_str_keyword'])) {
        MiscProof::search_template_str_keyword($_POST['search_template_str_keyword']);
    } else if (isset($_POST['set_category_on_annotations'])) {
        MiscProof::set_category_on_annotations($_POST['set_category_on_annotations'], $_POST['user_id'], $_POST['selected_category']);
    } else if (isset($_POST['set_is_master_on_annotations'])) {
        MiscProof::set_master_on_annotations($_POST['set_is_master_on_annotations'], $_POST['annotation_ids']);
    } else if (isset($_POST['set_do_not_print'])) {
        MiscProof::set_do_not_print_on_annotations($_POST['set_do_not_print']);
    } else if (isset($_POST['get_info_subject_search'])) {
        MiscProof::get_info_subject_search($_POST['project_code'], $_POST['topps_card_id'], $_POST['first_name'], $_POST['last_name']);
    } else if (isset($_POST['set_topps_rejected_starred_query'])) {
        MiscProof::set_topps_rejected_starred_query($_POST['set_topps_rejected_starred_query'], $_POST['user_deleted_query']);
    } else if (isset($_POST['create_robot_from_cps_list'])) {
        MiscProof::create_instant_ps_from_anno_queue($_POST['create_robot_from_cps_list']);
    } else if (isset($_POST['delete_annotations_from_queue'])) {
        MiscProof::delete_annotations_from_queue(json_decode($_POST['delete_annotations_from_queue'], true));
    } else if (isset($_POST['create_approved_with_corrections_ps'])) {
        MiscProof::create_approved_with_corrections_ps(json_decode($_POST['create_approved_with_corrections_ps'], true), $_POST['cawc_proof_set_id'], $_POST['cawc_note']);
    } else if (isset($_POST['get_in_queue_for_group'])) {
        MiscProof::get_in_queue_for_group($_POST['project_code'], $_POST['card_panel_code'], $_POST['card_panel_side'], $_POST['proofed_by'], $_POST['proofed_by_ident']);
    } else if (isset($_POST['flow_anno_to_last_impo'])) {
        MiscProof::flow_anno_to_last_impo($_POST['project_code'], $_POST['card_panel_code'], $_POST['card_panel_side'], $_POST['topps_card_id'], $_POST['proof_set_id']);
    } else if (isset($_POST['verify_annotation'])) {
        $return_cps = (isset($_POST['return_cps']) && empty($_POST['return_cps'])) ? false : true;
        MiscProof::verify_annotation($_POST['verify_annotation'], $_POST['verified_by'], $_POST['verify'], $return_cps);
    } else if (isset($_POST['add_comment'])) {
        MiscProof::add_comment($_POST['add_comment'], $_POST['user_id'], $_POST['comment_text']);
    } else if (isset($_POST['approved_all_in_ps_with_corx'])) {
        MiscProof::all_in_ps_with_corx($_POST['approved_all_in_ps_with_corx'], $_POST['user_id'], '1');
    } else if (isset($_POST['unapprove_all_in_ps_with_corx'])) {
        MiscProof::all_in_ps_with_corx($_POST['unapprove_all_in_ps_with_corx'], $_POST['user_id'], '0');
    } else if (isset($_POST['add_batch_comment'])) {
        MiscProof::add_batch_comment($_POST['add_batch_comment'], $_POST['user_id'], $_POST['comment_text']);
    } else if (isset($_POST['add_batch_annotations_anno_center'])) {
        MiscProof::add_batch_annotations_anno_center($_POST['add_batch_annotations_anno_center'], $_POST['user_id'], $_POST['annotation_text']);
    } else if (isset($_POST['undo_batch_annotations_anno_center'])) {
        MiscProof::undo_batch_annotations_anno_center($_POST['undo_batch_annotations_anno_center']);
    } else if (isset($_POST['undo_batch_comments_anno_center'])) {
        MiscProof::undo_batch_comments_anno_center($_POST['undo_batch_comments_anno_center']);
    } else if (isset($_POST['undo_batch_stets_anno_center'])) {
        MiscProof::undo_batch_stets_anno_center($_POST['undo_batch_stets_anno_center']);
    } else if (isset($_POST['check_annotations_exist_from_page'])) {
        MiscProof::check_annotations_exist_from_page($_POST['check_annotations_exist_from_page'], true);
    } else if (isset($_POST['add_batch_stet'])) {
        MiscProof::add_batch_stet($_POST['add_batch_stet'], $_POST['user_id'], $_POST['comment_text']);
    } else if (isset($_POST['add_stet'])) {
        $return_verify = (isset($_POST['return_verify']) && !empty($_POST['return_verify'])) ? true : false;
        MiscProof::add_stet($_POST['add_stet'], $_POST['user_id'], $_POST['comment_text'], false, $return_verify);
    } else if (isset($_POST['get_commons_for_proof_sets'])) {
        $cpsCommon = MiscProof::get_commons_for_proof_sets((int)$_POST['subset_id'], mysql_real_escape_string($_POST['panel_code']), mysql_real_escape_string($_POST['panel_side']));
        echo json_encode($cpsCommon);
    } else if (isset($_POST['get_subjects_on_panel_for_prc'])) {
        MiscProof::get_subjects_on_panel_for_prc($_POST['get_subjects_on_panel_for_prc']);
    } else if (isset($_POST['get_anno_templates_from_category'])) {
        MiscProof::get_anno_templates_from_category($_POST['get_anno_templates_from_category']);
    } else if (isset($_POST['get_all_anno_templates'])) {
        MiscProof::get_all_anno_templates();
    } else if (isset($_POST['remove_all_stets_from_anno'])) {
        MiscProof::remove_all_stets_from_anno($_POST['remove_all_stets_from_anno']);
    } else if (isset($_POST['get_globals_for_proof'])) {
        MiscProof::get_globals_for_proof($_POST['get_globals_for_proof']);
    } else if (isset($_POST['get_globals_for_all_proof_rounds'])) {
        MiscProof::get_globals_for_all_proof_rounds(json_decode($_POST['get_globals_for_all_proof_rounds'], true));
    } else if (isset($_POST['delete_global_annotation_instance'])) {
        MiscProof::delete_global_annotation_instance($_POST['delete_global_annotation_instance']);
    } else if (isset($_POST['add_comment_to_global_annotation_instance'])) {
        MiscProof::add_comment_to_global_annotation_instance($_POST['add_comment_to_global_annotation_instance'], $_POST['user_id'], $_POST['comment']);
    } else if (isset($_POST['verify_global_annotation_instance'])) {
        MiscProof::verify_global_annotation_instance($_POST['verify_global_annotation_instance'], $_POST['user_id'], $_POST['verify']);
    } else if (isset($_POST['stet_global_annotation_instance'])) {
        MiscProof::stet_global_annotation_instance($_POST['stet_global_annotation_instance'], $_POST['user_id'], $_POST['note']);
    } else if (isset($_POST['unstet_global_annotation_instance'])) {
        MiscProof::unstet_global_annotation_instance($_POST['unstet_global_annotation_instance']);
    } else if (isset($_POST['notify_imposition_shipped'])) {
        if (!empty($_POST['notify_imposition_shipped'])) {
            MiscProof::notify_imposition_shipped($_POST['notify_imposition_shipped'], $_POST['extra_emails'],
                $_POST['impo_shipped_img'], $_POST['ship_note']);
        }
    } else if (isset($_POST['get_users_to_send_shipped_message_to'])) {
        MiscProof::get_users_to_send_shipped_message_to($_POST['get_users_to_send_shipped_message_to'], true);
    } else if (isset($_POST['add_annotation_category'])) {
        $new_cat = MiscProof::add_annotation_category(json_decode($_POST['add_annotation_category'], true));
        $new_cat->get_templates();
        echo json_encode($new_cat);
    } else if (isset($_POST['add_annotation_template'])) {
        $new_cat = MiscProof::add_annotation_template(json_decode($_POST['add_annotation_template'], true));
        echo json_encode($new_cat);
    } else if (isset($_POST['edit_annotation_template_keyword'])) {
        MiscProof::edit_annotation_template_keyword($_POST['edit_annotation_template_keyword'], $_POST['keyword_num'], $_POST['template_id']);
    } else if (isset($_POST['edit_annotation_category_keyword'])) {
        MiscProof::edit_annotation_category_keyword($_POST['edit_annotation_category_keyword'], $_POST['keyword_num'], $_POST['category_id']);
    } else if (isset($_POST['delete_annotation_template'])) {
        MiscProof::delete_annotation_template($_POST['delete_annotation_template']);
    } else if (isset($_POST['delete_annotation_category'])) {
        MiscProof::delete_annotation_category($_POST['delete_annotation_category']);
    } else if (isset($_POST['edit_annotation_category'])) {
        MiscProof::edit_annotation_category($_POST['edit_annotation_category'], $_POST['name']);
    } else if (isset($_POST['edit_annotation_template'])) {
        MiscProof::edit_annotation_template($_POST['edit_annotation_template'], $_POST['name']);
    } else if (isset($_POST['toggle_templates_prc'])) {
        MiscProof::toggle_templates_prc($_POST['toggle_templates_prc'], $_POST['toggle']);
    } else if (isset($_REQUEST['get_annotations_for_cps'])) {
        $cps = CardPanelSide::get_card_panel_side($_REQUEST['card_panel_id'], $_REQUEST['card_panel_side']);
        echo json_encode($cps);
    } else if (isset($_REQUEST['anno_template_toggle_active'])) {
        MiscProof::anno_template_toggle_active($_REQUEST['anno_template_toggle_active'], $_REQUEST['toggle']);
    } else if (isset($_REQUEST['anno_category_toggle_active'])) {
        MiscProof::anno_category_toggle_active($_REQUEST['anno_category_toggle_active'], $_REQUEST['toggle']);
    } else if (isset($_REQUEST['verify_selected_annotations_admin'])) {
        $note_text = (isset($_REQUEST['note_text'])) ? $_REQUEST['note_text'] : '';
        $from_ac = (isset($_REQUEST['from_ac'])) ? true : false;

        MiscProof::verify_selected_annotations_admin($_REQUEST['verify_selected_annotations_admin'], $note_text, $from_ac);
    } else if (isset($_REQUEST['send_retouch_email_after_ps_return'])) {
        MiscProof::send_retouch_email_after_ps_return($_REQUEST['send_retouch_email_after_ps_return']);
    } else if (isset($_REQUEST['stet_annos_in_queue'])) {
        MiscProof::stet_annos_in_queue($_REQUEST['stet_annos_in_queue'], $_REQUEST['user_id']);
    } else if (isset($_REQUEST['delete_annotation_comment'])) {
        echo json_encode(MiscProof::delete_annotation_comment($_REQUEST['delete_annotation_comment']));
    } else if (isset($_REQUEST['delete_cps_comment'])) {
        echo json_encode(MiscProof::delete_cps_comment($_REQUEST['delete_cps_comment']));
    }
}
