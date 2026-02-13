#'year based on project code CT'  as `year info`,
#'includes all non-test projects' as `include info`
select substring(pr.code, 1, 2) as `year in project code`,
       pd.name                  as division,
       count(distinct pr.id)    as `num projects`
from projects pr
         left join project_divisions pd on pr.project_division_id = pd.id
where pr.is_test_project = 0
group by `year in project code`, division
order by `year in project code`, division;

#'year based on first proof set published date'              as `year info`,
#'includes all non-test projects with a proof set published' as `include info`
select year(first_ps_info.date_published)  as `year of first proof`,
       month(first_ps_info.date_published) as `month of first proof`,
       pd.name                             as division,
       count(distinct pr.id)               as `num projects`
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
group by `year of first proof`, `month of first proof`, division
order by `year of first proof`, `month of first proof`, division;

select pr.code                          as `project code`,
       pd.name                          as division,
       substring(pr.code, 1, 2)         as CY,
       (select count(distinct su_in.id)
        from components co_in
                 inner join subsets su_in on co_in.id = su_in.component_id
        where co_in.project_id = pr.id) as `num subsets-designs`,
       (select count(distinct doc_in.id)
        from documents doc_in
        where doc_in.project_id = pr.id
          and doc_in.published = 1)     as `num design masters`,
       (select count(distinct dop.id)
        from documents doc_in
                 inner join document_pages dop on doc_in.id = dop.document_id
        where doc_in.project_id = pr.id
          and doc_in.published = 1)     as `num design master pages`,
       (select count(distinct pspa_in.id)
        from projects pr_in
                 inner join proof_set_pages psp_in on psp_in.project_code = pr_in.code and psp_in.is_blank = 0
                 inner join proof_sets ps_in
                            on psp_in.proof_set_id = ps_in.id and ps_in.date_published != '0000-00-00 00:00:00'
                 inner join proof_set_page_annotations pspa_in
                            on psp_in.id = pspa_in.proof_set_page_id and pspa_in.is_stetted = 0
        where pr_in.id = pr.id)         as `num annotations`
from projects pr
         left join project_divisions pd on pr.project_division_id = pd.id
where pr.is_test_project = 0;

select project_stats.CY,
       project_stats.division,
       SUM(project_stats.`num proof set annotations`),
       SUM(project_stats.`num design master pages`),
       SUM(project_stats.`num design masters published`),
       SUM(project_stats.`num design master annotations`),
       SUM(project_stats.`num subsets-designs`)
from (select pd.name                          as division,
             substring(pr.code, 1, 2)         as CY,
             (select count(distinct su_in.id)
              from components co_in
                       inner join subsets su_in on co_in.id = su_in.component_id
              where co_in.project_id = pr.id) as `num subsets-designs`,
             (select count(distinct doc_in.id)
              from documents doc_in
              where doc_in.project_id = pr.id
                and doc_in.published = 1)     as `num design masters published`,
             (select count(distinct dop.id)
              from documents doc_in
                       inner join document_pages dop on doc_in.id = dop.document_id
              where doc_in.project_id = pr.id
                and doc_in.published = 1)     as `num design master pages`,
             (select count(distinct dpa.id)
              from documents doc_in
                       inner join document_pages dop on doc_in.id = dop.document_id
                       inner join document_page_annotations dpa on dop.id = dpa.document_page_id
              where doc_in.project_id = pr.id
                and doc_in.published = 1)     as `num design master annotations`,
             (select count(distinct pspa_in.id)
              from projects pr_in
                       inner join proof_set_pages psp_in on psp_in.project_code = pr_in.code and psp_in.is_blank = 0
                       inner join proof_sets ps_in
                                  on psp_in.proof_set_id = ps_in.id and ps_in.date_published != '0000-00-00 00:00:00'
                       inner join proof_set_page_annotations pspa_in
                                  on psp_in.id = pspa_in.proof_set_page_id and pspa_in.is_stetted = 0
              where pr_in.id = pr.id)         as `num proof set annotations`
      from projects pr
               left join project_divisions pd on pr.project_division_id = pd.id
      where pr.is_test_project = 0) project_stats
group by project_stats.CY, project_stats.division;

select year(ps.date_published)  as `year of proof`,
       month(ps.date_published) as `month of proof`,
       pd.name                  as division,
       pst.name                 as `proof set type`,
       ps.version               as `proof round`,
       count(distinct ps.id)    as `num proofs`,
       count(distinct psp.id)   as `num proof pages`,
       count(distinct pspa.id)  as `num annotations`
from projects pr
         left join project_divisions pd on pr.project_division_id = pd.id
         inner join proof_set_pages psp on pr.code = psp.project_code and psp.is_blank = 0
         left join proof_set_page_annotations pspa on psp.id = pspa.proof_set_page_id and pspa.is_stetted = 0
         inner join proof_sets ps on psp.proof_set_id = ps.id and ps.date_published != '0000-00-00 00:00:00'
         left join proof_set_types pst on ps.proof_set_type = pst.id
where pr.is_test_project = 0
group by `year of proof`, `month of proof`, division, `proof set type`, ps.version
order by `year of proof`, `month of proof`, division, `proof set type`, ps.version;

select year(ps.date_published)  as `year of proof`,
       month(ps.date_published) as `month of proof`,
       pd.name                  as division,
       pst.name                 as `proof set type`,
       count(distinct ps.id)    as `num proofs`,
       count(distinct psp.id)   as `num proof pages`,
       count(distinct pspa.id)  as `num annotations`
from projects pr
         left join project_divisions pd on pr.project_division_id = pd.id
         inner join proof_set_pages psp on pr.code = psp.project_code and psp.is_blank = 0
         left join proof_set_page_annotations pspa on psp.id = pspa.proof_set_page_id and pspa.is_stetted = 0
         inner join proof_sets ps on psp.proof_set_id = ps.id and ps.date_published != '0000-00-00 00:00:00'
         left join proof_set_types pst on ps.proof_set_type = pst.id
where pr.is_test_project = 0
group by `year of proof`, `month of proof`, division, `proof set type`
order by `year of proof`, `month of proof`, division, `proof set type`;

select year(first_ps_info.date_published)  as `year of first proof`,
       month(first_ps_info.date_published) as `month of first proof`,
       pd.name                             as division,
       count(distinct pr.id)               as `num projects`
from projects pr
         inner join (select pr_in.id as project_id, min(ps_in.date_published) as date_published
                     from proof_sets ps_in
                              inner join proof_set_pages psp_in
                                         on ps_in.id = psp_in.proof_set_id and psp_in.is_blank = 0
                              inner join projects pr_in on psp_in.project_code = pr_in.code
                     where ps_in.date_published != '0000-00-00 00:00:00'
                     group by project_id) first_ps_info on pr.id = first_ps_info.project_id
         left join project_divisions pd on pr.project_division_id = pd.id
where pr.is_test_project = 0
group by `year of first proof`, `month of first proof`, division
order by `year of first proof`, `month of first proof`, division;

select substring(pr.code, 1, 2)                                       as CY,
       count(distinct ci.id)                                          as `num images`,
       count(distinct case when ci.pickup_image != '' then ci.id end) as `num pickup images`
from projects pr
         inner join components co on pr.id = co.project_id
         inner join subsets su on co.id = su.component_id
         inner join cards ca on su.id = ca.subset_id
         inner join card_panels cap on ca.id = cap.card_id
         inner join card_images ci on cap.id = ci.card_panel_id
where pr.is_test_project = 0
  and ci.image_received is not null
group by CY;


select substring(pr.code, 1, 2)                                               as `year in project code`,
       count(distinct pr.id)                                                  as `num projects`,
       count(distinct co.id)                                                  as `num components`,
       count(distinct case when co.default_proof_by_board = 0 then co.id end) as `num components NOT proof by board`,
       count(distinct case when co.default_proof_by_board = 1 then co.id end) as `num components proof by board`,
       count(distinct su.id)                                                  as `num subsets`,
       count(distinct case when su.proof_by_board = 0 then su.id end)         as `num subsets NOT proof by board`,
       count(distinct case when su.proof_by_board = 1 then su.id end)         as `num subsets proof by board`,
       count(distinct case when cap.board > 0 then cap.board end)             as `num boards`,
       count(distinct ca.id)                                                  as `num cards`,
       count(distinct cap.id)                                                 as `num card panels`,
       count(distinct cs.id)                                                  as `num card subjects`,
       count(distinct ci.id)                                                  as `num card images`
from projects pr
         inner join components co on pr.id = co.project_id
         inner join subsets su on co.id = su.component_id
         inner join cards ca on su.id = ca.subset_id
         inner join card_panels cap on ca.id = cap.card_id
         inner join card_subjects cs on cap.id = cs.card_panel_id
         inner join card_images ci on cap.id = ci.card_panel_id
where pr.is_test_project = 0
group by `year in project code`
order by `year in project code`;

select pr.code,
       count(distinct co.id)                                                  as `num components`,
       count(distinct case when co.default_proof_by_board = 0 then co.id end) as `num components NOT proof by board`,
       count(distinct case when co.default_proof_by_board = 1 then co.id end) as `num components proof by board`,
       count(distinct su.id)                                                  as `num subsets`,
       count(distinct case when su.proof_by_board = 0 then su.id end)         as `num subsets NOT proof by board`,
       count(distinct case when su.proof_by_board = 1 then su.id end)         as `num subsets proof by board`,
       count(distinct case when cap.board > 0 then cap.board end)             as `num boards`,
       count(distinct ca.id)                                                  as `num cards`,
       count(distinct cap.id)                                                 as `num card panels`,
       count(distinct cs.id)                                                  as `num card subjects`,
       count(distinct ci.id)                                                  as `num card images`
from projects pr
         inner join components co on pr.id = co.project_id
         inner join subsets su on co.id = su.component_id
         inner join cards ca on su.id = ca.subset_id
         inner join card_panels cap on ca.id = cap.card_id
         inner join card_subjects cs on cap.id = cs.card_panel_id
         inner join card_images ci on cap.id = ci.card_panel_id
where pr.is_test_project = 0
group by pr.code
order by pr.code;


select pr.code,
       pr.billed_date,
       count(distinct co.id)                                                  as `num components`,
       count(distinct case when co.default_proof_by_board = 0 then co.id end) as `num components NOT proof by board`,
       count(distinct case when co.default_proof_by_board = 1 then co.id end) as `num components proof by board`,
       count(distinct su.id)                                                  as `num subsets`,
       count(distinct case when su.proof_by_board = 0 then su.id end)         as `num subsets NOT proof by board`,
       count(distinct case when su.proof_by_board = 1 then su.id end)         as `num subsets proof by board`,
       count(distinct case when cap.board > 0 then cap.board end)             as `num boards`,
       count(distinct ca.id)                                                  as `num cards`,
       count(distinct cap.id)                                                 as `num card panels`,
       count(distinct cs.id)                                                  as `num card subjects`,
       count(distinct ci.id)                                                  as `num card images`
from projects pr
         inner join components co on pr.id = co.project_id
         inner join subsets su on co.id = su.component_id
         inner join cards ca on su.id = ca.subset_id
         inner join card_panels cap on ca.id = cap.card_id
         inner join card_subjects cs on cap.id = cs.card_panel_id
         inner join card_images ci on cap.id = ci.card_panel_id
where pr.is_test_project = 0
  and pr.production_coordinator = 239
group by pr.code
order by pr.billed_date, pr.code;



select substring(pr.code, 1, 2)                                       as CY,
       count(distinct ci.id)                                          as `num images`,
       count(distinct case when ci.pickup_image != '' then ci.id end) as `num pickup images`
from projects pr
         inner join components co on pr.id = co.project_id
         inner join subsets su on co.id = su.component_id
         inner join cards ca on su.id = ca.subset_id
         inner join card_panels cap on ca.id = cap.card_id
         inner join card_images ci on cap.id = ci.card_panel_id
where pr.is_test_project = 0
  and ci.image_received is not null
group by CY;