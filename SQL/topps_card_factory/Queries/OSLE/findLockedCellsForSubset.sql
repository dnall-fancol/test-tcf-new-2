SELECT osle_history.*
FROM osle_history
         INNER JOIN card_subjects ON card_subjects.id = osle_history.subject_id
         INNER JOIN card_panels ON card_panels.id = card_subjects.card_panel_id
         INNER JOIN cards ON cards.id = card_panels.card_id
         INNER JOIN subsets ON subsets.id = cards.subset_id
         INNER JOIN components ON components.id = subsets.component_id
         INNER JOIN projects ON projects.id = components.project_id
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
  AND projects.code = '25UOCP'
  AND subsets.name = 'JADE DIAMOND AUTOGRAPH RELIC CARD LEGENDS';

SELECT osle_history.*
FROM osle_history
         INNER JOIN card_subjects ON card_subjects.id = osle_history.subject_id
         INNER JOIN card_panels ON card_panels.id = card_subjects.card_panel_id
         INNER JOIN cards ON cards.id = card_panels.card_id
         INNER JOIN subsets ON subsets.id = cards.subset_id
         INNER JOIN components ON components.id = subsets.component_id
         INNER JOIN projects ON projects.id = components.project_id
WHERE projects.code = '24LIDS'
  AND subsets.name = '1996 AUTOGRAPH CARDS'
  AND osle_history.column_name LIKE 'pickup_image_front';

SELECT osle_history.*
FROM osle_history
         INNER JOIN card_subjects ON card_subjects.id = osle_history.subject_id
         INNER JOIN card_panels ON card_panels.id = card_subjects.card_panel_id
         INNER JOIN cards ON cards.id = card_panels.card_id
         INNER JOIN subsets ON subsets.id = cards.subset_id
         INNER JOIN components ON components.id = subsets.component_id
         INNER JOIN projects ON projects.id = components.project_id
WHERE osle_history.sync_date IS NULL
  AND projects.code = '24CRFB'
  AND osle_history.column_name LIKE 'rex_var_4';



SELECT projects.code as project_code,
       subsets.name  as subset_name,
       cards.topps_card_id,
       osle_history_non_sl.column_name,
       osle_history_non_sl.old_value,
       osle_history_non_sl.new_value,
       users.username,
       osle_history_non_sl.dt_inserted
FROM osle_history_non_sl
         INNER JOIN card_panels ON card_panels.id = osle_history_non_sl.card_panel_id
         INNER JOIN cards ON cards.id = card_panels.card_id
         INNER JOIN subsets ON subsets.id = cards.subset_id
         INNER JOIN components ON components.id = subsets.component_id
         INNER JOIN projects ON projects.id = components.project_id
         inner join users on osle_history_non_sl.user_id = users.id
where projects.code = '25TBB1';


SELECT osle_history.*
FROM osle_history
         INNER JOIN card_subjects ON card_subjects.id = osle_history.subject_id
         INNER JOIN card_panels ON card_panels.id = card_subjects.card_panel_id
         INNER JOIN cards ON cards.id = card_panels.card_id
         INNER JOIN subsets ON subsets.id = cards.subset_id
         INNER JOIN components ON components.id = subsets.component_id
         INNER JOIN projects ON projects.id = components.project_id
WHERE osle_history.sync_date IS NULL
  AND projects.code = '24RANK'
  AND osle_history.column_name != 'orientation';

SELECT osle_history.*
FROM osle_history
         INNER JOIN card_subjects ON card_subjects.id = osle_history.subject_id
         INNER JOIN card_panels ON card_panels.id = card_subjects.card_panel_id
         INNER JOIN cards ON cards.id = card_panels.card_id
         INNER JOIN subsets ON subsets.id = cards.subset_id
         INNER JOIN components ON components.id = subsets.component_id
         INNER JOIN projects ON projects.id = components.project_id
WHERE projects.code = '25ICON'
  and sync_date is null;