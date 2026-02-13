<?php

require_once('class.SubjectLists.php');

class SubjectListChangeDetail extends Zend_Db_Table_Row_Abstract {
    public $detailed_change_tracker  = array();
    public $subject_list = null;

    protected static $SubjectListsClass = null;

    public function init() {
        $this->decode_changes();

        if(!self::$SubjectListsClass) self::$SubjectListsClass = new SubjectLists();
        $this->subject_list = self::$SubjectListsClass->fetchById($this->subject_list_id);
    }

    public function decode_changes() {
        $this->detailed_change_tracker = json_decode($this->upload_details, true);
    }

    public static function get_detailed_info_from_cs_id($card_subject_id) {
        $q = "
            SELECT
                co.name component_name,
                sp.panel_code,
                cs.subject_number,
                ca.topps_card_id
            FROM card_subjects cs
            INNER JOIN card_panels cp ON cs.card_panel_id = cp.id
            INNER JOIN subset_panels sp ON cp.subset_panel_id = sp.id
            INNER JOIN cards ca ON cp.card_id = ca.id
            INNER JOIN subsets su ON ca.subset_id = su.id
            INNER JOIN components co ON su.component_id = co.id
            WHERE cs.id = {$card_subject_id}
        ";

        $res = mysql_query($q);
        return mysql_fetch_assoc($res);
    }
}

?>