<?php

require_once('RRDReportGeneratorAbstract.php');

class RRDProofSetsGenerator extends RRDReportGeneratorAbstract
{
    protected $estimateStartDate;
    protected $estimateEndDate;

    public function generate()
    {
        $settings = $this->getSettings();

        $sqlProjCode = '';

        if (strlen($settings['project_code']) === 6) {
            $sqlProjCode = " AND pr.code = '" . mysql_real_escape_string($settings['project_code']) . "' ";
        }

        $estimateStartTime = strtotime($settings['estimate_start']);
        $estimateEndTime = strtotime($settings['estimate_end']);

        if (!$estimateStartTime) {
            $estimateStartTime = strtotime('first day of this month');
        }

        if (!$estimateEndTime) {
            $estimateEndTime = strtotime('last day of this month');
        }

        $this->estimateStartDate = date('Y-m-d', $estimateStartTime);
        $this->estimateEndDate = date('Y-m-d', $estimateEndTime);

        $res = mysql_query("SELECT
                    pr.code AS project_code,
					ps.file_name AS file_name,
					ps.version AS proof_set_round, 
					pst.name AS proof_set_type,
					(case when ps.date_checked_out = '0000-00-00 00:00:00' then 'Published' when ps.date_checked_in = '0000-00-00 00:00:00' then 'Checked Out' else 'Archived' end) AS proof_status,
					DATE_FORMAT(ps.date_published, '%m/%d/%y') AS date_published,
					DATE_FORMAT(ps.date_published, '%h:%i %p') AS time_published,
					DATE_FORMAT(ps.date_checked_in, '%m/%d/%y') AS date_checked_in,
					DATE_FORMAT(ps.date_checked_in, '%h:%i %p') AS time_checked_in,
					u_checked_in_by.username as checked_in_by_username,
					u_assigned_to.username as assigned_to_username,
                    COUNT(psp.id)                                            AS num_cps,
                    SUM(CASE WHEN psp.status = 'A' THEN 1 ELSE 0 END)        AS num_cps_approved,
                    SUM(CASE WHEN psp.status = 'R' THEN 1 ELSE 0 END)        AS num_cps_rejected,
                    MIN(psp.topps_card_id) AS first_card
				FROM proof_sets ps
				INNER JOIN proof_set_types pst ON ps.proof_set_type = pst.id
				INNER JOIN proof_set_pages psp ON ps.id = psp.proof_set_id
				                                    AND psp.is_blank = 0
				INNER JOIN card_panels cp ON psp.card_panel_id = cp.id
				INNER JOIN cards ca ON cp.card_id = ca.id AND ca.active = 1
				INNER JOIN subsets su ON ca.subset_id = su.id
				INNER JOIN components co ON su.component_id = co.id
				INNER JOIN projects pr ON co.project_id = pr.id
				LEFT JOIN users u_checked_in_by ON u_checked_in_by.id = ps.checked_in_by
				LEFT JOIN users u_assigned_to ON u_assigned_to.id = ps.assigned_to
				WHERE 
				    ps.date_published != '0000-00-00 00:00:00'
				    AND ps.date_published >= '{$this->estimateStartDate} 00:00:00'
				    AND ps.date_published <= '{$this->estimateEndDate} 23:59:59'
				    {$sqlProjCode}
				GROUP BY ps.id
				ORDER BY ps.date_published");

        $mErr = mysql_error();

        if ($mErr) {
            throw new Exception("Query error: {$mErr}");
        }

        $this->outputCsv($res);
    }
}