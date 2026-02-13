<?php

require_once('RRDReportGeneratorAbstract.php');

require_once(PATH_APPLICATION_BASE . 'includes/class.ProjectCategories.php');

require_once(PATH_APPLICATION_BASE . "Excel_V2/phpexcel/Classes_new/PHPExcel.php");
require_once(PATH_APPLICATION_BASE . "Excel_V2/phpexcel/Classes_new/PHPExcel/Reader/Excel5.php");
require_once(PATH_APPLICATION_BASE . "Excel_V2/phpexcel/Classes_new/PHPExcel/Cell/AdvancedValueBinder.php");
require_once(PATH_APPLICATION_BASE . "Excel_V2/phpexcel/Classes_new/PHPExcel/IOFactory.php");
require_once(PATH_APPLICATION_BASE . "Excel_V2/phpexcel/Classes_new/PHPExcel/Writer/Excel5.php");
require_once(PATH_APPLICATION_BASE . "Excel_V2/phpexcel/Classes_new/PHPExcel/CachedObjectStorageFactory.php");
require_once(PATH_APPLICATION_BASE . "Excel_V2/phpexcel/Classes_new/PHPExcel/Settings.php");

class RRDMonthlyVolumeGenerator extends RRDReportGeneratorAbstract
{
    protected $ccEmails = array(
        'ETanelli@collectfanatics.com' => 'Tanelli, Evan',
        'jcureton@collectfanatics.com' => 'Cureton, Jeff',
        'kandrews@collectfanatics.com' => 'Andrews, Keith',
        'MSmith@collectfanatics.com' => 'Smith, Michelle',
        'mgallagher@collectfanatics.com' => 'Gallagher, Michael',
    );

    public function generate()
    {
        $settings = $this->getSettings();

        $pcT = new ProjectCategories();
        $projectCategory = $pcT->fetchByName($settings['project_category_name']);

        if (!$projectCategory) {
            throw new Exception("Project category not found: {$settings['project_category_name']}");
        }

        $estimateStartTime = strtotime($settings['estimate_start']);
        $estimateEndTime = strtotime($settings['estimate_end']);

        if (!$estimateStartTime) {
            $estimateStartTime = strtotime('first day of this month');
        }

        if (!$estimateEndTime) {
            $estimateEndTime = strtotime('last day of this month');
        }

        $estimateStartDate = date('Y-m-d', $estimateStartTime);
        $estimateEndDate = date('Y-m-d', $estimateEndTime);

        $res = mysql_query("select subset_info.project_code,
                                         subset_info.subset_id,
                                         subset_info.subset_name,
                                         m_out.name as milestone_name,
                                         pgm_out.estimated_date as estimate,
                                         (select count(distinct cards.id) 
                                                    from cards
                                                    where 
                                                        cards.subset_id = subset_info.subset_id
                                                        and cards.active = 1 
                                                        and cards.do_not_compose = '') as num_cards
            from (select su.id as subset_id, 
                         su.name as subset_name, 
                         pr.code as project_code
                    from projects pr
                    inner join components co on pr.id = co.project_id
                    inner join subsets su on co.id = su.component_id
                    inner join proofgroup_milestones pgm on su.id = pgm.subset_id
                    inner join project_milestones pm on pgm.project_milestone_id = pm.id
                    inner join milestones m on pm.milestone_id = m.id
                    where
                        pr.active = 1
                        and pr.project_category_id = {$projectCategory->id}
                        and m.system_name = 'impo_r1_pub'
                        and pgm.applicable = 1
                        and pgm.estimated_date >= '{$estimateStartDate}'
                        and pgm.estimated_date <= '{$estimateEndDate}'
                        and su.name NOT LIKE 'zzz%'
                    group by su.id) subset_info
            inner join proofgroup_milestones pgm_out on subset_info.subset_id = pgm_out.subset_id
            inner join project_milestones pm_out on pgm_out.project_milestone_id = pm_out.id
            inner join milestones m_out on pm_out.milestone_id = m_out.id
            where
                pgm_out.applicable = 1
                and pgm_out.estimated_date is not null
                and m_out.system_name in ('r2_proofs', 'impo_r1_pub')
            order by subset_info.project_code, subset_info.subset_name
            ");

        $mErr = mysql_error();

        if ($mErr) {
            throw new Exception("Query error: {$mErr}");
        }

        $subsetData = array();

        while ($row = mysql_fetch_assoc($res)) {
            if (!isset($subsetData[$row['subset_id']])) {
                $subsetData[$row['subset_id']] = array(
                    'Project' => $row['project_code'],
                    'Subset' => $row['subset_name'],
                    'Num Cards' => $row['num_cards'],
                    'R2 Proofs' => '',
                    'Imposed R1 Published' => '',
                );
            }

            $subsetData[$row['subset_id']][$row['milestone_name']] = $row['estimate'];
        }

        $this->outputExcel($subsetData);
    }

    protected function addRowExcel($row, &$current_sheet, &$current_row)
    {
        $current_sheet->fromArray($row, null, 'A' . $current_row);
        $current_sheet->getStyle('J' . $current_row)->getAlignment()->setWrapText(true);
        $current_sheet->getRowDimension($current_row)->setRowHeight(-1);
        $current_row++;
    }

    protected function outputExcel(&$subsetData)
    {
        $settings = $this->getSettings();
        $cacheMethod = PHPExcel_CachedObjectStorageFactory::cache_to_phpTemp;
        $cacheSettings = array('memoryCacheSize' => '1MB');
        PHPExcel_Settings::setCacheStorageMethod($cacheMethod, $cacheSettings);
        $objPHPExcel = new PHPExcel();
        $current_sheet = $objPHPExcel->getActiveSheet();
        $current_sheet->setTitle('Monthly Volume');
        $current_row = 1;

        foreach ($subsetData as $row) {
            if ($current_row === 1) {
                // add header row
                $this->addRowExcel(array_keys($row), $current_sheet, $current_row);
            }

            // add variable row data
            $this->addRowExcel(array_values($row), $current_sheet, $current_row);
        }

        //$current_sheet->freezePane('A2');
        $current_sheet->getColumnDimension('A')->setWidth(14);
        $current_sheet->getColumnDimension('B')->setWidth(56);
        $current_sheet->getColumnDimension('C')->setWidth(15);
        $current_sheet->getColumnDimension('D')->setWidth(18);
        $current_sheet->getColumnDimension('E')->setWidth(24);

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
        $fileName = "Monthly_Volume_{$settings['project_category_name']}_{$this->delayedRequestReport->id}_" . date("Y-m-d_H-i-s") . '.xlsx';
        $this->filePathFromCF = 'RequestReports/misc-files/delayed/' . $fileName;
        $objWriter->save(PATH_APPLICATION_BASE . $this->filePathFromCF);
    }
}