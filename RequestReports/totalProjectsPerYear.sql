#'year based on project code CT'  as `year info`,
#'includes all non-test projects' as `include info`
select substring(pr.code, 1, 2) as `year in project code`,
       pd.name                  as division,
       count(distinct pr.id)    as `num projects`
from projects pr
         left join project_divisions pd on pr.project_division_id = pd.id
where pr.is_test_project = 0
group by `year in project code`, division;


#'year based on first proof set published date'              as `year info`,
#'includes all non-test projects with a proof set published' as `include info`
select year(first_ps_info.date_published) as `year of first proof`,
       pd.name                            as division,
       count(distinct pr.id)              as `num projects`
from projects pr
         inner join (select pr_in.id as project_id, min(ps_in.date_published) as date_published
                     from proof_sets ps_in
                              inner join proof_set_pages psp_in
                                         on ps_in.id = psp_in.proof_set_id and psp_in.is_blank = 0
                              inner join projects pr_in on psp_in.project_code = pr_in.code
                     where ps_in.date_published != '0000-00-00 00:00:00'
                     group by project_id
                     order by ps_in.id) first_ps_info on pr.id = first_ps_info.project_id
         left join project_divisions pd on pr.project_division_id = pd.id
where pr.is_test_project = 0
group by `year of first proof`, division;