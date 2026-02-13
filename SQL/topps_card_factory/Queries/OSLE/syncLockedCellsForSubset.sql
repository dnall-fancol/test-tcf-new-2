UPDATE osle_history
    INNER JOIN card_subjects ON card_subjects.id = osle_history.subject_id
    INNER JOIN card_panels ON card_panels.id = card_subjects.card_panel_id
    INNER JOIN cards ON cards.id = card_panels.card_id
    INNER JOIN subsets ON subsets.id = cards.subset_id
    INNER JOIN components ON components.id = subsets.component_id
    INNER JOIN projects ON projects.id = components.project_id
SET sync_date = NOW(),
    note      = concat(note, ' | ', 'KR OVERRIDE')
WHERE osle_history.sync_date IS NULL
  AND projects.code = '25WUCC'
  AND subsets.name = 'INSIDE LOOK'
  and osle_history.column_name = 'position';

UPDATE osle_history
    INNER JOIN card_subjects ON card_subjects.id = osle_history.subject_id
    INNER JOIN card_panels ON card_panels.id = card_subjects.card_panel_id
    INNER JOIN cards ON cards.id = card_panels.card_id
    INNER JOIN subsets ON subsets.id = cards.subset_id
    INNER JOIN components ON components.id = subsets.component_id
    INNER JOIN projects ON projects.id = components.project_id
SET sync_date = NOW(),
    note      = concat(note, ' | ', 'KR OVERRIDE')
WHERE osle_history.sync_date IS NULL
  AND projects.code = '25RUCC'
  AND subsets.name = 'REVERENCE LEGEND QUAD RELIC CARDS';

UPDATE osle_history
    INNER JOIN card_subjects ON card_subjects.id = osle_history.subject_id
    INNER JOIN card_panels ON card_panels.id = card_subjects.card_panel_id
    INNER JOIN cards ON cards.id = card_panels.card_id
    INNER JOIN subsets ON subsets.id = cards.subset_id
    INNER JOIN components ON components.id = subsets.component_id
    INNER JOIN projects ON projects.id = components.project_id
SET sync_date = NOW(),
    note      = concat(note, ' | ', 'KR OVERRIDE')
WHERE osle_history.sync_date IS NULL
  AND projects.code = '25TIBK'
  AND subsets.name = 'AUTOGRAPH CARDS';

UPDATE osle_history
    INNER JOIN card_subjects ON card_subjects.id = osle_history.subject_id
    INNER JOIN card_panels ON card_panels.id = card_subjects.card_panel_id
    INNER JOIN cards ON cards.id = card_panels.card_id
    INNER JOIN subsets ON subsets.id = cards.subset_id
    INNER JOIN components ON components.id = subsets.component_id
    INNER JOIN projects ON projects.id = components.project_id
SET sync_date = NOW(),
    note      = concat(note, ' | ', 'KR OVERRIDE')
WHERE osle_history.sync_date IS NULL
  AND projects.code = '24CRFB'
  AND osle_history.column_name LIKE 'rex_var_4';

UPDATE osle_history
    INNER JOIN card_subjects ON card_subjects.id = osle_history.subject_id
    INNER JOIN card_panels ON card_panels.id = card_subjects.card_panel_id
    INNER JOIN cards ON cards.id = card_panels.card_id
    INNER JOIN subsets ON subsets.id = cards.subset_id
    INNER JOIN components ON components.id = subsets.component_id
    INNER JOIN projects ON projects.id = components.project_id
SET sync_date = NOW(),
    note      = concat(note, ' | ', 'KR OVERRIDE')
WHERE osle_history.sync_date IS NULL
  AND projects.code = '24RANK'
  AND osle_history.column_name != 'orientation';