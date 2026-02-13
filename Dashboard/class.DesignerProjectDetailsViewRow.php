<?php
require_once('../Dashboard/class.DesignerViewRow.php');
require_once('../includes/class.SubsetDesigners.php');
require_once('../includes/class.SubsetDesignerFlags.php');

class DesignerProjectDetailsViewRow extends DesignerViewRow {
    /**
     * @var Subset
     */
    protected $subset = null;

    protected static $subsetDesignersT = null;
    protected static $subsetDesignerFlagsT = null;
    protected static $subsetDesignerFlagTypesT = null;

    public function __construct($subset) {
        parent::__construct();
        $this->subset = $subset;
        if(!self::$subsetDesignersT) self::$subsetDesignersT = new SubsetDesigners();
        if(!self::$subsetDesignerFlagsT) self::$subsetDesignerFlagsT = new SubsetDesignerFlags();
        if(!self::$subsetDesignerFlagTypesT) self::$subsetDesignerFlagTypesT = new SubsetDesignerFlagTypes();
    }

    public function getNotes() {
        if($this->notes !== null) return $this->notes;
        $this->notes = self::$designerViewNotesClass->fetchBySubsetId($this->subset->id);
        return $this->notes;
    }

    public function addNote($requestUser, $note) {
        self::$designerViewNotesClass->insert(array(
            'subset_id' => $this->subset->id,
            'user_id' => $requestUser->id,
            'note' => trim($note)
        ));
        $this->notes = null;
        $this->getNotes();
    }

    protected function getNotesColumn() {
        $td = '<td class="col_notes">';
        $td .= "<a href='#' class='add_note_subset add_note'><img src='../images/light-blue-plus.png'/></a>";
        foreach($this->getNotes() as $note) $td .= $note->getDisplay();
        $td .= '</td>';
        return $td;
    }

    /**
     * @param int $round
     * @return DesignerViewRound
     */
    public function getRound($round) {
        if(isset($this->latestRounds[$round])) return $this->latestRounds[$round];
        $this->latestRounds[$round] = self::$designerViewRoundsClass->fetchLatestBySubsetIdRound(
            $this->subset->id, $round);
        return $this->latestRounds[$round];
    }

    /**
     * @param Subset[] $subsets
     * @return DesignerProjectDetailsViewRow[]
     */
    public static function getRowsFromSubsets($subsets) {
        $rows = array();
        foreach($subsets as $subset) {
            $rows[] = new DesignerProjectDetailsViewRow($subset);
        }
        return $rows;
    }

    protected function getDesignMasterColumn() {
        $td = '<td class="col_dm">';
        $td .= $this->subset->getDesignMasterStatusLED();
        $td .= '</td>';
        return $td;
    }

    protected function getDesignersColumns() {
        $td = '<td class="col_designers">';
        $td .= '<a class="add_designer" title="Add Designer" href="#"><img src="../images/light-blue-plus.png"/></a>';
        $designers = self::$subsetDesignersT->fetchBySubsetId($this->subset->id);
        $numDesigners = count($designers);
        if($numDesigners) {
            $designerNames = array();
            foreach($designers as $designer) {
                $designerNames[] = $designer->getUser()->getFirstInitialLastName();
            }
            if($numDesigners === 1) {
                $td .= $designerNames[0];
            } else if($numDesigners > 1) {
                $td .= '<span title="'.implode(' | ', $designerNames).'">Multiple</span>';
            }
        }
        $td .= '</td>';
        return $td;
    }

    protected function getAppColumn() {
        $td = '<td class="col_app">';
        $type = self::$subsetDesignerFlagTypesT->fetchByName('App');
        $lastType = self::$subsetDesignerFlagsT->fetchBySubsetIdAndTypeIdLatest($this->subset->id, $type->id);
        if($lastType) {
            $checked = ($lastType->flag) ? 'checked="checked"' : '';
            $td .= '<input class="col_app_checkbox" '.$checked.' type="checkbox" title="Set by '.$lastType->getUser()->getFirstInitialLastName().' on '.$lastType->getCreatedAt().'"/>';
        } else {
            $td .= '<input class="col_app_checkbox" type="checkbox" title="Never set"/>';
        }
        $td .= '</td>';
        return $td;
    }

    protected function getEDRColumn() {
        $td = '<td class="col_edr">';
        $type = self::$subsetDesignerFlagTypesT->fetchByName('EDR');
        $lastType = self::$subsetDesignerFlagsT->fetchBySubsetIdAndTypeIdLatest($this->subset->id, $type->id);
        if($lastType) {
            $checked = ($lastType->flag) ? 'checked="checked"' : '';
            $td .= '<input class="col_edr_checkbox" '.$checked.' type="checkbox" title="Set by '.$lastType->getUser()->getFirstInitialLastName().' on '.$lastType->getCreatedAt().'"/>';
        } else {
            $td .= '<input class="col_edr_checkbox" type="checkbox" title="Never set"/>';
        }
        $td .= '</td>';
        return $td;
    }

    public function displayRow() {
        $row = "<tr id='subset_row_{$this->subset->id}'>";
        $row .= "<td>{$this->subset->getComponent()->name}</td>";
        $row .= "<td>{$this->subset->name}</td>";
        $row .= "<td>{$this->subset->getCardTypeName()} {$this->subset->getPrimaryOrientation()}</td>";
        $row .= $this->getDesignersColumns();
        $row .= $this->getRDColumn(1);
        $row .= $this->getRDColumn(2);
        $row .= $this->getRDColumn(3);
        $row .= $this->getRDColumn(4);
        $row .= $this->getAppColumn();
        $row .= $this->getEDRColumn();
        $row .= $this->getDesignMasterColumn();
        $row .= $this->getNotesColumn();
        $row .= '</tr>';
        return $row;
    }
}
