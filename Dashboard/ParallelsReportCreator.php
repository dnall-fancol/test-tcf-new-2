<?php
require_once('../login/loginChecker.php');

require_once('../includes/class.Subsets.php');

require_once('../includes/class.ParallelTypes.php');
require_once('../includes/class.ParallelCardInspectionRejectionReasons.php');
require_once('../includes/class.ParallelSubsetManager.php');
require_once('../includes/class.ParallelCards.php');

require_once("../Excel_V2/phpexcel/Classes_new/PHPExcel.php");
require_once("../Excel_V2/phpexcel/Classes_new/PHPExcel/Reader/Excel5.php");
require_once("../Excel_V2/phpexcel/Classes_new/PHPExcel/Reader/Excel2007.php");
require_once("../Excel_V2/phpexcel/Classes_new/PHPExcel/Cell/AdvancedValueBinder.php");
require_once("../Excel_V2/phpexcel/Classes_new/PHPExcel/IOFactory.php");
require_once("../Excel_V2/phpexcel/Classes_new/PHPExcel/Writer/Excel5.php");
require_once("../Excel_V2/phpexcel/Classes_new/PHPExcel/Writer/Excel2007.php");

$report_does_not_exist_text = 'Report does not exist.';

if (isset($_REQUEST['report_name']) && !empty($_REQUEST['report_name'])) {
    $report_name = trim($_REQUEST['report_name']);
}
else {
    throw new Exception($report_does_not_exist_text);
}

abstract class ParallelsReportAbs
{
    public $project = null;
    public $user = null;
    public $file_name = null;
    public $full_file_path = null;
    public $report_name = '';

    public static $columnHeaderStyle = array('font' => array('bold' => true));
    //$subsetStyle = array('font' => array('bold' => true, 'underline' => PHPExcel_Style_Font::UNDERLINE_SINGLE));
    public static $subsetsClass = null;
    public static $projectsClass = null;

    public function __construct($project_id, $User)
    {
        self::setup_repos();
        $this->user = $User;
        $this->project = self::$projectsClass->fetchById($project_id);
        $this->init();
    }

    public static function setup_repos()
    {
        if (!self::$projectsClass) self::$projectsClass = new Projects();
        if (!self::$subsetsClass) self::$subsetsClass = new Subsets();
    }

    protected function generate_file_name()
    {
        $this->file_name =
            $this->report_name . '_' .
            $this->project->code . '_' .
            $this->user->username . '_' .
            strtotime('now') .
            '.xls';

        $this->get_full_file_path();
    }

    protected function get_full_file_path()
    {
        $this->full_file_path =
            PATH_APPLICATION_BASE .
            'Dashboard\\parallel_reports\\' .
            $this->file_name;

        return $this->full_file_path;
    }

    protected function apply_column_header_styles(&$current_sheet, &$current_row)
    {
        for ($coli = 0; $coli < 30; $coli++)
            $current_sheet->getStyleByColumnAndRow($coli, $current_row)->applyFromArray(self::$columnHeaderStyle);
    }

    protected function create_file($objPHPExcel)
    {
        $objWriter = new PHPExcel_Writer_Excel5($objPHPExcel);
        $this->generate_file_name();
        $objWriter->save($this->full_file_path);
    }
}

class ParallelsReportCardNumberList extends ParallelsReportAbs
{
    public $subsets = null;
    public $report_name = 'ParallelsReportCardNumberList';

    public function init()
    {
        $this->subsets = self::$subsetsClass->fetchForParallelsOutline($this->project->id);
        $objReader = new PHPExcel_Reader_Excel5();
        $objPHPExcel = $objReader->load("../info/ParallelsReportTemplate.xls");
        $current_sheet = $objPHPExcel->setActiveSheetIndex(0);

        $rej_sheet = $objPHPExcel->createSheet(1);
        $rej_sheet->setTitle('Rejection Category');

        $current_row = 1;
        $current_row_rej = 1;

        $current_sheet->getCellByColumnAndRow(0, $current_row)->setValue('Card #');
        $current_sheet->getCellByColumnAndRow(1, $current_row)->setValue('Plate');
        $current_sheet->getCellByColumnAndRow(2, $current_row)->setValue('Subject');
        $current_sheet->getCellByColumnAndRow(3, $current_row)->setValue('Die Cut');
        $current_sheet->getCellByColumnAndRow(4, $current_row)->setValue('Parallel Type');
        $current_sheet->getCellByColumnAndRow(5, $current_row)->setValue('Assembly');

        $current_sheet->getCellByColumnAndRow(6, $current_row)->setValue('# Required');
        $current_sheet->getCellByColumnAndRow(7, $current_row)->setValue('# Approved');
        $current_sheet->getCellByColumnAndRow(8, $current_row)->setValue('# Rejected');
        $current_sheet->getCellByColumnAndRow(9, $current_row)->setValue('# Uninspected');
        $current_sheet->getCellByColumnAndRow(10, $current_row)->setValue('# Inspected');
        $current_sheet->getCellByColumnAndRow(11, $current_row)->setValue('Alt');
        $current_sheet->getCellByColumnAndRow(12, $current_row)->setValue('Last Inspection By');
        $current_sheet->getCellByColumnAndRow(13, $current_row)->setValue('CNP');
        $current_sheet->getCellByColumnAndRow(14, $current_row)->setValue('CC #');
        $current_sheet->getCellByColumnAndRow(15, $current_row)->setValue('Component');
        $current_sheet->getCellByColumnAndRow(16, $current_row)->setValue('Subset');

        $this->apply_column_header_styles($current_sheet, $current_row);

        $rej_sheet->getCellByColumnAndRow(0, $current_row_rej)->setValue('Card #');
        $rej_sheet->getCellByColumnAndRow(1, $current_row_rej)->setValue('Plate');
        $rej_sheet->getCellByColumnAndRow(2, $current_row_rej)->setValue('Subject');
        $rej_sheet->getCellByColumnAndRow(3, $current_row_rej)->setValue('Die Cut');
        $rej_sheet->getCellByColumnAndRow(4, $current_row_rej)->setValue('Parallel Type');
        $rej_sheet->getCellByColumnAndRow(5, $current_row_rej)->setValue('Assembly');
        $rej_sheet->getCellByColumnAndRow(6, $current_row_rej)->setValue('# Serials Rejected');
        $rej_sheet->getCellByColumnAndRow(7, $current_row_rej)->setValue('Rejection Category');

        $this->apply_column_header_styles($rej_sheet, $current_row_rej);

        $current_row++;
        $current_row_rej++;

        foreach ($this->subsets as $subset) {
            $parallel_subset_manager = new ParallelSubsetManager($subset);
            $component = $subset->getComponent();
            foreach ($parallel_subset_manager->parallel_subsets as $parallel_subset) {
                $parallel_subset->fetchParallelType();
                $parallel_subset->fetchParallelCards();
                foreach ($parallel_subset->parallel_cards as $parallel_card) {
                    $parallel_card->setup_completion_stats($parallel_subset);
                    $parallel_card->fetchCard(false);
                    $last_inspection = $parallel_card->fetchLastInspection();
                    $parallel_card->setProjectCode($this->project->code);
                    $is_alt = $parallel_card->card->getIsAlternate($parallel_card->plate_number);
                    $alt_flag = ($is_alt) ? 'x' : '';
                    $sub_name = $parallel_card->card->getSubjectNameSummary();
                    if ($is_alt) {
                        $sub_name = '[' . $sub_name . ']';
                    }

                    $_cardNum = $parallel_card->card->getCardNumber($parallel_card->plate_number);
                    $_dieCut = $parallel_card->getDieCutText(false, $subset);

                    $current_sheet->getCellByColumnAndRow(0, $current_row)->setValue($_cardNum);
                    $current_sheet->getCellByColumnAndRow(1, $current_row)->setValue($parallel_card['plate_number']);
                    $current_sheet->getCellByColumnAndRow(2, $current_row)->setValue($sub_name);
                    $current_sheet->getCellByColumnAndRow(3, $current_row)->setValue($_dieCut);
                    $current_sheet->getCellByColumnAndRow(4, $current_row)->setValue($parallel_subset->parallel_type['name']);
                    $current_sheet->getCellByColumnAndRow(5, $current_row)->setValue($parallel_card->assembly_panel_code . $parallel_card->plate_number);

                    $current_sheet->getCellByColumnAndRow(6, $current_row)->setValue($parallel_card->num_required);
                    $current_sheet->getCellByColumnAndRow(7, $current_row)->setValue($parallel_card->num_approved);
                    $current_sheet->getCellByColumnAndRow(8, $current_row)->setValue($parallel_card->num_rejected);
                    $current_sheet->getCellByColumnAndRow(9, $current_row)->setValue($parallel_card->num_missing);
                    $current_sheet->getCellByColumnAndRow(10, $current_row)->setValue($parallel_card->num_inspected);
                    $current_sheet->getCellByColumnAndRow(11, $current_row)->setValue($alt_flag);

                    if ($last_inspection) {
                        $current_sheet->getCellByColumnAndRow(12, $current_row)->setValue($last_inspection->user->getFirstInitialLastName());
                    }

                    $current_sheet->getCellByColumnAndRow(13, $current_row)->setValue($parallel_subset->card_number_prefix);
                    $current_sheet->getCellByColumnAndRow(14, $current_row)->setValue($parallel_subset->cc_number);
                    $current_sheet->getCellByColumnAndRow(15, $current_row)->setValue($component->name);
                    $current_sheet->getCellByColumnAndRow(16, $current_row)->setValue($subset->name);

                    $current_row++;

                    if ($parallel_card->num_rejected > 0) {
                        $category_num_map = array();

                        $rej_or_missing = $parallel_card->getUnapprovedCardNumberInspections(false);
                        foreach ($rej_or_missing as $serial_info) {
                            if ($serial_info['status'] === 'Rejected') {
                                foreach ($serial_info['inspection']->fetchRejectionReasons() as $rejection_reason) {
                                    $reason_category = $rejection_reason->reason_type;
                                    if (!isset($category_num_map[$reason_category->name])) {
                                        $category_num_map[$reason_category->name] = 1;
                                    }
                                    else {
                                        $category_num_map[$reason_category->name]++;
                                    }
                                }
                            }
                        }

                        foreach($category_num_map as $category_name => $category_num) {
                            $rej_sheet->getCellByColumnAndRow(0, $current_row_rej)->setValue($_cardNum);
                            $rej_sheet->getCellByColumnAndRow(1, $current_row_rej)->setValue($parallel_card['plate_number']);
                            $rej_sheet->getCellByColumnAndRow(2, $current_row_rej)->setValue($sub_name);
                            $rej_sheet->getCellByColumnAndRow(3, $current_row_rej)->setValue($_dieCut);
                            $rej_sheet->getCellByColumnAndRow(4, $current_row_rej)->setValue($parallel_subset->parallel_type['name']);
                            $rej_sheet->getCellByColumnAndRow(5, $current_row_rej)->setValue($parallel_card->assembly_panel_code . $parallel_card->plate_number);

                            $rej_sheet->getCellByColumnAndRow(6, $current_row_rej)->setValue($category_num);
                            $rej_sheet->getCellByColumnAndRow(7, $current_row_rej)->setValue($category_name);

                            $current_row_rej++;
                        }
                    }
                    $parallel_card->inspections = array();
                }
                $parallel_subset->parallel_cards = array();
            }
            $parallel_subset_manager->parallel_subsets = array();
            $parallel_subset_manager = null;
        }

        $objPHPExcel->setActiveSheetIndex(0);

        $this->create_file($objPHPExcel);
    }

    protected function generate_file_name()
    {
        $this->file_name =
            $this->report_name . '_' .
            $this->project->code . '_' .
            $this->user->username . '_' .
            strtotime('now') .
            '.xlsx';

        $this->get_full_file_path();
    }

    protected function create_file($objPHPExcel)
    {
        $objWriter = new PHPExcel_Writer_Excel2007($objPHPExcel);
        $this->generate_file_name();
        $objWriter->save($this->full_file_path);
    }
}

class ParallelsReportInitialAssemblyLog extends ParallelsReportAbs
{
    public $report_name = 'ParallelsReportInitialAssemblyLog';
    public $subset = null;

    public function __construct($subset_id, $User)
    {
        self::setup_repos();
        $this->user = $User;
        $this->subset = self::$subsetsClass->fetchById($subset_id);
        $this->project = $this->subset->getComponent()->getProject();
        $this->init();
    }

    public function init()
    {
        $parallel_subset_manager = new ParallelSubsetManager($this->subset);
        $parallel_types_in_subset = $parallel_subset_manager->get_parallel_types(true, true);

        $objReader = new PHPExcel_Reader_Excel5();
        $objPHPExcel = $objReader->load("../info/ParallelsReportTemplate.xls");
        $current_sheet = $objPHPExcel->setActiveSheetIndex(0);

        $current_row = 1;
        $current_sheet->getCellByColumnAndRow(0, $current_row)->setValue($this->project->code);
        $current_sheet->getCellByColumnAndRow(1, $current_row)->setValue('Panel List');
        $current_sheet->getCellByColumnAndRow(2, $current_row)->setValue('Initial Assembly Log');
        $current_sheet->getCellByColumnAndRow(3, $current_row)->setValue(date('m/d/Y'));
        $this->apply_column_header_styles($current_sheet, $current_row);
        $current_row++;
        $current_col = 0;
        $current_sheet->getCellByColumnAndRow($current_col, $current_row)->setValue('Panel Code');
        $current_col++;
        foreach ($parallel_types_in_subset as $parallel_type) {
            $current_sheet->getCellByColumnAndRow($current_col, $current_row)->setValue($parallel_type['parallel_type']->name . ' (' . $parallel_type['num_parallels'] . ')');
            $current_col++;
        }
        $current_sheet->getColumnDimensionByColumn($current_col)->setWidth(40);
        $this->apply_column_header_styles($current_sheet, $current_row);
        $current_row++;
        $q = "SELECT DISTINCT CONCAT(pc.assembly_panel_code, pc.plate_number) as assembly
        FROM parallel_subsets ps
        INNER JOIN parallel_cards pc ON ps.id = pc.parallel_subset_id
        WHERE
            ps.subset_id = {$this->subset->id}
            AND pc.assembly_panel_code <> ''
        ORDER BY pc.assembly_panel_code, pc.plate_number";
        $res = mysql_query($q);
        while ($row = mysql_fetch_assoc($res)) {
            $current_sheet->getCellByColumnAndRow(0, $current_row)->setValue($row['assembly']);
            $current_col = 1;
            foreach ($parallel_types_in_subset as $parallel_type) {
                $current_sheet->getCellByColumnAndRow($current_col, $current_row)->setValue('');
                $current_col++;
            }
            $current_row++;
        }
        $this->create_file($objPHPExcel);
    }
}

class ParallelsReportFinalInspectionChecklist extends ParallelsReportAbs
{
    public $report_name = 'ParallelsReportFinalInspectionChecklist';
    public $report_name_display = 'Final Inspection Checklist';
    public $subset = null;
    public $card_number_prefix = '';

    public function __construct($subset_id, $User)
    {
        self::setup_repos();
        $this->user = $User;
        $this->subset = self::$subsetsClass->fetchById($subset_id);
        $this->project = $this->subset->getComponent()->getProject();
        $this->init();
    }

    public function init()
    {
        $parallel_subset_manager = new ParallelSubsetManager($this->subset);

        $objReader = new PHPExcel_Reader_Excel5();
        $objPHPExcel = $objReader->load("../info/ParallelsReportTemplate.xls");
        $current_sheet = $objPHPExcel->setActiveSheetIndex(0);
        $current_sheet->setTitle($this->report_name_display);
        $objPHPExcel->getDefaultStyle()
            ->getAlignment()
            ->setVertical(PHPExcel_Style_Alignment::VERTICAL_CENTER);

        $current_sheet->setPrintGridlines(true);
        $current_sheet->getPageSetup()
            ->setOrientation(PHPExcel_Worksheet_PageSetup::ORIENTATION_LANDSCAPE)
            ->setFitToPage(true)
            ->setPaperSize(PHPExcel_Worksheet_PageSetup::PAPERSIZE_LETTER)
            ->setRowsToRepeatAtTopByStartAndEnd(1, 2);

        //$current_sheet->getSheetView()->setZoomScale(26);

        $footerText = 'Page &P of &N';
        $headerText = 'Final Inspection Checklist';
        $current_sheet->getHeaderFooter()->setOddHeader($headerText);
        $current_sheet->getHeaderFooter()->setEvenHeader($headerText);
        $current_sheet->getHeaderFooter()->setOddFooter($footerText);
        $current_sheet->getHeaderFooter()->setEvenFooter($footerText);


        $current_sheet = $objPHPExcel->setActiveSheetIndexByName($current_sheet->getTitle());

        $current_row = 1;
        $current_sheet->getCellByColumnAndRow(0, $current_row)->setValue($this->project->code);
        $current_sheet->getCellByColumnAndRow(2, $current_row)->setValue($this->report_name_display);
        $current_sheet->getCellByColumnAndRow(3, $current_row)->setValue(date('m/d/Y'));
        $this->apply_column_header_styles($current_sheet, $current_row);

        for ($coli = 0; $coli < 30; $coli++) {
            $current_sheet->getStyleByColumnAndRow($coli, $current_row)
                ->applyFromArray(array('font' => array('size' => 11, 'bold' => true)));
            $current_sheet->getRowDimension($current_row)->setRowHeight(25);
        }

        $current_row++;
        $current_sheet->getCellByColumnAndRow(0, $current_row)->setValue('Card ID');
        $current_sheet->getColumnDimensionByColumn(0)->setWidth(8);
        $current_sheet->getCellByColumnAndRow(1, $current_row)->setValue('Card #');
        $current_sheet->getColumnDimensionByColumn(1)->setWidth(12);
        $current_sheet->getCellByColumnAndRow(2, $current_row)->setValue('Assembly');
        $current_sheet->getColumnDimensionByColumn(2)->setWidth(8);
        $current_sheet->getCellByColumnAndRow(3, $current_row)->setValue('Name');
        $current_sheet->getColumnDimensionByColumn(3)->setWidth(20);
        $current_sheet->getCellByColumnAndRow(4, $current_row)->setValue('Die Cut');

        $current_col = 5;
        $parallel_subsets = $parallel_subset_manager->parallel_subsets;
        foreach ($parallel_subsets as $parallel_subset) {
            $current_sheet->getCellByColumnAndRow($current_col, $current_row)->setValue($parallel_subset->fetchParallelType()->name);
            $current_col++;
        }
        $current_sheet->getCellByColumnAndRow($current_col, $current_row)->setValue('Shipped');
        $current_sheet->getColumnDimensionByColumn($current_col)->setWidth(18);
        $current_col++;
        $current_sheet->getCellByColumnAndRow($current_col, $current_row)->setValue('Live Total');
        $current_sheet->getColumnDimensionByColumn($current_col)->setWidth(10);
        $current_col++;
        $current_sheet->getCellByColumnAndRow($current_col, $current_row)->setValue('Alt Total');
        $current_sheet->getColumnDimensionByColumn($current_col)->setWidth(10);
        $current_col++;
        $current_sheet->getCellByColumnAndRow($current_col, $current_row)->setValue('Grand Total');
        $current_sheet->getColumnDimensionByColumn($current_col)->setWidth(10);
        $current_col++;
        $this->apply_column_header_styles($current_sheet, $current_row);
        for ($coli = 0; $coli < 30; $coli++) {
            $current_sheet->getStyleByColumnAndRow($coli, $current_row)
                ->applyFromArray(array('font' => array('size' => 10, 'bold' => true)))
                ->getAlignment()
                ->setHorizontal(PHPExcel_Style_Alignment::HORIZONTAL_CENTER)
                ->setVertical(PHPExcel_Style_Alignment::VERTICAL_BOTTOM);
            $current_sheet->getRowDimension($current_row)->setRowHeight(25);
        }
        $current_row++;

        $cardsT = new Cards();
        $cards = $cardsT->fetchBySubset($this->subset->id, true, false, array('topps_card_id'));
        $parallelCardsT = new ParallelCards();

        $list = array();

        foreach ($cards as $card) {
            foreach ($card->getPlates() as $plateNum) {
                $parallelCards = $parallelCardsT->fetchByCardIdAndPlateNumber($card->id, $plateNum);
                if (count($parallelCards)) {
                    $card_num = $card->getCardNumber($plateNum);
                    if(empty($this->card_number_prefix)) {
                        $this->card_number_prefix = array_shift(explode('-', $card_num));
                    }

                    $subjectName = $card->getSubjectNameSummary();

                    if ($card->getIsAlternate($plateNum)) {
                        $subjectName = '['.$subjectName.']';
                        $isAlt = true;
                    } else {
                        $isAlt = false;
                    }

                    $list[] = array(
                        'topps_card_id' => $card->topps_card_id,
                        'card_num' => $card_num,
                        'subject_name_summary' => $subjectName,
                        'die_cut_text' => $card->getDieCutText($plateNum, $card->getDieCutColumn($this->subset)),
                        'card_id' => $card->id,
                        'plate_num' => $plateNum,
                        'assembly' => array_shift($card->getAssemblyPanelCodes($plateNum)) . $plateNum,
                        'is_alt' => $isAlt
                    );
                }
            }
        }

        usort($list, function($a, $b) {
            return strnatcasecmp($a['card_num'], $b['card_num']);
        });

        $summaryRows = array();

        foreach ($list as $item) {
            $current_sheet->getCellByColumnAndRow(0, $current_row)->setValue($item['topps_card_id']);
            $current_sheet->getCellByColumnAndRow(1, $current_row)->setValue($item['card_num']);
            $current_sheet->getCellByColumnAndRow(2, $current_row)->setValue($item['assembly']);
            $current_sheet->getCellByColumnAndRow(3, $current_row)->setValue($item['subject_name_summary']);
            $current_sheet->getCellByColumnAndRow(4, $current_row)->setValue($item['die_cut_text']);

            $current_col = 5;
            $numTotal = 0;
            $liveTotal = 0;
            $altTotal = 0;

            foreach ($parallel_subsets as $parallel_subset) {
                $parallelCard = $parallelCardsT->fetchByParallelSubsetIdAndCardIdAndPlateNumber(
                    $parallel_subset->id, $item['card_id'], $item['plate_num']
                );
                if ($parallelCard) {
                    $numReq = $parallelCard->getNumRequired($parallel_subset);
                }
                else {
                    $numReq = 0;
                }
                $numTotal += $numReq;
                $current_sheet->getCellByColumnAndRow($current_col, $current_row)->setValue($numReq);
                $summaryRows[$current_col] += $numReq;
                $current_col++;
            }

            if($item['is_alt']) {
                $altTotal = $numTotal;
            } else {
                $liveTotal = $numTotal;
            }

            $current_sheet->getCellByColumnAndRow($current_col, $current_row)->setValue('');
            $current_col++;
            $current_sheet->getCellByColumnAndRow($current_col, $current_row)->setValue($liveTotal);
            $summaryRows[$current_col] += $liveTotal;
            $current_col++;
            $current_sheet->getCellByColumnAndRow($current_col, $current_row)->setValue($altTotal);
            $summaryRows[$current_col] += $altTotal;
            $current_col++;
            $current_sheet->getCellByColumnAndRow($current_col, $current_row)->setValue($numTotal);
            $summaryRows[$current_col] += $numTotal;
            $current_col++;

            for ($coli = 0; $coli < 30; $coli++) {
                $current_sheet->getStyleByColumnAndRow($coli, $current_row)
                    ->applyFromArray(array('font' => array('size' => 11)))
                    ->getAlignment()
                    ->setHorizontal(PHPExcel_Style_Alignment::HORIZONTAL_CENTER)
                    ->setVertical(PHPExcel_Style_Alignment::VERTICAL_BOTTOM);
                $current_sheet->getRowDimension($current_row)->setRowHeight(22);
            }

            $current_row++;
        }

        foreach($summaryRows as $rowCol => $colVal) {
            $current_sheet->getCellByColumnAndRow($rowCol, $current_row)->setValue($colVal);
        }

        $current_row++;

        $this->create_file($objPHPExcel);
    }

    protected function generate_file_name()
    {
        $this->file_name =
            $this->project->code . ' ' .
            $this->card_number_prefix . ' ' .
            $this->report_name_display .
            '.xls';

        $this->get_full_file_path();
    }
}

class ParallelsReportFinalInspectionInChecklist extends ParallelsReportFinalInspectionChecklist
{
    public $report_name = 'ParallelsReportFinalInspectionInChecklist';
    public $report_name_display = 'Final Inspection IN Checklist';
}

class ParallelsReportFinalInspectionFailLog extends ParallelsReportFinalInspectionChecklist
{
    public $report_name = 'ParallelsReportFinalInspectionFailLog';
    public $report_name_display = 'Final Inspection FAIL Log';
}

class ParallelsReportSubjectChecklist extends ParallelsReportAbs
{
    public $report_name = 'ParallelsReportSubjectChecklist';
    public $subset = null;

    public function __construct($subset_id, $User)
    {
        self::setup_repos();
        $this->user = $User;
        $this->subset = self::$subsetsClass->fetchById($subset_id);
        $this->project = $this->subset->getComponent()->getProject();
        $this->init();
    }

    public function init()
    {
        $parallel_subset_manager = new ParallelSubsetManager($this->subset);
        $parallel_subset_manager->setup_completion_stats();

        $objReader = new PHPExcel_Reader_Excel5();
        $objPHPExcel = $objReader->load("../info/ParallelsReportTemplate.xls");
        $current_sheet = $objPHPExcel->setActiveSheetIndex(0);

        $current_row = 1;
        $current_sheet->getCellByColumnAndRow(0, $current_row)->setValue($this->project->code);
        $current_sheet->getCellByColumnAndRow(1, $current_row)->setValue('Subject Checklist');
        $current_sheet->getCellByColumnAndRow(2, $current_row)->setValue(date('m/d/Y'));
        $current_sheet->getCellByColumnAndRow(4, $current_row)->setValue('Live: '.$parallel_subset_manager->num_required_live);
        $current_sheet->getCellByColumnAndRow(5, $current_row)->setValue('Alt: '.$parallel_subset_manager->num_required_alternate);
        $current_sheet->getCellByColumnAndRow(6, $current_row)->setValue('Total: '.$parallel_subset_manager->num_required);
        $this->apply_column_header_styles($current_sheet, $current_row);


        $current_row++;
        $current_sheet->getCellByColumnAndRow(0, $current_row)->setValue('Topps Card ID');
        $current_sheet->getCellByColumnAndRow(1, $current_row)->setValue('Card #');
        $current_sheet->getCellByColumnAndRow(2, $current_row)->setValue('Name');
        $current_sheet->getCellByColumnAndRow(3, $current_row)->setValue('Team');
        $current_sheet->getCellByColumnAndRow(4, $current_row)->setValue('Panel');
        $current_sheet->getCellByColumnAndRow(5, $current_row)->setValue('Die Cut');
        $current_sheet->getCellByColumnAndRow(6, $current_row)->setValue('Alt');

        $current_col = 7;
        $parallel_subsets = $parallel_subset_manager->parallel_subsets;
        foreach ($parallel_subsets as $parallel_subset) {
            $current_sheet->getCellByColumnAndRow($current_col, $current_row)->setValue($parallel_subset->fetchParallelType()->name);
            $current_col += 2;
        }
        $this->apply_column_header_styles($current_sheet, $current_row);
        $current_row++;

        $cardsT = new Cards();
        $cards = $cardsT->fetchBySubset($this->subset->id, true, false, array('topps_card_id'));
        $parallelCardsT = new ParallelCards();

        $rows = array();

        foreach ($cards as $card) {
            foreach ($card->getPlates() as $plateNum) {
                $parallelCards = $parallelCardsT->fetchByCardIdAndPlateNumber($card->id, $plateNum);
                if (count($parallelCards)) {
                    $subName = $card->getSubjectNameSummary(true);
                    $cardNumRaw = $card->getCardNumber($plateNum);
                    $cardNum = $cardNumRaw;

                    if ($card->getIsAlternate($plateNum)) {
                        $subName = '[' . $subName . ']';
                        $cardNum = '[' . $cardNum . ']';
	                    $altFlag = '1';
                    } else {
	                    $altFlag = '';
                    }

                    $rows[] = array(
                        'subject_name' => $subName,
                        'card_number' => $cardNum,
                        'card_number_raw' => $cardNumRaw,
                        'topps_card_id' => $card->topps_card_id,
                        'team' => $card->getSubjectTeamSummary(),
                        'assembly' => array_shift($card->getAssemblyPanelCodes($plateNum)) . $plateNum,
                        'die_cut' => $card->getDieCutText($plateNum, $card->getDieCutColumn($this->subset)),
                        'card' => $card,
                        'plate' => $plateNum,
	                    'alt' => $altFlag
                    );
                }
            }
        }

        usort($rows, function ($a, $b) {
            return strnatcasecmp($a['card_number_raw'], $b['card_number_raw']);
        });

        foreach ($rows as $row) {
            $current_sheet->getCellByColumnAndRow(0, $current_row)->setValue($row['topps_card_id']);
            $current_sheet->getCellByColumnAndRow(1, $current_row)->setValue($row['card_number']);
            $current_sheet->getCellByColumnAndRow(2, $current_row)->setValue($row['subject_name']);
            $current_sheet->getCellByColumnAndRow(3, $current_row)->setValue($row['team']);
            $current_sheet->getCellByColumnAndRow(4, $current_row)->setValue($row['assembly']);
            $current_sheet->getCellByColumnAndRow(5, $current_row)->setValue($row['die_cut']);
            $current_sheet->getCellByColumnAndRow(6, $current_row)->setValue($row['alt']);

            $current_col = 7;
            foreach ($parallel_subsets as $parallel_subset) {
                $parallelCard = $parallelCardsT->fetchByParallelSubsetIdAndCardIdAndPlateNumber(
                    $parallel_subset->id, $row['card']->id, $row['plate']
                );
                if ($parallelCard) {
                    $current_sheet->getCellByColumnAndRow($current_col, $current_row)->setValue($parallelCard->getNumRequired($parallel_subset));
                }
                $current_col += 2;
            }

            $current_row++;
        }

        $this->create_file($objPHPExcel);
    }

	protected function generate_file_name()
	{
		$this->file_name =
			$this->project->code . '_' .
			$this->subset->name . '_' .
			date('n_j_y') .
			'.xls';

		$this->get_full_file_path();
	}
}

class ParallelsReportAssemblyLoadTag extends ParallelsReportAbs
{
    public $report_name = 'ParallelsReportAssemblyLoadTag';
    public $subset = null;

    public function __construct($subset_id, $User)
    {
        self::setup_repos();
        $this->user = $User;
        $this->subset = self::$subsetsClass->fetchById($subset_id);
        $this->project = $this->subset->getComponent()->getProject();
        $this->init();
    }

    public function init()
    {
        $panel_filter = null;
        $parallel_filter = null;
        $status_filter = null;

        if (!empty($_REQUEST['panel_filter'])) {
            $panel_filter = $_REQUEST['panel_filter'];
        }

        if (!empty($_REQUEST['parallel_filter'])) {
            $parallel_filter = $_REQUEST['parallel_filter'];
        }

        if (!empty($_REQUEST['status_filter'])) {
            $status_filter = $_REQUEST['status_filter'];
        }

        $parallel_subset_manager = new ParallelSubsetManager($this->subset);

        $objReader = new PHPExcel_Reader_Excel5();
        $objPHPExcel = $objReader->load("../info/ParallelsReportTemplate.xls");

        PHPExcel_Shared_Font::setAutoSizeMethod(PHPExcel_Shared_Font::AUTOSIZE_METHOD_EXACT);

        $objPHPExcel->getDefaultStyle()
            ->getAlignment()
            ->setVertical(PHPExcel_Style_Alignment::VERTICAL_CENTER);

        $parallel_subsets = $parallel_subset_manager->parallel_subsets;

        $cardsT = new Cards();
        $cards = $cardsT->fetchBySubset($this->subset->id, true, false, array('topps_card_id'));
        $parallelCardsT = new ParallelCards();
        $panelPlateCards = array();

        foreach ($cards as $card) {
            foreach ($card->getPlates() as $plateNum) {
                $parallelCards = $parallelCardsT->fetchByCardIdAndPlateNumber($card->id, $plateNum);
                if (count($parallelCards)) {
                    $assmPanelCode = array_shift($card->getAssemblyPanelCodes($plateNum));
                    if (!empty($assmPanelCode)) {
                        foreach ($parallel_subsets as $parallel_subset) {
                            $panelPlateNm = $assmPanelCode . $plateNum . ' ' . $parallel_subset->fetchParallelType()->name;

                            if ($panel_filter !== null && $panel_filter != $assmPanelCode . $plateNum) {
                                continue;
                            }

                            if ($parallel_filter !== null && $parallel_subset->fetchParallelType()->id != $parallel_filter) {
                                continue;
                            }

                            if ($status_filter !== null) {
                                $parallelCard__ = $parallelCardsT->fetchByParallelSubsetIdAndCardIdAndPlateNumber(
                                    $parallel_subset->id, $card->id, $plateNum
                                );

                                if ($parallelCard__) {
                                    $parallelCard__->fetchCard();
                                    $parallelCard__->setup_completion_stats($parallel_subset);
                                    if ($status_filter === 'rejected_only') {
                                        if ($parallelCard__->num_rejected == 0) {
                                            continue;
                                        }
                                    }
                                    else if ($status_filter === 'complete_only') {
                                        if (!$parallelCard__->is_complete) {
                                            continue;
                                        }
                                    }
                                }
                            }

                            if (!isset($panelPlateCards[$panelPlateNm])) $panelPlateCards[$panelPlateNm] = array();
                            $panelPlateCards[$panelPlateNm][] = array('card' => $card, 'plateNum' => $plateNum, 'parallelSubset' => $parallel_subset);
                        }
                    }
                }
            }
        }

        ksort($panelPlateCards);

        if (count($panelPlateCards)) {
            $objPHPExcel->removeSheetByIndex(0);
        }

        foreach ($panelPlateCards as $panelPlateNm => $panelPlateInfos) {
            $current_sheet = $objPHPExcel->createSheet();
            $current_sheet->setTitle($panelPlateNm);
            $current_sheet->setPrintGridlines(true);

            $current_sheet->getPageSetup()
                ->setOrientation(PHPExcel_Worksheet_PageSetup::ORIENTATION_PORTRAIT)
                ->setFitToPage(true)
                ->setPaperSize(PHPExcel_Worksheet_PageSetup::PAPERSIZE_LETTER);

            $footerText = /*'&R&F '.*/
                date('m/d/y g:i A') . ' - Page: &P / &N';
            $headerText = '&A';
            $current_sheet->getHeaderFooter()->setOddHeader($headerText);
            $current_sheet->getHeaderFooter()->setEvenHeader($headerText);
            $current_sheet->getHeaderFooter()->setOddFooter($footerText);
            $current_sheet->getHeaderFooter()->setEvenFooter($footerText);

            $current_sheet = $objPHPExcel->setActiveSheetIndexByName($current_sheet->getTitle());
            $current_row = 1;
            $current_sheet->getCellByColumnAndRow(0, $current_row)->setValue($this->project->code);
            $firstCardNumPrefix = '';
            if (count($panelPlateInfos)) {
                $firstCardCardNum = $panelPlateInfos[0]['card']->getCardNumber();
                if (strpos($firstCardCardNum, '-') !== false) {
                    $firstCardNumPrefix = array_shift(explode('-', $firstCardCardNum));
                }
            }
            $current_sheet->getCellByColumnAndRow(1, $current_row)->setValue($firstCardNumPrefix . ' | ' . $panelPlateNm);

            $current_sheet->getStyleByColumnAndRow(0, $current_row)
                ->applyFromArray(array('font' => array('size' => 13, 'bold' => true)))
                ->getAlignment()->setHorizontal(PHPExcel_Style_Alignment::HORIZONTAL_CENTER);
            $current_sheet->getStyleByColumnAndRow(1, $current_row)->applyFromArray(array('font' => array('size' => 13, 'bold' => true)));
            $current_sheet->getRowDimension($current_row)->setRowHeight(28);

            $current_row++;

            for ($i = 0; $i < 11; $i++) {
                $current_sheet->getColumnDimensionByColumn($i)->setAutoSize(true);
            }

            foreach ($panelPlateInfos as $panelPlateInfo) {
                $plateNum = $panelPlateInfo['plateNum'];
                $card = $panelPlateInfo['card'];
                $parallel_subset = $panelPlateInfo['parallelSubset'];

                $parallelCard = $parallelCardsT->fetchByParallelSubsetIdAndCardIdAndPlateNumber(
                    $parallel_subset->id, $card->id, $plateNum
                );

                if (!$parallelCard) continue;

                $this->showSubject($current_sheet, $current_row, $card, $plateNum, $parallelCard, $parallel_subset);

                foreach ($parallelCard->fetchRelatedAssemblies() as $relatedPC) {
                    $this->showSubject($current_sheet, $current_row, $relatedPC->fetchCard(),
                        $relatedPC->plate_number, $relatedPC, $relatedPC->fetchParallelSubset(true), true);
                }
            }
        }

        if (count($panelPlateCards)) {
            $objPHPExcel->setActiveSheetIndex(0);
        }

        $this->create_file($objPHPExcel);
    }

    protected function showSubject(&$current_sheet, &$current_row, &$card, &$plateNum, &$parallelCard, &$parallel_subset, $isRelated = false)
    {
        $subjectName = $card->getSubjectNameSummary();
        if ($card->getIsAlternate($plateNum)) {
            $subjectName = '[' . $subjectName . ']';
        }

        $cardNumber = $card->getCardNumber($plateNum);
        if ($isRelated === true) {
            $cardNumber = '*' . $cardNumber;
        }

        $current_sheet->getCellByColumnAndRow(0, $current_row)->setValue($subjectName);
        $current_sheet->getCellByColumnAndRow(1, $current_row)->setValue($cardNumber);
        $current_sheet->getCellByColumnAndRow(2, $current_row)->setValue($card->getDieCutText($plateNum, $card->getDieCutColumn($this->subset)));

        $current_sheet->getStyleByColumnAndRow(0, $current_row)->applyFromArray(array('font' => array('size' => 13)));
        $current_sheet->getStyleByColumnAndRow(1, $current_row)->applyFromArray(array('font' => array('size' => 13)));
        $current_sheet->getStyleByColumnAndRow(2, $current_row)->applyFromArray(array('font' => array('size' => 13)));

        $current_col = 3;

        $cardNumRequiredType = $parallelCard->getNumRequired($parallel_subset);

        $current_sheet->getCellByColumnAndRow($current_col, $current_row)
            ->setValue($parallel_subset->fetchParallelType()->name . ' (' . $cardNumRequiredType . ')');

        $current_sheet->getStyleByColumnAndRow($current_col, $current_row)
            ->applyFromArray(array('font' => array('size' => 13)))
            ->getAlignment()->setHorizontal(PHPExcel_Style_Alignment::HORIZONTAL_CENTER);

        $current_sheet->getCellByColumnAndRow(++$current_col, $current_row)->setValue($parallel_subset->fetchSubset()->name);
        $current_sheet->getRowDimension($current_row)->setRowHeight(25);
        $current_row++;
    }
}

class ParallelsReportPanelOutput extends ParallelsReportAbs
{
    public $report_name = 'ParallelsReportPanelOutput';
    public $subset = null;

    public function __construct($subset_id, $User)
    {
        self::setup_repos();
        $this->user = $User;
        $this->subset = self::$subsetsClass->fetchById($subset_id);
        $this->project = $this->subset->getComponent()->getProject();
        $this->init();
    }

    public function init()
    {
        $parallel_subset_manager = new ParallelSubsetManager($this->subset);
        $parallel_types_in_subset = $parallel_subset_manager->get_parallel_types();

        $objReader = new PHPExcel_Reader_Excel5();
        $objPHPExcel = $objReader->load("../info/ParallelsReportTemplate.xls");
        $current_sheet = $objPHPExcel->setActiveSheetIndex(0);

        $current_row = 1;
        $current_sheet->getCellByColumnAndRow(0, $current_row)->setValue('Assembly Log');
        $current_sheet->getCellByColumnAndRow(2, $current_row)->setValue('Enter number of panels output');
        $current_sheet->getCellByColumnAndRow(4, $current_row)->setValue('To Cutting');
        $this->apply_column_header_styles($current_sheet, $current_row);
        $current_row += 2;
        $current_col = 0;
        $current_sheet->getCellByColumnAndRow(0, $current_row)->setValue('Panel');
        $current_col++;
        foreach ($parallel_types_in_subset as $parallel_type) {
            $current_sheet->getCellByColumnAndRow($current_col, $current_row)->setValue($parallel_type->name);
            $current_col++;
        }
        $current_sheet->getCellByColumnAndRow($current_col, $current_row)->setValue('Notes');
        $current_sheet->getColumnDimensionByColumn($current_col)->setWidth(40);

        $this->apply_column_header_styles($current_sheet, $current_row);

        $current_row += 1;
        $listed_assembly_panels = array();
        foreach ($parallel_subset_manager->parallel_subsets as $parallel_subset) {
            $parallel_subset->fetchParallelType();
            $parallel_subset->fetchParallelCards();
            foreach ($parallel_subset->parallel_cards as $parallel_card) {
                $parallel_card->setup_completion_stats();
                $listed_assembly_panels[$parallel_card->assembly_panel_code . $parallel_card->plate_number][$parallel_subset->parallel_type->name] = $parallel_card->num_required;
            }
        }
        ksort($listed_assembly_panels);
        foreach ($listed_assembly_panels as $assembly_panel_code => $parallels_required) {
            $current_sheet->getCellByColumnAndRow(0, $current_row)->setValue($assembly_panel_code);
            ksort($parallels_required);
            $current_col = 1;
            foreach ($parallels_required as $parallel_num_required) {
                $current_sheet->getCellByColumnAndRow($current_col, $current_row)->setValue($parallel_num_required);
                $current_col++;
            }
            $current_row++;
        }
        $this->create_file($objPHPExcel);
    }
}

class ParallelsReportRejectionLog extends ParallelsReportAbs
{
    public $report_name = 'ParallelsReportRejectionLog';
    public $subset = null;

    public function __construct($subset_id, $User)
    {
        self::setup_repos();
        $this->user = $User;
        $this->subset = self::$subsetsClass->fetchById($subset_id);
        $this->project = $this->subset->getComponent()->getProject();
        $this->init();
    }

    public function init()
    {
        $parallel_subset_manager = new ParallelSubsetManager($this->subset);
        $parallel_subset_manager->setup_completion_stats();

        $objReader = new PHPExcel_Reader_Excel5();
        $objPHPExcel = $objReader->load("../info/ParallelsReportTemplateRejectionLog.xls");
        $current_sheet = $objPHPExcel->setActiveSheetIndex(0);
        //$current_sheet->setTitle('Data');

        $current_row = 1;
        $current_sheet->getCellByColumnAndRow(0, $current_row)->setValue('Reject Log');
        $current_sheet->getCellByColumnAndRow(1, $current_row)->setValue("{$this->project->code}::{$this->subset->name}");
        $this->apply_column_header_styles($current_sheet, $current_row);
        $current_row += 2;
        $current_col = 0;
        $current_sheet->getCellByColumnAndRow($current_col++, $current_row)->setValue('Date');
        $current_sheet->getCellByColumnAndRow($current_col++, $current_row)->setValue('Time');
        $current_sheet->getCellByColumnAndRow($current_col++, $current_row)->setValue('User');
        $current_sheet->getCellByColumnAndRow($current_col++, $current_row)->setValue('Card Number');
        $current_sheet->getCellByColumnAndRow($current_col++, $current_row)->setValue('Parallel');
        $current_sheet->getCellByColumnAndRow($current_col++, $current_row)->setValue('Assembly Panel');
        $current_sheet->getCellByColumnAndRow($current_col++, $current_row)->setValue('Rejection Qty');
        $current_sheet->getCellByColumnAndRow($current_col++, $current_row)->setValue('Rejection Category');
        $current_sheet->getCellByColumnAndRow($current_col++, $current_row)->setValue('Rejection Team');
        $current_sheet->getCellByColumnAndRow($current_col++, $current_row)->setValue('Note');
        $this->apply_column_header_styles($current_sheet, $current_row);
        $current_row++;
        $rejection_notes = array();
        $total_num_ever_rejected = 0;
        $rejection_category_map = array();
        $panel_parallel_map = array();
        foreach ($parallel_subset_manager->parallel_subsets as $parallel_subset) {
            $parallel_subset->fetchParallelCards();
            $parallel_type = $parallel_subset->fetchParallelType();
            foreach ($parallel_subset->parallel_cards as $parallel_card) {
                $parallel_card->fetchCard();
                $card_number = $parallel_card->card->getCardNumber($parallel_card->plate_number);
                $parallel_card->fetchInspections();
                if (!isset($panel_parallel_map["{$parallel_card->assembly_panel_code}::::{$parallel_type->name}"])) {
                    $panel_parallel_map["{$parallel_card->assembly_panel_code}::::{$parallel_type->name}"] = array(
                        'total_inspected' => 0,
                        'total_rejected' => 0,
                        'reject_categories' => array()
                    );
                }
                $panel_parallel_map["{$parallel_card->assembly_panel_code}::::{$parallel_type->name}"]['total_inspected'] += $parallel_card->num_inspected;
                foreach ($parallel_card->inspections as $inspeciton) {
                    $inspeciton->fetchRejectionReasons();
                    foreach ($inspeciton->rejection_reason_notes as $rejection_reason_note) {
                        $total_num_ever_rejected += $rejection_reason_note->num_rejections_applied_to;
                        $rejection_reason_note_arr = $rejection_reason_note->toArray();
                        $rejection_reason_note_arr['created_time_stamp'] = strtotime($rejection_reason_note_arr['created_time']);
                        $rejection_reason_note_arr['card_number'] = $card_number;
                        $rejection_reason_note_arr['parallel_type_name'] = $parallel_type->name;
                        $rejection_reason_note_arr['assembly_panel'] = $parallel_card->assembly_panel_code;
                        $rejection_reason_note_arr['inspection_team'] = $inspeciton->getInspectionTeamName();

                        if (!isset($rejection_category_map[$rejection_reason_note->reason_type->name])) {
                            $rejection_category_map[$rejection_reason_note->reason_type->name] = 0;
                        }
                        $rejection_category_map[$rejection_reason_note->reason_type->name] += $rejection_reason_note->num_rejections_applied_to;

                        $panel_parallel_map["{$parallel_card->assembly_panel_code}::::{$parallel_type->name}"]['total_rejected'] += $rejection_reason_note->num_rejections_applied_to;
                        if (!isset($panel_parallel_map["{$parallel_card->assembly_panel_code}::::{$parallel_type->name}"]['reject_categories'][$rejection_reason_note->reason_type->name])) {
                            $panel_parallel_map["{$parallel_card->assembly_panel_code}::::{$parallel_type->name}"]['reject_categories'][$rejection_reason_note->reason_type->name] = array('num_rejected' => 0);
                        }
                        $panel_parallel_map["{$parallel_card->assembly_panel_code}::::{$parallel_type->name}"]['reject_categories'][$rejection_reason_note->reason_type->name]['num_rejected'] += $rejection_reason_note->num_rejections_applied_to;
                        $rejection_notes[] = $rejection_reason_note_arr;
                    }
                }
            }
        }
        usort($rejection_notes, 'sort_rejection_note_date');
        foreach ($rejection_notes as $rejection_note) {
            $current_col = 0;
            $current_sheet->getCellByColumnAndRow($current_col++, $current_row)->setValue(date("m/d/y", strtotime($rejection_note['created_time'])));
            $current_sheet->getCellByColumnAndRow($current_col++, $current_row)->setValue(date("h:i A", strtotime($rejection_note['created_time'])));
            $current_sheet->getCellByColumnAndRow($current_col++, $current_row)->setValue($rejection_note['user']['firstInitialLastName']);
            $current_sheet->getCellByColumnAndRow($current_col++, $current_row)->setValue($rejection_note['card_number']);
            $current_sheet->getCellByColumnAndRow($current_col++, $current_row)->setValue($rejection_note['parallel_type_name']);
            $current_sheet->getCellByColumnAndRow($current_col++, $current_row)->setValue($rejection_note['assembly_panel']);
            $current_sheet->getCellByColumnAndRow($current_col++, $current_row)->setValue($rejection_note['num_rejections_applied_to']);
            $current_sheet->getCellByColumnAndRow($current_col++, $current_row)->setValue($rejection_note['reason_type']['name']);
            $current_sheet->getCellByColumnAndRow($current_col++, $current_row)->setValue($rejection_note['inspection_team']);
            $current_sheet->getCellByColumnAndRow($current_col++, $current_row)->setValue($rejection_note['note']);
            $current_row++;
        }
        /*for($j = 0; $j < $current_row+4; $j++) {
            for($i = 0; $i < 15; $i++) {
                $calculatedWidth = $current_sheet->getColumnDimensionByColumn($i)->getWidth();
                $current_sheet->getColumnDimensionByColumn($i)->setWidth((int) $calculatedWidth * 1.05);
            }
        }*/
        $current_sheet = $objPHPExcel->setActiveSheetIndex(1);
        //$current_sheet->setTitle('Summary');
        $current_col = 0;
        $current_row = 1;
        $current_sheet->getCellByColumnAndRow($current_col, $current_row)->setValue('Overall Summary');
        $this->apply_column_header_styles($current_sheet, $current_row);
        $current_row++;
        $current_sheet->getCellByColumnAndRow($current_col++, $current_row)->setValue('Total Cards Inspected');
        $current_sheet->getCellByColumnAndRow($current_col--, $current_row++)->setValue($parallel_subset_manager->num_inspected);
        $current_sheet->getCellByColumnAndRow($current_col++, $current_row)->setValue('Total Rejections');
        $current_sheet->getCellByColumnAndRow($current_col--, $current_row++)->setValue($total_num_ever_rejected);
        $current_row++;
        $current_sheet->getCellByColumnAndRow($current_col, $current_row)->setValue('Rejection Categories');
        $this->apply_column_header_styles($current_sheet, $current_row);
        $current_row++;
        foreach ($rejection_category_map as $category_name => $category_count) {
            $current_sheet->getCellByColumnAndRow($current_col++, $current_row)->setValue($category_name);
            $current_sheet->getCellByColumnAndRow($current_col--, $current_row++)->setValue($category_count);
        }
        $current_sheet->getCellByColumnAndRow($current_col, ++$current_row)->setValue('Summary by Panel | Parallel');
        $current_row += 2;
        $current_col = 0;
        $current_sheet->getCellByColumnAndRow($current_col++, $current_row)->setValue('Panel | Parallel');
        $current_sheet->getCellByColumnAndRow($current_col++, $current_row)->setValue('Reject %');
        $current_sheet->getCellByColumnAndRow($current_col++, $current_row)->setValue('Total Rejects');
        $current_sheet->getCellByColumnAndRow($current_col, $current_row)->setValue('Top Reject Category');
        $this->apply_column_header_styles($current_sheet, $current_row);
        $current_row++;
        foreach ($panel_parallel_map as $assembly_parallel => $map_info) {
            $current_col = 0;
            $key_split = explode("::::", $assembly_parallel);
            $assembly_panel = $key_split[0];
            $parallel_name = $key_split[1];
            $reject_percent = round(($map_info['total_rejected'] / $map_info['total_inspected']) * 100);
            $current_sheet->getCellByColumnAndRow($current_col++, $current_row)->setValue("{$assembly_panel} | {$parallel_name}");
            $current_sheet->getCellByColumnAndRow($current_col++, $current_row)->setValue($reject_percent . '%');
            $current_sheet->getCellByColumnAndRow($current_col++, $current_row)->setValue($map_info['total_rejected']);
            $highest_cat = null;
            $highest_cat_reject_num = 0;
            foreach ($map_info['reject_categories'] as $type => $rej_cat_info) {
                $cat_num_rej = (int)$rej_cat_info['num_rejected'];
                if ($cat_num_rej > $highest_cat_reject_num) {
                    $highest_cat = $type;
                    $highest_cat_reject_num = $cat_num_rej;
                }
            }
            if ($highest_cat) {
                $current_sheet->getCellByColumnAndRow($current_col, $current_row++)->setValue($highest_cat);
            }
        }
        /*for($j = 0; $j < $current_row+4; $j++) {
            for($i = 0; $i < 15; $i++) {
                $calculatedWidth = $current_sheet->getColumnDimensionByColumn($i)->getWidth();
                $current_sheet->getColumnDimensionByColumn($i)->setWidth((int) $calculatedWidth * 1.05);
            }
        }*/
        //$current_sheet->freezePane('A20');
        $objPHPExcel->setActiveSheetIndex(0);
        //$current_sheet->freezePaneByColumnAndRow(1, 4);
        $this->create_file($objPHPExcel);
    }
}

function sort_parallel_cards_card_num($a, $b)
{
    return strnatcmp($a['card']['card_number'], $b['card']['card_number']);
}

function sort_rejection_note_date($a, $b)
{
    return strnatcmp(strtotime($a['created_time']), strtotime($b['created_time']));
}

function sort_parallel_cards_assembly_panel($a, $b)
{
    return strnatcmp($a['assembly_panel_code'], $b['assembly_panel_code']);
}

if (class_exists($report_name)) {
    if ($report_name == 'ParallelsReportCardNumberList') {
        if (isset($_REQUEST['project_id']) && !empty($_REQUEST['project_id'])) {
            $report = new ParallelsReportCardNumberList(trim($_REQUEST['project_id']), $User);
        }
        else {
            throw new Exception('This report requires a project_id.');
        }
    }
    else if ($report_name == 'ParallelsReportPanelOutput') {
        if (isset($_REQUEST['subset_id']) && !empty($_REQUEST['subset_id'])) {
            $report = new ParallelsReportPanelOutput(trim($_REQUEST['subset_id']), $User);
        }
        else {
            throw new Exception('This report requires a subset_id.');
        }
    }
    else if ($report_name == 'ParallelsReportRejectionLog') {
        if (isset($_REQUEST['subset_id']) && !empty($_REQUEST['subset_id'])) {
            $report = new ParallelsReportRejectionLog(trim($_REQUEST['subset_id']), $User);
        }
        else {
            throw new Exception('This report requires a subset_id.');
        }
    }
    else if ($report_name == 'ParallelsReportInitialAssemblyLog') {
        if (isset($_REQUEST['subset_id']) && !empty($_REQUEST['subset_id'])) {
            $report = new ParallelsReportInitialAssemblyLog(trim($_REQUEST['subset_id']), $User);
        }
        else {
            throw new Exception('This report requires a subset_id.');
        }
    }
    else if ($report_name == 'ParallelsReportSubjectChecklist') {
        if (isset($_REQUEST['subset_id']) && !empty($_REQUEST['subset_id'])) {
            $report = new ParallelsReportSubjectChecklist(trim($_REQUEST['subset_id']), $User);
        }
        else {
            throw new Exception('This report requires a subset_id.');
        }
    }
    else if ($report_name == 'ParallelsReportFinalInspectionChecklist') {
        if (isset($_REQUEST['subset_id']) && !empty($_REQUEST['subset_id'])) {
            $report = new ParallelsReportFinalInspectionChecklist(trim($_REQUEST['subset_id']), $User);
        }
        else {
            throw new Exception('This report requires a subset_id.');
        }
    }
    else if ($report_name == 'ParallelsReportFinalInspectionInChecklist') {
        if (isset($_REQUEST['subset_id']) && !empty($_REQUEST['subset_id'])) {
            $report = new ParallelsReportFinalInspectionInChecklist(trim($_REQUEST['subset_id']), $User);
        }
        else {
            throw new Exception('This report requires a subset_id.');
        }
    }
    else if ($report_name == 'ParallelsReportFinalInspectionFailLog') {
        if (isset($_REQUEST['subset_id']) && !empty($_REQUEST['subset_id'])) {
            $report = new ParallelsReportFinalInspectionFailLog(trim($_REQUEST['subset_id']), $User);
        }
        else {
            throw new Exception('This report requires a subset_id.');
        }
    }
    else if ($report_name == 'ParallelsReportAssemblyLoadTag') {
        if (isset($_REQUEST['subset_id']) && !empty($_REQUEST['subset_id'])) {
            $report = new ParallelsReportAssemblyLoadTag(trim($_REQUEST['subset_id']), $User);
        }
        else {
            throw new Exception('This report requires a subset_id.');
        }
    }
    else {
        throw new Exception($report_does_not_exist_text);
    }
    header("Location: parallel_reports/" . $report->file_name);
}
else {
    throw new Exception($report_does_not_exist_text);
}
