select jjt.name            `Group Type`,
       pr.code             `Project`,
       jj.name_description `Group Name`,
       jj.card_panel_side  `Side`,
       d.name as           `Department`,
       assi.username       `Assigned To`,
       jj.rt_due           `RT Due`,
       jj.proof_due        `Proof Due`,
       jj.r1_proofs        `R1 Proofs`,
       jj.r2_proofs        `R2 Proofs`,
       jj.files_print      `Files to Printer`,
       jj.note             `JJ Note`,
       jj.note_vds_qc      `JJ VDS QC Note`
from job_jackets jj
         inner join job_jacket_types jjt on jj.job_jacket_type_id = jjt.id
         inner join departments d on jj.department_id = d.id
         inner join pace_jobs pj on jj.pace_job_id = pj.id
         inner join pace_job_parts pjp on jj.pace_job_part_id = pjp.id
         inner join projects pr on pj.project_id = pr.id
         left join users assi on jj.assigned_user_id = assi.id
where jj.is_on_hold = 1
  and jj.hold_added_at >= '2025-06-09 00:00:00';