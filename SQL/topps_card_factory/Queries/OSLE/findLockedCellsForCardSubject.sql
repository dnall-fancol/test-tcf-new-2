SELECT osle_history.*
FROM osle_history
INNER JOIN card_subjects ON card_subjects.id = osle_history.subject_id
INNER JOIN card_panels ON card_panels.id = card_subjects.card_panel_id
INNER JOIN cards ON cards.id = card_panels.card_id
INNER JOIN subsets ON subsets.id = cards.subset_id
INNER JOIN components ON components.id = subsets.component_id
INNER JOIN projects ON projects.id = components.project_id
WHERE
    osle_history.sync_date IS NULL
    AND card_subjects.id = 725867