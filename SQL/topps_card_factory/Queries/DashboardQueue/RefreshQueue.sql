select su.id as subset_id, now() as dt_added, 6 as priority
from subsets su
         left join dashboard_api_refresh_queue_subsets api on su.id = api.subset_id
where su.id in
      (35226, 32173, 32012, 35214, 31368, 31351, 34141, 34144, 34146, 33852, 36316, 29214, 35746, 34291, 33850, 34632,
       29226, 35049, 29225, 35946, 34887, 30975, 36312, 36413, 36382, 34469, 35347, 35213, 35220, 34295, 34879, 35565,
       34158, 34882, 34880, 35750, 34497, 31356, 33892, 35443, 35568, 35570, 33770, 30967, 33848, 29215, 32634, 35564,
       33842, 32613, 33841, 35143, 35152, 33840, 35054, 35451, 35442, 32178, 32177, 33388, 34045, 33494, 35721, 33882,
       35479, 34638, 34647, 34800, 28459, 34151, 29761, 31355, 30741, 35752, 32138, 35370, 35256, 35969, 35364, 35473,
       35367, 34537, 35365, 35363, 35362, 32951, 34538, 32950, 36410, 36404, 36391, 36396, 36386, 36383, 36376, 33883,
       34412, 32179, 31685, 31686, 34639, 31681, 31682, 31680, 32608, 35970, 34431, 32226, 32229, 32221, 32227, 32219,
       32218, 36738, 34241, 36740, 36311)
  and api.subset_id is null;


select su.id as subset_id, now() as dt_added, 6 as priority
from projects pr
         inner join components co on pr.id = co.project_id
         inner join subsets su on co.id = su.component_id
         left join dashboard_api_refresh_queue_subsets api on su.id = api.subset_id
where pr.code = :projectCode
  and api.subset_id is null;

select distinct topps_daily_schedule_rows.subset_id, now() as dt_added, 6 as priority
from projects
         inner join topps_daily_schedule_rows on projects.id = topps_daily_schedule_rows.project_id
    and topps_daily_schedule_rows.manually_hidden = 0
    and topps_daily_schedule_rows.front_back_impo_complete = 0
         inner join topps_daily_schedule_cells on topps_daily_schedule_cells.row_id = topps_daily_schedule_rows.id
         inner join topps_daily_schedule_cell_parts
                    on topps_daily_schedule_cells.id = topps_daily_schedule_cell_parts.cell_id
         left join dashboard_api_refresh_queue_subsets api on topps_daily_schedule_rows.subset_id = api.subset_id
where projects.active = 1
  and projects.is_test_project = 0
  and topps_daily_schedule_rows.subset_id != 0
  and topps_daily_schedule_cell_parts.raw_value like 'Cur.Loc.:%'
  and topps_daily_schedule_cell_parts.raw_value like '%(L1%'
  and api.subset_id is null;

select distinct topps_daily_schedule_rows.project_id, topps_daily_schedule_rows.board, now() as dt_added, 5 as priority
from projects
         inner join topps_daily_schedule_rows on projects.id = topps_daily_schedule_rows.project_id
    and topps_daily_schedule_rows.manually_hidden = 0
    and topps_daily_schedule_rows.front_back_impo_complete = 0
         inner join topps_daily_schedule_cells on topps_daily_schedule_cells.row_id = topps_daily_schedule_rows.id
         inner join topps_daily_schedule_cell_parts
                    on topps_daily_schedule_cells.id = topps_daily_schedule_cell_parts.cell_id
         left join dashboard_api_refresh_queue_boards api
                   on topps_daily_schedule_rows.project_id = api.project_id and
                      topps_daily_schedule_rows.board = api.board
where projects.active = 1
  and projects.is_test_project = 0
  and topps_daily_schedule_rows.board != 0
  and topps_daily_schedule_cell_parts.raw_value like 'Cur.Loc.:%'
  and topps_daily_schedule_cell_parts.raw_value like '%(L1%'
  and api.board is null
  and api.project_id is null;;

select su.id as subset_id, now() as dt_added, 6 as priority
from projects pr
         inner join components co on pr.id = co.project_id
         inner join subsets su on co.id = su.component_id
         left join dashboard_api_refresh_queue_subsets api on su.id = api.subset_id
where pr.team_mode = 1
  and api.subset_id is null;