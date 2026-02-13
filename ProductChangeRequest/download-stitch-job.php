<?php

require_once('../login/loginChecker.php');
require_once('../includes/class.PCRStitchJobs.php');
require_once('PCRStitchJobPartGenerator.php');

$pcrSJs = new PCRStitchJobs();

if (empty($_GET['stitchJobId'])) {
    die('No stitch job found to download.');
}

$id = (int)$_GET['stitchJobId'];

if (!$id) {
    die('Stitch job id not formatted correctly.');
}

$stitchJob = $pcrSJs->fetchById($id);

if (!$stitchJob) {
    die("Stitch job not found {$id}");
}

if (!$stitchJob->stitch_file_name || !$stitchJob->stitch_complete_at) {
    die('Stitch job not complete.');
}

$fileLocation = PCRStitchJobPartGenerator::getGenerateFolderPath() . $stitchJob->stitch_file_name;

header("Content-type:application/pdf");
header("Content-Disposition:attachment;filename=\"PCRStitchJob_{$stitchJob->id}.pdf\"");
readfile($fileLocation);

exit();
