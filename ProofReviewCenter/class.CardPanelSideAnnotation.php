<?php

if (defined('CLI') && CLI)
    require_once(PATH_APPLICATION_BASE . 'includes\\config.inc.php');
else
    require_once('../includes/config.inc.php');

require_once('class.CardPanelSideAnnotationComment.php');
require_once('class.CardPanelSideAnnotationStetNote.php');
require_once('class.CardPanelSideAnnotationCategory.php');
require_once('class.CardPanelSideAnnotationTemplate.php');
require_once('class.CardPanelSideAnnotationEvent.php');
require_once(PATH_APPLICATION_BASE . 'includes\\class.Vendors.php');
require_once(PATH_APPLICATION_BASE . 'includes\\class.DashCronAPI.php');

class CardPanelSideAnnotation
{

    public static $required_anno_columns = " pspa.annotation, pspa.proof_set_page_id, pspa.card_panel_id, pspa.card_panel_side,
        pspa.card_subject_id, pspa.category_id, pspa.template_id, pspa.updated_by, pspa.addressed_date, pspa.starred_to, pspa.starred_resolved, pspa.dt_updated, pspa.dt_added, pspa.flow_log,
        pspa.is_addressed, pspa.is_verified, pspa.is_stetted, pspa.is_ok_with_corx, pspa.ok_with_corx_by, pspa.is_corrected, pspa.is_starred, pspa.force_close, pspa.global_annotation_id,
        pspa.is_system, pspa.retouch_vendor, pspa.do_not_print, pspa.is_master, pspa.is_licensor, pspa.root_cause_id, pspa.explanation ";

    public $id;
    public $annotation;
    public $annotation_with_details;
    public $card_panel_id;
    public $card_panel_side;
    public $card_subject_id;
    public $proof_set_page_id;
    public $updated_by;
    public $updated_by_str;
    public $updated_by_username_str;
    public $addressed_date;
    public $addressed_date_disp = '';
    public $starred_to;
    public $starred_resolved;
    public $dt_updated;
    public $dt_added;
    public $dt_added_str;
    public $flow_log;
    public $force_close;
    public $category_id;
    public $is_master;
    public $is_licensor;
    public $root_cause_id;
    public $explanation;
    public $template_id;
    public $is_system;
    public $do_not_print;

    public $stet_added_by_company = 'rex'; // topps stets behave differently in UI

    public $category = null;
    public $template = null;
    public $retouch_vendor;
    public $retouch_vendor_obj = null;
    public $global_annotation_id = null;

    public $has_subject_link = false;
    public $card_subject = array();

    // status variables
    // these variables have a direct impact on the status of an annotation

    // we have 3 status tiers
    // tier 1 - open or closed
    // tier 2 is the reason for tier 1
    // tier 2 - verified, stet, corx, corrected etc..
    // tier 3 is the reason for tier 2
    // tier 3 - queued, starred, on hold etc...

    public $status;
    public $status_t2;
    public $status_t3;

    public $is_addressed;
    public $is_verified;
    public $is_stetted;
    public $is_ok_with_corx;
    public $ok_with_corx_by = 0;
    public $ok_with_corx_by_user = array();
    public $is_corrected;
    public $is_starred;
    // end status variables

    public $subset_name;

    public $comments = array();
    public $stet_notes = array();

    public $has_comments = false;
    public $has_non_system_comments = false;
    public $quick_cps_details = array();

    public $can_verify_from_all_views = false;

    public $template_event_maps = array();
    public $category_event_maps = array();

    protected static $vendors_table = null;

    public function __construct($anno_arr, $loadComments = true)
    {
        foreach ($anno_arr as $k => $v) {
            if ($k == 'topps_card_id' || $k == 'panel_code'
                || $k == 'psp_version' || $k == 'proof_version') {
                $this->quick_cps_details[$k] = $v;
            } else {
                if (property_exists($this, "{$k}")) {
                    $this->{$k} = $v;
                }
            }
        }

        $this->is_addressed = (empty($this->is_addressed)) ? false : true;
        $this->is_ok_with_corx = (empty($this->is_ok_with_corx)) ? false : true;
        $this->is_corrected = (empty($this->is_corrected)) ? false : true;
        $this->is_stetted = (empty($this->is_stetted)) ? false : true;
        $this->is_starred = (empty($this->is_starred)) ? false : true;
        $this->is_verified = (empty($this->is_verified)) ? false : true;
        $this->force_close = (empty($this->force_close)) ? false : true;
        $this->is_system = (empty($this->is_system)) ? false : true;

        if (!empty($this->category_id))
            $this->category = CardPanelSideAnnotationCategory::fetch_by_id($this->category_id, true);

        if (!empty($this->template_id))
            $this->template = CardPanelSideAnnotationTemplate::fetch_by_id($this->template_id);

        if (!empty($this->retouch_vendor)) {
            if (!self::$vendors_table) self::$vendors_table = new Vendors();
            $this->retouch_vendor_obj = self::$vendors_table->fetchById($this->retouch_vendor, true);
        }

        $this->dt_added_str = date("m-d-Y", strtotime($this->dt_added));

        if ($this->dt_added_str == '12-31-1969')
            $this->dt_added_str = date("m-d-Y", strtotime($this->dt_updated));

        if (empty($this->updated_by_str)) $this->updated_by_str = 'System';

        if ($this->is_ok_with_corx) $apprv_w_corx = "<span class=\"notifier\">Corx</span>";
        else $apprv_w_corx = "";

        if ($this->is_addressed) {
            $addressed = "<span class=\"notifier\">Addressed</span>";
            $this->addressed_date_disp = date("n/j/y g:iA", strtotime($this->addressed_date));
        } else {
            $addressed = "";
        }

        if ($this->is_verified) {
            $verified = "<span class=\"notifier\">Verified ({$this->addressed_date_disp})</span>";
            $verifid_check = "checked='checked'";
        } else {
            $verified = "";
            $verifid_check = "";
        }

        if ($this->is_stetted) $stetted = "<span class=\"notifier\">Stetted</span>";
        else $stetted = "";

        if ($this->is_corrected) $corrected = "<span class=\"notifier\">Corrected</span>";
        else $corrected = "";

        if ($this->is_starred) $starred = "<span class=\"notifier\">Starred</span>";
        else $starred = "";

        if (isset($_SESSION) && isset($_SESSION['Login']) && $_SESSION['Login']['UserID'] == 113) {
            $this->can_verify_from_all_views = true;
            $verify_from_current_view = "<input title='Verification box' type='checkbox' class='anno_verification' {$verifid_check} />";
        } else {
            $verify_from_current_view = "";
        }

        $anno_prefix = "";
        $anno_ext = "";
        $anno_template_prefix = '';

        if ($this->is_ok_with_corx) {
            $anno_prefix .= "*";
            $anno_ext .= "* Approved with corrections";
        }

        $this->get_subject();

        if ($this->has_subject_link) {
            $anno_subject_str = "Subject {$this->card_subject['subject_number']} - {$this->card_subject['first_name']} {$this->card_subject['last_name']}";
        } else {
            $anno_subject_str = '';
        }

        if ($this->category && $this->category->name != 'Normal') {
            $anno_category_str = $this->category->name;

            if (!empty($this->category->full_path_name)) {
                $anno_category_str = $this->category->full_path_name;
            }
        } else {
            $anno_category_str = '';
        }

        if ($this->retouch_vendor_obj)
            $anno_retouch_vendor_str = $this->retouch_vendor_obj->company . ': ';
        else
            $anno_retouch_vendor_str = '';

        $anno_pure = trim($this->annotation);

        if ($this->template && !empty($this->template->name) && $this->template->name != $anno_pure)
            $anno_template_prefix = "{$this->template->name}: ";

        if ($this->is_system) {
            if (!empty($this->updated_by_str)) {
                $anno_pure .= " [{$this->updated_by_str}]";
            }
            $this->updated_by_str = 'System';
        }

        //DEV
        $images_pu = explode(" ", strpbrk(trim($this->annotation), '123456789'));
        $images_pu = $images_pu[0];

        if(strpos($images_pu, '/') != false) {
            $images_pu = '';
        }elseif($anno_category_str == '') {
            $images_pu = '';
        }
        //DEV1   

        if($this->is_corrected){
            $is_corrected = 'txt_green';
            $fa_corrected = 'fa-check';
        }else{            
            $is_corrected = 'txt_red';
            $fa_corrected = 'fa-square';
        }

        $annoCatExtra = ($anno_category_str === 'MASTER REVISION:') ? 'cat_disp_red' : '';
        $master = ($this->is_master) ? "<span class=\"is_master_anno\">MASTER</span> " : '';
        $licensor = ($this->is_licensor) ? "<span class=\"is_licensor_anno\">LICENSOR</span> " : '';

        $this->annotation_with_details = "{$verify_from_current_view}<span class=\"anno_dt_added\">" . $this->dt_added_str . "</span> <span class=\"anno_updated_by\">" . $this->updated_by_str . "</span> {$master}{$licensor}<span class=\"anno_category {$annoCatExtra}\">" . $anno_category_str . "</span> <span class=\"anno_card_subject\">" . $anno_subject_str . "</span> <span class=\"annotation_txt\">{$anno_retouch_vendor_str}{$anno_template_prefix}{$anno_prefix}" . $anno_pure . "{$anno_ext}</span><span class=\"image_pu_name\" style='display:none'>{$images_pu}</span><span class=\"corrected_round {$is_corrected}\" id=\"round_{$this->id}\"  onclick=\"CorrectedRound('{$this->id}', 'proof_set_page_annotations')\" style=\"margin-left: 5px;\"><i class=\"fa {$fa_corrected}\" aria-hidden=\"true\"></i></span><span class=\"anno_notifiers\">{$apprv_w_corx} {$addressed} {$verified} {$stetted} {$corrected} {$starred}</span>";

        $this->get_status();

        if ($loadComments) {
            $this->get_comments();
            $this->get_stet_notes();

            if (count($this->comments) > 0)
                $this->has_comments = true;
        }
    }

    public function get_subject()
    {
        if (!empty($this->card_subject_id)) {
            $res = mysql_query("SELECT * FROM card_subjects WHERE id={$this->card_subject_id}");
            if (mysql_num_rows($res)) {
                $this->has_subject_link = true;
                $this->card_subject = mysql_fetch_assoc($res);
            }
        }
    }

    public function get_subset()
    {
        $subset = null;

        if (!empty($this->card_panel_id)) {
            $res = mysql_query("SELECT subsets.id, subsets.name 
                                        FROM card_panels 
                                        INNER JOIN subset_panels ON card_panels.subset_panel_id = subset_panels.id
                                        INNER JOIN subsets ON subset_panels.subset_id = subsets.id
                                        WHERE card_panels.id={$this->card_panel_id}");

            if (mysql_num_rows($res)) {
                $subset = mysql_fetch_assoc($res);
            }
        }

        return $subset;
    }

    public function get_and_infer_subject($infer_only_on_single_subject = false)
    {
        if ($this->has_subject_link)
            return $this->card_subject;

        $res = mysql_query("SELECT * FROM card_subjects
                            WHERE card_panel_id={$this->card_panel_id}
                            ORDER BY subject_number ASC");

        if ($infer_only_on_single_subject && mysql_num_rows($res) > 1)
            return null;

        return mysql_fetch_assoc($res);
    }

    public function get_and_infer_image($infer_only_on_single_image = false)
    {
        $images_res = mysql_query("SELECT * FROM card_images
                                   WHERE card_panel_id={$this->card_panel_id}
                                   ORDER BY image_position ASC");

        if ($infer_only_on_single_image && mysql_num_rows($images_res) > 1)
            return null;

        return mysql_fetch_assoc($images_res);
    }

    protected function get_status()
    {
        if ($this->force_close) {
            $this->status = 'closed';
        } else if ($this->is_verified || $this->is_stetted) {
            $this->status = 'closed';
        } else if ($this->is_ok_with_corx && $this->is_addressed) {
            $this->status = 'closed';
        } else {
            $this->status = 'open';
        }
    }

    public function get_verify_prc_span($show_checkbox = true)
    {

        $extra_info = "";
        $extra_info_ex = "";
        $chk_text = 'Click to verify annotation was corrected';
        $anno_dis_chk = "";
        $stet_button = "";

        if ($this->is_verified) {
            $anno_verified_class = 'verified';
            $anno_checkbox_chk = " checked='checked' ";
        } else {
            $anno_verified_class = 'notverified';
            $anno_checkbox_chk = "";
        }

        if ($this->is_stetted) {
            $anno_dis_chk = " disabled='disabled' ";
            $anno_verified_class = 'verified';
            $extra_info .= "STET";
            $chk_text = 'Annotation has been STET and CLOSED. It cannot be verified.';

            if (isset($this->stet_notes[0])) {
                $extra_info_ex .= "<span class='stetted_extra'>STET by " . $this->stet_notes[0]->updated_by_str . "</span>";
            } else {
                $extra_info_ex .= "<span class='stetted_extra'>STET</span>";
            }
        } else if ($this->is_ok_with_corx && $this->is_addressed) {
            if (empty($this->ok_with_corx_by_user)) {
                $res_ok_user = mysql_query("SELECT * FROM users WHERE id={$this->ok_with_corx_by}");
                if (mysql_num_rows($res_ok_user)) {
                    $this->ok_with_corx_by_user = mysql_fetch_assoc($res_ok_user);
                    $extra_info_ex .= "OK Corx by " . $this->ok_with_corx_by_user['username'];
                } else {
                    $extra_info_ex .= "OK Corx";
                }
            } else {
                $extra_info_ex .= "OK Corx by " . $this->ok_with_corx_by_user['username'];
            }

            $chk_text = 'Annotation has been Approved With Corrections. Check to verify.';
        }

        if ($show_checkbox)
            $checker = "<input type='checkbox' {$anno_dis_chk} {$anno_checkbox_chk} class='verify_anno' title='{$chk_text}' />";
        else
            $checker = "";

        $coms = "";
        if ($this->has_non_system_comments)
            $fade = '';
        else
            $fade = 'faded_comment_thread_box';

        if ($this->has_comments) {
            foreach ($this->comments as $com) {
                $coms .= "<span class='notesDiv'><span style='color: #666;'>Per {$com->user_nm_str}: {$com->comment}</span></span>";
            }
            $com_title = count($this->comments) . " comments. Click to show.";
        } else {
            $com_title = "Add comment to this annotation.";
        }

        if (!$this->is_stetted)
            $stet_button = "<a href='javascript:;' title='Add STET' class='topps_stet_button from_prc_verify_span'><img src='../images/paper_x.png' /></a>";

        if (!empty($this->global_annotation_id))
            $global_class = " annofromglobal_{$this->global_annotation_id} anno_from_global";
        else
            $global_class = '';

        return "<span class='{$anno_verified_class} {$extra_info}{$global_class}' id='verifyannoid_{$this->id}'>{$checker} <img class='popup_comment_thread {$fade}' title='{$com_title}' src='../images/comment.png'/> {$stet_button} {$this->annotation_with_details} {$extra_info_ex} <br/> <span class='notes_comments_wrapper'>{$coms}</span></span>";
    }

    public function set_topps_rejected_starred_query($user_deleted_query = 0)
    {
        if ($this->is_starred) {
            $this->annotation = "Starred Query: {$this->starred_to} - {$this->annotation}";
            $anno = mysql_real_escape_string($this->annotation);

            mysql_query("UPDATE proof_set_page_annotations
                         SET
                             is_starred=0,
                             starred_to=NULL,
                             starred_resolved=0,
                             annotation='{$anno}'
                         WHERE id={$this->id}");

            $this->is_starred = 0;
            $this->starred_to = null;
            $this->starred_resolved = 0;

            $this->stet($user_deleted_query, 'Topps rejected starred query');
        }
    }

    public function stet($user_id, $note)
    {
        $this->is_stetted = true;
        $this->stet_notes[] = CardPanelSideAnnotationStetNote::create($this->id, $user_id, $note);
        $cps = CardPanelSide::get_card_panel_side($this->card_panel_id, $this->card_panel_side, false);
        DashCronAPI::queueRefreshesForProjectCards($cps->project_code, array($cps->topps_card_id), 240);
    }

    public function stet_remove()
    {
        $this->is_stetted = false;
        mysql_query("DELETE FROM proof_set_page_annotation_notes WHERE annotation_id='{$this->id}'");
        mysql_query("UPDATE proof_set_page_annotations SET is_stetted=0 WHERE id={$this->id}");
    }

    public function get_stet_notes()
    {
        $res = CardPanelSideAnnotationStetNote::get_stet_note_query($this->id, 'annotation_id');
        while ($row = mysql_fetch_assoc($res)) {
            $this->stet_notes[] = new CardPanelSideAnnotationStetNote($row);
        }

        if (isset($this->stet_notes[0]))
            $this->stet_added_by_company = $this->stet_notes[0]->added_by_company;
    }

    /**
     * @param $global_id
     * @return CardPanelSideAnnotation[]
     */
    public static function get_all_annotations_by_global($global_id)
    {
        $res = mysql_query("SELECT
                                pspa.id,
                                " . self::$required_anno_columns . ",
                                CONCAT(u_.first_name, ' ', u_.last_name) AS updated_by_str
                            FROM proof_set_page_annotations pspa
                            LEFT JOIN users u_ ON pspa.updated_by = u_.id
                            WHERE
                                pspa.global_annotation_id={$global_id}");

        $annos = array();
        while ($row = mysql_fetch_assoc($res)) {
            $annos[] = new CardPanelSideAnnotation($row);
        }

        return $annos;
    }

    public function verify($by, $verify, $note_text = '')
    {
        $verify = trim($verify);
        $by = trim($by);

        mysql_query("UPDATE proof_set_page_annotations
                     SET
                        is_verified={$verify},
                        verified_by={$by},
                        verified_note_text='{$note_text}',
                        is_addressed={$verify},
                        addressed_date=NOW()
                     WHERE id={$this->id}");

        $resu = mysql_query("SELECT CONCAT(first_name, ' ', last_name) AS nm FROM users WHERE id={$by}");
        $u = mysql_fetch_assoc($resu);

        if ($verify == 1)
            $com_str = "Closed and verified annotation by {$u['nm']}.";
        else
            $com_str = "Reopened annotation by {$u['nm']}.";

        if (!empty($note_text))
            $com_str .= ' ' . $note_text;

        mysql_query("INSERT INTO proof_set_page_annotation_comments SET annotation_id={$this->id}, user_id={$by}, is_system=1, comment='{$com_str}'");
    }

    public function get_comments()
    {
        $res = mysql_query("SELECT " . CardPanelSideAnnotationComment::$to_select . "
                            FROM proof_set_page_annotation_comments pspc
                            INNER JOIN users u_ ON pspc.user_id = u_.id
                            WHERE pspc.annotation_id={$this->id} ");
        while ($row = mysql_fetch_assoc($res)) {
            $comm = new CardPanelSideAnnotationComment($row);
            $this->comments[] = $comm;
            if (!$comm->is_system)
                $this->has_non_system_comments = true;
        }
    }

    public static function get_annotation($id)
    {
        $res = mysql_query("SELECT
                                pspa.id,
                                " . self::$required_anno_columns . ",
                                CONCAT(u_.first_name, ' ', u_.last_name) AS updated_by_str
                            FROM proof_set_page_annotations pspa
                            LEFT JOIN users u_ ON pspa.updated_by = u_.id
                            WHERE
                                pspa.id={$id}");

        return new CardPanelSideAnnotation(mysql_fetch_assoc($res));
    }

    /**
     * @param $arr_
     * @return CardPanelSideAnnotation[]
     */
    public static function get_annotations_from_json_array($arr_)
    {
        $arr = json_decode($arr_, true);

        if (count($arr) == 0) {
            return array();
        }

        $ids = implode(",", $arr);

        $res = mysql_query("SELECT
                                pspa.id,
                                su.name AS subset_name,
                                " . self::$required_anno_columns . ",
                                CONCAT(u_.first_name, ' ', u_.last_name) AS updated_by_str,
                                u_.username AS updated_by_username_str
                            FROM proof_set_page_annotations pspa
                            INNER JOIN proof_set_pages psp ON pspa.proof_set_page_id = psp.id
                            LEFT JOIN card_panels cp ON psp.card_panel_id = cp.id
                            LEFT JOIN subset_panels sp ON cp.subset_panel_id = sp.id
                            LEFT JOIN subsets su ON sp.subset_id = su.id
                            LEFT JOIN users u_ ON pspa.updated_by = u_.id
                            WHERE
                                pspa.id IN ({$ids})
                            ORDER BY 
                                su.name, psp.topps_card_id");

        $annos = array();

        while ($row = mysql_fetch_assoc($res)) {
            $annos[] = new CardPanelSideAnnotation($row);
        }

        return $annos;
    }

    public static function quick_edit_annotation_text($id, $new_text, $new_owner_id)
    {
        $new_text = mysql_real_escape_string($new_text);

        mysql_query("UPDATE proof_set_page_annotations
                     SET
                        annotation='{$new_text}',
                        updated_by={$new_owner_id}
                     WHERE id={$id}");

        return self::get_annotation($id);
    }

    public function fetch_events()
    {
        if ($this->template_id)
            $this->template_event_maps = CardPanelSideAnnotationEventMap::fetch_maps($this->template_id, 'template');

        if ($this->category_id)
            $this->category_event_maps = CardPanelSideAnnotationEventMap::fetch_maps($this->category_id, 'category');
    }
}

if (isset($_POST)) {
    if (isset($_POST['get_annotation'])) {
        $anno = CardPanelSideAnnotation::get_annotation($_POST['get_annotation']);
        echo json_encode($anno);
    } else if (isset($_POST['quick_edit_annotation_text'])) {
        $anno = CardPanelSideAnnotation::quick_edit_annotation_text($_POST['quick_edit_annotation_text'], $_POST['new_anno_text'], $_POST['new_owner_id']);
        echo json_encode($anno);
    }
}

?>
