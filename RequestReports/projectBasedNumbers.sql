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