<?php
require_once('../includes/config.inc.php');
require_once('../includes/class.Projects.php');
require_once('class.DashboardMain.php');
require_once('class.IndividualSubset.php');
require_once('../includes/class.CumulusAssetRecords.php');
require_once('../ProofReviewCenter/class.ProofDisplayHelper.php');
require_once('../ProofReviewCenter/class.CardPanelSide.php');

ini_set("max_execution_time", 0);
set_time_limit(0);
ini_set("memory_limit", "3G");

class IndividualProject
{
    private $projectId;
    private $projectCode;

    public $loadedFromCache = false;

    public $numTotalCards = 0;
    public $numTotalPanels = 0;
    public $numTotalPanelSides = 0;
    public $numOutForProofCombined = 0;
    public $numComposedCombined = 0;
    public $numImagesCombined = 0;
    public $numImagesCombinedReceived = 0;
    public $numApprovedCombined = 0;
    public $numNeverProofedFront = 0;
    public $numNeverProofedBack = 0;
    public $numRejectedFront = 0;
    public $numRejectedBack = 0;
    public $fullComposed = 0;
    public $fullReceived = 0;
	public $level1 = 0;
	public $level2 = 0;
	public $level3 = 0;
	public $level4 = 0;
	public $pickups = 0;
	public $retouched = 0;
	public $replacements = 0;
	public $incoming_files = 0;
	public $pickupCards = 0;
	public $pickupCardsF = 0;
	public $pickupCardsB = 0;
    public $totalImagesReceivedRex = 0;
    public $dash_project_pickup_sources_received = 0;
    public $earliest_r1_proofs = null;
    public $impoStats = array();
    public $impoCpsMap = array();

    /**
     * @param int $projectId
     * @param string $projectCode
     * @param bool $cron
     * @throws Exception
     */
    public function __construct($projectId, $projectCode, $cron = false)
    {
        $this->projectId = $projectId;
        $this->projectCode = $projectCode;

        if($cron === false)
		{
			$this->tryToLoadFromCachedTable();
		}
        else
		{
            $subsetsRes = DashboardMain::getSubsetsData($this->projectId);

            while($subsetRow = mysql_fetch_assoc($subsetsRes))
            {
				$subset_cache = new IndividualSubset($subsetRow['id']);
                $this->numTotalCards += $subsetRow['countCards'];
                $this->numTotalPanels += $subsetRow['countPanels'];
                $this->numImagesCombined += $subset_cache->subsetInfoArr['front_images_expected'] + $subset_cache->subsetInfoArr['back_images_expected'];
                $this->numImagesCombinedReceived += DashboardMain::getTotalImagesReceived_($subsetRow['id']);

				$this->pickupCards += $subset_cache->subsetInfoArr['pickupCards'];
				$this->pickupCardsF += $subset_cache->subsetInfoArr['pickupCardsF'];
				$this->pickupCardsB += $subset_cache->subsetInfoArr['pickupCardsB'];
                $this->totalImagesReceivedRex += $subset_cache->subsetInfoArr['totalImagesReceivedRex'];
                $this->dash_project_pickup_sources_received += $subset_cache->subsetInfoArr['dash_project_pickup_sources_received'];
            }

            $this->setupImpoCpsMap();

            $res = mysql_query(CardPanelSide::$get_cps_query_short . "
                                WHERE
                                    pr.id={$this->projectId}
                                    AND ca.active=1
                                    AND ca.do_not_compose=''");

            while($panel = mysql_fetch_assoc($res)) {
                foreach(array('F', 'B') as $side) {
                    $panel['card_panel_side'] = $side;
                    $cps = new CardPanelSide($panel, true, false, false);

                    if ($side === 'F' || $cps->card_type_back_required) {
                        $this->numTotalPanelSides++;
                    }

                    if($cps->status != 'NP')
                        $this->numComposedCombined++;

                    if ($cps->status === 'A') {
                        $this->numApprovedCombined++;
                    } else if ($cps->status === 'P') {
                        $this->numOutForProofCombined++;
                    } else if ($cps->status === 'R') {
                        if ($side === 'F') {
                            $this->numRejectedFront++;
                        } else if ($side === 'B') {
                            $this->numRejectedBack++;
                        }
                    } else if ($cps->status === 'NP') {
                        if ($side === 'F') {
                            $this->numNeverProofedFront++;
                        } else if ($side === 'B') {
                            $this->numNeverProofedBack++;
                        }
                    }

                    $cpsIdent = $cps->card_panel_id . "_" . $cps->card_panel_side;

                    if (isset($this->impoCpsMap[$cpsIdent])) {
                        $this->updateImpoStats($cps, $this->impoCpsMap[$cpsIdent]);
                    }
                }
            }

            $this->getProjectFullCPSComposed();
            if($this->numComposedCombined > $this->numTotalPanelSides)
                $this->numComposedCombined = $this->numTotalPanelSides;

            $this->getEarliestR1Proofs();
        }
    }

    protected function updateImpoStats(CardPanelSide $cps, $impositionId)
    {
        if (!isset($this->impoStats[$impositionId])) {
            $this->impoStats[$impositionId] = array(
                'numRejectedFront' => 0,
                'numRejectedBack' => 0,
                'numNeverProofedFront' => 0,
                'numNeverProofedBack' => 0,
                'annotationCategoriesF' => array(),
                'annotationCategoriesB' => array(),
            );
        }

        if ($cps->status === 'R') {
            if ($cps->card_panel_side === 'F') {
                $this->impoStats[$impositionId]['numRejectedFront']++;
            } else if ($cps->card_panel_side === 'B') {
                $this->impoStats[$impositionId]['numRejectedBack']++;
            }

            if ($cps->has_open_annotations) {
                foreach ($cps->annotations as $anno) {
                    if ($anno->status === 'open' && $anno->category->name !== 'Normal') {
                        if ($cps->card_panel_side === 'F') {
                            $this->impoStats[$impositionId]['annotationCategoriesF'][$anno->category->full_path_name] = true;
                        } else {
                            $this->impoStats[$impositionId]['annotationCategoriesB'][$anno->category->full_path_name] = true;
                        }
                    }
                }
            }
        } else if ($cps->status === 'NP') {
            if ($cps->card_panel_side === 'F') {
                $this->impoStats[$impositionId]['numNeverProofedFront']++;
            } else if ($cps->card_panel_side === 'B') {
                $this->impoStats[$impositionId]['numNeverProofedBack']++;
            }
        }
    }

    protected function setupImpoCpsMap()
    {
        $q = "SELECT distinct 
                  psp.card_panel_id,
                  psp.card_panel_side as side,
                  ps.imposition_id
              FROM proof_sets ps
                  inner join proof_set_pages psp on ps.id = psp.proof_set_id and psp.is_blank = 0
                  inner join projects pr on psp.project_code = pr.code
              WHERE pr.id = {$this->projectId} and ps.date_published != '0000-00-00 00:00:00' and ps.imposition_id <> 0";

        $res = mysql_query($q);

        while ($row = mysql_fetch_assoc($res)) {
            $this->impoCpsMap[$row['card_panel_id'] . "_{$row['side']}"] = (int)$row['imposition_id'];
        }
    }

    protected function getEarliestR1Proofs()
    {
        $this->earliest_r1_proofs = null;

        $res_earliest_r1 = mysql_query("SELECT IF(pgm.actual_date IS NOT NULL, pgm.actual_date, pgm.estimated_date) earliest_date
                    FROM project_milestones pm
                    INNER JOIN milestones m ON pm.milestone_id = m.id
                    INNER JOIN proofgroup_milestones pgm ON pgm.project_milestone_id = pm.id
                    WHERE
                        pm.project_id = {$this->projectId}
                        AND m.system_name = 'r1_proofs'
                        AND (pgm.estimated_date IS NOT NULL OR pgm.actual_date IS NOT NULL)
                    ORDER BY IF(pgm.actual_date IS NOT NULL, pgm.actual_date, pgm.estimated_date) 
                    LIMIT 1");

        if ($row_earliest_rw = mysql_fetch_assoc($res_earliest_r1)) {
            $this->earliest_r1_proofs = date('Y-m-d', strtotime($row_earliest_rw['earliest_date']));
        }
    }

	public function getTotalPickups()
    {
        $res = mysql_query("SELECT
								COUNT(card_images.id) as total_with_pickups
							FROM projects
							INNER JOIN components ON projects.id = components.project_id
							INNER JOIN subsets ON components.id = subsets.component_id
							INNER JOIN cards ON subsets.id = cards.subset_id
							INNER JOIN card_panels ON cards.id = card_panels.card_id
							INNER JOIN card_images ON card_panels.id = card_images.card_panel_id
							WHERE
								projects.id={$this->projectId}
								AND cards.do_not_compose=''
								AND card_images.pickup_image!=''");

		$row = mysql_fetch_assoc($res);
		return $row['total_with_pickups'];
    }

    public function getProjectFullCPSComposed()
    {
		$res = mysql_query("SELECT proof_set_pages.id
							FROM proof_sets
							INNER JOIN proof_set_types ON proof_sets.proof_set_type = proof_set_types.id
							INNER JOIN proof_set_pages ON proof_sets.id = proof_set_pages.proof_set_id
							WHERE
							    proof_set_pages.project_code='{$this->projectCode}'
							    AND proof_set_pages.is_blank=0
							    AND proof_sets.date_published !='0000-00-00 00:00:00'
                                AND (proof_set_types.name='subset' OR proof_set_types.name='board')");

	    $this->fullComposed = mysql_num_rows($res);
    }

    public function tryToLoadFromCachedTable()
    {
        $res = mysql_query("SELECT *
                            FROM project_status
                            WHERE project_code='{$this->projectCode}'");

        if($obj = mysql_fetch_object($res)) {
            $this->numTotalCards = $obj->dash_total_cards;
            $this->numTotalPanelSides = $obj->dash_total_card_panel_sides;
            $this->numApprovedCombined = $obj->dash_total_approved;
            $this->numComposedCombined = $obj->dash_total_composed;
            $this->numOutForProofCombined = $obj->dash_out_for_proof;
            $this->numImagesCombined = $obj->dash_total_images;
            $this->numImagesCombinedReceived = $obj->dash_images_received;
            $this->totalImagesReceivedRex = $obj->totalImagesReceivedRex;
            $this->dash_project_pickup_sources_received = $obj->dash_project_pickup_sources_received;
            $this->fullReceived = $obj->full_received;
            $this->fullComposed = $obj->full_composed;
            $this->level1 = $obj->level1;
            $this->level2 = $obj->level2;
            $this->level3 = $obj->level3;
            $this->level4 = $obj->level4;
            $this->pickups = $obj->pickups;
            $this->retouched = $obj->retouched;
            $this->replacements = $obj->replacements;
            $this->incoming_files = $obj->incoming_files;
            $this->pickupCards = $obj->pickup_cards;
            $this->pickupCardsF = $obj->pickup_cards_f;
            $this->pickupCardsB = $obj->pickup_cards_b;
            $this->earliest_r1_proofs = $obj->earliest_r1_proofs;
        }

		$this->loadedFromCache = true;
        return true;
    }
}
