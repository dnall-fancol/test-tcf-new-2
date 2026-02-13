SELECT TRIM(card_subjects.first_name)                                   as first_name,
       TRIM(card_subjects.last_name)                                    as last_name,
       TRIM(card_subjects.team)                                         as team,
       TRIM(card_subjects.position)                                     as position,
       TRIM(card_subjects.legal)                                        as legal,
       CONCAT(card_subjects.first_name, card_subjects.last_name)           name_concat,
       GROUP_CONCAT(CONCAT(projects.code, '-', cards.topps_card_id, '-', subset_panels.panel_code, '-',
                           card_subjects.subject_number) SEPARATOR ',') as proj_card_pan_subnum
FROM card_subjects
         INNER JOIN card_panels ON card_panels.id = card_subjects.card_panel_id
         INNER JOIN cards ON cards.id = card_panels.card_id
         INNER JOIN subsets ON subsets.id = cards.subset_id
         INNER JOIN components ON components.id = subsets.component_id
         INNER JOIN projects ON projects.id = components.project_id
         INNER JOIN project_categories ON projects.project_category_id = project_categories.id
         INNER JOIN subset_panels ON card_panels.subset_panel_id = subset_panels.id
WHERE cards.active
  AND projects.active
  AND card_subjects.inactive = ''
  AND card_subjects.alternate = ''
  AND (project_categories.name = 'MLS' OR projects.name LIKE '%MLS%' OR projects.name LIKE '%Major League Soccer%')
  AND (TRIM(card_subjects.first_name) <> '' OR TRIM(card_subjects.last_name) <> '')
GROUP BY card_subjects.first_name, card_subjects.last_name, card_subjects.team, card_subjects.position,
         card_subjects.legal
ORDER BY card_subjects.first_name, card_subjects.last_name, card_subjects.team, card_subjects.position,
         card_subjects.legal