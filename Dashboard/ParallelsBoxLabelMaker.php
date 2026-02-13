<?php
require_once('../login/loginChecker.php');
require_once('../includes/class.Projects.php');
require_once('../includes/class.ParallelSubsetManager.php');

$subsetsT = new Subsets();

if(isset($_REQUEST['subset_id'])) {
    $subset = $subsetsT->fetchById($_REQUEST['subset_id']);
    if(!$subset) die('Error locating subset');
} else {
    die('No subset id provided.');
}

$project = $subset->getComponent()->getProject();
$subsetManager = new ParallelSubsetManager($subset);

if(isset($_REQUEST['create_label'])) {
    $parallelTypesToInclude = explode(',', $_REQUEST['create_label']);

    require_once('../libs/tcpdf/config/lang/eng.php');
    require_once('../libs/tcpdf/tcpdf.php');

    $pdf = new TCPDF('P', 'in', array(3,4), true, 'UTF-8', false);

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

    $pdf->AddPage('PORTRAIT', array(3,4));

    $pdf->SetFont('freesans', 'B', 19);
    $pdf->Write($h=0, $project->code, $link='', $fill=0, $align='R',
        $ln=true, $stretch=0, $firstline=false, $firstblock=false, $maxh=0);

    $pdf->Ln(.02);

    $pdf->SetFont('freesans', 'B', 18);
    $pdf->Write($h=0, 'TTR', $link='', $fill=0, $align='R', $ln=true, $stretch=0,
        $firstline=false, $firstblock=false, $maxh=0);
    $pdf->Ln(.02);

    $pdf->SetFont('freesans', 'B', 16);
    $pdf->Write($h=0, '', $link='',
        $fill=0, $align='R', $ln=true, $stretch=0, $firstline=false, $firstblock=false, $maxh=0);

    $pdf->Ln(.02);

    $numReqMap = array();
    foreach($subsetManager->parallel_subsets as $parSub_) {
        $numReqMap[$parSub_->fetchParallelType()->name] = $parSub_['num_parallels'];
    }

    $pdf->SetFont('freesans', '', 12);
    $pdf->Write($h=0, ' ', $link='', $fill=0,
        $align='R', $ln=true, $stretch=0, $firstline=false, $firstblock=false, $maxh=0);

    $typeNumReqMap = array();

    foreach($subsetManager->get_parallel_types() as $parallelType)
    {
        if(in_array($parallelType->id, $parallelTypesToInclude)) {
            $pcNumReq_ = isset($numReqMap[$parallelType['name']]) ? $numReqMap[$parallelType['name']] : '';
            $typeNumReqMap[$parallelType->name] = $pcNumReq_;
        }
    }

    arsort($typeNumReqMap);

    foreach($typeNumReqMap as $numReqTypeName => $numReqNum) {
        $pdf->SetFont('freesans', '', 12);
        $pdf->Write($h=0, '                                 '.$numReqTypeName.' '.$numReqNum, $link='', $fill=0,
            $align='L', $ln=true, $stretch=0, $firstline=false, $firstblock=false, $maxh=0);
    }

    $pdf->SetFont('freesans', '', 9);
    $pdf->text(.27, 1.2, "Rex3 Final Inspection");
    $styleForRectangleFinalInsp = array('width' => .02, 'cap' => 'round', 'join' => 'round', 'color' => array(0, 0, 0));
    $pdf->Rect(.26, 1.1, 1.3, 1.2, 'D', array('all' => $styleForRectangleFinalInsp));

    $pdf->Output('ParallelsOutLineLabelBox.pdf', 'I');

    exit();
}
?>
    <!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">
    <head>
        <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
        <title>TCF :: Parallels Box Label Maker</title>
        <script src="../ProofReviewCenter/js/jquery-1.4.2.min.js"></script>
        <link rel="stylesheet" type="text/css" media="all" href="../css/styles.css"/>
        <style type="text/css">
            h6 { display: block; clear: both; text-transform: none; color: #df2c26; }
            label { margin-right: 15px; }
            #create_label { clear: both; display: block; margin-top: 15px; }
        </style>
    </head>
<body>
<div id="contatiner">
<?php include('../includes/header.php'); ?>
<?php include('../includes/menu.php'); ?>
    <div id="content">
        <div id="main_content" class="fullwidth">
            <h5><?php echo "{$project->code} - {$subset->name}"; ?></h5>
            <h6>Select parallel types to include</h6>
            <?php
            foreach($subsetManager->get_parallel_types() as $parallelType) {
                echo "
                <input type='checkbox' name='typename_{$parallelType->id}' id='type_{$parallelType->id}' class='par_type_chk'/>
                <label for='typename_{$parallelType->id}'>{$parallelType->name}</label>
                ";
            }
            ?>
            <br/><br/>
            <input type='checkbox' id='include_card_numbers'/>
            <label>Include card numbers</label>
            <button id="create_label">Create label</button>
        </div>
    </div>
    <script type="text/javascript">
        $('#create_label').click(function() {
            var typeIds = [];
            $('.par_type_chk:checked').each(function() {
                typeIds.push($(this).attr('id').split('_').pop());
            });
            if($('#include_card_numbers').is(':checked')) {
                window.location = "ParallelsOutlineLabels.php?subsetId=<?php echo $subset->id; ?>&restrict_parallel_types="+typeIds.join(',');
            } else {
                window.location = "ParallelsBoxLabelMaker.php?subset_id=<?php echo $subset->id; ?>&create_label="+typeIds.join(',');
            }
        });
    </script>
<?php include('../includes/footer.php'); ?>