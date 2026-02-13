select pr.code             as project_code,
       jj.name_description as group_name,
       jja.*
from job_jacket_activities jja
         inner join job_jackets jj on jja.job_jacket_id = jj.id
         inner join pace_job_parts pjp on jj.pace_job_part_id = pjp.id
         inner join pace_jobs pj on jj.pace_job_id = pj.id
         inner join projects pr on pj.project_id = pr.id
where jja.created_by = 311
order by jja.created_at desc;

select pr.code             as project_code,
       jj.name_description as group_name,
       jj.*
from job_jacket_activities jja
         inner join job_jackets jj on jja.job_jacket_id = jj.id
         inner join pace_job_parts pjp on jj.pace_job_part_id = pjp.id
         inner join pace_jobs pj on jj.pace_job_id = pj.id
         inner join projects pr on pj.project_id = pr.id
where jja.created_by = 311
group by jj.id
order by jj.created_at desc;

select pr.code             as project_code,
       jj.name_description as group_name,
       jja.created_at         jj_activity_at,
       jja.operation       as jj_activity_operation,
       jja.*
from job_jacket_activities jja
         inner join job_jackets jj on jja.job_jacket_id = jj.id
         inner join pace_job_parts pjp on jj.pace_job_part_id = pjp.id
         inner join pace_jobs pj on jj.pace_job_id = pj.id
         inner join projects pr on pj.project_id = pr.id
where jja.assigned_user_id = 311
order by jja.created_at desc;