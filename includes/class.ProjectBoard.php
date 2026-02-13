<?php

/**
 * @property int $id
 * @property int $project_id
 * @property int $board_num
 * @property string $created_at
 * @property int $schedule_star
 * @property int $schedule_star_by
 * @property string $schedule_star_dt
 */
class ProjectBoard extends Zend_Db_Table_Row_Abstract
{
    public function setStar($by)
    {
        $this->schedule_star = 1;
        $this->schedule_star_by = $by;
        $this->schedule_star_dt = new Zend_Db_Expr('NOW()');
    }

    public function unsetStar()
    {
        $this->schedule_star = 0;
        $this->schedule_star_by = 0;
        $this->schedule_star_dt = new Zend_Db_Expr('NULL');
    }

    private $_subset = null;

    /**
     * @return Subset
     */
    public function fetchSubset()
    {
        if ($this->_subset === null) {
            $subsetsT = new Subsets();
            $this->_subset = $subsetsT->fetchByBoard($this->project_id, $this->board_num);
        }
        return $this->_subset;
    }

    private $_subsets = null;

    /**
     * @return Subset[]
     */
    public function fetchSubsets()
    {
        if ($this->_subsets === null) {
            $subsetsT = new Subsets();
            $this->_subsets = $subsetsT->fetchAllByBoard($this->project_id, $this->board_num);
        }
        return $this->_subsets;
    }

    public function fetchProject()
    {
        $projectsT = new Projects();
        return $projectsT->fetchById($this->project_id);
    }

    public function getName($withSubset = true)
    {
        $name = 'Board ' . $this->board_num;

        if ($withSubset) {
            $subsetNames = array();

            foreach ($this->fetchSubsets() as $subset) {
                $subsetNames[] = $subset->gName();
            }

            if (count($subsetNames)) {
                $name .= " - " . implode(' | ', $subsetNames);
            }
        }

        return $name;
    }

    private $_boardStatus = null;

    public function getBoardStatus()
    {
        if (!$this->_boardStatus) {
            $res = mysql_query("SELECT * FROM board_status WHERE project_id={$this->project_id} AND board={$this->board_num}");
            $this->_boardStatus = mysql_fetch_assoc($res);
        }
        return $this->_boardStatus;
    }

    private $_panelCodes = null;

    /**
     * @return array
     */
    public function getPanelCodes()
    {
        if ($this->_panelCodes === null) {
            $this->_panelCodes = array();
            $res = mysql_query("SELECT DISTINCT sp.panel_code
                                FROM components co
                                INNER JOIN subsets s ON co.id = s.component_id
                                INNER JOIN subset_panels sp ON s.id = sp.subset_id
                                INNER JOIN card_panels cp ON cp.subset_panel_id = sp.id
                                INNER JOIN cards ca ON cp.card_id = ca.id
                                WHERE
                                    co.project_id={$this->project_id}
                                    AND ca.active=1
                                    AND ca.do_not_compose=''
                                    AND cp.board={$this->board_num}
                                    AND s.proof_by_board=1
                                ORDER BY sp.panel_code");

            while ($row = mysql_fetch_assoc($res)) {
                $this->_panelCodes[] = $row['panel_code'];
            }
        }
        return $this->_panelCodes;
    }

    /**
     * @return array
     */
    public function getPanelCodesAllNoRequired($sideLong = 'back')
    {
        $codesStats = array();

        $res = mysql_query("SELECT sp.panel_code, 
                                         cat.{$sideLong}_required AS card_type_{$sideLong}_required, 
                                         sp.composition_not_required_{$sideLong}
                                FROM components co
                                INNER JOIN subsets s ON co.id = s.component_id
                                INNER JOIN card_types cat ON s.card_type = cat.id
                                INNER JOIN subset_panels sp ON s.id = sp.subset_id
                                INNER JOIN card_panels cp ON cp.subset_panel_id = sp.id
                                INNER JOIN cards ca ON cp.card_id = ca.id
                                WHERE
                                    co.project_id={$this->project_id}
                                    AND ca.active=1
                                    AND ca.do_not_compose=''
                                    AND cp.board={$this->board_num}
                                    AND s.proof_by_board=1
                                ORDER BY sp.panel_code");

        while ($row = mysql_fetch_assoc($res)) {
            if (!isset($codesStats[$row['panel_code']])) {
                $codesStats[$row['panel_code']] = array(
                    'num_total' => 0,
                    'num_spined' => 0,
                );
            }

            $codesStats[$row['panel_code']]['num_total']++;

            if (!$row["card_type_{$sideLong}_required"] || $row["composition_not_required_{$sideLong}"]) {
                $codesStats[$row['panel_code']]['num_spined']++;
            }
        }

        $allSpinedPanels = array();

        foreach ($codesStats as $panelCode => $panelInfo) {
            if ($panelInfo['num_total'] && $panelInfo['num_total'] === $panelInfo['num_spined']) {
                $allSpinedPanels[] = $panelCode;
            }
        }

        return $allSpinedPanels;
    }

    /**
     * @return int
     */
    public function getNumCardPanels()
    {
        $res = mysql_query("SELECT COUNT(DISTINCT cp.id) AS num_card_panels
                                FROM components co
                                INNER JOIN subsets s ON co.id = s.component_id
                                INNER JOIN subset_panels sp ON s.id = sp.subset_id
                                INNER JOIN card_panels cp ON cp.subset_panel_id = sp.id
                                INNER JOIN cards ca ON cp.card_id = ca.id
                                WHERE
                                    co.project_id={$this->project_id}
                                    AND ca.active=1
                                    AND cp.board={$this->board_num}
                                    AND s.proof_by_board=1");

        if ($row = mysql_fetch_assoc($res)) {
            return $row['num_card_panels'];
        }

        return 0;
    }

    public function hasSide($sideFull, $onlyCheckCardType)
    {
        $sideFull = strtolower($sideFull);
        $numSubsets = 0;
        $numSubsetsWithSide = 0;

        foreach ($this->fetchSubsets() as $subset) {
            $numSubsets++;

            if ($subset->hasSide($sideFull, $onlyCheckCardType)) {
                $numSubsetsWithSide++;
            }
        }

        if ($numSubsets && $numSubsetsWithSide === 0) {
            return false;
        }

        return true;
    }

    public function isCardTypeSpined()
    {
        $numSpined = 0;
        $numTotal = 0;

        foreach ($this->fetchSubsets() as $subset) {
            if ($subset->isCardTypeSpined()) {
                $numSpined++;
            }

            $numTotal++;
        }

        $isSpined = false;

        if ($numTotal && $numSpined === $numTotal) {
            $isSpined = true;
        }

        return $isSpined;
    }

    public function doesBoardMixCardTypes()
    {
        $cardTypesInBoard = array();

        foreach ($this->fetchSubsets() as $subset) {
            $ct = $subset->getCardTypeName();

            if (!in_array($ct, $cardTypesInBoard, true)) {
                $cardTypesInBoard[] = $ct;
            }
        }

        return count($cardTypesInBoard) > 1;
    }

    public function isOutForProof($sideShort)
    {
        if (Proof::is_board_out_for_proof($this->project_id, $this->board_num, $sideShort)) {
            return true;
        }

        foreach ($this->fetchSubsets() as $subset) {
            if (Proof::is_subset_out_for_proof($subset->id, $sideShort) ||
                Proof::is_imposed_for_subset_out_for_proof($subset->id, $sideShort) ||
                Proof::is_subset_out_for_proof($subset->id, $sideShort, true)) {
                return true;
            }
        }

        return false;
    }

    public $is_all_dnc = null;

    public function all_dnc()
    {
        if ($this->is_all_dnc !== null) {
            return $this->is_all_dnc;
        }

        $res = mysql_query("SELECT
                                COUNT(*) AS total_cards,
                                SUM(CASE
                                    WHEN ca.do_not_compose != '' THEN 1
                                    ELSE 0
                                END) AS total_dnc
                            FROM cards ca
                            INNER JOIN card_panels cp ON ca.id = cp.card_id
                            INNER JOIN subsets su ON ca.subset_id = su.id
                            INNER JOIN components co ON su.component_id = co.id
                            WHERE
                                co.project_id={$this->project_id}
                                AND cp.board={$this->board_num}
                                AND ca.active=1
                            GROUP BY ca.subset_id");

        $row = mysql_fetch_assoc($res);

        if ($row['total_cards'] && $row['total_dnc']) {
            if ($row['total_cards'] == $row['total_dnc']) {
                $this->is_all_dnc = DNCStatus::AllDNC;
            } else {
                $this->is_all_dnc = DNCStatus::SemiDNC;
            }
        } else {
            $this->is_all_dnc = DNCStatus::NoDNC;
        }

        return $this->is_all_dnc;
    }

    public function get_dnc_status_str()
    {
        $this->all_dnc();
        return Subset::get_dnc_status_string($this->is_all_dnc);
    }
}
