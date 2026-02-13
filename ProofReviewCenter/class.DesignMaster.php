<?php
require_once('../includes/config.inc.php');
require_once('../includes/class.Document.php');
require_once('../includes/class.Login.php');
require_once('../Scheduling/ScheduleQuickDateFuncs.php');
require_once('class.DesignMasterPage.php');

class DesignMaster extends Document {
    public $all_approved = false;
    public $all_rejected = false;
    public $num_approved = 0;
    public $num_rejected = 0;
    public $complete = null;
    public $previous_version_ids = array();

    public function __construct($arr, $load_pages = false) {
        foreach($arr as $k=>$v) {
            if(property_exists($this, "{$k}"))
                $this->{$k} = $v;
        }

        if($load_pages) $this->load_pages();

        $this->project['code'] = $arr['project_code'];
        $this->project['name'] = $arr['project_name'];
        $this->project['id'] = $arr['project_id'];
        $this->project['category_name'] = $arr['category_name'];
        $this->project['category_id'] = $arr['category_id'];
        $this->project['division_id'] = $arr['division_id'];
        $this->get_changeable();
        $this->check_all_status();

        // create a query to get the previous version ids comma sep
        $prevRes = mysql_query("
            SELECT id
            FROM documents
            WHERE
                uploaded_name = '{$this->uploaded_name}'
                AND version < {$this->version}
            ORDER BY version DESC");
        while($prevRow = mysql_fetch_assoc($prevRes)) {
            $this->previous_version_ids[] = $prevRow['id'];
        }
        $this->previous_version_ids = array_unique($this->previous_version_ids);
    }

    public static function get_from_filters($filters_arr) {
        $where = ' d.published=1';
        $filter_out_completed = false;

        if(isset($filters_arr['filter_dmproject']))
            $where .= " AND pr.code='{$filters_arr['filter_dmproject']}'";

        if(isset($filters_arr['filter_subset']))
            $where .= " AND dpc.category_id={$filters_arr['filter_subset']}";

        if(isset($filters_arr['filter_document_type_id']))
            $where .= " AND d.document_type_id={$filters_arr['filter_document_type_id']}";

        if(isset($filters_arr['filter_returned']))
            $where .= " AND d.returned={$filters_arr['filter_returned']}";

        if(isset($filters_arr['filter_downloaded'])) {
            if($filters_arr['filter_downloaded'] == 'not_downloaded')
                $where .= " AND d.downloaded_by=0";
            else if($filters_arr['filter_downloaded'] == 'downloaded')
                $where .= " AND d.downloaded_by<>0";
        }

        if(isset($filters_arr['filter_assigned'])) {
            if($filters_arr['filter_assigned'] == 'not_assigned') {
                $where .= " AND d.assigned_to=0";
                $filter_out_completed = true;
            } else if($filters_arr['filter_assigned'] == 'assigned') {
                $where .= " AND d.assigned_to<>0";
            } else {
                $where .= " AND d.assigned_to={$filters_arr['assigned_to']}";
            }
        }

        $res = mysql_query("" . self::$to_select . "
                            FROM documents d
                            " . self::$to_join . "
                            LEFT JOIN document_pages dc ON d.id = dc.document_id
                            LEFT JOIN document_page_categories dpc ON dc.id = dpc.document_page_id
                            WHERE
                                {$where}
                                AND pr.active
                                AND NOT pr.shipped_product
                            GROUP BY d.id
                            ORDER BY d.uploaded_name ASC, d.version DESC");

        $iteratedDMsVersionGreater1 = array();
        $usersWithProofRole = Login::getAllUsersForDMSelect();

        while($row = mysql_fetch_assoc($res)) {
            $design_master = new DesignMaster($row);

            $dmVersionI = intval($design_master->version);
            if($filter_out_completed && $design_master->is_complete()) {
                continue;
            }
            if(isset($iteratedDMsVersionGreater1[$design_master->uploaded_name])) {
                continue; // only display latest version of DM. Remove all previous versions.
            }
            if($dmVersionI > 1) {
                $iteratedDMsVersionGreater1[$design_master->uploaded_name] = $dmVersionI;
            }
            $subIds = implode(',', $design_master->get_subset_ids_in_doc());
            echo "<tr id='dmid_{$design_master->id}' data-project='{$design_master->project['code']}' data-subsets='{$subIds}' class='dm_row ".$design_master->get_classes()."'>";

            if(!$design_master->is_assigned && !($design_master->all_approved && $design_master->is_returned))
                $checked = " checked='checked'";
            else
                $checked = '';

            echo "<td><input{$checked} class='dm_chk' type='checkbox'/></td>";
            if($design_master->is_published)
                echo "<td><a href='DocumentReview.php?document_id={$design_master->id}'>{$design_master->uploaded_name}</a></td>";
            else
                echo "<td>{$design_master->uploaded_name}</td>";
            echo "<td>".$design_master->version."</td>";
            echo "<td>".$design_master->dt_published_str."</td>";
            echo "<td>".$design_master->g_uploaded_by('username')."</td>";
            echo "<td>".$design_master->g_downloaded_by('username')."</td>";
            echo "<td>".$design_master->dt_downloaded_str."</td>";

            echo "<td>";
            if($design_master->is_complete()) {
                $hide_select_user_all_approved = " display: none; ";
                echo "<span class='dm_is_complete'>Complete</span>";
            } else {
                $hide_select_user_all_approved = '';
            }
            echo "<select id='assign_proof_to' style='{$hide_select_user_all_approved}'>
                    <option value='0'>Route to:</option>";
            while($proofUserRow = mysql_fetch_assoc($usersWithProofRole)) {
                $selected_ = ($proofUserRow['user_id'] == $design_master->assigned_to) ? "selected='selected'" : '';
                echo "<option {$selected_} value='{$proofUserRow['user_id']}'>{$proofUserRow['first_name']} {$proofUserRow['last_name']}</option>";
            }
            mysql_data_seek($usersWithProofRole, 0);
            echo "</select>";
            echo "</td>";

            $users_with_assignment[$design_master->assigned_to] = "{$design_master->assigned_to_usr['first_name']} {$design_master->assigned_to_usr['last_name']}";

            if($design_master->is_returned)
                echo "<td>".$design_master->dt_returned_str."</td>";
            else
                echo "<td>".$design_master->dt_assigned_str."</td>";

            if($design_master->all_approved/* && !$design_master->is_returned*/)
                echo "<td><img title='All pages approved' src='../images/accept.png' class='status_img'/></td>";
            else if($design_master->all_rejected)
                echo "<td><img title='All pages rejected' src='../images/red_x.png' class='status_img'/></td>";
            else
                echo "<td></td>";

            echo "<td class='subs_in_doc_wrapper'>".$design_master->show_subsets_in_dm_list()."</td>";
            echo "</tr>";
        }
    }

    public static function get_all_design_masters($hide_shipped = false)
    {
        if ($hide_shipped)
            $hideShippedWhere = " AND pr.shipped_product=0 ";
        else
            $hideShippedWhere = '';

        $res = mysql_query("" . self::$to_select . "
                            FROM documents d
                            " . self::$to_join . "
                            WHERE
                                d.published
                                {$hideShippedWhere}
                            ORDER BY pr.code");

        return self::load_from_res($res);
    }

    public static function load_from_res($res, $load_pages = false) {
        $docs = array();

        if(is_array($res)) {
            foreach($res as $row) {
                self::parse_res_row($row, $docs, $load_pages);
            }
        } else {
            while($row = mysql_fetch_assoc($res)) {
                self::parse_res_row($row, $docs, $load_pages);
            }
        }

        return $docs;
    }

    public static function parse_res_row($row, &$docs, $load_pages = false) {
        $dm = new DesignMaster($row, $load_pages);
        $docs[] = $dm;
    }

    public function is_complete() {
        if($this->complete !== null) return $this->complete;
        if(($this->all_approved && $this->is_returned) ||
            (Document::get_current_version($this->uploaded_name, true, $this->document_type_id) > $this->version)) {
            $this->complete = true;
        } else {
            $this->complete = false;
        }
        return $this->complete;
    }

    public function check_if_all_approved() {
        $this->check_all_status();
        return $this->all_approved;
    }

    public function check_all_status() {
        $res = mysql_query("SELECT status FROM document_pages WHERE document_id={$this->id}");

        $all_approved = true;
        $all_rejected = true;
        $this->num_approved = 0;
        $this->num_rejected = 0;

        while($row = mysql_fetch_assoc($res)) {
            if($row['status'] != 'A')
                $all_approved = false;
            else
                $this->num_approved++;

            if($row['status'] != 'R')
                $all_rejected = false;
            else
                $this->num_rejected++;
        }

        $this->all_approved = $all_approved;
        $this->all_rejected = $all_rejected;
    }

    public function show_subsets_in_dm_list() {
        $this->get_subsets_in_doc();
        $subs = "";
        $subs_count = 0;
        $subsetsTable = new Subsets();

        foreach($this->subsets_in_doc as $subset) {
            $subset_o = $subsetsTable->fetchById($subset['id']);
            $sub_name = ($subset_o) ? $subset_o->gName() : $subset['name'];

            $subs .= "<span id='subsetindocid_{$this->id}_{$subset['id']}' class='subset_in_doc'>".ucwords(strtolower($sub_name))."</span>";
            $subs_count++;
        }

        if($subs_count > 1) $subs .= "<img src='../ProofReviewCenter/img/add.png' class='extra_subs'/>";

        return $subs;
    }

    public function get_subset_ids_in_doc() {
        $this->get_subsets_in_doc();
        $ids = array();
        foreach($this->subsets_in_doc as $subset) {
            $ids[] = $subset['id'];
        }
        return $ids;
    }

    /**
     * @param $project_id
     * @param $document_type_id
     * @return DesignMaster[]
     */
    public static function get_documents_for_project($project_id, $document_type_id = 1)
    {
        $res = mysql_query(self::$to_select . "
                            FROM documents d
                            INNER JOIN document_pages dp ON d.id = dp.document_id
                            INNER JOIN document_page_categories dpc ON dp.id = dpc.document_page_id
                            " . self::$to_join . "
                            WHERE
                                d.project_id={$project_id}
                                AND d.document_type_id={$document_type_id}
                                AND d.published = 1
                                AND d.returned = 1
                            GROUP BY
                                d.uploaded_name, d.version
                            ORDER BY
                                d.dt_added");

        $dms = array();
        $checked_dms = array();

        while ($row = mysql_fetch_assoc($res)) {
            if (!isset($checked_dms[$row['uploaded_name']])) {
                $dms[] = $row;
                $checked_dms[$row['uploaded_name']] = true;
            }
        }

        return self::load_from_res($dms, true);
    }

    public static function get_latest_documents_for_subset($subset_id, $document_type_id = 1) {
        $res = mysql_query(self::$to_select."
                            FROM documents d
                            INNER JOIN document_pages dp ON d.id = dp.document_id
                            INNER JOIN document_page_categories dpc ON dp.id = dpc.document_page_id
                            ".self::$to_join."
                            WHERE
                                dpc.category_id={$subset_id}
                                AND d.document_type_id={$document_type_id}
                            GROUP BY
                                d.uploaded_name, d.version
                            ORDER BY
                                d.uploaded_name ASC, d.version DESC");

        $dms = array();
        $checked_dms = array();

        while($row = mysql_fetch_assoc($res)) {
            $unq_dm = "{$row['uploaded_name']}";
            if(!isset($checked_dms[$unq_dm])) {
                $dms[] = $row;
                $checked_dms[$unq_dm] = true;
            }
        }

        return self::load_from_res($dms, true);
    }

    /**
     * @param int $subset_id
     * @param int $document_type_id
     * @return Document[]
     */
    public static function get_out_for_proof_for_subset($subset_id, $document_type_id = 1) {
        $res = mysql_query(self::$to_select."
                            FROM documents d
                            INNER JOIN document_pages dp ON d.id = dp.document_id
                            INNER JOIN document_page_categories dpc ON dp.id = dpc.document_page_id
                            ".self::$to_join."
                            WHERE
                                dpc.category_id={$subset_id}
                                AND d.published=1
                                AND d.returned=0
                                AND d.document_type_id={$document_type_id}
                            GROUP BY d.id");

        $dms = array();
        while($row = mysql_fetch_assoc($res)) {
            $dms[] = $row;
        }
        return self::load_from_res($dms, true);
    }

    /**
     * @param int $userId
     * @param int $document_type_id
     * @param null|array $ignoreDocumentIds
     * @return Document[]
     */
    public static function get_out_for_proof_for_user_assigned($userId, $document_type_id = 1, $ignoreDocumentIds = null) {
        if ($ignoreDocumentIds && count($ignoreDocumentIds)) {
            $ignoreDocumentIdsSql = " AND d.id NOT IN (" . implode(",", $ignoreDocumentIds) . ") ";
        } else {
            $ignoreDocumentIdsSql = " ";
        }

        $res = mysql_query(self::$to_select."
                            FROM documents d
                            INNER JOIN document_pages dp ON d.id = dp.document_id
                            INNER JOIN document_page_categories dpc ON dp.id = dpc.document_page_id
                            ".self::$to_join."
                            WHERE
                                d.assigned_to={$userId}
                                AND d.published=1
                                AND d.returned=0
                                AND d.document_type_id={$document_type_id}
                                {$ignoreDocumentIdsSql}
                            GROUP BY d.id");

        $dms = array();

        while($row = mysql_fetch_assoc($res)) {
            $dms[] = $row;
        }

        return self::load_from_res($dms, true);
    }

    public static function get_out_for_proof(&$projectCodeOptions, $filter_options, &$subsetsBeingShown, &$projectsInProofSet)
    {
        if (!empty($filter_options['assignmentUser'])) {
            $assignedToUserIdSql = " AND d.assigned_to = {$filter_options['assignmentUser']} ";
        } else {
            $assignedToUserIdSql = '';
        }

        $q = self::$to_select . "
                            FROM documents d
                            " . self::$to_join . "
                            WHERE
                                d.published=1
                                AND d.returned=0
                                {$assignedToUserIdSql}";

        $res = mysql_query($q);
        $dm_arr = self::load_from_res($res);
        return self::format_for_prc($dm_arr, $projectCodeOptions, $filter_options, $subsetsBeingShown, $projectsInProofSet);
    }

    /**
     * @param Document[] $dm_arr
     * @param $projectCodeOptions
     * @param $filter_options
     * @param $subsetsBeingShown
     * @param $projectsInProofSet
     * @return array
     */
    public static function format_for_prc($dm_arr, &$projectCodeOptions, $filter_options, &$subsetsBeingShown, &$projectsInProofSet) {
        $prc_dm_arr = array();
        foreach($dm_arr as $i => $dm) {

            if($filter_options['projectToShow']) {
                if($filter_options['projectToShow'] != $dm->project['code']) {
                    $projectCodeOptions[] = $dm->project['code'];
                    continue;
                } else {
                    array_unshift($projectCodeOptions, $dm->project['code']);
                }
            } else {
                $projectCodeOptions[] = $dm->project['code'];
            }

            $dm->get_subsets_in_doc();
            $r1 = '';
            foreach($dm->subsets_in_doc as $sub_in_doc) {
                if (isset($projectsInProofSet["{$sub_in_doc['id']}~{$dm->project['code']}"])) {
                    continue;
                }

                $projectsInProofSet["dm{$sub_in_doc['id']}~{$dm->project['code']}"] = "{$sub_in_doc['id']}~{$sub_in_doc['name']}";

                $subsetNameDisp = "{$dm->project['code']} {$sub_in_doc['name']}";

                if(!array_key_exists($sub_in_doc['id'], $subsetsBeingShown) && !in_array($subsetNameDisp, $subsetsBeingShown)) {
                    $subsetsBeingShown[$sub_in_doc['id']] = $subsetNameDisp;
                }

                if(empty($r1)) {
                    $schedPrep = ScheduleQuickDateFuncs::dateForMilestoneAndSubset('prepro_meet', $sub_in_doc['id'], ScheduleQuickDateFuncs::DATE_TYPE_ESTIMATED, true, true);

                    if ($schedPrep) {
                        $r1 = date('m/d/y', strtotime($schedPrep));
                    }
                }
            }

            if($filter_options['sportToShow'] && $filter_options['sportToShow'] != $dm->project['category_id'])
                continue;

            if($filter_options['divisionToShow'] && $filter_options['divisionToShow'] != $dm->project['division_id'])
                continue;

            if($filter_options['typeToShow'] && $filter_options['typeToShow'] != 'dmtype_'.$dm->document_type_id)
                continue;

            if($filter_options['subsetToShow']) {
                $is_in_doc = false;
                foreach($dm->subsets_in_doc as $sub_in_doc) {
                    if($sub_in_doc['id'] == $filter_options['subsetToShow'])
                        $is_in_doc = true;
                }
                if(!$is_in_doc)
                    continue;
            }

            if($filter_options['statusToShow']) {
                if($filter_options['statusToShow'] == 'Checked out') {
                    if($dm->is_downloaded)
                        continue;
                } else if($filter_options['statusToShow'] == 'Not checked out') {
                    if(!$dm->is_downloaded)
                        continue;
                }
            }

            $prc_dm_arr[$i]['id'] = 'dm_'.$dm->id;
            $prc_dm_arr[$i]['file_name_url'] = $dm->uploaded_name;
            $prc_dm_arr[$i]['link'] = "<a class=\"viewAnnotations\" href=\"DocumentReview.php?document_id={$dm->id}\">View</a>";
            $prc_dm_arr[$i]['file_name'] = "<b>{$dm->get_document_type_name()}</b> " . substr($dm->uploaded_name, 0, -4);
            $prc_dm_arr[$i]['date_published'] = date("m/d/Y g:i A", strtotime($dm->dt_published));
            $prc_dm_arr[$i]['date_assigned'] = ($dm->dt_assigned) ? date("m/d/Y g:i A", strtotime($dm->dt_assigned)) : '';
            $prc_dm_arr[$i]['version'] = $dm->version;
            $prc_dm_arr[$i]['card_panel_sides_num'] = '-';
            $prc_dm_arr[$i]['first_card_in_proof_link'] = '-';
            $prc_dm_arr[$i]['first_card_in_proof'] = '';
            if($dm->assigned_to_usr && is_object($dm->assigned_to_usr)) {
                $prc_dm_arr[$i]['assigned_to_full_name'] = $dm->assigned_to_usr->first_name . ' ' . $dm->assigned_to_usr->last_name;
                $prc_dm_arr[$i]['assigned_to'] = $dm->assigned_to_usr->id;
            } else {
                $prc_dm_arr[$i]['assigned_to_full_name'] = '';
                $prc_dm_arr[$i]['assigned_to'] = 0;
            }

            $prc_dm_arr[$i]['files_to_printer_date'] = $r1;
        }
        return $prc_dm_arr;
    }

    /**
     * @param int $dm_id
     * @return DesignMaster
     */
    public static function get_by_id($dm_id) {
        $res = mysql_query("" . self::$to_select . "
                            FROM documents d
                            " . self::$to_join . "
                            WHERE d.id={$dm_id}");
        if(mysql_num_rows($res) === 0) { return null; }
        return array_shift(self::load_from_res($res));
    }

    public static function load($document_id) {
        $doc = self::get_by_id($document_id);
        if($doc == null) { return null; }
        $doc->load_pages();
        return $doc;
    }
}

if(isset($_POST)) {
    //require_once('../login/loginChecker.php');

    if(isset($_POST['get_from_filters'])) {
        DesignMaster::get_from_filters($_POST['get_from_filters']);
    } else if(isset($_POST['publish_document'])) {
        Document::publish($_POST['publish_document']);
    } else if(isset($_POST['change_assignment'])) {
        DesignMaster::change_assignment($_POST['change_assignment'], $_POST['new_assignment_id']);
    } else if(isset($_POST['change_assignment_bulk'])) {
        $dm_ids = explode(",", $_POST['change_assignment_bulk']);
        foreach($dm_ids as $dm_id) {
            if(empty($dm_id)) continue;
            DesignMaster::change_assignment($dm_id, $_POST['new_assignment_id']);
        }
    } else if(isset($_POST['load_dm'])) {
        $dm = DesignMaster::load($_POST['load_dm']);
        if($dm === null) { echo json_encode(array('no_doc_found'=>true)); exit(); }
        echo json_encode($dm);
    } else if(isset($_POST['return_document_to_rex'])) {
        if(isset($_POST['submit'])) {
            $dm_name = '';

            if (!empty($_FILES["file"]["name"])) {
                $dm_name = $_FILES["file"]["name"];
                $folder = "../ProofReviewCenter/design_master_return_uploads/";

                if( file_exists($folder . $dm_name) ) {
                    $dm_name_arr = explode(".", $dm_name);
                    $dm_name_arr[0] .= "_" . mt_rand();
                    $dm_name = implode(".", $dm_name_arr);
                }

                move_uploaded_file($_FILES["file"]["tmp_name"], $folder . $dm_name);
            }

            $usersTable = new Users();
            $user_returning = $usersTable->fetchById($_SESSION['Login']['UserID']);
            $returned_by = ($user_returning && is_numeric($user_returning->id)) ? (int)$user_returning->id : 0;
            $dm_name = mysql_real_escape_string($dm_name);
            $retDocId = (int)$_POST['return_document_to_rex'];

            if ($retDocId) {
                mysql_query("UPDATE documents SET returned=1, returned_name='{$dm_name}', returned_by={$returned_by}, dt_returned=NOW() WHERE id={$retDocId}");
            }
        }

        Header("Location: ../ProofReviewCenter/DocumentReview.php?document_id={$_POST['return_document_to_rex']}");
        exit();
    } else if(isset($_POST['return_document_to_rex_no_upload'])) {
        Document::return_to_rex($_POST['return_document_to_rex_no_upload']);
    } else if(isset($_POST['unpublish'])) {
        mysql_query("UPDATE documents SET published=0 WHERE id={$_POST['unpublish']}");
    } else if(isset($_POST['republish'])) {
        mysql_query("UPDATE documents SET published=1 WHERE id={$_POST['republish']}");
    } else if(isset($_POST['attach_subset_to_page'])) {
        mysql_query("INSERT INTO document_page_categories SET document_page_id={$_POST['attach_subset_to_page']}, category_id={$_POST['attach_subset_to_page_']}");
        echo mysql_insert_id();
    } else if(isset($_REQUEST['get_latest_documents_for_subset'])) {
        $dms = DesignMaster::get_latest_documents_for_subset($_REQUEST['get_latest_documents_for_subset']);
        echo json_encode($dms);
    }
}
