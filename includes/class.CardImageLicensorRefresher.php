<?php
require_once('../ProofReviewCenter/class.CardPanelSide.php');
require_once('../includes/class.ImpositionSlots.php');

class CardImageLicensorRefresher {
    protected $projectCode;
    protected $toppsCardId;
    protected $panelCode;
    protected $side;
    protected $sideTwo;
    protected $rampageName;
    protected $refreshResponse;

    public function __construct($projectCode, $toppsCardId, $panelCode, $side) {
        $this->projectCode = $projectCode;
        $this->toppsCardId = $toppsCardId;
        $this->panelCode = $panelCode;
        $this->side = strtoupper($side);

        if(strlen($this->side) > 1)
            $this->side = $this->side[0];

        if($this->side === 'F')
            $this->sideTwo = 'FR';
        else if($this->side === 'B')
            $this->sideTwo = 'BK';
    }

    public function refreshLicensors() {
        $this->lastRefreshStatus = '';
        $res_rdm_fs = mysql_query("
            SELECT rampage_name
            FROM rdm_file_status
            WHERE
                project_code='{$this->projectCode}'
                AND topps_card_id='{$this->toppsCardId}'
                AND card_panel_code='{$this->panelCode}'
                AND card_panel_side='{$this->side}'
            LIMIT 1");
        $row_rdm_fs = mysql_fetch_assoc($res_rdm_fs);
        if($row_rdm_fs && strlen(trim($row_rdm_fs['rampage_name']))) {
            $this->rampageName = trim($row_rdm_fs['rampage_name']);
            $panelCode = ($this->panelCode === 'A') ? '' : $this->panelCode;
            $ep = "http://toppsscheduler.rex3.com/LicensorImages.asp?filepath=\\\\desktopserver\\main\\t\\topps\\CARDS\\".
                "{$this->projectCode}\\{$this->projectCode}_Licensors\\{$this->rampageName}\\lic_1\\{$this->projectCode}_".
                "{$this->toppsCardId}{$panelCode}_{$this->sideTwo}.pdf.pdf";
            $this->refreshResponse = file_get_contents($ep);
        }
    }

    public function getRefreshResponse() {
        return $this->refreshResponse;
    }

    public static function refreshAllInCPSCollection($cardPanelSides) {
        foreach($cardPanelSides as $cps) {
            $refresher = new CardImageLicensorRefresher($cps->project_code, $cps->topps_card_id, $cps->card_panel_code, $cps->card_panel_side);
            $refresher->refreshLicensors();
            //echo $refresher->getRefreshResponse();
            //exit();
        }
    }

    public static function refreshAllInSubsetPanelSide($subsetId, $panelCode, $side) {
        $cardPanelSides = CardPanelSide::get_all_card_panel_sides_group('subset', $subsetId, $panelCode, $side, null, true);
        self::refreshAllInCPSCollection($cardPanelSides);
    }

    public static function refreshAllInBoardPanelSide($projectId, $boardNumber, $panelCode, $side) {
        $cardPanelSides = CardPanelSide::get_all_card_panel_sides_group('board', $boardNumber, $panelCode, $side, $projectId, true);
        self::refreshAllInCPSCollection($cardPanelSides);
    }

    public static function refreshAllInImpositionSide($impositionId, $side) {
        $impositionSlots = ImpositionSlot::get_by_imposition_id($impositionId, $side);
        foreach($impositionSlots as $impoSlot) {
            $refresher = new CardImageLicensorRefresher($impoSlot->project_code, $impoSlot->topps_card_id, $impoSlot->panel_code, $impoSlot->panel_side);
            $refresher->refreshLicensors();
        }
    }
}
