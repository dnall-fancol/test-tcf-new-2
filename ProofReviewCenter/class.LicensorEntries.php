<?php

require_once('../includes/class.Projects.php');

class LicensorEntries extends AnnotationEntries {
    protected $licensor_num;
    protected $prefix = "Licensor Annotation:";

    public function __construct($project_id, $annotations, $proof_comments) {
        $this->project_id = $project_id;
        @session_start();
        $this->current_user_id = (isset($_SESSION['Login']['UserID'])) ? $_SESSION['Login']['UserID'] : 0;
        $this->annotations_temp = $annotations;
        $this->proof_comments = $proof_comments;
        $res = mysql_query("SELECT * FROM projects WHERE id='{$project_id} LIMIT 1'");
        $this->project = mysql_fetch_assoc($res);
        $this->get_licensor_num();
        $this->get_assistant_brand_manager();

        $this->make_proof_set();
        $this->make_pages_and_annotations();
        ProofReview::assignProof($this->new_proof_set_id, $this->proof_set['assigned_to'], $this->proof_set['file_name'], false, '', true);
        DashCronAPI::create_refresh_queue_entry_by_proof($this->new_proof_set_id, 50);
    }

    protected function get_assistant_brand_manager()
    {
        $managerToUser = 'subject_list_editor';
        /*$managerToUser = 'assistant_brand_manager';
        $projectsClass = new Projects();
        $project = $projectsClass->fetchById($this->project_id);

        if($project->hasRelatedProjectCategoryName('Entertainment')) {
            $managerToUser = 'associate_project_manager';
        }*/

        $res = mysql_query("SELECT u.*
                            FROM projects p
                            INNER JOIN users u ON p.{$managerToUser} = u.id
                            WHERE p.id='{$this->project_id}'");

        $this->assistant_brand_manager = mysql_fetch_assoc($res);
    }

    public function make_pages_and_annotations() {
        if(!$this->proof_sets_table) { $this->proof_sets_table = new ProofSets(); }
        ksort($this->annotations_temp);
        $pg_num = 0;
        foreach($this->annotations_temp as $annotation) {
            $pg_num = $pg_num + 1;
            // insert into the pages table and get the id of insert and put into $proof_set_page_id
            // each annotation gets its own page for the purpose of licensor proofs
            $version = $this->proof_sets_table->get_latest_cps_version(array('topps_card_id' => $annotation['topps_card_id'],
                                                                             'card_panel_code' => $annotation['panel'],
                                                                             'card_panel_side' => $annotation['side'],
                                                                             'project_code' => $this->project['code']));

            mysql_query("INSERT INTO proof_set_pages
                         SET
                            proof_set_id='{$this->new_proof_set_id}',
                            page_number='{$pg_num}',
                            project_code='{$this->project['code']}',
                            topps_card_id='{$annotation['topps_card_id']}',
                            card_panel_code='{$annotation['panel']}',
                            card_panel_side='{$annotation['side']}',
                            version='{$version}'");

            $proof_set_page_id = mysql_insert_id();
            $annotation['annotation_text'] = mysql_real_escape_string($annotation['annotation_text']);
            $prefix = (isset($this->prefix)) ? $this->prefix : "";

            if(isset($annotation['annotation_text_with_details'])) {
                $card_subject_id = (isset($annotation['annotation_text_with_details']['card_subject_id'])) ?
                    $annotation['annotation_text_with_details']['card_subject_id'] : 'NULL';

                $category_id = (isset($annotation['annotation_text_with_details']['category_id'])) ?
                    $annotation['annotation_text_with_details']['category_id'] : 1;

                $is_master = (isset($annotation['annotation_text_with_details']['is_master'])) ?
                    (int)$annotation['annotation_text_with_details']['is_master'] : 0;

                $is_licensor = (isset($annotation['annotation_text_with_details']['is_licensor'])) ?
                    (int)$annotation['annotation_text_with_details']['is_licensor'] : 0;

                $root_cause_id = (isset($annotation['annotation_text_with_details']['root_cause_id'])) ?
                    $annotation['annotation_text_with_details']['root_cause_id'] : 1;

                $explanation = (isset($annotation['annotation_text_with_details']['explanation'])) ?
                    mysql_real_escape_string($annotation['annotation_text_with_details']['explanation']) : '';

                mysql_query("INSERT INTO proof_set_page_annotations
                             SET
                                proof_set_page_id='{$proof_set_page_id}',
                                dt_added=NOW(),
                                updated_by={$this->current_user_id},
                                card_subject_id={$card_subject_id},
                                category_id={$category_id},
                                is_master={$is_master},
                                is_licensor={$is_licensor},
                                root_cause_id={$root_cause_id},
                                explanation='{$explanation}', 
                                annotation='{$prefix} {$annotation['annotation_text']}'");
            } else {
                $category_id = (isset($annotation['category_id'])) ?
                    (int)$annotation['category_id'] : 1;

                $is_master = (isset($annotation['is_master'])) ?
                    (int)$annotation['is_master'] : 0;

                $root_cause_id = (isset($annotation['root_cause_id'])) ?
                    (int)$annotation['root_cause_id'] : 1;

                $is_licensor = (isset($annotation['is_licensor'])) ?
                    (int)$annotation['is_licensor'] : 0;

                $explanation = (isset($annotation['explanation'])) ?
                    mysql_real_escape_string($annotation['explanation']) : '';

                mysql_query("INSERT INTO proof_set_page_annotations
                             SET
                                proof_set_page_id='{$proof_set_page_id}',
                                dt_added=NOW(),
                                updated_by={$this->current_user_id},
                                category_id={$category_id},
                                is_master={$is_master},
                                is_licensor={$is_licensor},
                                root_cause_id={$root_cause_id},
                                explanation='{$explanation}',
                                annotation='{$prefix} {$annotation['annotation_text']}'");
            }
        }
    }

    public function get_licensor_num() {
        $res = mysql_query("SELECT
                                ps.licensor_num
                            FROM proof_sets ps
                            INNER JOIN proof_set_pages psp ON psp.proof_set_id = ps.id
                            WHERE
                                ps.licensor_num!='0'
                                AND psp.project_code='{$this->project['code']}'
                                AND psp.is_blank='0'
                            ORDER BY
                                ps.licensor_num DESC
                            LIMIT 1");

        if(mysql_num_rows($res) == 0) {
            $this->licensor_num = 1;
        } else {
            $row = mysql_fetch_assoc($res);
            $this->licensor_num = $row['licensor_num'] + 1;
        }
    }

    public function make_proof_set() {
        $this->proof_set['file_name'] = "{$this->project['code']}_LICENSOR_{$this->licensor_num}.pdf";
        $this->proof_set['licensor_num'] = $this->licensor_num;
        $this->proof_set['file_path'] = "";
        $this->proof_set['assigned_to'] = $this->assistant_brand_manager['id'];
        $this->proof_set['proof_set_type'] = "4";
        $this->proof_set['proof_set_log'] = "{$this->proof_comments}";

        if(empty($this->proof_set['assigned_to']))
            $this->proof_set['assigned_to'] = 68;

        mysql_query("INSERT INTO proof_sets
                     SET
                        file_name='{$this->proof_set['file_name']}',
                        licensor_num='{$this->proof_set['licensor_num']}',
                        file_path='{$this->proof_set['file_path']}',
                        assigned_to='{$this->proof_set['assigned_to']}',
                        date_published=NOW(),
                        date_checked_out=NOW(),
                        proof_set_type='{$this->proof_set['proof_set_type']}',
                        proof_set_log='{$this->proof_set['proof_set_log']}',
                        created_by={$this->current_user_id}");
        //echo mysql_error();
        $this->new_proof_set_id = mysql_insert_id();
    }
}

?>