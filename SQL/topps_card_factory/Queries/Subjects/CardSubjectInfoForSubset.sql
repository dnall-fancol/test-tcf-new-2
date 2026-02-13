SELECT projects.code                  as                         project_code,
       cards.topps_card_id,
       subset_panels.panel_code,
       card_subjects.subject_number,
       card_subjects.plate_number,
       card_subjects.auto_type_id,
       card_subjects.relic_type_id,
       TRIM(card_subjects.inscription_detail),
       TRIM(card_subjects.first_name) as                         first_name,
       TRIM(card_subjects.last_name)  as                         last_name,
       TRIM(card_subjects.team)       as                         team,
       TRIM(card_subjects.position)   as                         position,
       TRIM(card_subjects.legal)      as                         legal,
       CONCAT(card_subjects.first_name, card_subjects.last_name) name_concat,
       card_subjects.box_image,
       card_subjects.id               AS                         card_subject_id
FROM card_subjects
         INNER JOIN card_panels ON card_panels.id = card_subjects.card_panel_id
         INNER JOIN cards ON cards.id = card_panels.card_id
         INNER JOIN subsets ON subsets.id = cards.subset_id
         INNER JOIN components ON components.id = subsets.component_id
         INNER JOIN projects ON projects.id = components.project_id
         INNER JOIN project_categories ON projects.project_category_id = project_categories.id
         INNER JOIN subset_panels ON card_panels.subset_panel_id = subset_panels.id
WHERE projects.code = '99ZZZZ'
  and subsets.name IN ('Single Subject Simple');

SELECT card_subjects.*
FROM card_subjects
         INNER JOIN card_panels ON card_panels.id = card_subjects.card_panel_id
         INNER JOIN cards ON cards.id = card_panels.card_id
         INNER JOIN subsets ON subsets.id = cards.subset_id
         INNER JOIN components ON components.id = subsets.component_id
         INNER JOIN projects ON projects.id = components.project_id
         INNER JOIN project_categories ON projects.project_category_id = project_categories.id
         INNER JOIN subset_panels ON card_panels.subset_panel_id = subset_panels.id
WHERE projects.code = '24CFBL'
  and subsets.name IN ('DUAL AUTOGRAPHS', 'FUTURE STARS AUTOGRAPHS')
  and card_subjects.plate_number > 1;

SELECT card_subjects.*
FROM card_subjects
         INNER JOIN card_panels ON card_panels.id = card_subjects.card_panel_id
         INNER JOIN cards ON cards.id = card_panels.card_id
         INNER JOIN subsets ON subsets.id = cards.subset_id
         INNER JOIN components ON components.id = subsets.component_id
         INNER JOIN projects ON projects.id = components.project_id
         INNER JOIN project_categories ON projects.project_category_id = project_categories.id
         INNER JOIN subset_panels ON card_panels.subset_panel_id = subset_panels.id
WHERE projects.code = '24CFBL'
  and subsets.name = 'DUAL AUTOGRAPHS'
  and card_subjects.plate_number = 2;

SELECT card_subjects.id               AS                         card_subject_id,
       projects.code                  as                         project_code,
       cards.topps_card_id,
       subset_panels.panel_code,
       card_subjects.subject_number,
       card_subjects.plate_number,
       card_subjects.auto_type_id,
       card_subjects.relic_type_id,
       TRIM(card_subjects.inscription_detail),
       TRIM(card_subjects.first_name) as                         first_name,
       TRIM(card_subjects.last_name)  as                         last_name,
       TRIM(card_subjects.team)       as                         team,
       TRIM(card_subjects.position)   as                         position,
       TRIM(card_subjects.legal)      as                         legal,
       CONCAT(card_subjects.first_name, card_subjects.last_name) name_concat,
       card_subjects.box_image
FROM card_subjects
         INNER JOIN card_panels ON card_panels.id = card_subjects.card_panel_id
         INNER JOIN cards ON cards.id = card_panels.card_id
         INNER JOIN subsets ON subsets.id = cards.subset_id
         INNER JOIN components ON components.id = subsets.component_id
         INNER JOIN projects ON projects.id = components.project_id
         INNER JOIN project_categories ON projects.project_category_id = project_categories.id
         INNER JOIN subset_panels ON card_panels.subset_panel_id = subset_panels.id
WHERE projects.code = '25TSBB'
  and subsets.name IN ('STERLING SETS AUTOGRAPHED BOOK CARDS')
  and subset_panels.panel_code = 'C'
  and card_subjects.subject_number > 2;