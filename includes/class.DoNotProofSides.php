<?php

require_once('class.DoNotProofSide.php');

class DoNotProofSides extends TableBaseAbstract
{
    protected $_name = 'do_not_proof_sides';
    protected $_rowClass = 'DoNotProofSide';

    public function fetchById($id)
    {
        return $this->fetchRow($this->select()->where('id = ?', $id));
    }

    public function fetchByCPS($cardPanelId, $side, $active = 1)
    {
        $active = ($active) ? 1 : 0;

        return $this->fetchRow(
            $this->select()
                ->where('card_panel_id = ?', $cardPanelId)
                ->where('side = ?', $side)
                ->where('active = ?', $active)
        );
    }
}
