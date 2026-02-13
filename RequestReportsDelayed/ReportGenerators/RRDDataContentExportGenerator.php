<?php

require_once('RRDReportGeneratorAbstract.php');

require_once(PATH_APPLICATION_BASE . "ProofReviewCenter/class.CardPanelSide.php");

require_once(PATH_APPLICATION_BASE . "Excel_V2/phpexcel/Classes_new/PHPExcel.php");
require_once(PATH_APPLICATION_BASE . "Excel_V2/phpexcel/Classes_new/PHPExcel/Reader/Excel5.php");
require_once(PATH_APPLICATION_BASE . "Excel_V2/phpexcel/Classes_new/PHPExcel/Cell/AdvancedValueBinder.php");
require_once(PATH_APPLICATION_BASE . "Excel_V2/phpexcel/Classes_new/PHPExcel/IOFactory.php");
require_once(PATH_APPLICATION_BASE . "Excel_V2/phpexcel/Classes_new/PHPExcel/Writer/Excel5.php");
require_once(PATH_APPLICATION_BASE . "Excel_V2/phpexcel/Classes_new/PHPExcel/CachedObjectStorageFactory.php");
require_once(PATH_APPLICATION_BASE . "Excel_V2/phpexcel/Classes_new/PHPExcel/Settings.php");

class RRDDataContentExportGenerator extends RRDReportGeneratorAbstract
{
    public function generate()
    {
        $settings = $this->getSettings();
        $sqlProjCode = mysql_real_escape_string($settings['project_code']);
        $whereSubName = '';

        if (!empty($settings['subset_name'])) {
            $sqlSubName = mysql_real_escape_string($settings['subset_name']);
            $whereSubName = " and su.name = '{$sqlSubName}' ";
        }

        $res = mysql_query("select pr.code as project,
               co.name                as component,
               su.name                   as subset,
               car.topps_card_id as card,
               sup.panel_code as panel,
               cas.subject_number as sub_num,
               cas.first_name,
               cas.last_name,
               cap.id as card_panel_id,
               vat.name as var_type,
               cav.variable_value as var_value
        from projects pr
        inner join components co on pr.id = co.project_id
        inner join subsets su on co.id = su.component_id
        inner join cards car on su.id = car.subset_id
        inner join card_panels cap on car.id = cap.card_id
        inner join card_subjects cas on cap.id = cas.card_panel_id
        inner join subset_panels sup on cap.subset_panel_id = sup.id
        inner join card_variables cav on cap.id = cav.card_panel_id
        inner join subset_variables suv on cav.subset_variable_id = suv.id 
                                               and suv.source_position = cas.subject_number
                                               and suv.on_back = 1
        left join variable_types vat on vat.id = suv.variable_type
        where
            pr.code = '{$sqlProjCode}'
            {$whereSubName}
            and car.active = 1
            and cas.plate_number = 1
            and cav.variable_value IS NOT NULL
        order by pr.code,
                 co.name,
                 su.name,
                 car.topps_card_id,
                 cas.subject_number,
                 cas.plate_number,
                 cas.first_name,
                 cas.last_name,
                 vat.name");

        $this->outputExcel($res);
    }

    protected function addRowExcel($row, &$current_sheet, &$current_row)
    {
        $current_sheet->fromArray($row, null, 'A' . $current_row);
        $current_sheet->getStyle('J' . $current_row)->getAlignment()->setWrapText(true);
        $current_sheet->getRowDimension($current_row)->setRowHeight(-1);
        $current_row++;
    }

    protected function outputExcel(&$res)
    {
        $settings = $this->getSettings();
        $cacheMethod = PHPExcel_CachedObjectStorageFactory::cache_to_phpTemp;
        $cacheSettings = array('memoryCacheSize' => '1MB');
        PHPExcel_Settings::setCacheStorageMethod($cacheMethod, $cacheSettings);
        $objPHPExcel = new PHPExcel();
        $current_sheet = $objPHPExcel->getActiveSheet();
        $current_sheet->setTitle('DataContentExport');
        $current_row = 1;

        while ($row = mysql_fetch_assoc($res)) {
            $cps = CardPanelSide::get_card_panel_side($row['card_panel_id'], 'B', true, true);

            if (!$cps->composed || $cps->status !== 'A') {
                continue; // only show approved
            }

            unset($row['card_panel_id']);

            if ($current_row === 1) {
                // add header row
                $this->addRowExcel(array_keys($row), $current_sheet, $current_row);
            }

            // add variable row data
            $this->addRowExcel(array_values($row), $current_sheet, $current_row);
        }

        $current_sheet->freezePane('A2');
        $current_sheet->getColumnDimension('A')->setWidth(14);
        $current_sheet->getColumnDimension('B')->setWidth(20);
        $current_sheet->getColumnDimension('C')->setWidth(25);
        $current_sheet->getColumnDimension('D')->setWidth(15);
        $current_sheet->getColumnDimension('E')->setWidth(13);
        $current_sheet->getColumnDimension('F')->setWidth(15);
        $current_sheet->getColumnDimension('G')->setWidth(17);
        $current_sheet->getColumnDimension('H')->setWidth(17);
        $current_sheet->getColumnDimension('I')->setWidth(13);
        $current_sheet->getColumnDimension('J')->setWidth(5000);

        $style = array(
            'font' => array(
                'bold' => true,
                //'size' => 15,
            ),
        );

        $current_sheet
            ->getStyle("A1:J1")
            ->applyFromArray($style);

        $objWriter = new PHPExcel_Writer_Excel2007($objPHPExcel);
        $fileName = "DataContentExport_{$settings['project_code']}_{$this->delayedRequestReport->id}_" . strtotime('now') . '.xlsx';
        $this->filePathFromCF = 'RequestReports/misc-files/delayed/' . $fileName;
        $objWriter->save(PATH_APPLICATION_BASE . $this->filePathFromCF);
    }
}