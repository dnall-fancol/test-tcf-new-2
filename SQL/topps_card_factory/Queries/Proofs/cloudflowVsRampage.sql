select substr(ps.file_name, 1, 6)                                                             as project_code,
       case when substr(ps.file_path, 1, 12) = 'cloudflow://' then 'CLOUD' else 'RAMPAGE' end as composition_system,
       ps.file_name
from proof_sets ps
where date_published >= '2025-04-24 00:00:00'
  and ps.robot_round_letter = ''
  and ps.licensor_num = 0
  and ps.imposition_id = 0
order by project_code, composition_system, ps.file_name;

select substr(ps.file_name, 1, 6)                                                             as project_code,
       case when substr(ps.file_path, 1, 12) = 'cloudflow://' then 'CLOUD' else 'RAMPAGE' end as composition_system,
       count(distinct ps.id)                                                                  as num_proof_sets
from proof_sets ps
where date_published >= '2025-04-24 00:00:00'
  and ps.robot_round_letter = ''
  and ps.licensor_num = 0
  and ps.imposition_id = 0
group by project_code, composition_system
order by project_code, composition_system;

select substr(ps.file_name, 1, 6)             as project_code,
       count(distinct case
                          when substr(ps.file_path, 1, 12) = 'cloudflow://' then 'CLOUD'
                          else 'RAMPAGE' end) as num_comp_systems
from proof_sets ps
where date_published >= '2025-04-24 00:00:00'
  and ps.robot_round_letter = ''
  and ps.licensor_num = 0
  and ps.imposition_id = 0
group by project_code
having count(distinct case
                          when substr(ps.file_path, 1, 12) = 'cloudflow://' then 'CLOUD'
                          else 'RAMPAGE' end) > 1
order by project_code;