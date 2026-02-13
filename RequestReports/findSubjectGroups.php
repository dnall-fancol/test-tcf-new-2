<?php
require_once('../includes/config.inc.php');

require_once("../Excel_V2/phpexcel/Classes_new/PHPExcel.php");
require_once("../Excel_V2/phpexcel/Classes_new/PHPExcel/Reader/Excel5.php");
require_once("../Excel_V2/phpexcel/Classes_new/PHPExcel/Cell/AdvancedValueBinder.php");
require_once("../Excel_V2/phpexcel/Classes_new/PHPExcel/IOFactory.php");
require_once("../Excel_V2/phpexcel/Classes_new/PHPExcel/Writer/Excel5.php");

$objReader = new PHPExcel_Reader_Excel5();
$objPHPExcel = $objReader->load("../info/SubjectGroups.xls");
$current_sheet = $objPHPExcel->setActiveSheetIndex(0);
$current_row = 1;
$groupsColumnStyle = array('font' => array('size' => '10'));

$subjectsToFind = array(
    'Anderson, Sparky',
    'Aparicio, Luis',
    'Ashburn, Richie',
    'Barlick, Al',
    'Bench, Johnny',
    'Berra, Yogi',
    'Boggs, Wade',
    'Boudreau. Lou',
    'Brett, George',
    'Brock, Lou',
    'Bunning, Jim',
    'Carew, Rod',
    'Carter, Gary',
    'Cepeda, Orlando',
    'Doby, Larry',
    'Doerr, Bobby',
    'Feller, Bob',
    'Ferrell, Rick',
    'Ford, Whitey',
    'Gossage, Goose',
    'Gwynn, Tony',
    'Harvey, Doug',
    'Hunter, Catfish',
    'Irvin, Monte',
    'Jackson, Reggie',
    'Jenkins, Fergie',
    'Kaline, Al',
    'Kell, George',
    'Killebrew, Harmon',
    'Kiner, Ralph',
    'Lasorda, Tommy',
    'Lemon, Bob',
    'Leonard, Buck',
    'Lopez, Al',
    'Marichal, Juan',
    'Mathews, Eddie',
    'Mazeroski, Bill',
    'McCovey, Willie',
    'Molitor, Paul',
    'Morgan, Joe',
    'Murray, Eddie',
    'Newhouser, Hal',
    'Niekro, Phil',
    'Palmer, Jim',
    'Perez, Tony',
    'Ripken Jr., Cal',
    'Rizzuto, Phil',
    'Roberts, Robin',
    'Robinson, Brooks',
    'Ryan, Nolan',
    'Sandberg, Ryne',
    'Schoendienst, Red',
    'Seaver, Tom',
    'Slaughter, Enos',
    'Smith, Ozzie',
    'Snider, Duke',
    'Spahn, Warren',
    'Stargell, Willie',
    'Sutter, Bruce',
    'Sutton, Don',
    'Weaver, Earl',
    'Wilhelm, Hoyt',
    'Williams, Billy',
    'Williams, Dick',
    'Winfield, Dave',
    'Wynn, Early',
    'Yount, Robin',
);

foreach($subjectsToFind as $subjectName) {
    $examinedCardPanelsForSub = array();

    $nameArr = explode(',', $subjectName);
    $firstName = trim(array_pop($nameArr));
    $lastName = trim(array_pop($nameArr));

    $resSubject = mysql_query("
        SELECT card_panel_id, team
        FROM card_subjects
        WHERE
            first_name LIKE '{$firstName}'
            AND last_name LIKE '{$lastName}'");

    while($rowSubject = mysql_fetch_assoc($resSubject)) {
        if(isset($examinedCardPanelsForSub[$rowSubject['card_panel_id']])) continue;
        $resGroup = mysql_query("
            SELECT
                pr.code project_code,
                su.name subset_name,
                ca.topps_card_id,
                sp.panel_code
            FROM card_panels cp
            INNER JOIN cards ca ON cp.card_id = ca.id
            INNER JOIN subset_panels sp ON cp.subset_panel_id = sp.id
            INNER JOIN subsets su ON sp.subset_id = su.id
            INNER JOIN components co ON su.component_id = co.id
            INNER JOIN projects pr ON co.project_id = pr.id
            WHERE
                cp.id = {$rowSubject['card_panel_id']}
            LIMIT 1");
        $rowGroup = mysql_fetch_assoc($resGroup);
        if($rowGroup) {
            if(stripos($rowGroup['subset_name'], 'relic') !== false ||
                stripos($rowGroup['subset_name'], 'auto') !== false ||
                stripos($rowGroup['subset_name'], 'bat') !== false ||
                stripos($rowGroup['subset_name'], 'cloth') !== false ||
                stripos($rowGroup['subset_name'], 'book') !== false ||
                stripos($rowGroup['subset_name'], 'coin') !== false ||
                stripos($rowGroup['subset_name'], 'patch') !== false ||
                stripos($rowGroup['subset_name'], 'manufactured') !== false ||
                stripos($rowGroup['subset_name'], 'signature') !== false ||
                stripos($rowGroup['subset_name'], 'silk') !== false ||
                stripos($rowGroup['subset_name'], 'rip') !== false ||
                stripos($rowGroup['subset_name'], 'glove') !== false ||
                stripos($rowGroup['subset_name'], 'remnant') !== false) {
                continue;
            }
            $current_sheet->getCellByColumnAndRow(0, $current_row)->setValue($firstName.' '.$lastName);
            $current_sheet->getCellByColumnAndRow(1, $current_row)->setValue("{$rowGroup['project_code']} - {$rowGroup['subset_name']} - {$rowGroup['topps_card_id']} - {$rowGroup['panel_code']}");
            $current_sheet->getCellByColumnAndRow(2, $current_row)->setValue($rowSubject['team']);
            $current_sheet->getStyleByColumnAndRow(1, $current_row)->getAlignment()->setWrapText(true);
            $current_sheet->getStyleByColumnAndRow(1, $current_row)->applyFromArray($groupsColumnStyle);
            $current_sheet->getRowDimension($current_row)->setRowHeight(-1);
            //$current_sheet->getStyleByColumnAndRow(0, $current_row)->getAlignment()->setVertical(PHPExcel_Style_Alignment::VERTICAL_CENTER);
            $current_row++;
        }
        $examinedCardPanelsForSub[$rowSubject['card_panel_id']] = true;
    }
}

$current_sheet->getColumnDimension('A')->setWidth(25);
$current_sheet->getColumnDimension('B')->setWidth(320);
$current_sheet->getColumnDimension('C')->setWidth(25);

$objWriter = new PHPExcel_Writer_Excel5($objPHPExcel);
$fileName = 'SubjectListGroups_'.strtotime('now').'.xls';
$objWriter->save($fileName);

header("Location: ".$fileName);
exit();
