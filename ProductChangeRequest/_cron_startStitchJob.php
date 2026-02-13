<?php

require_once('../login/loginChecker.php');
require_once('../includes/class.PCRStitchJobs.php');
require_once('../libs/tcpdf/config/lang/eng.php');
require_once('../libs/tcpdf/tcpdf.php');
require_once('PCRStitchJobPartGenerator.php');
require_once('PCRStitchJobEmailConfirmation.php');

ini_set('display_startup_errors', 1);
ini_set('display_errors', 1);
error_reporting(-1);

$pcrSJs = new PCRStitchJobs();
$stitchJob = $pcrSJs->fetchNextQueueJob();

if (!$stitchJob) {
    die("No stitch job to process.");
}

$errors = array();
$stitchJob->stitch_start_at = date('Y-m-d H:i:s');
$stitchJob->save();

try {
    $pageDimensions = 'LETTER';
    $pdf = new TCPDF('P', 'in', $pageDimensions, true, 'UTF-8', false);
    $pdf->SetMargins(.25, 0, .25, true);
    $pdf->SetCreator(PDF_CREATOR);
    $pdf->SetAuthor('TCF');
    $pdf->SetTitle('PCR');
    $pdf->SetSubject('PCR');
    $pdf->SetKeywords('PCR');
    $pdf->setPrintHeader(false);
    $pdf->setPrintFooter(false);
    $pdf->SetDefaultMonospacedFont(PDF_FONT_MONOSPACED);
    $pdf->SetAutoPageBreak(true, 0);
    $pdf->setImageScale(PDF_IMAGE_SCALE_RATIO);

    foreach ($stitchJob->pcr_stitch_job_parts() as $stitchJobPart) {
        $stitchPartGenerator = new PCRStitchJobPartGenerator($stitchJobPart);
        $stitchPartGenerator->generate($pdf, $pageDimensions);
    }

    $unq = uniqid("", true);
    $stitchJob->stitch_file_name = "{$stitchJob->id}_{$unq}.pdf";
    $pdf->Output(PCRStitchJobPartGenerator::getGenerateFolderPath() . $stitchJob->stitch_file_name, 'F');
} catch (Exception $e) {
    error_log($e);
    $errors[] = $e->getMessage();
}

if (count($errors)) {
    $stitchJob->stitch_errors = json_encode($errors);
} else {
    $stitchJob->stitch_complete_at = date("Y-m-d H:i:s");
}

$stitchJob->save();
$emailer = new PCRStitchJobEmailConfirmation($stitchJob);
$emailer->send();
