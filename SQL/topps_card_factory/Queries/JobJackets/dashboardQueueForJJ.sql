select s.id as subset_id, now() as dt_added
from projects pr
         inner join components c on pr.id = c.project_id
         inner join subsets s on c.id = s.component_id
         inner join pace_job_parts pjp on s.id = pjp.subset_id
         inner join pace_jobs pj on pjp.pace_job_id = pj.id
         inner join job_jackets jj on pj.id = jj.pace_job_id and pjp.id = jj.pace_job_part_id
where pr.active = 1
  and jj.correction_quantity is null;

select pr.id as project_id, pjp.board_number as board, now() as dt_added
from projects pr
         inner join pace_jobs pj on pr.id = pj.project_id
         inner join pace_job_parts pjp on pj.id = pjp.pace_job_id and pjp.board_number <> 0
         inner join job_jackets jj on pj.id = jj.pace_job_id and pjp.id = jj.pace_job_part_id
where pr.active = 1
  and jj.correction_quantity is null
group by project_id, board;

select pr.id as project_id, now() as dt_added
from projects pr
         inner join pace_jobs pj on pr.id = pj.project_id
         inner join pace_job_parts pjp on pj.id = pjp.pace_job_id and pjp.imposition_id <> 0
         inner join job_jackets jj on pj.id = jj.pace_job_id and pjp.id = jj.pace_job_part_id
where pr.active = 1
  and jj.correction_quantity is null
group by project_id;