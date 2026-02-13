<?php
require_once('../login/loginChecker.php');
require_once('../includes/class.FileFolderLabel.php');

require_once('../libs/tcpdf/config/lang/eng.php');
require_once('../libs/tcpdf/tcpdf.php');

if(empty($_REQUEST['project_id'])) die('project_id not provided.');
$projectsT = new Projects();
$project = $projectsT->fetchById($_REQUEST['project_id']);
if(!$project) die('project not found.');

$pdf = new TCPDF(PDF_PAGE_ORIENTATION, PDF_UNIT, PDF_PAGE_FORMAT, true, 'UTF-8', false);

$pdf->SetCreator(PDF_CREATOR);
$pdf->SetAuthor('TCF');
$pdf->SetTitle('File Folder Label');
$pdf->SetSubject('File Folder Label');
$pdf->SetKeywords('File Folder Label');

$pdf->setPrintHeader(false);
$pdf->setPrintFooter(false);
$pdf->SetDefaultMonospacedFont(PDF_FONT_MONOSPACED);
$pdf->SetAutoPageBreak(TRUE, 0);
$pdf->setImageScale(PDF_IMAGE_SCALE_RATIO);

$pdf->AddPage('PORTRAIT', 'LETTER');

$ffl = new FileFolderLabel($project);
//$ffl->setFixedWidthFont($pdf);
$ffl->getStickerPDFEntry($pdf);

$pdf->Output('example_002.pdf', 'I');
