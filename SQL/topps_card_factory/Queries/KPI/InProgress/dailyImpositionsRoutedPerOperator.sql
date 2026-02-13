select date(ps.date_published) as date_proof_published,
       u_created_by.username,
       count(distinct ps.id)   as num_proofs_published
from proof_sets ps
         left join users u_created_by on ps.checked_out_by = u_created_by.id
where ps.imposition_id != 0
  and ps.date_published != '0000-00-00 00:00:00'
group by date(ps.date_published), u_created_by.username
order by date(ps.date_published) desc, u_created_by.username
limit 1000;

select date(ps.imposition_shipped_date) as date_proof_shipped,
       u_created_by.username,
       count(distinct ps.id)            as num_proofs_shipped
from proof_sets ps
         left join users u_created_by on ps.imposition_shipped_by = u_created_by.id
where ps.imposition_id != 0
  and ps.date_published != '0000-00-00 00:00:00'
  and ps.imposition_shipped = 1
group by date(ps.imposition_shipped_date), u_created_by.username
order by date(ps.imposition_shipped_date) desc, u_created_by.username
limit 1000;