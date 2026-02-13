<?php

require_once('../login/loginChecker.php');
require_once('../includes/class.Subsets.php');
require_once('../includes/class.ParallelTypes.php');
require_once('../includes/class.ParallelCardInspectionRejectionReasons.php');
require_once('../includes/class.ParallelSubsetManager.php');
require_once('../includes/class.ParallelCards.php');

require_once('../libs/tcpdf/config/lang/eng.php');
require_once('../libs/tcpdf/tcpdf.php');

if (empty($_REQUEST['subsetId'])) {
    throw new Exception("No subset id provided.");
}

$subsetId = (int)$_REQUEST['subsetId'];

if (!$subsetId) {
    throw new Exception("Subset id formatting incorrect.");
}

$subsetsClass = new Subsets();
$subset = $subsetsClass->fetchById($subsetId);

if (!$subset) {
    throw new Exception("Subset not found.");
}

const POL_DENSITY_NORMAL = 'normal';
const POL_DENSITY_COMPACT = 'compact';

$availableDensities = array(
    POL_DENSITY_NORMAL,
    POL_DENSITY_COMPACT
);

$density = POL_DENSITY_NORMAL;

if (!empty($_REQUEST['density']) && in_array($_REQUEST['density'], $availableDensities, true)) {
    $density = $_REQUEST['density'];
}

$pdf = new TCPDF('P', 'in', array(3, 4), true, 'UTF-8', false);
$pdf->SetMargins(.25, 0, .25, true);
$pdf->SetCreator(PDF_CREATOR);
$pdf->SetAuthor('TCF');
$pdf->SetTitle('Labels');
$pdf->SetSubject('Labels');
$pdf->SetKeywords('Labels');
$pdf->setPrintHeader(false);
$pdf->setPrintFooter(false);
$pdf->SetDefaultMonospacedFont(PDF_FONT_MONOSPACED);
$pdf->SetAutoPageBreak(TRUE, 0);
$pdf->setImageScale(PDF_IMAGE_SCALE_RATIO);

$cardsT = new Cards();
$parallelCardsT = new ParallelCards();

$project = $subset->getComponent()->getProject();
$parallel_subset_manager = new ParallelSubsetManager($subset);
$parallel_subsets = $parallel_subset_manager->parallel_subsets;

$cards = $cardsT->fetchBySubset($subset->id, true, false, array('topps_card_id'));

$styleForRectangleFinalInsp = array(
    'width' => .02,
    'cap' => 'round',
    'join' => 'round',
    'color' => array(0, 0, 0),
);

$cardPlateWrapForSort = array();

foreach ($cards as $card) {
    foreach ($card->getPlates() as $plateNum) {
        $cardPlateWrapForSort[] = array(
            'card' => $card,
            'plate' => $plateNum,
            'card_number' => $card->getCardNumber($plateNum),
            'alt' => $card->getIsAlternate($plateNum)
        );
    }
}

usort($cardPlateWrapForSort, function ($a, $b) {
    return strnatcmp($a['card_number'], $b['card_number']);
});

if (isset($_REQUEST['restrict_parallel_types'])) {
    $restrictParallelTypes = explode(',', $_REQUEST['restrict_parallel_types']);
} else {
    $restrictParallelTypes = null;
}

if ($density === POL_DENSITY_COMPACT) {
    $cardNumberFontSize = 15;
    $subjectFontSize = 15.5;
    $dieCutFontSize = 15;
    $parallelFontSize = 10.5;
    $finalInspectionFont = 8;
    $finalInspectionText = "R3 Final Inspection";
    $finalInspectionBoxWidth = 1.03;
    $finalInspectionBoxHeight = 1;
    $lnHeight = .0125;
    $parallelSpacer = '                           ';
} else {
    $cardNumberFontSize = 16.5;
    $subjectFontSize = 17;
    $dieCutFontSize = 16;
    $parallelFontSize = 12;
    $finalInspectionFont = 9;
    $finalInspectionText = "Rex3 Final Inspection";
    $finalInspectionBoxWidth = 1.3;
    $finalInspectionBoxHeight = 1.2;
    $lnHeight = .02;
    $parallelSpacer = '                                 ';
}

foreach ($cardPlateWrapForSort as $cardAfterSort) {
    $card = $cardAfterSort['card'];
    $plateNum = $cardAfterSort['plate'];

    $parallelCards = $parallelCardsT->fetchByCardIdAndPlateNumber($card->id, $plateNum);

    if (count($parallelCards)) {
        $totalNumReq = 0;
        $parallelsForCard = array();

        foreach ($parallel_subsets as $parallel_subset) {
            $parallelCard = $parallelCardsT->fetchByParallelSubsetIdAndCardIdAndPlateNumber(
                $parallel_subset->id, $card->id, $plateNum
            );

            if ($parallelCard) {
                $pcNumReq = $parallelCard->getNumRequired($parallel_subset);
                $parType = $parallel_subset->fetchParallelType();
                if (!$restrictParallelTypes || in_array($parType->id, $restrictParallelTypes)) {
                    $parallelsForCard[$parType->name] = $pcNumReq;
                }
                $totalNumReq += $pcNumReq;
            }
        }

        if ($totalNumReq === 0) {
            continue;
        }

        arsort($parallelsForCard);
        $pdf->AddPage('PORTRAIT', array(3, 4));
        $cardNumber = $card->getCardNumber($plateNum);
        $pdf->SetFont('freesans', 'B', $cardNumberFontSize);

        $pdf->Write($h = 0, "{$project->code} | {$cardNumber}", $link = '', $fill = 0, $align = 'R',
            $ln = true, $stretch = 0, $firstline = false, $firstblock = false, $maxh = 0);

        $pdf->Ln($lnHeight);
        $pdf->SetFont('freesans', 'B', $subjectFontSize);
        $name = $card->getSubjectNameSummary();

        if ($cardAfterSort['alt']) {
            $name = '[' . $name . ']';
        }

        $pdf->Write($h = 0, $name, $link = '', $fill = 0, $align = 'R', $ln = true, $stretch = 0,
            $firstline = false, $firstblock = false, $maxh = 0);

        $pdf->Ln($lnHeight);
        $pdf->SetFont('freesans', 'B', $dieCutFontSize);

        $pdf->Write($h = 0, $card->getDieCutText($plateNum, $card->getDieCutColumn()), $link = '',
            $fill = 0, $align = 'R', $ln = true, $stretch = 0, $firstline = false, $firstblock = false, $maxh = 0);

        $pdf->Ln($lnHeight);
        $pdf->SetFont('freesans', '', $parallelFontSize);

        $pdf->Write($h = 0, ' ', $link = '', $fill = 0,
            $align = 'R', $ln = true, $stretch = 0, $firstline = false, $firstblock = false, $maxh = 0);

        foreach ($parallelsForCard as $parallelTypeName => $parallelNumReq) {
            $pdf->SetFont('freesans', '', $parallelFontSize);

            $pdf->Write($h = 0, $parallelSpacer . $parallelTypeName . ' ' . $parallelNumReq, $link = '', $fill = 0,
                $align = 'L', $ln = true, $stretch = 0, $firstline = false, $firstblock = false, $maxh = 0);
        }

        $pdf->SetFont('freesans', '', $finalInspectionFont);
        $pdf->text(.27, 1.2, $finalInspectionText);
        $pdf->Rect(.26, 1.1, $finalInspectionBoxWidth, $finalInspectionBoxHeight, 'D', array('all' => $styleForRectangleFinalInsp));
    }
}

$pdf->Output('ParallelsOutLineLabel.pdf', 'D');
