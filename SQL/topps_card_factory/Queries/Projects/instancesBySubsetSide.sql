select pr.code                 as `pr code`,
       s.name                  as `subset name`,
       psp.card_panel_side     as `side`,
       count(distinct psp.id)  as `num proof pages`,
       count(distinct pspa.id) as `num annotations`,
       u_ed.username           as `pr sl editor`
from projects pr
         inner join proof_set_pages psp on pr.code = psp.project_code and psp.is_blank = 0
         left join proof_set_page_annotations pspa on psp.id = pspa.proof_set_page_id and pspa.is_stetted = 0
         inner join proof_sets ps on psp.proof_set_id = ps.id and ps.date_published != '0000-00-00 00:00:00'
         inner join proof_set_types pst on ps.proof_set_type = pst.id AND pst.name in ('board', 'subset')
         inner join card_panels cp on psp.card_panel_id = cp.id
         inner join cards ca on cp.card_id = ca.id
         inner join subsets s on ca.subset_id = s.id
         left join users u_ed on u_ed.id = pr.subject_list_editor
where pr.is_test_project = 0
  and pr.code like '24%'
group by pr.code, s.name, psp.card_panel_side
order by pr.code, s.name, psp.card_panel_side;