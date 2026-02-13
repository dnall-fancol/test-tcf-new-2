<?php
require_once('../login/loginChecker.php');

require_once('../includes/class.Subsets.php');

require_once('../includes/class.ParallelTypes.php');
require_once('../includes/class.ParallelCardInspectionRejectionReasons.php');
require_once('../includes/class.ParallelSubsetManager.php');
require_once('../includes/class.ParallelCards.php');

require_once('../libs/tcpdf/config/lang/eng.php');
require_once('../libs/tcpdf/tcpdf.php');

define('RECT_WIDTH', 3);
define('RECT_HEIGHT', 4);

if(empty($_REQUEST['subset_id'])) die('Subset not provided');

$panel_filter = null;
$parallel_filter = null;
$status_filter = null;

if(!empty($_REQUEST['panel_filter'])) {
    $panel_filter = $_REQUEST['panel_filter'];
}

if(!empty($_REQUEST['parallel_filter'])) {
    $parallel_filter = $_REQUEST['parallel_filter'];
}

if(!empty($_REQUEST['status_filter'])) {
    $status_filter = $_REQUEST['status_filter'];
}

$subset_id = $_REQUEST['subset_id'];

$projectsT = new Projects();
$subsetsT = new Subsets();
$cardsT = new Cards();
$parallelCardsT = new ParallelCards();

$pdf = new TCPDF('L', 'in', 'LETTER');

$pdf->SetCreator(PDF_CREATOR);
$pdf->SetAuthor('TCF');
$pdf->SetTitle('Card Sleeve Flags');
$pdf->SetSubject('Card Sleeve Flags');
$pdf->SetKeywords('Card Sleeve Flags');

$pdf->setPrintHeader(false);
$pdf->setPrintFooter(false);
$pdf->SetDefaultMonospacedFont(PDF_FONT_MONOSPACED);
$pdf->SetAutoPageBreak(TRUE, 0);
$pdf->setImageScale(PDF_IMAGE_SCALE_RATIO);

$pdf->AddPage('LANDSCAPE', 'LETTER');
$num_boxes_on_page = 0;

$subset = $subsetsT->fetchById($subset_id);
$project = $subset->getComponent()->getProject();
$parallel_subset_manager = new ParallelSubsetManager($subset);
$cards = $cardsT->fetchBySubset($subset->id, true, false, array('topps_card_id'));
$panelPlateCards = array();

foreach ($cards as $card) {
    foreach ($card->getPlates() as $plateNum) {
        $parallelCards = $parallelCardsT->fetchByCardIdAndPlateNumber($card->id, $plateNum);
        if (count($parallelCards)) {
            $assmPanelCode = array_shift($card->getAssemblyPanelCodes($plateNum));
            if (!empty($assmPanelCode)) {
                foreach ($parallel_subset_manager->parallel_subsets as $parallel_subset) {
                    $parallelCard = $parallelCardsT->fetchByParallelSubsetIdAndCardIdAndPlateNumber(
                        $parallel_subset->id, $card->id, $plateNum
                    );

                    if ($parallelCard) {
                        if($panel_filter !== null && $panel_filter != $assmPanelCode.$plateNum) {
                            continue;
                        }

                        if($parallel_filter !== null && $parallel_subset->fetchParallelType()->id != $parallel_filter) {
                            continue;
                        }

                        if($status_filter !== null) {
                            $parallelCard->fetchCard();
                            $parallelCard->setup_completion_stats($parallel_subset);
                            if($status_filter === 'rejected_only') {
                                if($parallelCard->num_rejected == 0) {
                                    continue;
                                }
                            } else if($status_filter === 'complete_only') {
                                if(!$parallelCard->is_complete) {
                                    continue;
                                }
                            }
                        }

                        $panelPlateCards[] = array(
                            'card' => $card,
                            'plateNum' => $plateNum,
                            'parallelSubset' => $parallel_subset,
                            'assemblyPanelCode' => $assmPanelCode,
                            'parallelCard' => $parallelCard,
                            'isRelated' => false,
                            'parallelTypeName' => $parallel_subset->fetchParallelType()->name,
                            'subsetName' => $parallel_subset->fetchSubset()->name
                        );

                        foreach ($parallelCard->fetchRelatedAssemblies() as $relatedPC) {
                            $relatedPCCard = $relatedPC->fetchCard();
                            $assmPanelCodeRelatedPC = array_shift($relatedPCCard->getAssemblyPanelCodes($relatedPC->plate_number));
                            $parallel_subset_rel = $relatedPC->fetchParallelSubset(true);
                            $panelPlateCards[] = array(
                                'card' => $relatedPCCard,
                                'plateNum' => $relatedPC->plate_number,
                                'parallelSubset' => $parallel_subset_rel,
                                'assemblyPanelCode' => $assmPanelCodeRelatedPC,
                                'parallelCard' => $relatedPC,
                                'isRelated' => true,
                                'parallelTypeName' => $parallel_subset_rel->fetchParallelType()->name,
                                'subsetName' => $parallel_subset_rel->fetchSubset()->name
                            );
                        }
                    }
                }
            }
        }
    }
}

function sortit($a, $b)
{
    $retval = strnatcasecmp($a['assemblyPanelCode'].$a['plateNum'], $b['assemblyPanelCode'].$b['plateNum']);
    if(!$retval) $retval = strnatcasecmp($a['parallelTypeName'], $b['parallelTypeName']);
    if(!$retval) $retval = strnatcasecmp($a['subsetName'], $b['subsetName']);
    if(!$retval) $retval = strnatcasecmp($a['card']->getCardNumber($a['plateNum']), $b['card']->getCardNumber($b['plateNum']));

    return $retval;
}

usort($panelPlateCards, 'sortit');

foreach ($panelPlateCards as $panelPlateInfo) {
    writeBox($pdf, $num_boxes_on_page, $project->code, $panelPlateInfo['assemblyPanelCode'], $panelPlateInfo['card'],
        $panelPlateInfo['plateNum'], $panelPlateInfo['parallelCard'], $panelPlateInfo['parallelSubset'],
        $panelPlateInfo['isRelated']);
}

/**
 * @param $pdf TCPDF
 * @param $num_boxes_on_page
 * @param $projectCode
 * @param $assembly_panel_code
 * @param $card Card
 * @param $plateNum
 * @param $parallelCard ParallelCard
 * @param $parallel_subset ParallelSubset
 * @param bool $isRelated
 */
function writeBox($pdf, &$num_boxes_on_page, $projectCode, $assembly_panel_code, $card, $plateNum,
                  $parallelCard, $parallel_subset, $isRelated = false)
{
    $panel_plate_combo = $assembly_panel_code . $plateNum;

    $cardNumber = $card->getCardNumber($plateNum);
    if ($isRelated === true) {
        $cardNumber = '*' . $cardNumber;
    }

    $cardNumRequiredType = $parallelCard->getNumRequired($parallel_subset);
    $parallelTypeNameWithRequirement = $parallel_subset->fetchParallelType()->name . '(' . $cardNumRequiredType . ')';

    if (in_array($num_boxes_on_page, array(0, 1, 2))) {
        $margin_top = .25;
    }
    else {
        $margin_top = 4.25;
    }

    if ($num_boxes_on_page === 0 || $num_boxes_on_page === 3) {
        $margin_left = 1;
    }
    else if ($num_boxes_on_page === 1 || $num_boxes_on_page === 4) {
        $margin_left = 4;
    }
    else {
        $margin_left = 7;
    }

    $pdf->Rect($margin_left, $margin_top, RECT_WIDTH, RECT_HEIGHT, 'D',
        array('all' =>
            array('width' => .02, 'cap' => 'square', 'join' => 'round', /*'dash' => '2,10', */'color' => array(150, 150, 150))));

    $pdf->SetFont('freesans', 'B', 19);
    $pdf->text($margin_left + .22, $margin_top + .2, $cardNumber);
    $pdf->SetFont('freesans', 'B', 17.5);
    $pdf->text($margin_left + .22, $margin_top + .78, $parallelTypeNameWithRequirement);

    $pdf->SetFont('freesans', '', 12);
    $pdf->text($margin_left + 2.55, $margin_top + .28, $panel_plate_combo);
    $pdf->text($margin_left + 2.15, $margin_top + .85, $projectCode);

    $num_boxes_on_page++;
    if ($num_boxes_on_page === 6) {
        $pdf->AddPage('LANDSCAPE', 'LETTER');
        $num_boxes_on_page = 0;
    }
}

if ($num_boxes_on_page === 0) {
    $pdf->deletePage($pdf->getNumPages());
}

$pdf->Output('ParallelsCardSleeveFlags' . strtotime('now') . '.pdf', 'I');
