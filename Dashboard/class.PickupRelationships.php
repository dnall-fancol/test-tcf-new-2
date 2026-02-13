<?php
 
class PickupRelationships {
    public $card_subject;

    public function __construct($card_subject_id) {
        $card_s_res = mysql_query("SELECT
                                    cs.first_name,
                                    cs.last_name,
                                    cs.id AS card_subject_id
                                    ca.topps_card_id,
                                    ca.subset_id,
                                    su.name AS subset_name,
                                    pr.name AS project_name,
                                    pr.code AS project_code
                                   FROM card_subjects cs
                                   INNER JOIN card_panels cp ON cs.card_panel_id = cp.id
                                   INNER JOIN cards ca ON ca.id = cp.card_id
                                   INNER JOIN subsets su ON ca.subset_id = su.id
                                   INNER JOIN components co ON su.component_id = co.id
                                   INNER JOIN projects pr ON co.project_id = pr.id
                                   WHERE cs.id='{$card_subject_id}'");
        
        $this->card_subject = mysql_fetch_assoc($card_s_res);
    }

    protected function get_related_subjects() {
        $res = mysql_query("SELECT
                                ca.id AS card_subject_id
                            FROM card_subjects cs
                            INNER JOIN card_panels cp ON cs.card_panel_id = cp.id
                            INNER JOIN cards ca ON cp.card_id = ca.id
                            WHERE
                                cs.first_name='{$this->card_subject['first_name']}'
                                AND cs.last_name='{$this->card_subject['last_name']}'
                                AND cs.id!='{$this->card_subject['card_subject_id']}'");
    }
}

?>