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

class RRDCropNotesGenerator extends RRDReportGeneratorAbstract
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

        $q = "select ci.image_name as `image name`, 
               pr.code as project,
               co.name                as component,
               su.name                   as subset,
               car.topps_card_id as card,
               sup.panel_code as panel,
               ci.image_position as `image position`,
               cas.subject_number as `subject number`,
               cas.first_name,
               cas.last_name,
               cas.team,
               u_editor.username as `editor`,
               ci.cropster_dt as `cropster date`,
               ci.cropster_notes as `cropster notes`
        from projects pr
        inner join components co on pr.id = co.project_id
        inner join subsets su on co.id = su.component_id
        inner join cards car on su.id = car.subset_id and car.active = 1
        inner join card_panels cap on car.id = cap.card_id
        inner join card_images ci on cap.id = ci.card_panel_id
        inner join subset_images si on ci.subset_image_id = si.id
        inner join subset_panels sup on si.subset_panel_id = sup.id
        left join card_subjects cas on cap.id = cas.card_panel_id and ci.card_subject_number = cas.subject_number and cas.plate_number = 1
        left join users u_editor on pr.subject_list_editor = u_editor.id
        where
            pr.code = '{$sqlProjCode}'
            {$whereSubName}
            and (ci.cropster_notes is not null and ci.cropster_notes != '')
        order by ci.image_name,
                 pr.code,
                 co.name,
                 su.name,
                 car.topps_card_id,
                 sup.panel_code,
                 cas.subject_number,
                 cas.first_name,
                 cas.last_name,
                 cas.team";

        $res = mysql_query($q);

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
        $current_sheet->setTitle('CropNotes');
        $current_row = 1;
        $cropNotesCol = 'N';

        while ($row = mysql_fetch_assoc($res)) {
            if ($current_row === 1) {
                // add header row
                $this->addRowExcel(array_keys($row), $current_sheet, $current_row);
            } else {
                $current_sheet->getStyle($cropNotesCol . $current_row)->getAlignment()->setWrapText(true);
                $current_sheet->getRowDimension($current_row)->setRowHeight(-1);
            }

            // add variable row data
            $this->addRowExcel(array_values($row), $current_sheet, $current_row);
        }

        $current_sheet->freezePane('A2');
        $current_sheet->getColumnDimension('A')->setWidth(20);
        $current_sheet->getColumnDimension('B')->setWidth(10);
        $current_sheet->getColumnDimension('C')->setWidth(25);
        $current_sheet->getColumnDimension('D')->setWidth(15);
        $current_sheet->getColumnDimension('E')->setWidth(8);
        $current_sheet->getColumnDimension('F')->setWidth(8);
        $current_sheet->getColumnDimension('G')->setWidth(15);
        $current_sheet->getColumnDimension('H')->setWidth(15);
        $current_sheet->getColumnDimension('I')->setWidth(15);
        $current_sheet->getColumnDimension('J')->setWidth(15);
        $current_sheet->getColumnDimension('K')->setWidth(15);
        $current_sheet->getColumnDimension('L')->setWidth(20);
        $current_sheet->getColumnDimension('M')->setWidth(20);
        $current_sheet->getColumnDimension($cropNotesCol)->setWidth(5000);

        $style = array(
            'font' => array(
                'bold' => true,
            ),
        );

        $current_sheet
            ->getStyle("A1:J1")
            ->applyFromArray($style);

        $objWriter = new PHPExcel_Writer_Excel2007($objPHPExcel);
        $fileName = "CropNotes_{$settings['project_code']}_{$this->delayedRequestReport->id}_" . strtotime('now') . '.xlsx';
        $this->filePathFromCF = 'RequestReports/misc-files/delayed/' . $fileName;
        $objWriter->save(PATH_APPLICATION_BASE . $this->filePathFromCF);
    }
}