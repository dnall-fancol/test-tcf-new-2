select ps.file_name, pal.time_assigned, u_from.username from_user, u_to.username to_user
from proof_sets ps
         inner join proof_assignment_log pal on ps.id = pal.proof_set_id
         left join users u_from on pal.assigned_by = u_from.id
         left join users u_to on pal.assigned_to = u_to.id
where (pal.proof_set_id = 277159 or pal.proof_set_id = 277462)
order by ps.file_name, pal.time_assigned;