<?php
require_once('../login/loginChecker.php');
require_once('../includes/class.ProjectMilestones.php');

if(empty($_GET['projectId'])) die('No projectId provided');

$projectsT = new Projects();
$pmT = new ProjectMilestones();

if(!$project = $projectsT->fetchById($_GET['projectId'])) die('Project not found');

$projectMilestones = $pmT->fetchByProjectId($project->id);

function organizePGMs($projectMilestones) {
    $pgmOrganized = array();

    foreach($projectMilestones as $projectMilestone) {
        foreach($projectMilestone->getProofgroupMilestones() as $proofGroupMilestone) {
            if($proofGroupMilestone->getGroupType() === ProofGroupMilestoneGroupType::Subset) {
                $subset = $proofGroupMilestone->getSubset();
                if($subset->proof_by_board) {
                    continue;
                }
            }

            $groupName = $proofGroupMilestone->getName();
            $unqStr = $groupName;

            if(!isset($pgmOrganized[$unqStr])) {
                $pgmOrganized[$unqStr]['group_name'] = $groupName;
                $pgmOrganized[$unqStr]['milestones'] = array();
            }

            $pgmOrganized[$unqStr]['milestones'][] = $proofGroupMilestone;
        }
    }

    uksort($pgmOrganized, 'strnatcasecmp');

    return $pgmOrganized;
}

if(isset($_GET['excelOutput'])) {
    require_once("../Excel_V2/phpexcel/Classes_new/PHPExcel.php");
    require_once("../Excel_V2/phpexcel/Classes_new/PHPExcel/Reader/Excel5.php");
    require_once("../Excel_V2/phpexcel/Classes_new/PHPExcel/Cell/AdvancedValueBinder.php");
    require_once("../Excel_V2/phpexcel/Classes_new/PHPExcel/IOFactory.php");
    require_once("../Excel_V2/phpexcel/Classes_new/PHPExcel/Writer/Excel5.php");

    $cell_styles = array(
        'complete' => array('font' => array('bold' => true, 'color' => array('rgb' => '54c67a'))),
        'past_due' => array('font' => array('bold' => true, 'color' => array('rgb' => 'f65056'))),
        'header' => array('font' => array('bold' => true))
    );

    $objReader = new PHPExcel_Reader_Excel5();
    $objPHPExcel = $objReader->load("../info/Checklist.xls");

    $current_sheet = $objPHPExcel->setActiveSheetIndex(0);
    $current_sheet->setTitle($project->code.' Variance Report');
    $current_row = 1;

    $current_sheet->getCellByColumnAndRow(0, $current_row)->setValue('Subset');
    $current_sheet->getCellByColumnAndRow(1, $current_row)->setValue('Category');
    $current_sheet->getStyleByColumnAndRow(0, $current_row)->applyFromArray($cell_styles['header']);
    $current_sheet->getStyleByColumnAndRow(1, $current_row)->applyFromArray($cell_styles['header']);
    $current_col = 1;
    foreach($projectMilestones as $projectMilestone) {
        $milestone = $projectMilestone->getMilestone();
        $current_col++;
        $current_sheet->getCellByColumnAndRow($current_col, $current_row)->setValue($milestone->name);
        $current_sheet->getStyleByColumnAndRow($current_col, $current_row)->applyFromArray($cell_styles['header']);
    }

    $pgmOrganized = organizePGMs($projectMilestones);

    foreach($pgmOrganized as $groupRow) {
        $current_row++;
        $current_sheet->getCellByColumnAndRow(0, $current_row)->setValue($groupRow['group_name']);
        $current_sheet->getCellByColumnAndRow(1, $current_row)->setValue('Projected');
        $current_col = 1;
        foreach($groupRow['milestones'] as $proofGroupMilestone) {
            $current_col++;
            if($proofGroupMilestone->estimated_date)
                $current_sheet->getCellByColumnAndRow($current_col, $current_row)->setValue(date("m/d/Y", strtotime($proofGroupMilestone->estimated_date)));
        }

        $current_row++;
        $current_sheet->getCellByColumnAndRow(1, $current_row)->setValue('Actual');
        $current_col = 1;
        foreach($groupRow['milestones'] as $proofGroupMilestone) {
            $current_col++;
            if($proofGroupMilestone->actual_date)
                $current_sheet->getCellByColumnAndRow($current_col, $current_row)->setValue(date("m/d/Y", strtotime($proofGroupMilestone->actual_date)));
        }

        $current_row++;
        $current_sheet->getCellByColumnAndRow(1, $current_row)->setValue('Variance');
        $current_col = 1;
        foreach($groupRow['milestones'] as $proofGroupMilestone) {
            $current_col++;
            if($proofGroupMilestone->estimated_date && $proofGroupMilestone->actual_date) {
                $variance = $proofGroupMilestone->getVariance();
                if($variance > 0) {
                    $current_sheet->getStyleByColumnAndRow($current_col, $current_row)->applyFromArray($cell_styles['past_due']);
                    $current_sheet->getCellByColumnAndRow($current_col, $current_row)->setValue('+'.$variance);
                } else {
                    $sign = ($variance == 0) ? '' : '-';
                    $current_sheet->setCellValueExplicitByColumnAndRow($current_col, $current_row, $sign+$variance, PHPExcel_Cell_DataType::TYPE_STRING);
                    $current_sheet->getStyleByColumnAndRow($current_col, $current_row)->applyFromArray($cell_styles['complete']);
                }

            }
        }
    }

    for($ii=0; $ii<25; $ii++)
        $current_sheet->getColumnDimensionByColumn($ii)->setAutoSize(true);

    $objWriter = new PHPExcel_Writer_Excel5($objPHPExcel);
    $fileLoc = 'schedules_exported/'.$project->code.'_variance_report_'.rand().'.xls';
    $objWriter->save($fileLoc);

    header("Location: ".$fileLoc);
    exit();
}

$projects = $projectsT->fetchActiveAndNotShipped('code');
?>
<html>
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"  />
    <link rel="stylesheet" type="text/css" media="all" href="../ObjectManagementTools/ui/styles.css"/>
    <link rel="stylesheet" type="text/css" media="all" href="../css/styles.css"/>
    <link rel="stylesheet" type="text/css" media="all" href="../css/page_full_width_flow.css"/>
    <title>Project Variance Report</title>
    <style type="text/css">
        #main_content {  width: 99% !important; }
        table thead tr th { font-size: 11px; }
        select { margin-left: 0px; }
    </style>
</head>
<body>
<div id="contatiner">
    <?php include('../includes/header.php'); ?>
    <?php include('../includes/menu.php');?>
    <div id="content">
        <div>
            <select id="projectSelect">
                <?php
                foreach($projects as $_project) {
                    $sel = ($_project->id === $project->id) ? "selected='selected'" : '';
                    echo "<option value='{$_project->id}' {$sel}>{$_project->code}</option>";
                }
                ?>
            </select>
            <a target="_blank" href="projectVarianceReport.php?projectId=<?php echo $project->id; ?>&excelOutput=1"><img src="../images/download.png"/></a>
        </div>
        <div>
            <?php
            echo "<table>";
            echo "<thead>";
            echo "<tr>";
            echo "<th>Subset</th>";
            echo "<th>Category</th>";
            foreach($projectMilestones as $projectMilestone) {
                $milestone = $projectMilestone->getMilestone();
                echo "<th>{$milestone->name}</th>";
            }
            echo "</tr>";
            echo "</thead>";
            echo "<tbody>";

            $pgmOrganized = organizePGMs($projectMilestones);

            foreach($pgmOrganized as $groupRow) {
                echo "<tr>";
                echo "<td>".$groupRow['group_name']."</td>";
                echo "<td>Projected</td>";
                foreach($groupRow['milestones'] as $proofGroupMilestone) {
                    echo "<td>";
                    if($proofGroupMilestone->estimated_date) echo date("m/d/Y", strtotime($proofGroupMilestone->estimated_date));
                    echo "</td>";
                }
                echo "</tr>";

                echo "<tr>";
                echo "<td></td>";
                echo "<td>Actual</td>";
                foreach($groupRow['milestones'] as $proofGroupMilestone) {
                    echo "<td>";
                    if($proofGroupMilestone->actual_date) echo date("m/d/Y", strtotime($proofGroupMilestone->actual_date));
                    echo "</td>";
                }
                echo "</tr>";

                echo "<tr>";
                echo "<td></td>";
                echo "<td>Variance</td>";
                foreach($groupRow['milestones'] as $proofGroupMilestone) {
                    echo "<td>";
                    if($proofGroupMilestone->estimated_date && $proofGroupMilestone->actual_date) {
                        echo $proofGroupMilestone->getVarianceDisplayHTML();
                    }
                    echo "</td>";
                }
                echo "</tr>";
            }
            echo "</tbody>";
            echo "</table>";
            ?>
        </div>
    </div>
</div>
<script type="text/javascript" src="../script/jquery-1.9.1.min.js"></script>
<script type="text/javascript">
    $(document).ready(function() {
        $("#projectSelect").change(function() {
            var that = $(this);
            window.location = "projectVarianceReport.php?projectId="+that.val();
        });
    });
</script>
<?php include('../includes/footer.php'); ?>
</body>
</html>