<?php

require_once('RRDReportGeneratorAbstract.php');

class RRDJobJacketsGenerator extends RRDReportGeneratorAbstract
{
    public function generate()
    {
        $settings = $this->getSettings();

        $sqlProjCode = '';
        $sqlActive = '';

        if (strlen($settings['project_code']) === 6) {
            $sqlProjCode = " AND pro.code = '" . mysql_real_escape_string($settings['project_code']) . "' ";
        }

        if ($settings['active'] !== 'any') {
            if ($settings['active'] === 'active_only') {
                $sqlActive = " AND pro.active = 1 ";
            } else if ($settings['active'] === 'inactive_only') {
                $sqlActive = " AND pro.active = 0 ";
            }
        }

        $res = mysql_query("SELECT
                    pro.code AS project_code,
					dep.name AS department,
					CASE WHEN assigned_user.username IS NULL OR assigned_user.username = '' THEN jj.secondary_department ELSE '' END AS secondary_department,
					jjt.name AS job_jacket_type,
					pace.job_number,
					pace_part.job_part,
					jj.name_description,
					jj.card_panel_side,
					assigned_user.username AS assigned_user,
					jj.is_rush,
					jj.is_oca,
					jj.is_on_hold,
					jj.is_on_internal_hold,
					jj.is_archived,
					DATE_FORMAT(jj.created_at, '%m/%d/%y') AS created_at,
					DATE_FORMAT(jj.rt_due, '%m/%d/%y') AS rt_due,
					DATE_FORMAT(jj.proof_due, '%m/%d/%y') AS proof_due,
					DATE_FORMAT(jj.r1_proofs, '%m/%d/%y') AS r1_proofs,
					DATE_FORMAT(jj.r2_proofs, '%m/%d/%y') AS r2_proofs,
					DATE_FORMAT(jj.files_print, '%m/%d/%y') AS files_print,
					jj.note,
					jj.note_vds_qc
				FROM job_jackets jj
				INNER JOIN departments dep ON jj.department_id = dep.id
				INNER JOIN job_jacket_types jjt ON jj.job_jacket_type_id = jjt.id
				INNER JOIN pace_jobs pace ON jj.pace_job_id = pace.id
				INNER JOIN pace_job_parts pace_part ON jj.pace_job_part_id = pace_part.id AND pace.id = pace_part.pace_job_id
				INNER JOIN projects pro ON pace.project_id = pro.id
				LEFT JOIN users assigned_user ON assigned_user.id = jj.assigned_user_id
				WHERE 
				    1=1
				    {$sqlProjCode}
                    {$sqlActive}
				ORDER BY pro.code, jj.name_description, jj.card_panel_side");

        $mErr = mysql_error();

        if ($mErr) {
            throw new Exception("Query error: {$mErr}");
        }

        $this->outputCsv($res);
    }
}