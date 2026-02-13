select log.id            as log_id,
       log.proof_set_id,
       u_by.username     as user_by,
       u_to.username     as user_to,
       log.time_assigned as updated_at
from proof_assignment_log log
         left join users u_by on u_by.id = log.assigned_by
         left join users u_to on u_to.id = log.assigned_to
where log.time_assigned >= date_sub(now(), interval 1 month);

select log.id            as log_id,
       log.proof_set_id,
       u_by.username     as user_by,
       u_to.username     as user_to,
       log.time_assigned as updated_at
from proof_assignment_log log
         left join users u_by on u_by.id = log.assigned_by
         left join users u_to on u_to.id = log.assigned_to;

select count(*)
from proof_assignment_log log
         left join users u_by on u_by.id = log.assigned_by
         left join users u_to on u_to.id = log.assigned_to
where log.time_assigned >= date_sub(now(), interval 1 month);

select log.id        as log_id,
       u_by.username as user_by,
       u_to.username as user_to,
       log.proof_set_id,
       log.time_assigned
from proof_assignment_log log
         left join users u_by on u_by.id = log.assigned_by
         left join users u_to on u_to.id = log.assigned_to
where log.time_assigned >= '2025-07-20 00:00:00';