<?php

require_once('../includes/config.inc.php');
require_once('class.InstantEntries.php');
require_once('class.LicensorEntries.php');
require_once('class.ImposedEntries.php');
require_once('../includes/class.ProofSets.php');
require_once('../includes/class.DashCronAPI.php');

//!
//  This class is used for licensor annotations
//  When users select 'Licensor Annotation' in the annotationEntry.php page
//  the annotations are sent here to create a licensor proofset for Topps to review
//
//  If a non licensor is sent here, it is used to parse the JSON into pages for the AnnotationFlow

abstract class AnnotationEntries {
    protected $project_id;
    protected $annotations_temp;
    protected $pages = Array();
    protected $proof_set = Array();
    protected $proof_comments;
    public $new_proof_set_id;
    protected $project;
    protected $assistant_brand_manager;
    protected $current_user_id = 0;
    protected $proof_sets_table = null;
    protected $prefix = "";

    public abstract function __construct();

    protected function get_assistant_brand_manager() {
        $res = mysql_query("SELECT u.*
                            FROM projects p
                            INNER JOIN users u ON p.assistant_brand_manager = u.id
                            WHERE p.id='{$this->project_id}'");
        $this->assistant_brand_manager = mysql_fetch_assoc($res);
    }

    public function make_pages_and_annotations() {
        if(!$this->proof_sets_table) { $this->proof_sets_table = new ProofSets(); }
        ksort($this->annotations_temp);

        if($this->current_user_id == 0) {
            @session_start();
            $this->current_user_id = (isset($_SESSION['Login']) && isset($_SESSION['Login']['UserID'])) ? $_SESSION['Login']['UserID'] : 0;
        }

        foreach($this->annotations_temp as $annotation) {
            $unq_row = $annotation['unique_row_str'];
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

                // insert into the pages table and get the id of insert and put into $proof_set_page_id
                mysql_query("INSERT INTO proof_set_pages
                             SET
                                proof_set_id='{$this->pages[$unq_row]['proof_set_id']}',
                                page_number='{$this->pages[$unq_row]['page_number']}',
                                project_code='{$this->pages[$unq_row]['project_code']}',
                                topps_card_id='{$this->pages[$unq_row]['topps_card_id']}',
                                card_panel_code='{$this->pages[$unq_row]['card_panel_code']}',
                                card_panel_side='{$this->pages[$unq_row]['card_panel_side']}',
                                version='{$this->pages[$unq_row]['version']}'");
                $proof_set_page_id = mysql_insert_id();
            }
            $this->pages[$unq_row]['annotations'][] = $annotation['annotation_text'];
            $annotation['annotation_text'] = mysql_real_escape_string($annotation['annotation_text']);
            mysql_query("INSERT INTO  proof_set_page_annotations
                         SET
                            proof_set_page_id='{$proof_set_page_id}',
                            dt_added=NOW(),
                            updated_by={$this->current_user_id},
                            annotation='{$annotation['annotation_text']}'");
        }
    }

    protected function force_gc() {
        // when rejecting 200+ cps subsets php server uses a substantial amount of memory
        // use this hack to force garbage collection since gc_collect_cycles() is only available PHP >= 5.3.0
        memory_get_usage(true);
    }
}

if(!isset($hide_default_anno_entry) && isset($_REQUEST['annotation_objects'])) {
    $annotations_arr = json_decode($_REQUEST['annotation_objects'], true);
    $project_id = $_REQUEST['project_id'];
    $proof_comments = $_REQUEST['proof_comments'];
}

if(isset($_REQUEST['licensor'])) {
    $entry = new LicensorEntries($project_id, $annotations_arr, $proof_comments);
}

if(isset($_REQUEST['instant']) || isset($_REQUEST['imposed'])) {
    if(isset($_REQUEST['force_anno_queue']) && $_REQUEST['force_anno_queue'] == 1) {
        $force_queue = true;
    } else {
        $force_queue = false;
    }

    if(isset($_REQUEST['is_subset_annotation_type']) && $_REQUEST['is_subset_annotation_type'] == 1) {
        $is_subset_anno_type = true;
    } else {
        $is_subset_anno_type = false;
    }

    if(isset($_REQUEST['current_user_force']))
        $user_current = $_REQUEST['current_user_force'];
    else
        $user_current = null;

    if(isset($_REQUEST['force_approvals_for_approved']))
        $force_approvals_for_approved = true;
    else
        $force_approvals_for_approved = false;

    if(isset($_REQUEST['instant']))
        $entry = new InstantEntries($project_id, $annotations_arr, $proof_comments, $force_queue, true, $is_subset_anno_type, $user_current, $force_approvals_for_approved);
    else if(isset($_REQUEST['imposed']))
        $entry = new ImposedEntries($project_id, $annotations_arr, $proof_comments, $force_queue);
}

?>