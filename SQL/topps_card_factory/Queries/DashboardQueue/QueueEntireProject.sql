select distinct su.id as subset_id, now() as dt_added, 6 as priority
from projects pr
         inner join components co on pr.id = co.project_id
         inner join subsets su on co.id = su.component_id
         left join dashboard_api_refresh_queue_subsets api on su.id = api.subset_id
where pr.code = :projectCode
  and api.subset_id is null;

select distinct pr.id as project_id, cp.board as board, now() as dt_added, 6 as priority
from projects pr
         inner join components co on pr.id = co.project_id
         inner join subsets su on co.id = su.component_id
         inner join cards ca on su.id = ca.subset_id and ca.active = 1
         inner join card_panels cp on ca.id = cp.card_id and cp.board != 0
         left join dashboard_api_refresh_queue_boards api on pr.id = api.project_id and cp.board = api.board
where pr.code = :projectCode
  and api.board is null
  and api.project_id is null;

select distinct pr.id as project_id, now() as dt_added, 6 as priority
from projects pr
         inner join components co on pr.id = co.project_id
         inner join subsets su on co.id = su.component_id
         left join dashboard_api_refresh_queue_projects api on pr.id = api.project_id
where pr.code = :projectCode
  and api.project_id is null;

select distinct pr.id as project_id, now() as dt_added, 6 as priority
from projects pr
         inner join components co on pr.id = co.project_id
         inner join subsets su on co.id = su.component_id
         left join dashboard_api_refresh_queue_projects api on pr.id = api.project_id
where pr.active = 1
  and api.project_id is null;

select distinct pj.project_id, pjp.board_number as board, now() as dt_added, 5 as priority
from job_jackets jj
         inner join pace_job_parts pjp on jj.pace_job_part_id = pjp.id
         inner join pace_jobs pj on pjp.pace_job_id = pj.id
         left join dashboard_api_refresh_queue_boards api
                   on pj.project_id = api.project_id and pjp.board_number = api.board
where jj.partial_proof_subsets <> ''
  and api.board is null
  and api.project_id is null;

select distinct pr.id as project_id, cp.board as board, now() as dt_added, 5 as priority
from projects pr
         inner join components co on pr.id = co.project_id
         inner join subsets su on co.id = su.component_id
         inner join cards ca on su.id = ca.subset_id and ca.active = 1
         inner join card_panels cp on ca.id = cp.card_id and cp.board != 0
         left join dashboard_api_refresh_queue_boards api on pr.id = api.project_id and cp.board = api.board
where pr.code = :projectCode
  and api.board is null
  and api.project_id is null;



select distinct subsets.id as subset_id, now() as dt_added, 4 as priority
from projects
         inner join components on projects.id = components.project_id
         inner join subsets on components.id = subsets.component_id
         inner join proofgroup_milestones
                    on subsets.id = proofgroup_milestones.subset_id
                        and proofgroup_milestones.applicable = 1
                        and proofgroup_milestones.actual_date IS NOT NULL
         inner join project_milestones on proofgroup_milestones.project_milestone_id = project_milestones.id
         inner join milestones
                    on project_milestones.milestone_id = milestones.id and milestones.system_name = 'prepro_meet'
         left join dashboard_api_refresh_queue_subsets api on subsets.id = api.subset_id
where projects.active = 1
  and api.subset_id is null;

select distinct projects.id as project_id, card_panels.board as board, now() as dt_added, 4 as priority
from projects
         inner join components on projects.id = components.project_id
         inner join subsets on components.id = subsets.component_id
         inner join cards on subsets.id = cards.subset_id and cards.active = 1
         inner join card_panels on cards.id = card_panels.card_id and card_panels.board != 0
         inner join project_milestones on projects.id = project_milestones.project_id
         inner join milestones
                    on project_milestones.milestone_id = milestones.id and milestones.system_name = 'prepro_meet'
         inner join proofgroup_milestones
                    on project_milestones.id = proofgroup_milestones.project_milestone_id
                        and card_panels.board = proofgroup_milestones.board_number
                        and proofgroup_milestones.applicable = 1
                        and proofgroup_milestones.actual_date IS NOT NULL
         left join dashboard_api_refresh_queue_boards api
                   on projects.id = api.project_id and card_panels.board = api.board
where projects.active = 1
  and api.board is null
  and api.project_id is null;


select distinct subsets.id as subset_id, now() as dt_added, 4 as priority
from projects
         inner join components on projects.id = components.project_id
         inner join subsets on components.id = subsets.component_id
         left join dashboard_api_refresh_queue_subsets api on subsets.id = api.subset_id
where projects.active = 1
  and subsets.name like 'zzz%'
  and api.subset_id is null;

select distinct subsets.id as subset_id, now() as dt_added, 4 as priority
from projects
         inner join components on projects.id = components.project_id
         inner join subsets on components.id = subsets.component_id
         inner join cards on subsets.id = cards.subset_id
         inner join card_panels on cards.id = card_panels.card_id
         inner join card_images on card_panels.id = card_images.card_panel_id
         left join dashboard_api_refresh_queue_subsets api on subsets.id = api.subset_id
where projects.active = 1
  and api.subset_id is null;

select distinct subsets.id as subset_id, now() as dt_added, 4 as priority
from projects
         inner join components on projects.id = components.project_id
         inner join subsets on components.id = subsets.component_id
         inner join cards on subsets.id = cards.subset_id
         inner join card_panels on cards.id = card_panels.card_id and card_panels.board != 0
         inner join card_images on card_panels.id = card_images.card_panel_id
         left join dashboard_api_refresh_queue_subsets api on subsets.id = api.subset_id
where projects.code = '25BUBB'
  and api.subset_id is null;

select distinct projects.id as project_id, card_panels.board as board, now() as dt_added, 5 as priority
from projects
         inner join components on projects.id = components.project_id
         inner join subsets on components.id = subsets.component_id
         inner join cards on subsets.id = cards.subset_id and cards.active = 1
         inner join card_panels on cards.id = card_panels.card_id and card_panels.board != 0
         left join dashboard_api_refresh_queue_boards api
                   on projects.id = api.project_id and card_panels.board = api.board
where projects.active = 1
  and projects.shipped_product = 0
  and api.board is null
  and api.project_id is null;

select distinct pj.project_id, pjp.board_number as board, now() as dt_added, 5 as priority
from job_jackets jj
         inner join pace_job_parts pjp on jj.pace_job_part_id = pjp.id
         inner join pace_jobs pj on pjp.pace_job_id = pj.id
         inner join projects pr on pj.project_id = pr.id
         left join dashboard_api_refresh_queue_boards api
                   on pj.project_id = api.project_id and pjp.board_number = api.board
where jj.is_archived = 0
  and pjp.board_number != 0
  and pr.active = 1
  and pr.shipped_product = 0
  and api.board is null
  and api.project_id is null;