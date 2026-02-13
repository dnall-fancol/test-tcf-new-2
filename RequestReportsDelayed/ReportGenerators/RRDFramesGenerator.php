<?php

require_once('RRDReportGeneratorAbstract.php');

require_once(PATH_APPLICATION_BASE . "Excel_V2/phpexcel/Classes_new/PHPExcel.php");
require_once(PATH_APPLICATION_BASE . "Excel_V2/phpexcel/Classes_new/PHPExcel/Reader/Excel5.php");
require_once(PATH_APPLICATION_BASE . "Excel_V2/phpexcel/Classes_new/PHPExcel/Cell/AdvancedValueBinder.php");
require_once(PATH_APPLICATION_BASE . "Excel_V2/phpexcel/Classes_new/PHPExcel/IOFactory.php");
require_once(PATH_APPLICATION_BASE . "Excel_V2/phpexcel/Classes_new/PHPExcel/Writer/Excel5.php");
require_once(PATH_APPLICATION_BASE . "Excel_V2/phpexcel/Classes_new/PHPExcel/CachedObjectStorageFactory.php");
require_once(PATH_APPLICATION_BASE . "Excel_V2/phpexcel/Classes_new/PHPExcel/Settings.php");

class RRDFramesGenerator extends RRDReportGeneratorAbstract
{
    public function generate()
    {
        $settings = $this->getSettings();
        $sqlProjCode = mysql_real_escape_string($settings['project_code']);

        $res = mysql_query("select pr.code AS 'Project',
               su.name AS 'Subset',
               sup.panel_code AS 'Panel',
               sup.num_images_front AS 'Num Img FR',
               sup.num_images_back AS 'Num Img BK',
               sup.default_frame_front_vertical AS 'FR V',
               sup.default_frame_front_vertical_at AS 'FR V At',
               sup.default_frame_front_horizontal AS 'FR H',
               sup.default_frame_front_horizontal_at AS 'FR H At',
               sup.default_frame_back_vertical AS 'BK V',
               sup.default_frame_back_vertical_at AS 'BK V At',
               sup.default_frame_back_horizontal AS 'BK H',
               sup.default_frame_back_horizontal_at  AS 'BK H At'
        from projects pr
        inner join components co on pr.id = co.project_id
        inner join subsets su on co.id = su.component_id
        inner join subset_panels sup on su.id = sup.subset_id
        where
            pr.code = '{$sqlProjCode}'
            and su.name NOT LIKE 'zzz%'
            and (sup.num_images_front > 0 or sup.num_images_back > 0)
        order by pr.code,
                 co.name,
                 su.name,
                 sup.panel_code");

        $this->outputExcel($res);
    }

    /*
    and (
        (default_frame_front_vertical_at IS NOT NULL
            OR default_frame_front_horizontal_at IS NOT NULL
            OR default_frame_back_vertical_at IS NOT NULL
            OR default_frame_back_horizontal_at IS NOT NULL)
        OR
        (default_frame_front_vertical <> ''
            OR default_frame_front_horizontal <> ''
            OR default_frame_back_vertical <> ''
            OR default_frame_back_horizontal <> '')
    )
     */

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
        $current_sheet->setTitle('Frames');
        $current_row = 1;

        while ($row = mysql_fetch_assoc($res)) {
            if ($current_row === 1) {
                // add header row
                $this->addRowExcel(array_keys($row), $current_sheet, $current_row);
            }

            // add variable row data
            $this->addRowExcel(array_values($row), $current_sheet, $current_row);
        }

        //$current_sheet->freezePane('A2');
        $current_sheet->getColumnDimension('A')->setWidth(12);
        $current_sheet->getColumnDimension('B')->setWidth(30);
        $current_sheet->getColumnDimension('C')->setWidth(12);
        $current_sheet->getColumnDimension('D')->setWidth(14);
        $current_sheet->getColumnDimension('E')->setWidth(14);
        $current_sheet->getColumnDimension('F')->setWidth(40);
        $current_sheet->getColumnDimension('G')->setWidth(40);
        $current_sheet->getColumnDimension('H')->setWidth(40);
        $current_sheet->getColumnDimension('I')->setWidth(40);
        $current_sheet->getColumnDimension('J')->setWidth(40);
        $current_sheet->getColumnDimension('K')->setWidth(40);
        $current_sheet->getColumnDimension('L')->setWidth(40);
        $current_sheet->getColumnDimension('M')->setWidth(40);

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
        $fileName = "Frames_{$settings['project_code']}_{$this->delayedRequestReport->id}_" . date("Y-m-d_H-i-s") . '.xlsx';
        $this->filePathFromCF = 'RequestReports/misc-files/delayed/' . $fileName;
        $objWriter->save(PATH_APPLICATION_BASE . $this->filePathFromCF);
    }
}