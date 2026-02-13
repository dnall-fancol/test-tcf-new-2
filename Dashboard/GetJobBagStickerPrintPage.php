<?php
require_once('../login/loginChecker.php');
require_once('../includes/class.JobBagSticker.php');
require_once('../includes/class.Subsets.php');

require_once('../libs/tcpdf/config/lang/eng.php');
require_once('../libs/tcpdf/tcpdf.php');

$subsetsClass = new Subsets();
$stickers = json_decode($_REQUEST['stickers'], true);

$pdf = new TCPDF(PDF_PAGE_ORIENTATION, PDF_UNIT, PDF_PAGE_FORMAT, true, 'UTF-8', false);

$pdf->SetCreator(PDF_CREATOR);
$pdf->SetAuthor('TCF');
$pdf->SetTitle('Job bag stickers');
$pdf->SetSubject('Job bag stickers');
$pdf->SetKeywords('Job bag stickers');

$pdf->setPrintHeader(false);
$pdf->setPrintFooter(false);
$pdf->SetDefaultMonospacedFont(PDF_FONT_MONOSPACED);
$pdf->SetAutoPageBreak(TRUE, 0);
$pdf->setImageScale(PDF_IMAGE_SCALE_RATIO);

$pdf->AddPage('PORTRAIT', 'LETTER');

foreach($stickers as $sticker) {
    for($i=0;$i<$sticker['number_stickers'];$i++) {
        if(stripos($sticker['subset_id'], 'impo') !== false) {
            $sticker_j = new JobBagStickerImposition($sticker['side'], array_pop(explode('_', $sticker['subset_id'])),
                $sticker['additional_text']);
        } else {
            $sticker_j = new JobBagStickerSubset($sticker['side'], $subsetsClass->fetchById($sticker['subset_id']),
                $sticker['additional_text'], $sticker['board']);
        }

        $sticker_j->setFixedWidthFont($pdf);
        $sticker_j->getStickerPDFEntry($pdf);
    }
}

$pdf->Output('example_002.pdf', 'I');
