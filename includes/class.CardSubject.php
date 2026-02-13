<?php
class CardSubject extends Zend_Db_Table_Row_Abstract {
    public function get_subset_id_and_name() {
        $res = mysql_query("SELECT su.id, su.name
            FROM card_panels cp
            INNER JOIN subset_panels sp ON cp.subset_panel_id = sp.id
            INNER JOIN subsets su ON sp.subset_id = su.id
            WHERE
                cp.id = {$this->card_panel_id}");
        if($row = mysql_fetch_assoc($res)) {
            return $row;
        }
        return null;
    }

    public function hasMultipleSubjectsOnPanel() {
        $cpT = new CardPanels();
        if($cardPanel = $cpT->fetchById($this->card_panel_id)) {
            $subjects = $cardPanel->getSubjects();

            if(count($subjects) > 1) {
                return true;
            }
        }

        return false;
    }
}
