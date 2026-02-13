<?php

require_once('RRDReportGeneratorAbstract.php');

require_once(PATH_APPLICATION_BASE . 'includes/class.JobJackets.php');

class RRDPCRListGenerator extends RRDReportGeneratorAbstract
{
    protected $ccEmails = array(
        'hstanley@collectfanatics.com' => 'Hunter Stanley',
        'amercurio@collectfanatics.com' => 'Avery Mercurio',
        'msint@collectfanatics.com' => 'Myat Sint',
        'oryan@collectfanatics.com' => 'Oliver Ryan',
        'nturner@collectfanatics.com' => 'Nicholas Turner',
    );

    public function generate()
    {
        $fp = $this->outputCsvBegin();

        $qGlobals = "SELECT proj.code                           as project_code,
                   pcr_r.id                            as pcr_id,
                   pcr_st.name                         AS status,
                   pcr_ct.name                         AS change_type,
                   pcr_pri.name                        AS priority,
                   pcr_r.created_at                    as submitted,
                   u_created_by.username               as created_by,
                   pcr_r.due_on,
                   pcr_r.cut_bait_due_on,
                   GROUP_concat(DISTINCT pcr_ct.name)  AS change_types,
                   pcr_r.status_last_updated_at        AS status_updated,
                   pcr_r.urgent,
                   pcr_r.financial,
                   pcr_r.for_engineering_meeting,
                   pcr_r.archived,
                   pcr_r.bom_approval_status,
                   pcr_r.other_change_type_description,
                   pcr_r.change_requested,
                   pcr_r.business_case_for_change,
                   group_concat(distinct pcr_sub.name) as components
            FROM `pcr_requests` AS `pcr_r`
                     INNER JOIN `pcr_statuses` AS `pcr_st` ON pcr_r.status_id = pcr_st.id
                     INNER JOIN `pcr_priorities` AS `pcr_pri` ON pcr_r.priority_id = pcr_pri.id
                     INNER JOIN `projects` AS `proj` ON pcr_r.project_id = proj.id
                     LEFT JOIN `pcr_subsets` AS `pcr_sub` ON pcr_r.id = pcr_sub.request_id
                     LEFT JOIN `pcr_request_change_types` AS `pcr_req_ct` ON pcr_r.id = pcr_req_ct.pcr_request_id
                     LEFT JOIN `pcr_change_types` AS `pcr_ct` ON pcr_req_ct.pcr_change_type_id = pcr_ct.id
                     LEFT JOIN users AS u_created_by ON pcr_r.created_by_user_id = u_created_by.id
            GROUP BY `pcr_r`.`id`
            ORDER BY `pcr_r`.`id` desc";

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
