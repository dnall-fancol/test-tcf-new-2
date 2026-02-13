<?php

/**
 * @property int $id
 * @property int $form_id
 * @property int $subset_id
 * @property string $created_at
 * @property int $created_by_user_id
 */
class FormSubset extends Zend_Db_Table_Row_Abstract
{
    protected $_form = null;

    public function getForm()
    {
        if ($this->_form !== null) {
            return $this->_form;
        }

        $formsT = new Forms();
        $this->_form = $formsT->fetchById($this->form_id);
        return $this->_form;
    }

    public function getSubset()
    {
        $subsetsT = new Subsets();
        return $subsetsT->fetchById($this->subset_id);
    }

    public function getCards()
    {
        $cards = array();

        $q = "SELECT ca.id as rex_card_id, ca.topps_card_id, trim(cas.form) as cs_form_num, cap.id as rex_card_panel_id, sup.panel_code
                FROM subsets su
                INNER JOIN cards ca ON su.id = ca.subset_id AND ca.active = 1
                INNER JOIN card_panels cap ON ca.id = cap.card_id
                INNER JOIN card_subjects cas ON cap.id = cas.card_panel_id AND cas.form LIKE '%{$this->getForm()->name}%'
                INNER JOIN subset_panels sup ON cap.subset_panel_id = sup.id
                WHERE su.id = {$this->subset_id}
                GROUP BY cap.id
                ORDER BY ca.topps_card_id, sup.panel_code";

        $res = mysql_query($q);

        while ($row = mysql_fetch_assoc($res)) {
            $csFormNum = (int)filter_var($row['cs_form_num'], FILTER_SANITIZE_NUMBER_INT);

            if ($csFormNum === (int)$this->getForm()->name) {
                $cards[] = $row;
            }
        }

        return $cards;
    }
}
