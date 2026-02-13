<?php

require_once('class.AnnotationFlow.php');
require_once('class.CardPanelSide.php');

class AnnotationFlowImposed extends AnnotationFlow {

    protected function flow_annotations() {
        //echo "<pre>"; print_r($this->proof_set['pages']); echo "</pre>"; exit();
        foreach($this->proof_set['pages'] as $page) {
            $status_to_change_to = 'R';
            $unq_cps_str_for_results = "{$page['topps_card_id']}-{$page['card_panel_code']}-{$page['card_panel_side']}";
            $this->project_code = $page['project_code'];
            $res_project = mysql_query("SELECT id, code, name, production_coordinator_topps FROM projects WHERE code='{$this->project_code}'");
            $this->project = mysql_fetch_assoc($res_project);
            if($this->project && $this->project['production_coordinator_topps'] == $this->user_id) {
                $this->user_is_coordinator = true;
            }

            if(empty($page['main_page_info']['page_id'])) {
                foreach($page['annotations'] as $annoKey_ => $annotation) {
                    $annotation = mysql_real_escape_string($annotation);
                    $isMaster = 0;
                    $isLicensor = 0;
                    $rootCauseId = 1;
                    $explanation = '';
                    $categoryId = 1;

                    if (isset($page['annotations_with_details'][$annoKey_])) {
                        if (!empty($page['annotations_with_details'][$annoKey_]['category_id'])) {
                            $categoryId = (int)$page['annotations_with_details'][$annoKey_]['category_id'];

                            if (!$categoryId || $categoryId < 1) {
                                $categoryId = 1;
                            }
                        }

                        if (isset($page['annotations_with_details'][$annoKey_]['is_master'])) {
                            $isMaster = (int)$page['annotations_with_details'][$annoKey_]['is_master'];
                        }

                        if (!empty($page['annotations_with_details'][$annoKey_]['root_cause_id'])) {
                            $rootCauseId = (int)$page['annotations_with_details'][$annoKey_]['root_cause_id'];

                            if (!$rootCauseId || $rootCauseId < 1) {
                                $rootCauseId = 1;
                            }
                        }

                        if (isset($page['annotations_with_details'][$annoKey_]['is_licensor'])) {
                            $isLicensor = (int)$page['annotations_with_details'][$annoKey_]['is_licensor'];
                        }

                        if (isset($page['annotations_with_details'][$annoKey_]['explanation'])) {
                            $explanation = mysql_real_escape_string($page['annotations_with_details'][$annoKey_]['explanation']);
                        }
                    }

                    mysql_query("INSERT INTO proof_set_page_annotations
                                 SET card_panel_id={$page['card_panel_id']}, card_panel_side='{$page['card_panel_side']}', dt_added=NOW(), annotation='{$annotation}', updated_by='{$this->user_id}', flow_log='impo-cps never proofed', category_id={$categoryId}, is_master={$isMaster}, is_licensor={$isLicensor}, root_cause_id={$rootCauseId}, explanation='{$explanation}'");

                    if($this->is_page_stetted($page, $annoKey_))
                        $this->add_stet_to_anno_denied(mysql_insert_id(), $this->user_id);
                }

                $this->results_of_annotations[$unq_cps_str_for_results] = "{$unq_cps_str_for_results} : Annotations added directly to the card panel side.";
            } else if($page['main_page_info']['date_checked_in'] == '0000-00-00 00:00:00' || empty($page['main_page_info']['date_checked_in'])) {
                mysql_query("UPDATE proof_set_pages SET status='{$status_to_change_to}', status_updated_by='{$this->user_id}', updated_by='{$this->user_id}', flow_log='anno added-not returned yet' WHERE id='{$page['main_page_info']['page_id']}'");
                foreach($page['annotations'] as $annoKey_ => $annotation) {
                    $annotation = mysql_real_escape_string($annotation);

                    $isMaster = 0;
                    $categoryId = 1;
                    $isLicensor = 0;
                    $rootCauseId = 1;
                    $explanation = '';

                    if (isset($page['annotations_with_details'][$annoKey_])) {
                        if (!empty($page['annotations_with_details'][$annoKey_]['category_id'])) {
                            $categoryId = (int)$page['annotations_with_details'][$annoKey_]['category_id'];

                            if (!$categoryId || $categoryId < 1) {
                                $categoryId = 1;
                            }
                        }

                        if (isset($page['annotations_with_details'][$annoKey_]['is_master'])) {
                            $isMaster = (int)$page['annotations_with_details'][$annoKey_]['is_master'];
                        }

                        if (!empty($page['annotations_with_details'][$annoKey_]['root_cause_id'])) {
                            $rootCauseId = (int)$page['annotations_with_details'][$annoKey_]['root_cause_id'];

                            if (!$rootCauseId || $rootCauseId < 1) {
                                $rootCauseId = 1;
                            }
                        }

                        if (isset($page['annotations_with_details'][$annoKey_]['is_licensor'])) {
                            $isLicensor = (int)$page['annotations_with_details'][$annoKey_]['is_licensor'];
                        }

                        if (isset($page['annotations_with_details'][$annoKey_]['explanation'])) {
                            $explanation = mysql_real_escape_string($page['annotations_with_details'][$annoKey_]['explanation']);
                        }
                    }

                    mysql_query("INSERT INTO proof_set_page_annotations
                                 SET proof_set_page_id='{$page['main_page_info']['page_id']}', dt_added=NOW(), annotation='{$annotation}', updated_by='{$this->user_id}', flow_log='anno added-not returned yet', category_id={$categoryId}, is_master={$isMaster}, is_licensor={$isLicensor}, root_cause_id={$rootCauseId}, explanation='{$explanation}'");
                    if($this->is_page_stetted($page, $annoKey_))
                        $this->add_stet_to_anno_denied(mysql_insert_id(), $this->user_id);
                }
                $anchor = "<a href='http://toppscardfactory.rex3.com/ProofReviewCenter/ProofReviewCenter.php?id={$page['main_page_info']['proof_set_id']}'>{$page['main_page_info']['proof_set_id']}</a>";
                $this->results_of_annotations[$unq_cps_str_for_results] = "{$unq_cps_str_for_results} : Annotations added to a proofset with this CPS that is out for review: {$anchor}";
            } else if($page['main_page_info']['status'] == 'R') {
                $imp_page_id = $page['main_page_info']['page_id'];
                $imp_ps_id = $page['main_page_info']['proof_set_id'];

                if(!$page['main_page_info']['is_imposition']) {
                    $cps = CardPanelSide::get_card_panel_side($page['main_page_info']['card_panel_id'], $page['card_panel_side']);
                    $last_impo_psp = $cps->shown_on_imposition(false, true);
                    if(!empty($last_impo_psp) && is_numeric($last_impo_psp['id'])) {
                        $imp_page_id = $last_impo_psp['id'];
                        $imp_ps_id = $last_impo_psp['proof_set']->id;
                    }
                }

                foreach($page['annotations'] as $annoKey_ => $annotation) {
                    $annotation = mysql_real_escape_string($annotation);
                    $isMaster = 0;
                    $categoryId = 1;
                    $isLicensor = 0;
                    $rootCauseId = 1;
                    $explanation = '';

                    if (isset($page['annotations_with_details'][$annoKey_])) {
                        if (!empty($page['annotations_with_details'][$annoKey_]['category_id'])) {
                            $categoryId = (int)$page['annotations_with_details'][$annoKey_]['category_id'];

                            if (!$categoryId || $categoryId < 1) {
                                $categoryId = 1;
                            }
                        }

                        if (isset($page['annotations_with_details'][$annoKey_]['is_master'])) {
                            $isMaster = (int)$page['annotations_with_details'][$annoKey_]['is_master'];
                        }

                        if (!empty($page['annotations_with_details'][$annoKey_]['root_cause_id'])) {
                            $rootCauseId = (int)$page['annotations_with_details'][$annoKey_]['root_cause_id'];

                            if (!$rootCauseId || $rootCauseId < 1) {
                                $rootCauseId = 1;
                            }
                        }

                        if (isset($page['annotations_with_details'][$annoKey_]['is_licensor'])) {
                            $isLicensor = (int)$page['annotations_with_details'][$annoKey_]['is_licensor'];
                        }

                        if (isset($page['annotations_with_details'][$annoKey_]['explanation'])) {
                            $explanation = mysql_real_escape_string($page['annotations_with_details'][$annoKey_]['explanation']);
                        }
                    }

                    mysql_query("INSERT INTO proof_set_page_annotations
                                 SET proof_set_page_id='{$imp_page_id}', dt_added=NOW(), annotation='{$annotation}', updated_by='{$this->user_id}', flow_log='impo-cps pend rev comp added prev ps', category_id={$categoryId}, is_master={$isMaster}, is_licensor={$isLicensor}, root_cause_id={$rootCauseId}, explanation='{$explanation}'");

                    if($this->is_page_stetted($page, $annoKey_))
                        $this->add_stet_to_anno_denied(mysql_insert_id(), $this->user_id);
                }

                if($this->does_page_effect_rex($page))
                    $this->change_effects_rex = true;

                $anchor = "<a href='http://toppscardfactory.rex3.com/ProofReviewCenter/ProofReviewCenter.php?id={$imp_ps_id}'>{$imp_ps_id}</a>";
                $this->results_of_annotations[$unq_cps_str_for_results] = "{$unq_cps_str_for_results} : Instant anno for imposition. CPS pending revised composition. Added to last PS. {$anchor}";
            } else if($page['main_page_info']['status'] == 'A') {
                if($this->user_is_coordinator || $this->user_type == 'rex') {
                    $proofed_by = $this->get_proofed_by($page);
                    $this->create_robot_proof_set($page, $proofed_by, $unq_cps_str_for_results);
                } else {
                    $cur_nxt = count($this->queued_approval_override_proof_sets);
                    $cp_side_display = ($page['card_panel_side'] === 'F' || $page['card_panel_side'] === 'FR') ? 'F': 'B';
                    $hasNonStetAnno = false;

                    foreach($page['annotations'] as $annoKey_ => $annotation) {
                        if (!$this->is_page_stetted($page, $annoKey_)) {
                            $hasNonStetAnno = true;
                            $this->queued_approval_override_proof_sets[$cur_nxt]['topps_card_id'] = $page['topps_card_id'];
                            $this->queued_approval_override_proof_sets[$cur_nxt]['panel'] = $page['card_panel_code'];
                            $this->queued_approval_override_proof_sets[$cur_nxt]['side'] = $cp_side_display;
                            $this->queued_approval_override_proof_sets[$cur_nxt]['annotation_text'] = $annotation;

                            if (isset($page['annotations_with_details'][$annoKey_])) {
                                $this->queued_approval_override_proof_sets[$cur_nxt]['annotation_text_with_details'] = $page['annotations_with_details'][$annoKey_];
                            }

                            $cur_nxt++;
                        }
                    }

                    if ($hasNonStetAnno) {
                        $this->processed_as_queued[] = $unq_cps_str_for_results;
                    }
                }
            }
        }
        $this->insert_queued_robot_proof_sets();
        $this->process_approval_overrides();
    }

    protected function insert_queued_robot_proof_sets() {
        $proofSetsTable = new ProofSets();

        $to_unlock = $proofSetsTable->robot_proof_sets(
            $this->queued_robot_proof_sets,
            $this->user_id,
            '',
            array(
                'from_subset_anno' => $this->from_subset_anno,
                'change_effects_rex' => $this->change_effects_rex,
                'from_licensor_return' => $this->from_licensor_return
            ),
            0,
            $this->change_effects_rex
        );

        foreach($to_unlock as $tu) {
            $this->unlock_panel_side($tu);
        }
    }

    public function create_robot_proof_set($page, $proofed_by, $unq_cps_str_for_results) {
        foreach($page['annotations'] as $annoKey_ => $annotation) {
            if ($this->is_page_stetted($page, $annoKey_)) {
                unset($page['annotations'][$annoKey_]);
            }
        }

        if (!count($page['annotations'])) {
            return;
        }

        $status_to_change_to = 'R';
        $cps_version = $this->get_latest_cps_version($page, $proofed_by);

        $cps = CardPanelSide::get_card_panel_side($page['card_panel_id'], $page['card_panel_side']);
        $cps->get_all_cps_proof_pages_and_sets();
        $last_impo_psp = $cps->shown_on_imposition(false, true);

        if(!empty($last_impo_psp) && is_numeric($last_impo_psp['id'])) {
            $last_ps_file = $last_impo_psp['proof_set']->toArray();
        } else {
            $last_ps_file = $this->get_latest_proof_version_for_group($page, $proofed_by, true);
        }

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
        $rnd = substr($unq_fn_grp, $rnd_pos-1, 1);
        $unq_fn_grp = substr_replace($unq_fn_grp, $robot_round_letter, $rnd_pos, 0);

        $this->queued_robot_proof_sets[$unq_fn_grp]['proof_version'] = $rnd;
        $this->queued_robot_proof_sets[$unq_fn_grp]['imposition_id'] = $last_ps_file['imposition_id'];
        $this->queued_robot_proof_sets[$unq_fn_grp]['imposition_revision'] = $last_ps_file['imposition_revision'];
        $this->queued_robot_proof_sets[$unq_fn_grp]['proof_set_type'] = $last_ps_file['proof_set_type'];
        $this->queued_robot_proof_sets[$unq_fn_grp]['robot_round_letter'] = $robot_round_letter;
        $unq_cps_str = "{$page['topps_card_id']}_{$page['card_panel_code']}_{$page['card_panel_side']}";
        $this->queued_robot_proof_sets[$unq_fn_grp]['pages'][$unq_cps_str]['cps_version'] = $cps_version;
        $this->queued_robot_proof_sets[$unq_fn_grp]['pages'][$unq_cps_str]['project_code'] = $page['project_code'];
        $this->queued_robot_proof_sets[$unq_fn_grp]['pages'][$unq_cps_str]['topps_card_id'] = $page['topps_card_id'];
        $this->queued_robot_proof_sets[$unq_fn_grp]['pages'][$unq_cps_str]['card_panel_code'] = $page['card_panel_code'];
        $this->queued_robot_proof_sets[$unq_fn_grp]['pages'][$unq_cps_str]['card_panel_side'] = $page['card_panel_side'];
        $this->queued_robot_proof_sets[$unq_fn_grp]['pages'][$unq_cps_str]['status_to_change_to'] = $status_to_change_to;
        $this->queued_robot_proof_sets[$unq_fn_grp]['pages'][$unq_cps_str]['annotations'] = $page['annotations'];

        if (isset($page['annotations_with_details'])) {
            $this->queued_robot_proof_sets[$unq_fn_grp]['pages'][$unq_cps_str]['annotations_with_details'] = $page['annotations_with_details'];
        }

        $anchor = "<a href='http://toppscardfactory.rex3.com/Dashboard/routing.php?goto_ps_from_name=1&proof_set_name={$unq_fn_grp}'>{$unq_fn_grp}</a>";
        $this->results_of_annotations[$unq_cps_str_for_results] = "{$unq_cps_str_for_results} : Placed into robot proof set: {$anchor}";

        if($this->does_page_effect_rex($page))
            $this->change_effects_rex = true;

        //echo "<pre>": print_r($this->queued_robot_proof_sets); echo "</pre>";
    }
}

?>