<?php

require_once('../includes/config.inc.php');

$debug = !empty($_GET['debug']);
$projectId = (int)$_GET['projectId'];
$groupSourcesBy = $_GET['groupSourcesBy'];
$defaultGroup = 'Single List';
$availableGroups = array('Single List', 'Board', 'Subset');
$returnAs = 'html';
//$returnAs = 'json';
$returnAsOptions = array('html', 'json');
$sourceStatus = $_GET['sourceStatus'];
$pickupStatus = $_GET['pickupStatus'];
$availableSourceStatuses = array('approved', 'any');
$availablePickupStatuses = array('not approved', 'any');
$includeToppsCardIDs = array();
$includeAnnotations = false;

if ($debug) {
    echo "<pre>";
}

if (!$projectId) {
    die("No project id provided.");
}

if (!in_array($groupSourcesBy, $availableGroups, true)) {
    die('Group sources not set.');
}

if (!in_array($returnAs, $returnAsOptions, true)) {
    die('Return as not set.');
}

if (!in_array($sourceStatus, $availableSourceStatuses, true)) {
    die('Source status not set.');
}

if (!in_array($pickupStatus, $availablePickupStatuses, true)) {
    die('Pickup status not set.');
}

if (!empty($_GET['includeToppsCardID'])) {
    $includeToppsCardID = trim($_GET['includeToppsCardID']);
    $expIncludeTCID = explode(",", $includeToppsCardID);

    foreach ($expIncludeTCID as $includeTCID) {
        $includeTCID = trim($includeTCID);

        if ($includeTCID) {
            $includeToppsCardIDs[] = $includeTCID;
        }
    }
}

if (!empty($_GET['includeAnnotations'])
    && (int)$_GET['includeAnnotations'] === 1) {
    $includeAnnotations = true;
}

class PickupSourceCPSRow
{
    public $projectCode;
    public $toppsCardId;
    public $panelCode;
    public $side;
    public $proofStatus;
    public $subsetName;
    public $componentName;
    public $boardNumber;
    public $sources;
    public $pickups;
    public $isSource = false;
    public $openAnnotations = array();
    public $relatedToppsCardIds = array();

    public function __construct($projectCode, $toppsCardId, $panelCode,
                                $side, $componentName, $subsetName, $boardNumber, $data)
    {
        $this->projectCode = $projectCode;
        $this->toppsCardId = $toppsCardId;
        $this->panelCode = $panelCode;
        $this->side = $side;
        $this->componentName = $componentName;
        $this->subsetName = $subsetName;
        $this->relatedToppsCardIds[] = $this->toppsCardId;

        if ($boardNumber) {
            $this->boardNumber = $boardNumber;
        }

        $this->sources = array(
            'image' => array(),
            'var' => array(),
            'card' => array(),
        );

        $this->pickups = array(
            'image' => array(),
            'var' => array(),
            'card' => array(),
        );

        $this->parseData($data);
    }

    private function parseData($data)
    {
        if (isset($data['status'])) {
            $this->proofStatus = $data['status'];
        }

        if (isset($data['pickupLocations'])) {
            foreach (array('var', 'card', 'image') as $pickupTypeKey) {
                if (isset($data['pickupLocations'][$pickupTypeKey])) {
                    $this->sources[$pickupTypeKey] = $data['pickupLocations'][$pickupTypeKey];
                }
            }
        }
    }

    public function compileCpsTitle($pickupType = null)
    {
        $boardNumStr = '';
        $pickupTypeName = '';

        if ($this->boardNumber) {
            $boardNumStr = "<span>Board {$this->boardNumber}</span>";
        }

        $htmlClasses = array('cps-row');

        if ($pickupType) {
            $htmlClasses[] = 'cps-pickup-row';
            $pickupTypeName = '<span>pu ' . $pickupType . '</span>';
        }

        return "<div class=\"" . implode(" ", $htmlClasses) . "\">
                <span>{$this->toppsCardId}</span>
                <span>{$this->panelCode}</span>
                <span>{$this->side}</span>
                <span>{$this->proofStatus}</span>
                <span>{$this->subsetName}</span>
                {$boardNumStr}
                {$pickupTypeName}
            </div>";
    }

    public function getCpsKeyStr()
    {
        return "{$this->projectCode}_{$this->toppsCardId}_{$this->panelCode}_{$this->side}";
    }

    public function loadOpenAnnotations()
    {
        $q = "SELECT pspa.annotation, pspac.name AS category_name
                FROM proof_sets ps
                INNER JOIN proof_set_pages psp ON ps.id = psp.proof_set_id
                INNER JOIN proof_set_page_annotations pspa ON psp.id = pspa.proof_set_page_id
                LEFT JOIN proof_set_page_annotation_categories pspac on pspa.category_id = pspac.id
                WHERE 
                    psp.project_code = '{$this->projectCode}'
                    AND psp.topps_card_id = '{$this->toppsCardId}'
                    AND psp.card_panel_code = '{$this->panelCode}'
                    AND psp.card_panel_side = '{$this->side}'
                    AND psp.is_blank = 0
                    AND ps.licensor_num = 0
                    AND ps.date_published != '0000-00-00 00:00:00'
                    AND pspa.is_stetted != 1
					AND pspa.is_addressed != 1";

        $res = mysql_query($q);

        while ($row = mysql_fetch_assoc($res)) {
            $this->openAnnotations[] = array(
                'annotation' => $row['annotation'],
                'category_name' => $row['category_name'],
            );
        }
    }
}

class SubsetSummaryRow
{
    public $componentName;
    public $subsetName;
    public $frontPickups = array();
    public $backPickups = array();

    public function __construct($componentName, $subsetName)
    {
        $this->componentName = $componentName;
        $this->subsetName = $subsetName;
    }

    public function addPickup($pickupSubsetName, $side, $type)
    {
        if ($side === 'F') {
            $pickupRel = &$this->frontPickups;
        } else {
            $pickupRel = &$this->backPickups;
        }

        if ($type === 'image') {
            $type = 'img';
        } else if ($type === 'card') {
            $type = 'car';
        }

        $typeSubName = "{$pickupSubsetName} {$type}";

        if (!in_array($typeSubName, $pickupRel, true)) {
            $pickupRel[] = $typeSubName;
        }
    }

    public function outputPickupList($side, $type = 'html')
    {
        if ($side === 'F') {
            $pickupRel = &$this->frontPickups;
        } else {
            $pickupRel = &$this->backPickups;
        }

        sort($pickupRel);

        if ($type === 'html') {
            return implode("<br/>", $pickupRel);
        } else {
            return implode("\n", $pickupRel);
        }
    }
}

$cardCaches = "SELECT 
                pr.code AS project_code,
                ca.topps_card_id,
                sp.panel_code,
                c.name AS component_name,
                s.name AS subset_name,
                cp.board,
                sssps.card_panel_side AS side,
                sssps.card_object AS data
            FROM projects pr 
            INNER JOIN components c ON pr.id = c.project_id
            INNER JOIN subsets s ON c.id = s.component_id
            INNER JOIN cards ca ON s.id = ca.subset_id
            INNER JOIN card_panels cp ON ca.id = cp.card_id
            INNER JOIN subset_panels sp ON cp.subset_panel_id = sp.id
            INNER JOIN subset_status_summary_panel_side sssps on cp.id = sssps.card_panel_id 
            WHERE 
                pr.id = {$projectId}
                AND ca.active = 1
            ORDER BY pr.code, ca.topps_card_id, sp.panel_code, sssps.card_panel_side DESC";

$cardCachesRes = mysql_query($cardCaches);

/**
 * @var PickupSourceCPSRow[] $cpsStagingList
 */
$cpsStagingList = array();

$subsetsSummaryReport = array();

$projectCode = null;

while ($cardCache = mysql_fetch_assoc($cardCachesRes)) {
    $data = json_decode($cardCache['data'], true);

    $cpsRow = new PickupSourceCPSRow(
        $cardCache['project_code'],
        $cardCache['topps_card_id'],
        $cardCache['panel_code'],
        $cardCache['side'],
        $cardCache['component_name'],
        $cardCache['subset_name'],
        $cardCache['board'],
        $data
    );

    $cpsStagingList[$cpsRow->getCpsKeyStr()] = $cpsRow;

    if ($projectCode === null) {
        $projectCode = $cardCache['project_code'];
    }
}

// this goes through each cps in the list and adds itself to any sources it references
foreach ($cpsStagingList as $cpsItem) {
    if (!isset($subsetsSummaryReport[$cpsItem->subsetName])) {
        // create a new subset summary report entry if the subset is new
        $subsetsSummaryReport[$cpsItem->subsetName] = new SubsetSummaryRow(
            $cpsItem->componentName,
            $cpsItem->subsetName
        );
    }

    if ($cpsItem->proofStatus === 'Approved'
        && $pickupStatus === 'not approved') {
        // user filters only requests unapproved pickups
        $addToSourcesPickupList = false;
    } else {
        $addToSourcesPickupList = true;
    }

    foreach (array('var', 'card', 'image') as $pickupTypeKey) {
        foreach ($cpsItem->sources[$pickupTypeKey] as $sourceInfo) {
            if ($sourceInfo['projectCode'] === $projectCode
                && isset($sourceInfo['projectCode'])
                && isset($sourceInfo['toppsCardId'])
                && isset($sourceInfo['panelCode'])
                && isset($sourceInfo['side'])) {
                $key = "{$sourceInfo['projectCode']}_{$sourceInfo['toppsCardId']}_{$sourceInfo['panelCode']}_{$sourceInfo['side']}";

                if (!in_array($sourceInfo['toppsCardId'], $cpsItem->relatedToppsCardIds)) {
                    $cpsItem->relatedToppsCardIds[] = $sourceInfo['toppsCardId'];
                }

                if (isset($cpsStagingList[$key])) {
                    if ($addToSourcesPickupList) {
                        // add this card from the main loop to the pickup list for the source card
                        $cpsStagingList[$key]->pickups[$pickupTypeKey][] = $cpsItem;
                        $cpsStagingList[$key]->isSource = true;

                        if (!in_array($cpsItem->toppsCardId, $cpsStagingList[$key]->relatedToppsCardIds)) {
                            $cpsStagingList[$key]->relatedToppsCardIds[] = $cpsItem->toppsCardId;
                        }
                    }

                    // add the source subset to the pickup list for this subset
                    $subsetsSummaryReport[$cpsItem->subsetName]->addPickup(
                        $cpsStagingList[$key]->subsetName,
                        $sourceInfo['side'],
                        $pickupTypeKey
                    );
                }
            }
        }
    }
}

if ($debug) {
    print_r($cpsStagingList);
}

/**
 * @var SubsetSummaryRow[] $outputData [summary]
 */
$outputData = array(
    'cards' => array(),
    'summary' => $subsetsSummaryReport
);

foreach ($cpsStagingList as $cpsIt) {
    // only include sources in the card list section
    if ($cpsIt->isSource) {
        // user filters only requests approved CPS sources
        if ($cpsIt->proofStatus !== 'Approved'
            && $sourceStatus === 'approved') {
            continue;
        }

        // we only want to see a specific source card by topps card id
        if (count($includeToppsCardIDs)
            && !count(array_intersect($cpsIt->relatedToppsCardIds, $includeToppsCardIDs))) {
            continue;
        }

        if ($includeAnnotations) {
            $cpsIt->loadOpenAnnotations();
        }

        $groupName = $defaultGroup;

        if ($groupSourcesBy === 'Board') {
            $groupName = $cpsIt->boardNumber;
        } else if ($groupSourcesBy === 'Subset') {
            $groupName = $cpsIt->subsetName;
        }

        $outputData['cards'][$groupName][] = $cpsIt;
    }
}

uksort($outputData['cards'], 'strnatcasecmp');

function sort_summary($a, $b)
{
    return strcmp($a->componentName . "_" . $a->subsetName, $b->componentName . "_" . $b->subsetName);
}

usort($outputData['summary'], "sort_summary");

if ($debug) {
    print_r($outputData);
}

if ($returnAs === 'html') {
    $html = "<div id='cards_section'>";

    /**
     * @var PickupSourceCPSRow[] $oDGroupList
     */
    foreach ($outputData['cards'] as $oDGroupName => $oDGroupList) {
        $groupName = $oDGroupName;

        if ($groupSourcesBy === 'Board') {
            $groupName = 'Board ' . $groupName;
        }

        $html .= "<div class=\"cps-group\">";

        if ($groupName !== 'Single List') {
            $html .= "<h2>{$groupName}</h2>";
        }

        foreach ($oDGroupList as $cpsInGroup) {
            $cpsHtml = $cpsInGroup->compileCpsTitle();
            $cpsAnnosHtml = "<div class=\"cps-annos-wrap\">";

            if (count($cpsInGroup->openAnnotations)) {
                $cpsAnnosHtml .= "<h6 class='cps-annos-header'>Open Annotations</h6>";

                foreach ($cpsInGroup->openAnnotations as $openAnnoInfo) {
                    if ($openAnnoInfo['category_name']) {
                        $catText = "{$openAnnoInfo['category_name']} ";
                    } else {
                        $catText = "";
                    }

                    $cpsAnnosHtml .= "<div class='cps-anno-row'>{$catText}{$openAnnoInfo['annotation']}</div>";
                }
            } else {
                $cpsAnnosHtml .= "<h6 class='cps-annos-header'>No Open Annotations</h6>";
            }

            $cpsAnnosHtml .= "</div>";

            $cpsPickupsHtml = "<div class=\"cps-pickups-wrap\">";
            $cpsPickupsHtml .= "<h6 class='cps-pickups-header'>Pickups</h6>";

            foreach ($cpsInGroup->pickups as $pickupTypeK_ => $pickupList_) {
                foreach ($pickupList_ as $pickupListItem_) {
                    $cpsPickupsHtml .= $pickupListItem_->compileCpsTitle($pickupTypeK_);
                }
            }

            $cpsPickupsHtml .= "</div>";

            $cpsWrapHtml = "<div class=\"cps-wrap\">" . $cpsHtml . $cpsAnnosHtml . $cpsPickupsHtml . "</div>";
            $html .= $cpsWrapHtml;
        }

        $html .= "</div>";
    }

    $html .= "</div>";

    $html .= "<div id='summary_section'>";
    $html .= "<h2 class='summary-header'>Subset Pickup Summary</h2>";
    $html .= "<table class='summary_table'>";
    $html .= "<thead>";
    $html .= "<th>Comp Source</th>";
    $html .= "<th>Subset Source</th>";
    $html .= "<th>Front Pickups</th>";
    $html .= "<th>Back Pickups</th>";
    $html .= "</thead>";
    $html .= "<tbody>";

    foreach ($outputData['summary'] as $subsetSummaryEntry) {
        $html .= "<tr>";
        $html .= "<td>{$subsetSummaryEntry->componentName}</td>";
        $html .= "<td>{$subsetSummaryEntry->subsetName}</td>";
        $html .= "<td>{$subsetSummaryEntry->outputPickupList('F')}</td>";
        $html .= "<td>{$subsetSummaryEntry->outputPickupList('B')}</td>";
        $html .= "</tr>";
    }

    $html .= "</tbody>";
    $html .= "</table>";
    $html .= "</div>";

    echo $html;
} else {
    echo json_encode($outputData);
}

// todo: on summary table show if PU:SE and also if all pickup or some pickup
// todo: add yellow and green color codes (also, tell if can compose???)
// todo: when rendering html, put summary table to left of the card list if it fits