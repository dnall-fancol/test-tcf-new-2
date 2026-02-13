<?php

require_once('../includes/config.inc.php');
require_once('../includes/class.ProofSets.php');
require_once('../includes/class.ProductionLocks.php');
require_once('../ProofReviewCenter/class.ProofReview.php');
require_once('../ProofReviewCenter/class.AnnotationEntries.php');
require_once('../ProofReviewCenter/class.LicensorEntries.php');
require_once('../ProofReviewCenter/class.ApprovalEntries.php');
require_once('../ProofReviewCenter/class.MiscProof.php');
require_once('../ProofReviewCenter/class.CardPanelSide.php');
require_once('../includes/function.NoResponseCurlRequest.php');
require_once('../api/dashCrons.php');
require_once('Zend/Mail.php');
require_once('Zend/Mail/Transport/Smtp.php');

class AnnotationFlow {
    protected $is_licensor;
    public $from_licensor_return = false;
    protected $is_instant = false;
    protected $do_now = false;
    protected $project_code = '';
    protected $project = array();
    protected $user_type_matters = false;
    protected $user_type = '';
    protected $user_is_coordinator = false;
    protected $username = '';
    protected $proof_set;
    protected $proofing_group_info = Array();
    protected $proofing_group_info_pending = Array();
    protected $proofing_group_info_version = Array();
    protected $cps_info = Array();
    protected $user_id = 0;
    protected $date_formatted;
    protected $parsed_proof_has_last_on_impo_cps = false;
    protected $forked_result_no_pages = false;

    protected $queued_robot_proof_sets = Array();
    protected $queued_approval_override_proof_sets = Array();
    protected $results_of_annotations = Array();
    protected $results_of_annotations_sorted_reason = Array();

    protected $user_force_to_queue = false;
    public $from_subset_anno = false;

    protected static $proofSetsTable = null;
    protected $processed_as_queued = array();

    public $change_effects_rex = false;
    protected $subsets_in_request = array();
    protected $topps_card_ids_in_request = array();

    public $group_cps_cache = array();
    public $force_coordinator_stick = false;
    public $is_system = 0;

    public function __construct($proof_set_id, $is_instant_entry = false, $user_force_to_queue = false,
                                $from_licensor_return = false, $from_subset_anno = false,
                                $current_user_id_ = null, $force_approvals_for_approved = false,
                                $user_is_coordinator = false) {

        $this->date_formatted = date("m-d");
        $this->user_force_to_queue = $user_force_to_queue;
        $this->from_licensor_return = $from_licensor_return;
        $this->user_is_coordinator = $user_is_coordinator;
        if($is_instant_entry && !$user_force_to_queue) {
            $this->do_now = true;
        }

        if(empty(self::$proofSetsTable)) {
            self::$proofSetsTable = new ProofSets();
        }

        if($current_user_id_) {
            $this->user_id = $current_user_id_;
        } else {
            @session_start();
            $this->user_id = (isset($_SESSION['Login']['UserID'])) ? $_SESSION['Login']['UserID'] : 0;
        }

        $this->from_subset_anno = $from_subset_anno;

        if(isset($GLOBALS['from_system_flow']) && $GLOBALS['from_system_flow'])
            $this->is_system = 1;

        if($this->user_id != 0) {
            $userRes1 = mysql_query("SELECT company, username FROM users WHERE id='{$this->user_id}'");
            $userRow1 = mysql_fetch_assoc($userRes1);
            $this->username = $userRow1['username'];
            if(stripos($userRow1['company'], 'Topps') !== false || stripos($userRow1['company'], 'Fanatic') !== false) {
                $this->user_type = 'topps';
            } else if(stripos($userRow1['company'], 'Rex') !== false) {
                $this->user_type = 'rex';
            }
        } else if(isset($GLOBALS["user_submitting"]) && is_array($GLOBALS["user_submitting"]) && isset($GLOBALS["user_submitting"]['id']) && !empty($GLOBALS["user_submitting"]['id'])) {
            $this->username = $GLOBALS["user_submitting"]['username'];
            $this->user_id = $GLOBALS["user_submitting"]['id'];
            if(stripos($GLOBALS["user_submitting"]['company'], 'Topps') !== false || stripos($GLOBALS["user_submitting"]['company'], 'Fanatic') !== false) {
                $this->user_type = 'topps';
            } else if(stripos($GLOBALS["user_submitting"]['company'], 'Rex') !== false) {
                $this->user_type = 'rex';
            }
        }

        if($is_instant_entry) {
            $this->proof_set['pages'] = $proof_set_id;
            $this->is_instant = true;
            $this->user_type_matters = true;

            if($force_approvals_for_approved) {
                $this->user_type = 'topps';
                $this->user_is_coordinator = false;
                $this->force_coordinator_stick = true;
            }

            $this->force_gc();
            $this->flow_annotations();
        } else {
            $this->get_full_proof($proof_set_id);
            if($this->forked_result_no_pages) return;
        }

        $json_res = json_encode($this->results_of_annotations);

        if($is_instant_entry)
            echo $json_res;

        mysql_query("INSERT INTO annotation_flows SET user_id='{$this->user_id}', confirmation_message='{$json_res}'");

        $message  = "<html><head></head><body>";

        $addedEmails = array();

        if($from_licensor_return) {
            $addProofSetCreatorEmail = true;

            if ($this->proof_set
                && is_array($this->proof_set)
                && isset($this->proof_set['pages'])
                && count($this->proof_set['pages'])) {
                $numAnnos = 0;
                $numAnnosStet = 0;

                foreach($this->proof_set['pages'] as $page) {
                    foreach ($page['annotations'] as $annoKey_ => $annotation) {
                        $numAnnos++;

                        if ($this->is_page_stetted($page, $annoKey_)) {
                            $numAnnosStet++;
                        }
                    }
                }

                if (!$numAnnos || $numAnnos <= $numAnnosStet) {
                    $addProofSetCreatorEmail = false;
                }
            }

            if ($addProofSetCreatorEmail) {
                $licensor_by_name = 'System';

                $res_get_usr = mysql_query("SELECT u.username, u.first_name, u.last_name, u.email
                                        FROM proof_sets ps
                                        LEFT JOIN users u ON ps.created_by = u.id
                                        WHERE ps.id={$proof_set_id}");

                $ps_info = mysql_fetch_assoc($res_get_usr);

                if($ps_info) {
                    if(!empty($ps_info['username'])) {
                        $f_initial = substr($ps_info['first_name'], 0, 1);
                        $licensor_by_name = "{$f_initial}. {$ps_info['last_name']}";

                        $addedEmails[$ps_info['email']] = $licensor_by_name;
                    }
                }
            }
        }

        if($is_instant_entry && $force_approvals_for_approved) {
            $user_disp_email = 'System';
        } else {
            $res_get_full_nm = mysql_query("SELECT first_name, last_name, TRIM(CONCAT(first_name, ' ', last_name)) AS full_name FROM users WHERE username='{$this->username}'");
            $row_get_full_nm = mysql_fetch_assoc($res_get_full_nm);
            if($row_get_full_nm && !empty($row_get_full_nm['full_name'])) {
                $f_initial = substr($row_get_full_nm['first_name'], 0, 1);
                $user_disp_email = "{$f_initial}. {$row_get_full_nm['last_name']}";
            } else if(empty($this->username)) {
                $user_disp_email = 'System';
            } else {
                $user_disp_email = $this->username;
            }
        }

        if($is_instant_entry)
            $message .= "{$user_disp_email} has submitted instant annotations. Below is a log of what happened to the card panel sides.<br><br>";
        else if($from_licensor_return)
            $message .= "{$user_disp_email} has authorized the processing of annotations submitted by {$licensor_by_name}.<br><br>";
        else
            $message .= "{$user_disp_email} has submitted annotations. Below is a log of what happened to the card panel sides.<br><br>";

        if(!empty($this->results_of_annotations_sorted_reason)) {
            ksort($this->results_of_annotations_sorted_reason);

            foreach($this->results_of_annotations_sorted_reason as $anno_result_key => $anno_result) {
                $message .= "<b>{$anno_result_key}</b> <br/>";
                ksort($anno_result);

                foreach($anno_result as $unq_card_info => $anno_result_arr) {
                    $message .= "{$unq_card_info} <br/>";
                }
                $message .= "<br/>";
            }
        } else {
            foreach($this->results_of_annotations as $anno_result) {
                $message .= "{$anno_result} <br/>";
            }
        }

        $message .= "</body></html>";

        if (TCF_APP_ENV === 'PROD' && $this->change_effects_rex) {
            $addedEmails['vsita@collectfanatics.com'] = 'Vince Sita';
            $res = mysql_query("SELECT u.* FROM projects p INNER JOIN users u ON p.production_coordinator = u.id WHERE p.code='{$this->project_code}'");

            if (mysql_num_rows($res)) {
                $obj = mysql_fetch_object($res);

                if ($obj && $obj->email) {
                    $name = trim($obj->first_name . " " . $obj->last_name);

                    if (empty($name)) {
                        $name = $obj->email;
                    }

                    $addedEmails[$obj->email] = $name;
                }
            }
        }

        if(count($addedEmails)) {
            $transport = new Zend_Mail_Transport_Smtp('192.168.14.244');
            Zend_Mail::setDefaultTransport($transport);
            $mail = new Zend_Mail();

            foreach($addedEmails as $em => $nm) {
                $mail->addTo($em, $nm);
            }

            $mail->setFrom("noreply@rex3.com", "TCF");

            if($is_instant_entry)
                $mail->setSubject("Instant annotations added {$this->project_code}");
            else
                $mail->setSubject("Annotations added {$this->project_code}");

            $mail->setBodyHtml($message);

            try {
                $mail->send();
            } catch (Exception $e) {
                error_log($e);
                $notT = new Notifications();
                $notT->createFromZendMail($mail);
            }
        }

        DashCronAPI::queueRefreshesForProjectCards($this->project_code, array_keys($this->topps_card_ids_in_request), 170);
    }

    public static function return_licensor($proof_set_id) {
        $anno_flow = new AnnotationFlow($proof_set_id, false, false, true);
    }

    protected function get_full_proof($proof_set_id) {
        $joinCards = '';

        if ($this->from_licensor_return === true) {
            $joinCards .= " INNER JOIN card_panels cp ON cp.id = psp.card_panel_id ";
            $joinCards .= " INNER JOIN cards ca ON ca.id = cp.card_id AND ca.active = 1 ";
        }

        $res = mysql_query("SELECT
                                ps.id AS proof_set_id,
                                ps.file_name,
                                ps.licensor_num,
                                psp.project_code,
                                psp.topps_card_id,
                                psp.card_panel_code,
                                psp.card_panel_side,
                                psp.card_panel_id,
                                pspa.annotation,
                                psp.version,
                                psp.status,
                                pspa.id AS annotation_id_,
                                pspa.updated_by AS anno_by,
                                pspa.category_id,
                                pspa.is_master,
                                pspa.is_licensor,
                                pspa.root_cause_id,
                                pspa.explanation
                            FROM proof_sets ps
                            INNER JOIN proof_set_pages psp ON psp.proof_set_id = ps.id
                            INNER JOIN proof_set_page_annotations pspa ON pspa.proof_set_page_id = psp.id
                            {$joinCards}
                            WHERE
                                ps.id='{$proof_set_id}'
                                AND ps.has_flowed='0'
                            ORDER BY psp.topps_card_id, psp.card_panel_code, psp.card_panel_side");

        if(mysql_num_rows($res) == 0)
            return $this;

        $this->parse_proof($res);

        if($this->parsed_proof_has_last_on_impo_cps) {
            // if some of the CPS in this approval override / licensor were last shown on an impo, they need to be
            // submitted as imposition annotations instead of subset / board annotations
            // we take them out of this array and put them into another for separate processing
            $imposition_process = $this->proof_set;
            $imposition_process['pages'] = array();
            $project_code = null;
            foreach($this->proof_set['pages'] as $unq_cps_str => $cps_arr) {
                if(!empty($cps_arr['main_page_info']['imposition_id'])) {
                    // this cps was last shown on an imposition
                    $imposition_process['pages'][$unq_cps_str] = $cps_arr; // put it into the impo pages array
                    unset($this->proof_set['pages'][$unq_cps_str]); // remove it from the subset / board array
                    if(!empty($cps_arr['project_code']))
                        $project_code = $cps_arr['project_code'];
                }
            }
            if(!empty($project_code)) {
                $proj_res = mysql_query("SELECT id FROM projects WHERE code = '{$project_code}'");
                $proj_row = mysql_fetch_assoc($proj_res);
                if($proj_row) {
                    $entry__ = new ImposedEntries($proj_row['id'], $imposition_process['pages'], 'AO/Licensor Ret Impo CPS Found', false, true, true, $this->from_licensor_return);
                }
            }
        }
        $this->flow_annotations();
    }

    protected function parse_proof($res) {
        $i = 0;
        while($row = mysql_fetch_assoc($res)) {
            if($i === 0) {
                $this->proof_set['id'] = $row['proof_set_id'];
                $this->proof_set['file_name'] = $row['file_name'];
                $this->proof_set['licensor_num'] = $row['licensor_num'];
                $this->proof_set['pages'] = Array();
            }

            $unique_cps_str = "{$row['topps_card_id']}-{$row['card_panel_code']}-{$row['card_panel_side']}";

            if(!array_key_exists($unique_cps_str, $this->proof_set['pages'])) {
                $this->proof_set['pages'][$unique_cps_str]['project_code'] = $row['project_code'];
                $this->proof_set['pages'][$unique_cps_str]['topps_card_id'] = $row['topps_card_id'];
                $this->proof_set['pages'][$unique_cps_str]['card_panel_code'] = $row['card_panel_code'];
                $this->proof_set['pages'][$unique_cps_str]['card_panel_side'] = $row['card_panel_side'];
                $this->proof_set['pages'][$unique_cps_str]['card_panel_id'] = $row['card_panel_id'];
                $this->proof_set['pages'][$unique_cps_str]['version'] = self::$proofSetsTable->get_latest_cps_version($row);

                $res_main_cps = mysql_query("SELECT
                                                psp.status,
                                                psp.id AS page_id,
                                                ps.date_checked_in,
                                                ps.id AS proof_set_id,
                                                ps.robot_round_letter,
                                                ps.version AS proof_round_num,
                                                ps.imposition_id,
                                                psp.version AS cps_round_num
                                              FROM proof_set_pages psp
                                              INNER JOIN proof_sets ps ON psp.proof_set_id = ps.id
                                              INNER JOIN projects pr ON pr.code = psp.project_code
                                              LEFT JOIN card_panels cp ON psp.card_panel_id = cp.id
                                              LEFT JOIN cards ca ON cp.card_id = ca.id
                                              WHERE
                                                   psp.project_code='{$row['project_code']}'
                                                   AND psp.topps_card_id='{$row['topps_card_id']}'
                                                   AND psp.card_panel_code='{$row['card_panel_code']}'
                                                   AND psp.card_panel_side='{$row['card_panel_side']}'
                                                   AND psp.is_blank=0
                                                   AND ps.licensor_num=0
                                                   AND ps.date_published!='0000-00-00 00:00:00'
                                              ORDER BY ca.active DESC, psp.id DESC
                                              LIMIT 1");

                $row_main_cps = mysql_fetch_assoc($res_main_cps);
                $this->proof_set['pages'][$unique_cps_str]['main_page_info']['status'] = $row_main_cps['status'];
                $this->proof_set['pages'][$unique_cps_str]['main_page_info']['page_id'] = $row_main_cps['page_id'];
                $this->proof_set['pages'][$unique_cps_str]['main_page_info']['date_checked_in'] = $row_main_cps['date_checked_in'];
                $this->proof_set['pages'][$unique_cps_str]['main_page_info']['proof_set_id'] = $row_main_cps['proof_set_id'];
                $this->proof_set['pages'][$unique_cps_str]['main_page_info']['robot_round_letter'] = $row_main_cps['robot_round_letter'];
                $this->proof_set['pages'][$unique_cps_str]['main_page_info']['proof_round_num'] = $row_main_cps['proof_round_num'];
                $this->proof_set['pages'][$unique_cps_str]['main_page_info']['cps_round_num'] = $row_main_cps['cps_round_num'];
                $this->proof_set['pages'][$unique_cps_str]['main_page_info']['card_panel_id'] = $row['card_panel_id'];
                $this->proof_set['pages'][$unique_cps_str]['main_page_info']['version'] = $row_main_cps['cps_round_num'];
                $this->proof_set['pages'][$unique_cps_str]['main_page_info']['imposition_id'] = $row_main_cps['imposition_id'];

                if(!empty($row_main_cps['imposition_id'])) {
                    $this->parsed_proof_has_last_on_impo_cps = true;
                    $this->proof_set['pages'][$unique_cps_str]['main_page_info']['is_imposition'] = true;
                } else {
                    $this->proof_set['pages'][$unique_cps_str]['main_page_info']['is_imposition'] = false;
                }
            }

            $this->proof_set['pages'][$unique_cps_str]['annotations'][] = $row['annotation'];

            // If the annotation was rejected during the approval process mark it as stetted
            $is_stetted = ($row['status'] == 'R') ? true : false;

            $res_comments = mysql_query("SELECT * FROM proof_set_page_annotation_comments WHERE annotation_id={$row['annotation_id_']}");
            $coms = array();

            while($row_com = mysql_fetch_assoc($res_comments)) {
                $coms[] = $row_com;
            }

            $user_annotation = (isset($row['anno_by']) && !empty($row['anno_by']) && is_numeric($row['anno_by'])) ? $row['anno_by'] : $this->user_id;

            $this->proof_set['pages'][$unique_cps_str]['annotations_with_details'][] = array(
                'annotation' => $row['annotation'],
                'is_stetted' => $is_stetted,
                'user_id' => $user_annotation,
                'comments' => $coms,
                'category_id' => (!empty($row['category_id'])) ? $row['category_id'] : 1,
                'is_master' => (isset($row['is_master'])) ? $row['is_master'] : 0,
                'is_licensor' => (isset($row['is_licensor'])) ? $row['is_licensor'] : 0,
                'root_cause_id' => (isset($row['root_cause_id'])) ? $row['root_cause_id'] : 1,
                'explanation' => (isset($row['explanation'])) ? $row['explanation'] : '',
            );

            $i++;
        }
    }

    protected function force_gc() {
        // when rejecting 200+ cps subsets php server uses a substantial amount of memory
        // use this hack to force garbage collection since gc_collect_cycles() is only available PHP >= 5.3.0
        memory_get_usage(true);
    }

    public function create_robot_proof_set($page, $proofed_by, $unq_cps_str_for_results, $reason = '') {
        $status_to_change_to = 'R';
        $cps_version = $this->get_latest_cps_version($page, $proofed_by);
        $proof_set_type = ($proofed_by['by'] == 'board') ? '2': '1';
        $last_ps_file = $this->get_latest_proof_version_for_group($page, $proofed_by, true);

        if(empty($last_ps_file['robot_round_letter'])) {
            $robot_round_letter = 'a';
        } else {
            $robot_letter_pos = stripos($last_ps_file['file_name'], '.pdf') - 1;
            $last_ps_file['file_name'] = substr_replace($last_ps_file['file_name'], '', $robot_letter_pos, 1);
            $robot_round_letter = ord($last_ps_file['robot_round_letter']);
            $robot_round_letter = chr($robot_round_letter+1);
        }

        $unq_fn_grp = $last_ps_file['file_name'];
        $rnd_pos = stripos($unq_fn_grp, '.pdf');
        //$rnd = substr($unq_fn_grp, $rnd_pos-1, 1);
        $rnd = $last_ps_file['version'];
        $unq_fn_grp = substr_replace($unq_fn_grp, $robot_round_letter, $rnd_pos, 0);

        $this->queued_robot_proof_sets[$unq_fn_grp]['proof_version'] = $rnd;
        $this->queued_robot_proof_sets[$unq_fn_grp]['proof_set_type'] = $proof_set_type;
        $this->queued_robot_proof_sets[$unq_fn_grp]['robot_round_letter'] = $robot_round_letter;
        $unq_cps_str = "{$page['topps_card_id']}_{$page['card_panel_code']}_{$page['card_panel_side']}";
        $this->queued_robot_proof_sets[$unq_fn_grp]['pages'][$unq_cps_str]['cps_version'] = $cps_version;
        $this->queued_robot_proof_sets[$unq_fn_grp]['pages'][$unq_cps_str]['project_code'] = $page['project_code'];
        $this->queued_robot_proof_sets[$unq_fn_grp]['pages'][$unq_cps_str]['topps_card_id'] = $page['topps_card_id'];
        $this->queued_robot_proof_sets[$unq_fn_grp]['pages'][$unq_cps_str]['card_panel_code'] = $page['card_panel_code'];
        $this->queued_robot_proof_sets[$unq_fn_grp]['pages'][$unq_cps_str]['card_panel_side'] = $page['card_panel_side'];
        $this->queued_robot_proof_sets[$unq_fn_grp]['pages'][$unq_cps_str]['status_to_change_to'] = $status_to_change_to;
        $this->queued_robot_proof_sets[$unq_fn_grp]['pages'][$unq_cps_str]['annotations'] = $page['annotations'];

        if(isset($page['annotations_with_details'])) {
            $this->queued_robot_proof_sets[$unq_fn_grp]['pages'][$unq_cps_str]['annotations_with_details'] = $page['annotations_with_details'];
        }

        $anchor = "<a href='http://toppscardfactory.rex3.com/Dashboard/routing.php?goto_ps_from_name=1&proof_set_name={$unq_fn_grp}'>{$unq_fn_grp}</a>";
        $reason_key = "Placed into robot proof set: {$anchor}{$reason}";
        $this->results_of_annotations[$unq_cps_str_for_results] = "{$unq_cps_str_for_results} : {$reason_key}";
        $this->results_of_annotations_sorted_reason["{$reason_key}"][$unq_cps_str_for_results] = array();

        if($this->does_page_effect_rex($page))
            $this->change_effects_rex = true;
    }

    public function insert_into_psp_annotations($page, $comment = '') {
        foreach($page['annotations'] as $anno_key => $annotation) {
            $annotation = mysql_real_escape_string($annotation);
            $categoryId = 1;
            $isMaster = 0;
            $isLicensor = 0;
            $rootCauseId = 1;
            $explanation = '';

            if(isset($page['annotations_with_details']) && isset($page['annotations_with_details'][$anno_key])) {
                if(!empty($page['annotations_with_details'][$anno_key]['user_id']))
                    $user_id = $page['annotations_with_details'][$anno_key]['user_id'];
                else
                    $user_id = $this->user_id;

                if(!empty($page['annotations_with_details'][$anno_key]['card_subject_id']))
                    $card_subject_id = $page['annotations_with_details'][$anno_key]['card_subject_id'];
                else
                    $card_subject_id = 'NULL';

                if (!empty($page['annotations_with_details'][$anno_key]['category_id'])) {
                    $categoryId = (int)$page['annotations_with_details'][$anno_key]['category_id'];

                    if (!$categoryId || $categoryId < 1) {
                        $categoryId = 1;
                    }
                }

                if (isset($page['annotations_with_details'][$anno_key]['is_master'])) {
                    $isMaster = (int)$page['annotations_with_details'][$anno_key]['is_master'];
                }

                if (isset($page['annotations_with_details'][$anno_key]['is_licensor'])) {
                    $isLicensor = (int)$page['annotations_with_details'][$anno_key]['is_licensor'];
                }

                if (!empty($page['annotations_with_details'][$anno_key]['root_cause_id'])) {
                    $rootCauseId = (int)$page['annotations_with_details'][$anno_key]['root_cause_id'];

                    if (!$rootCauseId || $rootCauseId < 1) {
                        $rootCauseId = 1;
                    }
                }

                if (isset($page['annotations_with_details'][$anno_key]['explanation'])) {
                    $explanation = mysql_real_escape_string($page['annotations_with_details'][$anno_key]['explanation']);
                }
            } else {
                $user_id = $this->user_id;
                $card_subject_id = 'NULL';
            }

            mysql_query("INSERT INTO proof_set_page_annotations
                         SET
                             proof_set_page_id='{$page['main_page_info']['page_id']}',
                             dt_added=NOW(),
                             annotation='{$annotation}',
                             updated_by='{$user_id}',
                             is_system={$this->is_system},
                             card_subject_id={$card_subject_id},
                             category_id={$categoryId},
                             is_master={$isMaster},
                             is_licensor={$isLicensor},
                             root_cause_id={$rootCauseId},
                             explanation='{$explanation}',
                             flow_log='{$comment}'");

            $new_anno_id = mysql_insert_id();

            if($this->is_page_stetted($page, $anno_key))
                $this->add_stet_to_anno_denied($new_anno_id, $this->user_id);

            if(isset($page['annotations_with_details']) && isset($page['annotations_with_details'][$anno_key]['comments']))
                self::insert_details_comments($new_anno_id, $page['annotations_with_details'][$anno_key]['comments']);
        }
    }

    public function insert_into_anno_queue($page, $comment = '') {
        foreach($page['annotations'] as $anno_key => $annotation) {
            $annotation = mysql_real_escape_string($annotation);

            if(isset($page['annotations_with_details']) && isset($page['annotations_with_details'][$anno_key]['comments'])) {
                $coms_ = json_encode($page['annotations_with_details'][$anno_key]['comments']);
                $coms_ = mysql_real_escape_string($coms_);
                $comments = "comments='{$coms_}',";
            } else {
                $comments = "";
            }

            if(isset($page['annotations_with_details']) && isset($page['annotations_with_details'][$anno_key]) && !empty($page['annotations_with_details'][$anno_key]['user_id']))
                $user_id = $page['annotations_with_details'][$anno_key]['user_id'];
            else
                $user_id = $this->user_id;

            if(isset($page['annotations_with_details']) && isset($page['annotations_with_details'][$anno_key]['card_subject_id'])) {
                $card_subject_id = $page['annotations_with_details'][$anno_key]['card_subject_id'];
            } else {
                $card_subject_id = 'NULL';
            }

            $categoryId = 1;
            $isMaster = 0;
            $isLicensor = 0;
            $rootCauseId = 1;
            $explanation = '';

            if (isset($page['annotations_with_details']) && !empty($page['annotations_with_details'][$anno_key]['category_id'])) {
                $categoryId = $page['annotations_with_details'][$anno_key]['category_id'];
            }

            if (isset($page['annotations_with_details']) && isset($page['annotations_with_details'][$anno_key]['is_master'])) {
                $isMaster = (int)$page['annotations_with_details'][$anno_key]['is_master'];
            }

            if (isset($page['annotations_with_details']) && isset($page['annotations_with_details'][$anno_key]['is_licensor'])) {
                $isLicensor = (int)$page['annotations_with_details'][$anno_key]['is_licensor'];
            }

            if (isset($page['annotations_with_details']) && !empty($page['annotations_with_details'][$anno_key]['root_cause_id'])) {
                $rootCauseId = (int)$page['annotations_with_details'][$anno_key]['root_cause_id'];
            }

            if (isset($page['annotations_with_details']) && !empty($page['annotations_with_details'][$anno_key]['explanation'])) {
                $explanation = mysql_real_escape_string($page['annotations_with_details'][$anno_key]['explanation']);
            }

            mysql_query("INSERT INTO annotation_queue
                     SET
                        project_code='{$page['project_code']}',
                        topps_card_id='{$page['topps_card_id']}',
                        card_panel_code='{$page['card_panel_code']}',
                        card_panel_side='{$page['card_panel_side']}',
                        annotation='{$annotation}',
                        comment='{$comment}',
                        card_subject_id={$card_subject_id},
                        category_id={$categoryId},
                        is_master={$isMaster},
                        is_licensor={$isLicensor},
                        root_cause_id={$rootCauseId},
                        explanation='{$explanation}',
                        {$comments}
                        user_id='{$user_id}'");

            $q_id = mysql_insert_id();

            if($this->is_page_stetted($page, $anno_key))
                $this->add_stet_to_anno_denied($q_id, $this->user_id, 'annotation_queue');
        }
    }

    public function queue_approval_override_ps($page) {
        $cur_nxt = count($this->queued_approval_override_proof_sets);
        $cp_side_display = ($page['card_panel_side'] == 'F' || $page['card_panel_side'] == 'FR') ? 'F': 'B';

        foreach($page['annotations'] as $anno_key => $annotation) {
            $this->queued_approval_override_proof_sets[$cur_nxt]['topps_card_id'] = $page['topps_card_id'];
            $this->queued_approval_override_proof_sets[$cur_nxt]['panel'] = $page['card_panel_code'];
            $this->queued_approval_override_proof_sets[$cur_nxt]['side'] = $cp_side_display;
            $this->queued_approval_override_proof_sets[$cur_nxt]['annotation_text'] = $annotation;

            $this->queued_approval_override_proof_sets[$cur_nxt]['annotation_text_with_details'] = array('annotation'=>$annotation,
                                                                                                         'is_stetted'=>$this->is_page_stetted($page, $anno_key));

            if(isset($page['annotations_with_details']) && isset($page['annotations_with_details'][$anno_key]['card_subject_id'])) {
                $card_subject_id = $page['annotations_with_details'][$anno_key]['card_subject_id'];
            } else {
                $card_subject_id = 'NULL';
            }

            $this->queued_approval_override_proof_sets[$cur_nxt]['annotation_text_with_details']['card_subject_id'] = $card_subject_id;

            $categoryId = 1;

            if (isset($page['annotations_with_details']) && !empty($page['annotations_with_details'][$anno_key]['category_id'])) {
                $categoryId = $page['annotations_with_details'][$anno_key]['category_id'];
            }

            $this->queued_approval_override_proof_sets[$cur_nxt]['annotation_text_with_details']['category_id'] = $categoryId;

            $isMaster = 0;
            $isLicensor = 0;
            $rootCauseId = 1;
            $explanation = '';

            if (isset($page['annotations_with_details']) && isset($page['annotations_with_details'][$anno_key]['is_master'])) {
                $isMaster = (int)$page['annotations_with_details'][$anno_key]['is_master'];
            }

            if (isset($page['annotations_with_details']) && isset($page['annotations_with_details'][$anno_key]['is_licensor'])) {
                $isLicensor = (int)$page['annotations_with_details'][$anno_key]['is_licensor'];
            }

            if (isset($page['annotations_with_details']) && !empty($page['annotations_with_details'][$anno_key]['root_cause_id'])) {
                $rootCauseId = (int)$page['annotations_with_details'][$anno_key]['root_cause_id'];
            }

            if (isset($page['annotations_with_details']) && isset($page['annotations_with_details'][$anno_key]['explanation'])) {
                $explanation = $page['annotations_with_details'][$anno_key]['explanation'];
            }

            $this->queued_approval_override_proof_sets[$cur_nxt]['annotation_text_with_details']['is_master'] = $isMaster;
            $this->queued_approval_override_proof_sets[$cur_nxt]['annotation_text_with_details']['is_licensor'] = $isLicensor;
            $this->queued_approval_override_proof_sets[$cur_nxt]['annotation_text_with_details']['root_cause_id'] = $rootCauseId;
            $this->queued_approval_override_proof_sets[$cur_nxt]['annotation_text_with_details']['explanation'] = $explanation;

            $cur_nxt++;
        }
    }

    public function does_page_effect_rex($page) {
        if($this->is_page_stetted_effect($page))
            return false;

        return true;
    }

    public function is_page_stetted_effect($page) {
        $has_annos = false;

        if(isset($page['annotations_with_details'])
               && is_array($page['annotations_with_details'])) {

            foreach($page['annotations_with_details'] as $anno_dt) {
                if(!isset($anno_dt['is_stetted']))
                    return false;

                if(!$anno_dt['is_stetted']) {
                    $has_annos = true;
                    break;
                }
            }
        } else {
            return false;
        }

        if($has_annos)
            return false;
        else
            return true;
    }

    public function is_page_stetted($page, $anno_key) {
        return ProofSets::is_page_stetted($page, $anno_key);
    }

    public function add_stet_to_anno_denied($anno_id, $user_id, $anno_current_where = 'proof_set_page_annotations') {
        return ProofSets::add_stet_to_anno_denied($anno_id, $user_id, $anno_current_where);
    }

    public function insert_details_comments($new_anno_id, $comments) {
        if(is_array($comments)) {
            foreach($comments as $comment) {
                $com_text = mysql_real_escape_string($comment['comment']);

                mysql_query("INSERT INTO proof_set_page_annotation_comments
                             SET
                                 annotation_id={$new_anno_id},
                                 user_id={$comment['user_id']},
                                 is_system={$comment['is_system']},
                                 date_added=NOW(),
                                 comment='{$com_text}'");
            }
        }
    }

    protected function flow_annotations() {
        $pages_flowed = 0;
        if(!count($this->proof_set['pages'])) {
            $this->forked_result_no_pages = true;
            return;
        }
        foreach($this->proof_set['pages'] as $page) {
            //$status_to_change_to = ($this->is_instant) ? $page['status'] : 'P';
            $status_to_change_to = 'R';
            //echo "<pre>"; print_r($page); echo "</pre>";
            $unq_cps_str_for_results = "{$page['topps_card_id']}-{$page['card_panel_code']}-{$page['card_panel_side']}";
            $this->topps_card_ids_in_request[$page['topps_card_id']] = true;
            $this->project_code = $page['project_code'];

            $res_project = mysql_query("SELECT
                                            pr.id,
                                            pr.code,
                                            pr.name,
                                            pr.production_coordinator_topps,
                                            ca.subset_id,
                                            su.name AS subset_name
                                        FROM projects pr
                                        INNER JOIN components co ON pr.id = co.project_id
                                        INNER JOIN subsets su ON co.id = su.component_id
                                        INNER JOIN cards ca ON su.id = ca.subset_id
                                        WHERE
                                            pr.code='{$this->project_code}'
                                            AND ca.topps_card_id='{$page['topps_card_id']}'
                                        ORDER BY ca.active DESC");

            $this->project = mysql_fetch_assoc($res_project);

            if($this->project && is_numeric($this->project['subset_id']))
                $this->subsets_in_request[$this->project['subset_id']] = true;

            if($this->project && $this->project['production_coordinator_topps'] == $this->user_id && !$this->force_coordinator_stick) {
                $this->user_is_coordinator = true;
            }
            if(!empty($page['main_page_info']['page_id'])
                && ($page['main_page_info']['date_checked_in'] == '0000-00-00 00:00:00' || empty($page['main_page_info']['date_checked_in']))) {
                mysql_query("UPDATE proof_set_pages SET status='{$status_to_change_to}', status_updated_by='{$this->user_id}', updated_by='{$this->user_id}', flow_log='anno added-not returned yet' WHERE id='{$page['main_page_info']['page_id']}'");

                $this->insert_into_psp_annotations($page, 'anno added-not returned yet');

                $anchor = "<a href='http://toppscardfactory.rex3.com/ProofReviewCenter/ProofReviewCenter.php?id={$page['main_page_info']['proof_set_id']}'>{$page['main_page_info']['proof_set_id']}</a>";
                $reason_key = "Annotations added to {$anchor} which is currently out for review.";
                $this->results_of_annotations[$unq_cps_str_for_results] = "{$unq_cps_str_for_results} : {$reason_key}";
                $this->results_of_annotations_sorted_reason["{$reason_key}"][$unq_cps_str_for_results] = array();
            } else if($page['main_page_info']['status'] == 'R' && $page['main_page_info']['date_checked_in'] != '0000-00-00 00:00:00') {

                if($this->user_type_matters && $this->is_instant && $this->user_type == 'rex' && !$this->user_force_to_queue) {
                    $proofed_by = $this->get_proofed_by($page);
                    $this->create_robot_proof_set($page, $proofed_by, $unq_cps_str_for_results, ' because a Rex user annotated a previously rejected card.');
                } else {
                    $this->insert_into_anno_queue($page, 'orig rej and checked in');
                    $last_q = $this->project['subset_id'];
                    $anchor = "<a href='http://toppscardfactory.rex3.com/Dashboard/routing.php?goto_queue_from_subset_id={$last_q}'>{$this->project['subset_name']} queue</a>";
                    $reason_key = "Annotations added to {$anchor} because there are cards from the same proof group Pending Revised Composition.";
                    $this->results_of_annotations[$unq_cps_str_for_results] = "{$unq_cps_str_for_results} : {$reason_key}";
                    $this->results_of_annotations_sorted_reason["{$reason_key}"][$unq_cps_str_for_results] = array();
                }

                if($this->does_page_effect_rex($page))
                    $this->change_effects_rex = true;
            } else if($page['main_page_info']['status'] == 'A' && $page['main_page_info']['date_checked_in'] != '0000-00-00 00:00:00' && $this->user_force_to_queue && $this->user_type == 'rex' && $this->is_instant) {

                $this->insert_into_anno_queue($page, 'cps apprv - rex usr forced queue');
                $last_q = $this->project['subset_id'];
                $anchor = "<a href='http://toppscardfactory.rex3.com/Dashboard/routing.php?goto_queue_from_subset_id={$last_q}'>{$this->project['subset_name']} queue</a>";

                $reason_key = "Annotations added to {$anchor} because all other cards panels in this proof group have been approved and a Rex user forced the annotation to the queue.";
                $this->results_of_annotations[$unq_cps_str_for_results] = "{$unq_cps_str_for_results} : {$reason_key}";
                $this->results_of_annotations_sorted_reason["{$reason_key}"][$unq_cps_str_for_results] = array();

                if($this->does_page_effect_rex($page))
                    $this->change_effects_rex = true;

            } else if($page['main_page_info']['status'] == 'A' && $page['main_page_info']['date_checked_in'] != '0000-00-00 00:00:00' && $this->user_type == 'topps' && $this->is_instant && !$this->user_is_coordinator) {
                $this->queue_approval_override_ps($page);
                $this->processed_as_queued[] = $unq_cps_str_for_results;
            } else if($page['main_page_info']['status'] == 'A' && $page['main_page_info']['date_checked_in'] != '0000-00-00 00:00:00') {
                $proofed_by = $this->get_proofed_by($page);
                $pg_res = $this->is_proof_group_pending_decision($page, $proofed_by);
                $proof_group_pending_comp = $this->is_proof_group_pending_comp($page, $proofed_by);
                $status_to_change_to = 'R';
                if($pg_res) {
                    $res_does_cps_exists_in_proof = mysql_query("SELECT psp.id FROM proof_set_pages psp
                                                                     WHERE
                                                                        psp.proof_set_id={$pg_res}
                                                                        AND psp.project_code='{$page['project_code']}'
                                                                        AND psp.topps_card_id='{$page['topps_card_id']}'
                                                                        AND psp.card_panel_code='{$page['card_panel_code']}'
                                                                        AND psp.card_panel_side='{$page['card_panel_side']}'
                                                                        AND psp.is_blank='0'
                                                                     LIMIT 1");

                    if(mysql_num_rows($res_does_cps_exists_in_proof) > 0) {
                        $row_get_id = mysql_fetch_assoc($res_does_cps_exists_in_proof);
                        $psp_id = $row_get_id['id'];
                        mysql_query("UPDATE proof_set_pages SET status='{$status_to_change_to}', status_updated_by='{$this->user_id}', updated_by='{$this->user_id}',
                                                                flow_log='cps approved returned- group pending decision -override' WHERE id={$psp_id}");
                        mysql_query("INSERT INTO  proof_set_page_annotations
                                     SET
                                        proof_set_page_id='{$psp_id}',
                                        annotation='Status override via instant annotation',
                                        dt_added=NOW(),
                                        updated_by='{$this->user_id}',
                                        is_system={$this->is_system}");

                        $res_ps_id = mysql_query("SELECT proof_set_id FROM proof_set_pages WHERE id={$psp_id}");
                        $row_ps_id = mysql_fetch_assoc($res_ps_id);
                        $proof_set_id_inserted = $row_ps_id['proof_set_id'];
                    } else {
                        $proof_set_id_inserted = $pg_res;
                        $pg_num = $this->get_next_in_page_in_proof($pg_res);
                        mysql_query("INSERT INTO proof_set_pages
                                     SET
                                        proof_set_id='{$pg_res}',
                                        page_number='{$pg_num}',
                                        status='{$status_to_change_to}',
                                        project_code='{$page['project_code']}',
                                        topps_card_id='{$page['topps_card_id']}',
                                        card_panel_code='{$page['card_panel_code']}',
                                        card_panel_side='{$page['card_panel_side']}',
                                        updated_by='{$this->user_id}',
                                        status_updated_by='{$this->user_id}',
                                        flow_log='cps approved returned- group pending decision -added',
                                        version='{$page['version']}'");

                        $psp_id = mysql_insert_id();
                    }

                    $page__ = $page;
                    $page__['main_page_info']['page_id'] = $psp_id;
                    $this->insert_into_psp_annotations($page__, 'anno approved. not checked in');

                    if($status_to_change_to == 'R') {
                        $this->unlock_panel_side($page);
                    }

                    $anchor = "<a href='http://toppscardfactory.rex3.com/ProofReviewCenter/ProofReviewCenter.php?id={$proof_set_id_inserted}'>{$proof_set_id_inserted}</a>";

                    $reason_key = "Cards previously approved and the group is pending decision. Added pages to proofset: {$anchor}";
                    $this->results_of_annotations[$unq_cps_str_for_results] = "{$unq_cps_str_for_results} : {$reason_key}";
                    $this->results_of_annotations_sorted_reason["{$reason_key}"][$unq_cps_str_for_results] = array();

                    if($this->does_page_effect_rex($page))
                        $this->change_effects_rex = true;
                } else if($this->user_type == 'rex' && $this->is_instant && !$this->user_force_to_queue) {
                    $this->create_robot_proof_set($page, $proofed_by, $unq_cps_str_for_results, ' because a Rex user annotated a previously approved card.');
                } else if(!empty($proof_group_pending_comp)) {
                    $is_group_pending_revised_comp = $this->is_proof_group_pending_comp($page, $proofed_by, true);
                    if($this->user_type_matters && $this->is_instant && $this->user_type == 'rex' && $is_group_pending_revised_comp && !$this->user_force_to_queue) {
                        // if pending REVISED comp and all others match
                        $res_does_cps_exists_in_proof = mysql_query("SELECT psp.id FROM proof_set_pages psp
                                                                     WHERE
                                                                        psp.proof_set_id={$is_group_pending_revised_comp}
                                                                        AND psp.project_code='{$page['project_code']}'
                                                                        AND psp.topps_card_id='{$page['topps_card_id']}'
                                                                        AND psp.card_panel_code='{$page['card_panel_code']}'
                                                                        AND psp.card_panel_side='{$page['card_panel_side']}'
                                                                        AND psp.is_blank='0'
                                                                     LIMIT 1");

                        if(mysql_num_rows($res_does_cps_exists_in_proof) > 0) {
                            $row_get_id = mysql_fetch_assoc($res_does_cps_exists_in_proof);
                            $psp_id = $row_get_id['id'];
                            mysql_query("UPDATE proof_set_pages SET status='R', status_updated_by='{$this->user_id}', updated_by='{$this->user_id}',
                                                                    flow_log='cps aprv - group pend. override status' WHERE id={$psp_id}");
                            mysql_query("INSERT INTO  proof_set_page_annotations
                                         SET
                                            proof_set_page_id='{$psp_id}',
                                            annotation='Status override via instant annotation',
                                            dt_added=NOW(),
                                            updated_by='{$this->user_id}',
                                            is_system={$this->is_system}");
                        } else {
                            $num_pgs = mysql_query("SELECT page_number AS count_pgs
                                                FROM proof_sets ps
                                                INNER JOIN proof_set_pages psp ON ps.id = psp.proof_set_id
                                                WHERE
                                                    ps.id={$is_group_pending_revised_comp}
                                                    AND psp.is_blank='0'
                                                ORDER BY psp.page_number DESC");
                            $num_pgs_ = 0;
                            if(mysql_num_rows($num_pgs) > 0) {
                                $num_pgs = mysql_fetch_assoc($num_pgs);
                                $num_pgs_ = $num_pgs['count_pgs'] + 1;
                            }

                            mysql_query("INSERT INTO proof_set_pages
                                     SET
                                        proof_set_id='{$is_group_pending_revised_comp}',
                                        page_number='{$num_pgs_}',
                                        status='{$status_to_change_to}',
                                        project_code='{$page['project_code']}',
                                        topps_card_id='{$page['topps_card_id']}',
                                        card_panel_code='{$page['card_panel_code']}',
                                        card_panel_side='{$page['card_panel_side']}',
                                        updated_by='{$this->user_id}',
                                        status_updated_by='{$this->user_id}',
                                        flow_log='cps aprv - group pend rev comp rex usr',
                                        version='{$page['version']}'");
                            $psp_id = mysql_insert_id();
                        }

                        $page__ = $page;
                        $page__['main_page_info']['page_id'] = $psp_id;
                        $this->insert_into_psp_annotations($page__, 'group pend comp user matters');

                        if($status_to_change_to == 'R')
                            $this->unlock_panel_side($page);

                        $anchor = "<a href='http://toppscardfactory.rex3.com/ProofReviewCenter/getProofSetAnnotations.php?id={$is_group_pending_revised_comp}'>{$is_group_pending_revised_comp}</a>";

                        $reason_key = "Cards from the same proof group are pending revised composition. Added pages/annotations to previous proof set: {$anchor}";
                        $this->results_of_annotations[$unq_cps_str_for_results] = "{$unq_cps_str_for_results} : {$reason_key}";
                        $this->results_of_annotations_sorted_reason["{$reason_key}"][$unq_cps_str_for_results] = array();

                        if($this->does_page_effect_rex($page))
                            $this->change_effects_rex = true;
                    } else if($this->user_type == 'topps' && $this->is_instant && $is_group_pending_revised_comp) {
                        $extra_detail_text = ($this->user_force_to_queue) ? ' and forced queue': '';
                        // add annotation to annotation queue
                        $this->insert_into_anno_queue($page, "cps appr retrnd-grp pend rev comp {$extra_detail_text}");
                        $last_q = $this->project['subset_id'];
                        $anchor = "<a href='http://toppscardfactory.rex3.com/Dashboard/routing.php?goto_queue_from_subset_id={$last_q}'>{$this->project['subset_name']} queue</a>";

                        $reason_key = "Annotations added to {$anchor} because a Topps user annotated a card which was previously approved and other cards in that proof group are Pending Revised Composition.";
                        $this->results_of_annotations[$unq_cps_str_for_results] = "{$unq_cps_str_for_results} : {$reason_key}";
                        $this->results_of_annotations_sorted_reason["{$reason_key}"][$unq_cps_str_for_results] = array();

                        if($this->does_page_effect_rex($page))
                            $this->change_effects_rex = true;

                    } else if($this->user_type == 'topps' && $this->is_instant) {
                        $this->create_robot_proof_set($page, $proofed_by, $unq_cps_str_for_results, ' because the proof group is pending composition and the user type is Topps.');

                        if($this->does_page_effect_rex($page))
                            $this->change_effects_rex = true;
                    } else {
						$extra_detail_text = ($this->user_force_to_queue) ? ' and forced queue': '';
                        // add annotation to annotation queue
                        $this->insert_into_anno_queue($page, "group pending rev comp {$extra_detail_text}");
                        $last_q = $this->project['subset_id'];
                        $anchor = "<a href='http://toppscardfactory.rex3.com/Dashboard/routing.php?goto_queue_from_subset_id={$last_q}'>{$this->project['subset_name']} queue</a>";

                        $reason_key = "Annotations added to {$anchor} because the group is pending composition.";
                        $this->results_of_annotations[$unq_cps_str_for_results] = "{$unq_cps_str_for_results} : {$reason_key}";
                        $this->results_of_annotations_sorted_reason["{$reason_key}"][$unq_cps_str_for_results] = array();

                        if($this->does_page_effect_rex($page))
                            $this->change_effects_rex = true;
                    }
                } else {
                    $this->create_robot_proof_set($page, $proofed_by, $unq_cps_str_for_results, ' because the cards are approved and the user is a coordinator.');

                    if($this->does_page_effect_rex($page))
                        $this->change_effects_rex = true;
                }
            } else {
                // if this cps has not been proofed just add it to the queue
                $this->insert_into_anno_queue($page, "cps never proofed");
                $last_q = $this->project['subset_id'];
                $anchor = "<a href='http://toppscardfactory.rex3.com/Dashboard/routing.php?goto_queue_from_subset_id={$last_q}'>{$this->project['subset_name']} queue</a>";

                $reason_key = "Annotations added to {$anchor} because this CPS has never been proofed.";
                $this->results_of_annotations[$unq_cps_str_for_results] = "{$unq_cps_str_for_results} : {$reason_key}";
                $this->results_of_annotations_sorted_reason["{$reason_key}"][$unq_cps_str_for_results] = array();

                if($this->does_page_effect_rex($page))
                    $this->change_effects_rex = true;
            }
            if($pages_flowed % 10 == 0) { $this->force_gc(); }
            $pages_flowed++;
        }
        $this->insert_queued_robot_proof_sets();
        $this->process_approval_overrides();
    }

    protected function process_approval_overrides() {
        if(count($this->queued_approval_override_proof_sets) == 0) { return; }
        $a = new ApprovalEntries($this->project_code, $this->queued_approval_override_proof_sets);
        foreach($this->processed_as_queued as $pac) {
            $anchor = "<a href='http://toppscardfactory.rex3.com/ProofReviewCenter/ProofReviewCenter.php?id={$a->new_proof_set_id}'>proofset</a>";

            $reason_key = "The following cards MAY be rejected. These cards are pending review by {$a->assigned_to_user_str}. They may be viewed in this {$anchor}";
            $this->results_of_annotations[$pac] = "{$pac} : {$reason_key}";
            $this->results_of_annotations_sorted_reason["{$reason_key}"][$pac] = array();
        }
    }

    protected function get_next_in_page_in_proof($proof_set_id) {
        $res = mysql_query("SELECT MAX(page_number) + 1 AS new_pg FROM proof_set_pages WHERE proof_set_id={$proof_set_id} AND is_blank=0");
        $row  = mysql_fetch_assoc($res);
        return $row['new_pg'];
    }

    protected function unlock_panel_side($page) {
        if(!$this->is_instant) { return; }
        $res = mysql_query("SELECT
                                cp.id AS card_panel_id
                            FROM projects pr
                            INNER JOIN components co ON pr.id = co.project_id
                            INNER JOIN subsets su ON co.id = su.component_id
                            INNER JOIN cards ca ON su.id = ca.subset_id
                            INNER JOIN card_panels cp ON ca.id = cp.card_id
                            INNER JOIN subset_panels sp ON cp.subset_panel_id = sp.id
                            WHERE
                                pr.code='{$page['project_code']}'
                                AND ca.topps_card_id='{$page['topps_card_id']}'
                                AND ca.active=1
                                AND sp.panel_code='{$page['card_panel_code']}'
                            LIMIT 1");

        $row = mysql_fetch_assoc($res);
        ProductionLocks::unlock_card_panel($row['card_panel_id'], $page['card_panel_side']);
    }

    protected function insert_queued_robot_proof_sets() {
        $to_unlock = self::$proofSetsTable->robot_proof_sets($this->queued_robot_proof_sets, $this->user_id, '', array('from_subset_anno'=>$this->from_subset_anno,
                                                                                                                       'change_effects_rex'=>$this->change_effects_rex,
                                                                                                                       'from_licensor_return'=>$this->from_licensor_return));

        foreach($to_unlock as $tu) {
            $this->unlock_panel_side($tu);
        }
    }

    protected function get_latest_cps_version($page, $proofed_by) {

        $cps_v_str = "{$page['project_code']}-{$page['topps_card_id']}-{$page['card_panel_code']}-{$page['card_panel_side']}";
        if(array_key_exists("{$cps_v_str}", $this->cps_info)
            && array_key_exists("group_results", $this->cps_info["{$cps_v_str}"])) {
            return $this->cps_info["{$cps_v_str}"]['group_results'];
        } else {
            $this->cps_info["{$cps_v_str}"] = Array();
        }

        $version = self::$proofSetsTable->get_latest_cps_version($page, $proofed_by);

        $this->cps_info["{$cps_v_str}"]['group_results'] = $version;
        return $version;
    }

    protected function get_latest_proof_version_for_group($page, $proofed_by, $full_array = false) {

        $group_str = "{$proofed_by['by']}-{$proofed_by['ident']}-{$page['card_panel_code']}-{$page['card_panel_side']}";
        if(!$full_array) {
            if(array_key_exists("{$group_str}", $this->proofing_group_info_version)
                && array_key_exists("group_results", $this->proofing_group_info_version["{$group_str}"])) {
                return $this->proofing_group_info_version["{$group_str}"]['group_results'];
            } else {
                $this->proofing_group_info_version["{$group_str}"] = Array();
            }
        }

        if($full_array) {
            return self::$proofSetsTable->get_latest_proof_for_group($page['project_code'], $page['card_panel_code'], $page['card_panel_side'],
                        $proofed_by['by'], $proofed_by['ident']);
        } else {
            $version = self::$proofSetsTable->get_latest_proof_version_for_group($page['project_code'], $page['card_panel_code'], $page['card_panel_side'],
                        $proofed_by['by'], $proofed_by['ident']);
            $this->proofing_group_info_version["{$group_str}"]['group_results'] = $version;
            return $version;
        }
    }

    protected function is_proof_group_pending_decision($page, $proofed_by) {

        $group_str = "{$proofed_by['by']}-{$proofed_by['ident']}-{$page['card_panel_code']}-{$page['card_panel_side']}";
        if(array_key_exists("{$group_str}", $this->proofing_group_info_pending)
            && array_key_exists("group_results", $this->proofing_group_info_pending["{$group_str}"])) {
            return $this->proofing_group_info_pending["{$group_str}"]['group_results'];
        } else {
            $this->proofing_group_info_pending["{$group_str}"] = Array();
        }

        if($proofed_by['by'] == 'board') {
            $res = mysql_query("SELECT ps.id AS proof_set_id
                                FROM projects p
                                INNER JOIN components c ON p.id = c.project_id
                                INNER JOIN subsets s ON c.id = s.component_id
                                                     AND s.proof_by_board='1'
                                INNER JOIN subset_panels sp ON s.id = sp.subset_id
                                                            AND sp.panel_code='{$page['card_panel_code']}'
                                INNER JOIN card_panels cp ON cp.subset_panel_id = sp.id
                                                          AND cp.board='{$proofed_by['ident']}'
                                INNER JOIN cards ca ON cp.card_id = ca.id
                                INNER JOIN
                                    proof_set_pages psp ON psp.project_code = p.code
                                                        AND psp.topps_card_id = ca.topps_card_id
                                                        AND psp.card_panel_side='{$page['card_panel_side']}'
                                                        AND psp.is_blank='0'
                                                        AND psp.card_panel_code='{$page['card_panel_code']}'
                                INNER JOIN proof_sets ps ON psp.proof_set_id = ps.id
                                                         AND ps.licensor_num='0'
                                                         AND ps.imposition_id=0
                                                         AND ps.date_published!='0000-00-00 00:00:00'
                                                         AND ps.date_checked_in='0000-00-00 00:00:00'
                                WHERE
                                    p.code='{$page['project_code']}'
                                    AND ca.active=1
                                ORDER BY psp.id DESC");

        } else {
            $res = mysql_query("SELECT ps.id AS proof_set_id
                                FROM cards ca
                                INNER JOIN card_panels cp ON ca.id = cp.card_id
                                INNER JOIN subset_panels sp ON cp.subset_panel_id = sp.id
                                                            AND sp.panel_code='{$page['card_panel_code']}'
                                INNER JOIN subsets s ON ca.subset_id = s.id
                                                     AND s.proof_by_board='0'
                                INNER JOIN components c ON s.component_id = c.id
                                INNER JOIN projects p ON c.project_id = p.id
                                INNER JOIN proof_set_pages psp ON psp.project_code = p.code
                                                              AND psp.topps_card_id = ca.topps_card_id
                                                              AND psp.card_panel_side='{$page['card_panel_side']}'
                                                              AND psp.is_blank='0'
                                                              AND psp.card_panel_code='{$page['card_panel_code']}'
                                INNER JOIN proof_sets ps ON psp.proof_set_id = ps.id
                                                         AND ps.licensor_num='0'
                                                         AND ps.imposition_id=0
                                                         AND ps.date_published!='0000-00-00 00:00:00'
                                                         AND ps.date_checked_in='0000-00-00 00:00:00'
                                WHERE
                                    s.id='{$proofed_by['ident']}'
                                    AND ca.active=1
                                ORDER BY psp.id DESC");
        }

        if(mysql_num_rows($res) == 0) {
            $this->proofing_group_info_pending["{$group_str}"]['group_results'] = false;
            return false;
        } else {
            $row = mysql_fetch_assoc($res);
            $this->proofing_group_info_pending["{$group_str}"]['group_results'] = $row['proof_set_id'];
            return $row['proof_set_id'];
        }
    }

    public function is_proof_group_pending_comp($page, $proofed_by, $check_if_pending_revised = false) {

        if(!$check_if_pending_revised) {
            $group_str = "{$proofed_by['by']}-{$proofed_by['ident']}-{$page['card_panel_code']}-{$page['card_panel_side']}";
            if(array_key_exists("{$group_str}", $this->proofing_group_info)
                && array_key_exists("group_results", $this->proofing_group_info["{$group_str}"])) {
                return $this->proofing_group_info["{$group_str}"]['group_results'];
            } else {
                $this->proofing_group_info["{$group_str}"] = Array();
            }
        }

        $res_pr = mysql_query("SELECT id FROM projects WHERE code='{$page['project_code']}'");
        $project_arr = mysql_fetch_assoc($res_pr);

        $card_panel_sides = CardPanelSide::get_all_card_panel_sides_group($proofed_by['by'], $proofed_by['ident'],
                                                                          $page['card_panel_code'], $page['card_panel_side'],
                                                                          $project_arr['id'], true);

        foreach($card_panel_sides as $card_panel_side) {
            if(!$card_panel_side->composed && !$check_if_pending_revised) {
                $this->proofing_group_info["{$group_str}"]['group_results'] = true;
                return true;
            } else if($card_panel_side->status == 'R') {
                if(!$check_if_pending_revised) {
                    $this->proofing_group_info["{$group_str}"]['group_results'] = true;
                    return true;
                } else {
                    return $card_panel_side->latest_proof_set_page['proof_set_id'];
                }
            }
        }

        if(!$check_if_pending_revised) {
            $this->proofing_group_info["{$group_str}"]['group_results'] = false;
        }

        return false;
    }

    protected function get_proofed_by($page) {
        return self::$proofSetsTable->get_proofed_by($page);
    }

    public static function flow_to_tcf_from_ps_id($proof_set_id) {
        $cps_ = array();

        // get the cps pages currently in this proof set
        $res = mysql_query("SELECT psp.id AS proof_set_page_id, psp.project_code,
                                   psp.topps_card_id, psp.card_panel_code, psp.card_panel_side
                            FROM proof_sets ps
                            INNER JOIN proof_set_pages psp ON ps.id = psp.proof_set_id
                            WHERE
                                ps.id={$proof_set_id}
                                AND psp.is_blank=0");

        $next_page = mysql_num_rows($res) + 1;

        $is_system = (isset($GLOBALS['from_system_flow']) && $GLOBALS['from_system_flow']) ? 1 : 0;

        while($pg = mysql_fetch_assoc($res)) {
            $unq_cps_str = "{$pg['project_code']}-{$pg['topps_card_id']}-{$pg['card_panel_code']}-{$pg['card_panel_side']}";
            if(!isset($cps_[$unq_cps_str]))
                $cps_[$unq_cps_str] = $pg;
        }

        // need to also flow in annotations that are part of the group, but not necessarily in the ps
        // the pages per each cps need to be created along with the annotations
        // per story 496
        $proof_sets_class = new ProofSets();
        $proof_set = $proof_sets_class->fetchById($proof_set_id);

        if($proof_set && empty($proof_set['imposition_id'])) {
            $annos = MiscProof::get_queued_annos_for_group($proof_set_id);
            if($annos && is_array($annos)) {
                foreach($annos as $anno) {
                    $unq_cps_str = "{$anno['project_code']}-{$anno['topps_card_id']}-{$anno['card_panel_code']}-{$anno['card_panel_side']}";
                    if(!isset($cps_[$unq_cps_str])) {
                        mysql_query("INSERT INTO proof_set_pages
                                     SET
                                        proof_set_id={$proof_set_id},
                                        page_number={$next_page},
                                        project_code='{$anno['project_code']}',
                                        topps_card_id='{$anno['topps_card_id']}',
                                        card_panel_code='{$anno['card_panel_code']}',
                                        card_panel_side='{$anno['card_panel_side']}'");

                        $anno['proof_set_page_id'] = mysql_insert_id();
                        $cps_[$unq_cps_str] = $anno;
                        $next_page++;
                    }
                }
            }
        }

        foreach($cps_ as $row) {
            // get the annotations in queue for these cps pages
            $res_anno = mysql_query("SELECT aq.*, u.username
                                    FROM annotation_queue aq
                                    LEFT JOIN users u ON aq.user_id = u.id
                                    WHERE
                                        aq.project_code='{$row['project_code']}'
                                        AND aq.topps_card_id='{$row['topps_card_id']}'
                                        AND aq.card_panel_code='{$row['card_panel_code']}'
                                        AND aq.card_panel_side='{$row['card_panel_side']}'
                                        AND aq.has_flowed=0
                                    ORDER BY
                                        aq.date_added");

            while($anno_row = mysql_fetch_assoc($res_anno)) {
                $anno_row['annotation'] = mysql_real_escape_string($anno_row['annotation']);
                $anno_row['username'] = mysql_real_escape_string($anno_row['username']);
                $anno_row['date_'] = mysql_real_escape_string(date("m/d/Y", strtotime($anno_row['date_added'])));

                $card_subject_id = (!empty($anno_row['card_subject_id'])) ? $anno_row['card_subject_id'] : "NULL";

                $category_id = (isset($anno_row['category_id'])) ?
                    (int)$anno_row['category_id'] : 1;

                $is_master = (isset($anno_row['is_master'])) ?
                    (int)$anno_row['is_master'] : 0;

                $is_licensor = (isset($anno_row['is_licensor'])) ?
                    (int)$anno_row['is_licensor'] : 0;

                $root_cause_id = (isset($anno_row['root_cause_id'])) ?
                    (int)$anno_row['root_cause_id'] : 1;

                $explanation = (isset($anno_row['explanation'])) ?
                    mysql_real_escape_string($anno_row['explanation']) : '';

                mysql_query("INSERT INTO proof_set_page_annotations
                             SET
                                proof_set_page_id={$row['proof_set_page_id']},
                                annotation='{$anno_row['date_']} - {$anno_row['username']} - {$anno_row['annotation']}',
                                is_system={$is_system},
                                card_subject_id={$card_subject_id},
                                category_id={$category_id},
                                is_master={$is_master},
                                is_licensor={$is_licensor},
                                root_cause_id={$root_cause_id},
                                explanation='{$explanation}',
                                dt_added=NOW()");

                if(!empty($anno_row['is_stetted'])) {
                    $anno_id = mysql_insert_id();
                    mysql_query("UPDATE proof_set_page_annotations SET is_stetted=1 WHERE id={$anno_id}");
                    mysql_query("INSERT INTO proof_set_page_annotation_notes
                                 SET
                                    annotation_id={$anno_id},
                                    updated_by={$anno_row['user_id']},
                                    note='Annotation approval denied'");
                }

                mysql_query("UPDATE annotation_queue SET has_flowed=1, flowed_date=NOW() WHERE id={$anno_row['id']}");
            }
        }
    }

    public static function transer_and_delete_licensors($proof_set_id) {
        $res_ps = mysql_query("SELECT ps.* FROM proof_sets ps WHERE ps.id={$proof_set_id}");
        $res_psp = mysql_query("SELECT psp.* FROM proof_set_pages psp WHERE psp.proof_set_id={$proof_set_id}");

        $psp = array();
        $pspa = array();
        $ps = mysql_fetch_assoc($res_ps);
        while($psp_ = mysql_fetch_assoc($res_psp)) {
            $res_pspa = mysql_query("SELECT * FROM proof_set_page_annotations WHERE proof_set_page_id={$psp_['id']}");
            while($pspa_ = mysql_fetch_assoc($res_pspa)) {
                $pspa[] = $pspa_;
            }
            $psp[] = $psp_;
            mysql_query("DELETE FROM proof_set_page_annotations WHERE proof_set_page_id={$psp_['id']}");
        }

        $p = json_encode(array('proof'=>$ps, 'pages'=>$psp, 'annotations'=>$pspa));
        $p = mysql_real_escape_string($p);
        mysql_query("INSERT INTO proof_set_licensors_flowed SET proof_set_id={$proof_set_id}, proof_set_object='{$p}'");
        mysql_query("DELETE FROM proof_set_pages WHERE proof_set_id={$proof_set_id}");
        mysql_query("DELETE FROM proof_sets WHERE id={$proof_set_id}");
    }
}

if(isset($_REQUEST['proof_set_id'])) {
    $proof_set_id = $_REQUEST['proof_set_id'];
    $anno_flow = new AnnotationFlow($proof_set_id);
}

?>