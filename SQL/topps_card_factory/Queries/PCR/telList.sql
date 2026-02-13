SELECT proj.code                           as project_code,
       pcr_r.id                            as pcr_id,
       pcr_st.name                         AS status,
       pcr_ct.name                         AS change_type,
       pcr_pri.name                        AS priority,
       pcr_r.created_at                    as submitted,
       u_created_by.username               as created_by,
       pcr_r.due_on,
       GROUP_concat(DISTINCT pcr_ct.name)  AS change_types,
       pcr_r.status_last_updated_at        AS status_updated,
       pcr_r.urgent,
       pcr_r.financial,
       pcr_r.bom_approval_status,
       pcr_r.other_change_type_description,
       pcr_r.change_requested,
       pcr_r.business_case_for_change,
       group_concat(distinct pcr_sub.name) as components
FROM `pcr_requests` AS `pcr_r`
         INNER JOIN `pcr_statuses` AS `pcr_st` ON pcr_r.status_id = pcr_st.id
         INNER JOIN `pcr_priorities` AS `pcr_pri` ON pcr_r.priority_id = pcr_pri.id
         INNER JOIN `projects` AS `proj` ON pcr_r.project_id = proj.id
         INNER JOIN project_divisions
                    on proj.project_division_id = project_divisions.id and project_divisions.name = 'TEL'
         LEFT JOIN `pcr_subsets` AS `pcr_sub` ON pcr_r.id = pcr_sub.request_id
         LEFT JOIN `pcr_request_change_types` AS `pcr_req_ct` ON pcr_r.id = pcr_req_ct.pcr_request_id
         LEFT JOIN `pcr_change_types` AS `pcr_ct` ON pcr_req_ct.pcr_change_type_id = pcr_ct.id
         LEFT JOIN users AS u_created_by ON pcr_r.created_by_user_id = u_created_by.id
where pcr_r.created_at >= '2024-01-01 00:00:00'
GROUP BY `pcr_r`.`id`
ORDER BY `pcr_r`.`id` desc;