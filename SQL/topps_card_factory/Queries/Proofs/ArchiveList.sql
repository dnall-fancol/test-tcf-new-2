select ps.id                                                                AS proof_set_id,
       ps.file_name,
       ps.version,
       ps.date_published,
       ps.date_checked_out,
       ps.date_checked_in,
       u_out.username                                                       AS checked_out_by,
       u_ret.username                                                       AS checked_in_by,
       count(distinct psp.id)                                               AS total_pages,
       count(distinct case when psp.status = 'A' then psp.id end)           AS total_pages_approved,
       count(distinct case when psp.status = 'R' then psp.id end)           AS total_pages_rejected,
       case when ps.robot_round_letter != '' then 'robot' else pst.name end AS proof_set_type,
       group_concat(distinct ar.request separator ', ')                     AS notes,
       pr.code                                                              AS project_code,
       group_concat(distinct co.name separator ', ')                        AS component_name,
       group_concat(distinct su.name separator ', ')                        AS subset_name,
       group_concat(distinct cap.board separator ', ')                      AS board
from projects pr
         inner join components co
                    on pr.id = co.project_id
         inner join subsets su on co.id = su.component_id
         inner join cards ca on su.id = ca.subset_id and ca.active = 1
         inner join card_panels cap on ca.id = cap.card_id
         inner join proof_set_pages psp on cap.id = psp.card_panel_id and psp.is_blank = 0
         inner join proof_sets ps on psp.proof_set_id = ps.id
         inner join proof_set_types pst on ps.proof_set_type = pst.id
         left join proof_set_additional_requests as ar on ps.id = ar.proof_set_id
         left join users u_out on ps.checked_out_by = u_out.id
         left join users u_ret on ps.checked_in_by = u_ret.id
where pr.code = '24TBB2'
  and ps.date_published != '0000-00-00 00:00:00'
group by ps.id
order by ps.date_published;