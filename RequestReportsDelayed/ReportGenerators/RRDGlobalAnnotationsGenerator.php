<?php

require_once('RRDReportGeneratorAbstract.php');

require_once(PATH_APPLICATION_BASE . 'includes/class.JobJackets.php');

class RRDGlobalAnnotationsGenerator extends RRDReportGeneratorAbstract
{
    protected $ccEmails = array(
        'fharami@collectfanatics.com' => 'Fatima Harami',
        'badams@collectfanatics.com' => 'Bryan Adams',
        'jbell@collectfanatics.com' => 'Jason Bell',
        'bross@collectfanatics.com' => 'Bradley Ross',
        'msmith@collectfanatics.com' => 'Michelle Smith',
        'agroner@collectfanatics.com' => 'Allyssa Groner',
        'etanelli@collectfanatics.com' => 'Evan Tanelli',
        'fcisneros@collectfanatics.com' => 'Franc Cisneros',
        'cgonzalez@collectfanatics.com' => 'Carlos Gonzalez',
        'kkabala@collectfanatics.com' => 'Keeley Kabala',
        'jcureton@collectfanatics.com' => 'Jeff Cureton',
    );

    public function generate()
    {
        $settings = $this->getSettings();

        $estimateStartTime = strtotime($settings['start']);
        $estimateEndTime = strtotime($settings['end']);

        if (!$estimateStartTime) {
            $estimateStartTime = strtotime('first day of last week');
        }

        if (!$estimateEndTime) {
            $estimateEndTime = strtotime('last day of last week');
        }

        $estimateStartDate = date('Y-m-d', $estimateStartTime);
        $estimateEndDate = date('Y-m-d', $estimateEndTime);

        $fp = $this->outputCsvBegin();

        $qGlobals = "select pr.code as project_code,
                   co.name as component_name,
                   su.name as subset_name,
                   ga.panel_code,
                   ga.panel_side,
                   ga.proof_set_round,
                   ga.num_cps_total,
                   ga.detected_at,
                   ga.annotation_category,
                   ga.annotation_text
            from global_annotations ga
                     inner join subsets su on ga.subset_id = su.id
                     inner join components co on su.component_id = co.id
                     inner join projects pr on co.project_id = pr.id
            where ga.detected_at >= '{$estimateStartDate} 00:00:00'
              and ga.detected_at <= '{$estimateEndDate} 23:59:59'";

        $resGlobals = mysql_query($qGlobals);
        $rowNum = 1;

        while ($rowGlobal = mysql_fetch_assoc($resGlobals)) {
            if ($rowNum === 1) {
                fputcsv($fp, array_keys($rowGlobal));
            }

            fputcsv($fp, array_values($rowGlobal));
            $rowNum++;
        }

        $this->outputCsvEnd($fp);
    }
}