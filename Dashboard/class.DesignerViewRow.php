<?php
require_once('../includes/class.DesignerViewNotes.php');
require_once('../includes/class.DesignerViewRounds.php');

abstract class DesignerViewRow {
    /**
     * @var DesignerViewNote[]
     */
    protected $notes = null;

    protected $latestRounds = array();

    /**
     * @var DesignerViewNotes
     */
    protected static $designerViewNotesClass = null;

    /**
     * @var DesignerViewRounds
     */
    protected static $designerViewRoundsClass = null;

    public function __construct() {
        if(!self::$designerViewNotesClass) self::$designerViewNotesClass = new DesignerViewNotes();
        if(!self::$designerViewRoundsClass) self::$designerViewRoundsClass = new DesignerViewRounds();
    }

    protected function getRDColumn($round) {
        $latestRound = $this->getRound($round);
        return DesignerViewRound::getColumnTd($round, $latestRound);
    }

    /**
     * @param DesignerViewRow[] $rows
     * @return string
     */
    public static function displayRows($rows) {
        $rowsHtml = '';
        foreach($rows as $row) {
            $rowsHtml .= $row->displayRow();
        }
        return $rowsHtml;
    }

    abstract public function displayRow();
}
