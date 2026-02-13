select pr.code                as project_code,
       jj.name_description    as job_jacket_name,
       jj.card_panel_side     as job_jacket_side,
       jj.id                  as job_jacket_id,
       loc.name               as location_name,
       dep.name               as department_name,
       u_assigned.username    as user_assigned,
       jj.is_on_hold,
       jj.correction_quantity as CQ
from job_jackets jj
         inner join pace_jobs pj on jj.pace_job_id = pj.id
         inner join pace_job_parts pjp on jj.pace_job_part_id = pjp.id and pjp.pace_job_id = pj.id
         inner join projects pr on pj.project_id = pr.id and pr.active = 1 and pr.shipped_product = 0
         inner join subsets su on pjp.subset_id = su.id
         inner join subset_status sus on su.id = sus.subset_id
         left join departments dep on jj.department_id = dep.id
         left join users u_assigned on jj.assigned_user_id = u_assigned.id
         left join locations loc on jj.location_id = loc.id
where jj.is_archived = 0
  # exclude job jackets set to approved
  and jj.proof_status != 4
  # check if it's been through R1
  and ((case when jj.card_panel_side = 'F' then sus.num_approved_front > 0 end or
        case when jj.card_panel_side = 'B' then sus.num_approved_back > 0 end)
    or (case when jj.card_panel_side = 'F' then sus.num_rejected_front > 0 end or
        case when jj.card_panel_side = 'B' then sus.num_rejected_back > 0 end))
  # check if it's still not approved
  and ((case when jj.card_panel_side = 'F' then sus.num_never_proofed_front > 0 end or
        case when jj.card_panel_side = 'B' then sus.num_never_proofed_back > 0 end)
    or (case when jj.card_panel_side = 'F' then sus.num_rejected_front > 0 end or
        case when jj.card_panel_side = 'B' then sus.num_rejected_back > 0 end)
    or (case when jj.card_panel_side = 'F' then sus.num_out_for_proof_front > 0 end or
        case when jj.card_panel_side = 'B' then sus.num_out_for_proof_back > 0 end))
order by pr.code, jj.name_description, jj.card_panel_side;

select pr.code                as project_code,
       jj.name_description    as job_jacket_name,
       jj.card_panel_side     as job_jacket_side,
       jj.id                  as job_jacket_id,
       loc.name               as location_name,
       dep.name               as department_name,
       u_assigned.username    as user_assigned,
       jj.is_on_hold,
       jj.correction_quantity as CQ
from job_jackets jj
         inner join pace_jobs pj on jj.pace_job_id = pj.id
         inner join pace_job_parts pjp on jj.pace_job_part_id = pjp.id and pjp.pace_job_id = pj.id
         inner join projects pr on pj.project_id = pr.id and pr.active = 1 and pr.shipped_product = 0
         inner join board_status sus on sus.project_id = pr.id and sus.board = pjp.board_number
         left join departments dep on jj.department_id = dep.id
         left join users u_assigned on jj.assigned_user_id = u_assigned.id
         left join locations loc on jj.location_id = loc.id
where jj.is_archived = 0
  # exclude job jackets set to approved
  and jj.proof_status != 4
  # check if it's been through R1
  and ((case when jj.card_panel_side = 'F' then sus.num_approved_front > 0 end or
        case when jj.card_panel_side = 'B' then sus.num_approved_back > 0 end)
    or (case when jj.card_panel_side = 'F' then sus.num_rejected_front > 0 end or
        case when jj.card_panel_side = 'B' then sus.num_rejected_back > 0 end))
  # check if it's still not approved
  and ((case when jj.card_panel_side = 'F' then sus.num_never_proofed_front > 0 end or
        case when jj.card_panel_side = 'B' then sus.num_never_proofed_back > 0 end)
    or (case when jj.card_panel_side = 'F' then sus.num_rejected_front > 0 end or
        case when jj.card_panel_side = 'B' then sus.num_rejected_back > 0 end)
    or (case when jj.card_panel_side = 'F' then sus.num_out_for_proof_front > 0 end or
        case when jj.card_panel_side = 'B' then sus.num_out_for_proof_back > 0 end))
order by pr.code, jj.name_description, jj.card_panel_side;