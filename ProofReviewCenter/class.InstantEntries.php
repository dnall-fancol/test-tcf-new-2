<?php

require_once('class.AnnotationFlow.php');

class InstantEntries extends AnnotationEntries {
    public $pages_for_flow = Array();

    public function __construct($project_id, $annotations, $proof_comments, $force_anno_queue = false,
                                $cause_flow = true, $from_subset_anno = false, $current_user_id_ = null,
                                $force_approvals_for_approved = false, $anno_array_is_pages = false) {
        $this->project_id = $project_id;
        $this->annotations_temp = $annotations;
        $this->proof_comments = $proof_comments;
        $res = mysql_query("SELECT * FROM projects WHERE id='{$project_id}'");
        $this->project = mysql_fetch_assoc($res);

        if($this->current_user_id == 0) {
            @session_start();
            if($current_user_id_)
                $this->current_user_id = $current_user_id_;
            else
                $this->current_user_id = (isset($_SESSION['Login']) && isset($_SESSION['Login']['UserID'])) ? $_SESSION['Login']['UserID'] : 0;
        }

        $this->get_assistant_brand_manager();
        if(!$cause_flow && $anno_array_is_pages) {
            $this->pages_for_flow = $annotations;
            return;
        }
        $this->make_pages_and_annotations();
        $this->force_gc();

        foreach($this->pages as $page) {
            $unique_cps_str = "{$page['topps_card_id']}-{$page['card_panel_code']}-{$page['card_panel_side']}";

            $res_get_cp_id = mysql_query("SELECT cp.id
                                          FROM projects pr
                                          INNER JOIN components co ON pr.id = co.project_id
                                          INNER JOIN subsets su ON co.id = su.component_id
                                          INNER JOIN cards ca ON su.id = ca.subset_id
                                          INNER JOIN card_panels cp ON ca.id = cp.card_id
                                          INNER JOIN subset_panels sp ON cp.subset_panel_id = sp.id
                                          WHERE
                                              pr.code='{$page['project_code']}'
                                              AND ca.topps_card_id='{$page['topps_card_id']}'
                                              AND sp.panel_code='{$page['card_panel_code']}'
                                          ORDER BY ca.active DESC");

            $row_cp = mysql_fetch_assoc($res_get_cp_id);

            $page['card_panel_id'] = $row_cp['id'];
            $this->pages_for_flow[$unique_cps_str] = $page;

            $res_main_cps = mysql_query("SELECT
                                                psp.status,
                                                psp.id AS page_id,
                                                ps.date_checked_in,
                                                ps.id AS proof_set_id,
                                                ps.robot_round_letter,
                                                ps.version AS proof_round_num,
                                                ps.imposition_id,
                                                psp.version AS cps_round_num,
                                                psp.card_panel_id
                                              FROM proof_set_pages psp
                                              INNER JOIN proof_sets ps ON psp.proof_set_id = ps.id
                                              LEFT JOIN card_panels cp ON psp.card_panel_id = cp.id
                                              LEFT JOIN cards ca ON cp.card_id = ca.id
                                              WHERE
                                                   psp.project_code='{$page['project_code']}'
                                                   AND psp.topps_card_id='{$page['topps_card_id']}'
                                                   AND psp.card_panel_code='{$page['card_panel_code']}'
                                                   AND psp.card_panel_side='{$page['card_panel_side']}'
                                                   AND psp.is_blank='0'
                                                   AND ps.licensor_num='0'
                                                   AND ps.date_published!='0000-00-00 00:00:00'
                                              ORDER BY ca.active DESC, psp.id DESC
                                              LIMIT 1");

            if(mysql_num_rows($res_main_cps) > 0) {
                $row_main_cps = mysql_fetch_assoc($res_main_cps);
                $this->pages_for_flow[$unique_cps_str]['main_page_info']['status'] = $row_main_cps['status'];
                $this->pages_for_flow[$unique_cps_str]['main_page_info']['page_id'] = $row_main_cps['page_id'];
                $this->pages_for_flow[$unique_cps_str]['main_page_info']['date_checked_in'] = $row_main_cps['date_checked_in'];
                $this->pages_for_flow[$unique_cps_str]['main_page_info']['proof_set_id'] = $row_main_cps['proof_set_id'];
                $this->pages_for_flow[$unique_cps_str]['main_page_info']['robot_round_letter'] = $row_main_cps['robot_round_letter'];
                $this->pages_for_flow[$unique_cps_str]['main_page_info']['proof_round_num'] = $row_main_cps['proof_round_num'];
                $this->pages_for_flow[$unique_cps_str]['main_page_info']['cps_round_num'] = $row_main_cps['cps_round_num'];
                $this->pages_for_flow[$unique_cps_str]['main_page_info']['version'] = $row_main_cps['cps_round_num'];
                $this->pages_for_flow[$unique_cps_str]['main_page_info']['card_panel_id'] = $row_main_cps['card_panel_id'];
                $this->pages_for_flow[$unique_cps_str]['main_page_info']['is_imposition'] = (empty($row_main_cps['imposition_id'])) ? false : true;
            } else {
                $this->pages_for_flow[$unique_cps_str]['main_page_info']['page_id'] = null;
            }

            $this->pages_for_flow[$unique_cps_str]['main_page_info']['card_panel_id'] = $page['card_panel_id'];
        }

        if($cause_flow)
            $anno_flow = new AnnotationFlow($this->pages_for_flow, true, $force_anno_queue, false, $from_subset_anno, $current_user_id_, $force_approvals_for_approved);
    }

    public function make_pages_and_annotations() {
        if(!$this->proof_sets_table) { $this->proof_sets_table = new ProofSets(); }
        ksort($this->annotations_temp);
        foreach($this->annotations_temp as $annotation) {
            $unq_row = $annotation['unique_row_str'];

            $unq_row_split = explode("_", $unq_row);
            if(count($unq_row_split) == 4) {
                array_pop($unq_row_split);
                $unq_row = implode("_", $unq_row_split);
            }

            if(!array_key_exists($unq_row, $this->pages)) {
                $this->pages[$unq_row]['proof_set_id'] = $this->new_proof_set_id;
                $this->pages[$unq_row]['page_number'] = count($this->pages);
                $this->pages[$unq_row]['project_code'] = $this->project['code'];
                $this->pages[$unq_row]['topps_card_id'] = $annotation['topps_card_id'];
                $this->pages[$unq_row]['card_panel_code'] = $annotation['panel'];
                $this->pages[$unq_row]['card_panel_side'] = $annotation['side'];

                $this->pages[$unq_row]['version'] = $this->proof_sets_table->get_latest_cps_version(array('topps_card_id' => $annotation['topps_card_id'],
                                                                                                          'card_panel_code' => $annotation['panel'],
                                                                                                          'card_panel_side' => $annotation['side'],
                                                                                                          'project_code' => $this->project['code']));

                if($annotation['status'] == 'Rejected' || $annotation['status'] == 'R') {
                    $annotation['status'] = 'R';
                } else if($annotation['status'] == 'Accepted' || $annotation['status'] == 'Approved' || $annotation['status'] == 'A') {
                    $annotation['status'] = 'A';
                } else {
                    $annotation['status'] = 'P';
                }
                
                $this->pages[$unq_row]['status'] = $annotation['status'];
            }

            $card_subject_id = (!empty($annotation['card_subject_id'])) ? $annotation['card_subject_id'] : null;

            if(is_array($annotation['annotation_text'])) {
                foreach ($annotation['annotation_text'] as $anno_text) {
                    $this->pages[$unq_row]['annotations'][] = $anno_text;

                    $annDetails = array(
                        'annotation' => $anno_text,
                        'is_stetted' => false,
                        'user_id' => $this->current_user_id,
                        'comments' => array(),
                        'card_subject_id' => $card_subject_id
                    );

                    if (!empty($annotation['category_id'])) {
                        $annDetails['category_id'] = (int)$annotation['category_id'];
                    }

                    if (isset($annotation['is_master'])) {
                        $annDetails['is_master'] = (int)$annotation['is_master'];
                    }

                    if (isset($annotation['is_licensor'])) {
                        $annDetails['is_licensor'] = (int)$annotation['is_licensor'];
                    }

                    if (!empty($annotation['root_cause_id'])) {
                        $annDetails['root_cause_id'] = (int)$annotation['root_cause_id'];
                    }

                    if (isset($annotation['explanation'])) {
                        $annDetails['explanation'] = $annotation['explanation'];
                    }

                    $this->pages[$unq_row]['annotations_with_details'][] = $annDetails;
                }
            } else {
                $this->pages[$unq_row]['annotations'][] = $annotation['annotation_text'];

                $annDetails = array(
                    'annotation' => $annotation['annotation_text'],
                    'is_stetted' => false,
                    'user_id' => $this->current_user_id,
                    'comments' => array(),
                    'card_subject_id' => $card_subject_id
                );

                if (!empty($annotation['category_id'])) {
                    $annDetails['category_id'] = $annotation['category_id'];
                }

                if (isset($annotation['is_master'])) {
                    $annDetails['is_master'] = $annotation['is_master'];
                }

                if (isset($annotation['is_licensor'])) {
                    $annDetails['is_licensor'] = $annotation['is_licensor'];
                }

                if (isset($annotation['root_cause_id'])) {
                    $annDetails['root_cause_id'] = $annotation['root_cause_id'];
                }

                if (isset($annotation['explanation'])) {
                    $annDetails['explanation'] = $annotation['explanation'];
                }

                $this->pages[$unq_row]['annotations_with_details'][] = $annDetails;
            }
        }
    }
}

?>