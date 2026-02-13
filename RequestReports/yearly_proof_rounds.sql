select year(ps.date_published) as `year of proof`,
       pd.name                 as division,
       pst.name                as `proof set type`,
       ps.version              as `proof round`,
       count(distinct ps.id)   as `num proofs`,
       count(distinct psp.id)  as `num proof pages`
from projects pr
         left join project_divisions pd on pr.project_division_id = pd.id
         inner join proof_set_pages psp on pr.code = psp.project_code and psp.is_blank = 0
         inner join proof_sets ps on psp.proof_set_id = ps.id and ps.date_published != '0000-00-00 00:00:00'
         left join proof_set_types pst on ps.proof_set_type = pst.id
where pr.is_test_project = 0
group by `year of proof`, division, `proof set type`, ps.version;