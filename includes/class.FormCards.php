<?php

require_once('class.CardPanels.php');
require_once('class.FormCard.php');
require_once('class.Licensor.php');

class FormCards extends TableBaseAbstract
{
    protected $_name = 'form_cards';
    protected $_rowClass = 'FormCard';

    public function fetchById($id)
    {
        return $this->fetchRow($this->select()->where('id = ?', $id));
    }

    /**
     * @param $formId
     * @return FormCard[]
     */
    public function fetchByFormId($formId, $withCPSOnly = false)
    {
        $q = $this
            ->select()
            ->where('form_cards.form_id = ?', $formId)
            ->order('form_cards.position');

        if ($withCPSOnly) {
            $q->where('form_cards.card_panel_id IS NOT NULL');
        }

        return $this->fetchAll($q);
    }

    /**
     * @param $formId
     * @param $side
     * @return FormCard[]
     */
    public function fetchByFormIdAndSide($formId, $side)
    {
        $q = $this
            ->select()
            ->where('form_cards.form_id = ?', $formId)
            ->where('form_cards.card_panel_id IS NOT NULL')
            ->where('form_cards.card_panel_side = ?', $side)
            ->order('form_cards.position');

        return $this->fetchAll($q);
    }

    /**
     * @param $formId
     * @param $position
     * @return FormCard
     */
    public function fetchByFormIdAndPosition($formId, $position)
    {
        $q = $this
            ->select()
            ->where('form_cards.form_id = ?', $formId)
            ->where('form_cards.position = ?', $position);

        return $this->fetchRow($q);
    }

    /**
     * @param int $formId
     * @param int $cardPanelId
     * @param string $side
     * @return FormCard
     */
    public function fetchByFormIdAndCPS($formId, $cardPanelId, $side)
    {
        $q = $this
            ->select()
            ->where('form_cards.form_id = ?', $formId)
            ->where('form_cards.card_panel_id = ?', $cardPanelId)
            ->where('form_cards.card_panel_side = ?', $side);

        return $this->fetchRow($q);
    }

    /**
     * @param int $formId
     * @param int $position
     * @param CardPanel|null $cardPanel
     * @param string|null $side
     * @param int $userId
     * @param string|null $rotation
     * @return FormCard
     */
    public function assignCPSToFormCard($formId, $position, $cardPanel, $side, $userId, $rotation = null)
    {
        $formCard = $this->fetchByFormIdAndPosition($formId, $position);

        if (!$rotation) {
            $rotation = ($cardPanel && $cardPanel->orientation === 'H') ? 'D' : 'L';
        }

        $toUpdate = array(
            'card_panel_id' => ($cardPanel) ? $cardPanel->id : new Zend_Db_Expr('NULL'),
            'card_panel_side' => ($side) ? $side : new Zend_Db_Expr('NULL'),
            'assigned_by_user_id' => $userId,
            'assigned_at' => date('Y-m-d H:i:s'),
            'rotation' => $rotation,
        );

        if (!$formCard) {
            $toUpdate['form_id'] = $formId;
            $toUpdate['position'] = $position;
            $toUpdate['created_by_user_id'] = $userId;
            $toUpdate['created_at'] = date('Y-m-d H:i:s');
            $newFormCardId = $this->insert($toUpdate);
            $formCard = $this->fetchById($newFormCardId);
        } else {
            $formCard->setFromArray($toUpdate);
            $formCard->save();
        }

        return $formCard;
    }

    public static function getValidRotationValues()
    {
        return array(
            'D',
            'U',
            'L',
            'R',
        );
    }
}
