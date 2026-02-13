<?php
 
class PickupCopier {
    protected $from_subset;
    protected $from_subset_active_cards = array();
    protected $to_subset;
    protected $to_subset_active_cards = array();
    protected $side;

    public function __construct($from_subset_id, $to_subset_id, $side) {

        $this->from_subset = $this->get_subset($from_subset_id);
        $this->from_subset_active_cards = $this->get_cards($this->from_subset['id']);

        $this->to_subset = $this->get_subset($to_subset_id);
        $this->to_subset_active_cards = $this->get_cards($this->to_subset['id']);
    }

    protected function get_cards($subset_id) {
        $cards = array();
        $res = mysql_query("SELECT
                                    cs.first_name,
                                    cs.last_name,
                                    ca.topps_card_id,
                                    su.name AS subset_name,
                                    su.id AS subset_id,
                                    ca.id AS card_id,
                                    cs.team
                                 FROM
                                    subsets su
                                    INNER JOIN cards ca ON su.id = ca.subset_id
                                    INNER JOIN card_panels cp ON ca.id = cp.card_id
                                    INNER JOIN card_subjects cs ON cp.id = cs.card_panel_id
                                 WHERE
                                    su.id={$subset_id}
                                    AND cards.active=1");

        while($row = mysql_fetch_assoc($res)) {
            if(!array_key_exists($row['card_id'], $cards)) {
                $cards[$row['card_id']][''] = $row['card_id'];
            }
        }
    }

    protected function  get_subset($subset_id) {
        $r = mysql_query("SELECT * FROM subsets WHERE id={$subset_id}");
        return mysql_fetch_assoc($r);
    }
}

class PickupCopierImage extends PickupCopier {
    
}

class PickupCopierVariable extends PickupCopier {

}

class PickupCopierCard extends PickupCopier {

}

?>