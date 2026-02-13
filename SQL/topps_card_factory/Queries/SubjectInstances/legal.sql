SELECT DISTINCT TRIM(card_subjects.first_name) as first_name,
                TRIM(card_subjects.last_name)  as last_name,
                TRIM(card_subjects.legal)      as legal
FROM card_subjects
         INNER JOIN card_panels ON card_panels.id = card_subjects.card_panel_id
         INNER JOIN cards ON cards.id = card_panels.card_id
         INNER JOIN subsets ON subsets.id = cards.subset_id
         INNER JOIN components ON components.id = subsets.component_id
         INNER JOIN projects ON projects.id = components.project_id
WHERE cards.active
  AND card_subjects.inactive = ''
  AND card_subjects.alternate = ''
  AND projects.project_category_id = 1
  AND projects.code LIKE '22%'
  AND CONCAT(TRIM(card_subjects.first_name), ' ', TRIM(card_subjects.last_name)) <> ''
ORDER BY card_subjects.first_name, card_subjects.last_name, card_subjects.legal;