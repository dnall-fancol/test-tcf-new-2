<?php
require_once('class.ProofSetPageAnnotation.php');
require_once('class.ProofSetPages.php');
require_once('class.ProofSetPageAnnotationCategories.php');

class ProofSetPageAnnotations extends TableBaseAbstract
{
    protected $_name = 'proof_set_page_annotations';
    protected $_rowClass = 'ProofSetPageAnnotation';

    public $auto_assign_updated_by_if_exists = false;

    /**
     * @param int $id
     * @return ProofSetPageAnnotation
     */
    public function fetchById($id)
    {
        return $this->fetchRow($this->select()->where('id = ?', $id));
    }

    /**
     * @param int $id
     * @return ProofSetPageAnnotation[]
     */
    public function fetchByProofSetPageId($id)
    {
        return $this->fetchAll($this->select()->where('proof_set_page_id = ?', $id));
    }

    public function getAddressedBy($proofSetPagesId, $toppsCardId, $toppsCardPanel, $toppsCardPanelSide)
    {
        $toppsCardPanelSide = $toppsCardPanelSide[0];

        $res = mysql_query("SELECT proof_set_page_annotations.is_addressed
                            FROM proof_set_page_annotations
                            INNER JOIN proof_set_pages
                              ON proof_set_page_annotations.proof_set_page_id = proof_set_pages.id
                                AND proof_set_pages.id='$proofSetPagesId'
                            WHERE
                                proof_set_page_annotations.proof_set_page_id='$proofSetPagesId'
                                AND proof_set_pages.topps_card_id='$toppsCardId'
                                AND proof_set_pages.card_panel_code='$toppsCardPanel'
                                AND proof_set_pages.card_panel_side='$toppsCardPanelSide'
                            ORDER BY proof_set_page_annotations.id DESC
                            LIMIT 1");

        $obj = mysql_fetch_object($res);
        if ($obj) return self::getSpecificUserInfo($obj->is_addressed, 'Full Name');
    }

    public static function getSpecificUserInfo($id, $specificInfoColumn)
    {
        $res = mysql_query("SELECT * FROM users WHERE id='$id'");
        $obj = mysql_fetch_object($res);

        if ($obj) {
            if ($specificInfoColumn == 'Full Name') return $obj->first_name . " " . $obj->last_name;
            return $obj->$specificInfoColumn;
        }
        return '';
    }
}
