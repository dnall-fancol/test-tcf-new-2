select project_code,
       subset_name,
       milestone_name,
       case
           when estimated_date_on_or_before_oct_11 is not null then estimated_date_on_or_before_oct_11
           else estimated_date_current end as best_guess_as_of_oct_11,
       subset_id
from (select pr.code            as project_code,
             su.name            as subset_name,
             su.id              as subset_id,
             m.name             as milestone_name,
             pgm.estimated_date as estimated_date_current,
             (select his.change_value
              from proofgroup_milestone_histories his
              where his.subset_id = su.id
                and his.milestone_system_name = 'files_print'
                and his.created_at <= '2024-10-11 23:59:59'
                and his.board = 0
                and his.change_type = 'estimated_date'
              order by his.created_at desc
              limit 1)          as estimated_date_on_or_before_oct_11
      from projects pr
               inner join project_milestones pm on pr.id = pm.project_id
               inner join milestones m on pm.milestone_id = m.id and m.system_name = 'files_print'
               inner join proofgroup_milestones pgm
                          on pm.id = pgm.project_milestone_id
                              and pgm.applicable = 1
                              and pgm.estimated_date is not null
                              and
                             (pgm.estimated_date_set_at <= '2024-10-11 23:59:59' || pgm.estimated_date_set_at is null)
                              and (pgm.board_number is null or pgm.board_number = 0)
               inner join subsets su on pgm.subset_id = su.id and su.name not like 'zzz%'
      where (pr.code like '24%' or pr.code like '25%')
        and pr.is_test_project = 0) as subset_date_data;