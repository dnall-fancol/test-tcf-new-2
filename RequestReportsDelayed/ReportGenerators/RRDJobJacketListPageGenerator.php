<?php

require_once('RRDReportGeneratorAbstract.php');

class RRDJobJacketListPageGenerator extends RRDReportGeneratorAbstract
{
    public function generate()
    {
        $settings = $this->getSettings();

        $jobJacketTypeId = (int)$settings['f']['job_jacket_type_id'];
        $departmentId = (int)$settings['f']['department_id'];
        $projectId = $settings['f']['project_id'];
        $assigneeUserId = $settings['f']['assignee_user_id'];
        $description = trim($settings['f']['description']);
        $jobPart = trim($settings['f']['job_part']);
        $jacketStatus = trim($settings['f']['job_jacket_status']);
        $jacketHold = trim($settings['f']['job_jacket_hold']);
        $jacketRush = trim($settings['f']['job_jacket_rush']);
        $jacketOca = trim($settings['f']['job_jacket_oca']);
        $jacketPartialProof = (isset($settings['f']['job_jacket_partial_proof'])) ? trim($settings['f']['job_jacket_partial_proof']) : 'either';

        $sort_direction = $settings['order'][0]['dir'];
        $sort_col = $settings['columns'][$settings['order'][0]['column']]['name'];

        $whereQ = '';

        if (!empty($jobJacketTypeId)) {
            $whereQ .= " AND jjt.id = {$jobJacketTypeId} ";
        }

        if (!empty($departmentId)) {
            $whereQ .= " AND dep.id = {$departmentId} ";
        }

        if (!empty($projectId)) {
            if ($projectId === 'active') {
                $whereQ .= " AND pro.active = 1 ";
            } else if ($projectId === 'inactive') {
                $whereQ .= " AND pro.active = 0 ";
            } else if (is_numeric($projectId) && (int)$projectId) {
                $projectId = (int)$projectId;
                $whereQ .= " AND pro.id = {$projectId} ";
            }
        }

        if ($assigneeUserId === 'unassigned') {
            $whereQ .= " AND jj.assigned_user_id IS NULL ";
            $whereQ .= " AND jj.secondary_department IS NULL ";
        } else if (!empty($assigneeUserId) && SecondaryDepartmentHelper::secondaryExists($assigneeUserId)) {
            $whereQ .= " AND jj.assigned_user_id IS NULL ";
            $whereQ .= " AND jj.secondary_department = '{$assigneeUserId}' ";
        } else if (!empty($assigneeUserId) && $assigneeUserId !== 'all' && (int)$assigneeUserId) {
            $assigneeUserId = (int)$assigneeUserId;
            $whereQ .= " AND jj.assigned_user_id = {$assigneeUserId} ";
        }

        if ($jacketStatus != '') {
            if ($jacketStatus === 'active' || $jacketStatus === 'active_rejected') {
                $whereQ .= " AND jj.is_archived = 0 ";
            } else if ($jacketStatus === 'archived') {
                $whereQ .= " AND jj.is_archived = 1 ";
            }

            if ($jacketStatus === 'active_rejected') {
                $whereQ .= " AND jj.proof_status = " . JobJacketProofStatusEnum::Rejected;
            } else if ($jacketStatus === 'active_approved') {
                $whereQ .= " AND jj.proof_status = " . JobJacketProofStatusEnum::Approved;
            } else if ($jacketStatus === 'active_out_for_proof') {
                $whereQ .= " AND jj.proof_status = " . JobJacketProofStatusEnum::OutForProof;
            } else if ($jacketStatus === 'active_never_proofed') {
                $whereQ .= " AND jj.proof_status = " . JobJacketProofStatusEnum::NeverProofed;
            }
        }

        if ($jacketHold != '') {
            if ($jacketHold === 'none') {
                $whereQ .= " AND jj.is_on_hold = 0 ";
            } else if ($jacketHold === 'with') {
                $whereQ .= " AND jj.is_on_hold = 1 ";
            }
        }

        if ($jacketRush !== '' && $jacketRush !== 'all') {
            $jacketRushExp = explode('_', $jacketRush);

            if (strpos($jacketRush, 'match_') === 0) {
                $matchEnum = (int)array_pop($jacketRushExp);

                if (JobJacketRushEnum::isValidStatus($matchEnum)) {
                    $whereQ .= " AND jj.is_rush = {$matchEnum} ";
                }
            } else if (strpos($jacketRush, 'any_') === 0) {
                array_shift($jacketRushExp);
                $matchEnums = array();

                foreach ($jacketRushExp as $matchEnum) {
                    $matchEnum = (int)$matchEnum;

                    if (JobJacketRushEnum::isValidStatus($matchEnum)) {
                        $matchEnums[] = $matchEnum;
                    }
                }

                if (count($matchEnums)) {
                    $whereQ .= " AND jj.is_rush IN (" . implode(",", $matchEnums) . ") ";
                }
            }
        }

        if ($jacketOca !== '') {
            if ($jacketOca === 'none') {
                $whereQ .= " AND jj.is_oca = 0 ";
            } else if ($jacketOca === 'only') {
                $whereQ .= " AND jj.is_oca = 1 ";
            }
        }

        if ($jacketPartialProof !== '') {
            if ($jacketPartialProof === 'none') {
                $whereQ .= " AND jj.partial_proof_subsets = '' ";
            } else if ($jacketPartialProof === 'only') {
                $whereQ .= " AND jj.partial_proof_subsets != '' ";
            }
        }

        if ($description != '') {
            $whereQ .= " AND jj.name_description LIKE '%{$description}%' ";
        }

        if ($jobPart != '') {
            $whereQ .= " AND pace_part.job_part = '{$jobPart}' ";
        }

        $orderQ = "pro.code, jj.name_description, jj.card_panel_side ";

        if ($sort_col === 'created_at') {
            $orderQ = "jj.created_at {$sort_direction} ";
        } else if ($sort_col === 'department') {
            $orderQ = "dep.name {$sort_direction} ";
        } else if ($sort_col === 'assignee') {
            $orderQ = "assigned_user.username {$sort_direction} ";
        } else if ($sort_col === 'type') {
            $orderQ = "jjt.name {$sort_direction} ";
        } else if ($sort_col === 'sides') {
            $orderQ = "jj.card_panel_side {$sort_direction} ";
        } else if ($sort_col === 'job') {
            $orderQ = "pace.job_number {$sort_direction} ";
        } else if ($sort_col === 'part') {
            $orderQ = "pace_part.job_part {$sort_direction} ";
        } else if ($sort_col === 'project') {
            $orderQ = "pro.code {$sort_direction} ";
        } else if ($sort_col === 'r1_proofs') {
            $orderQ = "jj.r1_proofs {$sort_direction} ";
        } else if ($sort_col === 'r2_proofs') {
            $orderQ = "jj.r2_proofs {$sort_direction} ";
        } else if ($sort_col === 'files_print') {
            $orderQ = "jj.files_print {$sort_direction} ";
        } else if ($sort_col === 'description') {
            $orderQ = "jj.name_description {$sort_direction} ";
        } else if ($sort_col === 'rt_due') {
            $orderQ = "jj.rt_due {$sort_direction} ";
        } else if ($sort_col === 'proof_due') {
            $orderQ = "jj.proof_due {$sort_direction} ";
        } else if ($sort_col === 'image_librarian_due') {
            $orderQ = "jj.image_librarian_due {$sort_direction} ";
        } else if ($sort_col === 'data_due') {
            $orderQ = "jj.data_due {$sort_direction} ";
        } else if ($sort_col === 'vds_due') {
            $orderQ = "jj.vds_due {$sort_direction} ";
        } else if ($sort_col === 'rush') {
            $orderQ = "jj.is_rush {$sort_direction} ";
        } else if ($sort_col === 'oca') {
            $orderQ = "jj.is_oca {$sort_direction} ";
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
					prod_coord.username AS prod_coordinator,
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
				LEFT JOIN users prod_coord ON prod_coord.id = pro.production_coordinator
				WHERE 
				    1=1
				    {$whereQ}
				ORDER BY {$orderQ}");

        $mErr = mysql_error();

        if ($mErr) {
            throw new Exception("Query error: {$mErr}");
        }

        $this->outputCsv($res);
    }

    protected function transformRow(&$row)
    {
        $row['is_rush'] = JobJacketRushEnum::description($row['is_rush']);
    }
}