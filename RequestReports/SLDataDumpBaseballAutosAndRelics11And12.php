<?php
require_once('../login/loginChecker.php');
require_once('../includes/class.Projects.php');

require_once("../Excel_V2/phpexcel/Classes_new/PHPExcel.php");
require_once("../Excel_V2/phpexcel/Classes_new/PHPExcel/Reader/Excel5.php");
require_once("../Excel_V2/phpexcel/Classes_new/PHPExcel/Reader/Excel2007.php");
require_once("../Excel_V2/phpexcel/Classes_new/PHPExcel/Cell/AdvancedValueBinder.php");
require_once("../Excel_V2/phpexcel/Classes_new/PHPExcel/IOFactory.php");
require_once("../Excel_V2/phpexcel/Classes_new/PHPExcel/Writer/Excel5.php");
require_once("../Excel_V2/phpexcel/Classes_new/PHPExcel/Writer/Excel2007.php");

$projectsT = new Projects();

$autoRelicTypes = array(
    'auto',
    'autos',
    'autographs',
    'autograph cards',
    'autographed cards',
    'auto relic',
    'auto relics',
    'autograph relic',
    'autograph relics',
    'autographed relics',
    'autograph relic cards',
    'autographed relic cards'
);

$objReader = new PHPExcel_Reader_Excel5();
$objPHPExcel = $objReader->load("../info/ParallelsReportTemplate.xls");
//$objPHPExcel->removeSheetByIndex(0);

$resProjects = mysql_query("SELECT * FROM projects WHERE project_category_id = 1 AND (code LIKE '11%' OR code LIKE '12%') ORDER BY code");

while($rowProject = mysql_fetch_assoc($resProjects)) {
    if($project = $projectsT->fetchById($rowProject['id'])) {
        if($sl = $project->fetchLastSubjectListUpload()) {
            $fileLoc = "../Excel_V2/excel-files/".$sl->file_name;
            if(file_exists($fileLoc)) {
                $componentsToUseInProject = array();
                foreach($project->getComponentNames() as $componentName) {
                    if(in_array(strtolower($componentName), $autoRelicTypes)) {
                        $componentsToUseInProject[] = $componentName;
                    }
                }
                $componentsToUseInProject = array_unique($componentsToUseInProject);
                if(count($componentsToUseInProject)) {
                    $fileNameSplit = explode('.', $sl->file_name);
                    $fileExt = array_pop($fileNameSplit);

                    if($fileExt === 'xls') {
                        $projObjReader = new PHPExcel_Reader_Excel5();
                    } else if($fileExt === 'xlsx') {
                        $projObjReader = new PHPExcel_Reader_Excel2007();
                    } else {
                        continue;
                    }

                    if($projObjReader) {
                        $projObjPHPExcel = $projObjReader->load($fileLoc);
                        if($projObjPHPExcel) {
                            foreach($componentsToUseInProject as $componentToUseInProject) {
                                if($sheet = $projObjPHPExcel->getSheetByName($componentToUseInProject)) {
                                    $copiedSheet = clone $sheet;
                                    $copiedSheet->setTitle($project->code.'-'.$copiedSheet->getTitle());
                                    $objPHPExcel->addExternalSheet($copiedSheet);
                                }
                            }
                        }
                    }
                }
            }
        }
    }
}

$objWriter = new PHPExcel_Writer_Excel2007($objPHPExcel);
$saveFileName = 'SLDataDumpBaseballAutosAndRelics11And12.xlsx';
if(file_exists($saveFileName)) unlink($saveFileName);
$objWriter->save($saveFileName);
