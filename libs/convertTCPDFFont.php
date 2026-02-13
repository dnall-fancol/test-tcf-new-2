<?php
require_once('../login/loginChecker.php');
require_once('../includes/class.JobBagSticker.php');
require_once('../includes/class.Subsets.php');

require_once('../libs/tcpdf/config/lang/eng.php');
require_once('../libs/tcpdf/tcpdf.php');

$pdf = new TCPDF(PDF_PAGE_ORIENTATION, PDF_UNIT, PDF_PAGE_FORMAT, true, 'UTF-8', false);

$fontname = $pdf->addTTFfont(PATH_APPLICATION_BASE.'libs\tcpdf\fonts\Consolas.ttf', 'TrueTypeUnicode', '', 96);

// use the font
$pdf->SetFont($fontname, '', 14, '', false);

echo $fontname;