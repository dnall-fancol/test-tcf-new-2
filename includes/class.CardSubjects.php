<?php
require_once('class.CardSubject.php');
require_once('class.CardPanels.php');

class CardSubjects extends TableBaseAbstract
{
    protected $_name = 'card_subjects';
	protected $_rowClass = 'CardSubject';

    public static $isPanelSidePickupCard_cache = array();

    /**
     * @param $id
     * @return CardSubject
     */
    public function fetchById($id)
	{
		return $this->fetchRow($this->select()->where('id = ?', $id));
	}

    public function fetchByPanelSubjectPlate($panel, $subject, $plate)
	{
        $res = mysql_query("SELECT * FROM card_subjects WHERE card_panel_id={$panel} AND subject_number={$subject} AND plate_number={$plate}");
        return mysql_fetch_assoc($res);
	}

    public function fetchByPanelSubjectPlateTest($panel, $subject, $plate)
	{
		return $this->fetchAll($this->select()->where('card_panel_id = ?', $panel)
                                              ->where('plate_number = ?', $plate));
	}

	public function fetchByCardPanelId($panel_id)
	{
		return $this->fetchAll($this->select()->where('card_panel_id = ?', $panel_id));
	}

	public function fetchByCardPanelIdAndSubjectNumber($panel_id, $subject_number)
	{
		return $this->fetchRow($this->select()->where('card_panel_id = ?', $panel_id)->where('subject_number = ?', $subject_number));
	}

	public function getCols()
	{
		$cols = array();
		$info = $this->info();
		foreach ($info['metadata'] as $colName => $col)
		{
			$cols[$colName] = $col;
		}

		return $cols;
	}

	public function is_panel_side_pickup_card($panel_id, $side, $use_cache = false) {
        $side = strtoupper($side);
		if($side == 'FR' || $side == 'F' || $side == 'FRONT')
			$side = 'front';
		else
			$side = 'back';

        $ident = $panel_id.'_'.$side;

        if($use_cache === true && isset(self::$isPanelSidePickupCard_cache[$ident])) {
            return self::$isPanelSidePickupCard_cache[$ident];
        }

		$subjects = $this->fetchAll($this->select()->where('card_panel_id = ?', $panel_id));
		foreach($subjects as $subject) {
            $pu = trim($subject["pickup_card_{$side}"]);
			if(!empty($pu)) {
                if($use_cache === true) {
                    self::$isPanelSidePickupCard_cache[$ident] = true;
                }
                return true; // this panel side is a pickup card
            }
		}
        if($use_cache === true) {
            self::$isPanelSidePickupCard_cache[$ident] = false;
        }
		return false; // not a pickup card
	}
}
