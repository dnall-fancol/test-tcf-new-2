SELECT DISTINCT TRIM(card_subjects.first_name)                  as first_name,
                TRIM(card_subjects.last_name)                   as last_name,
                CASE
                    WHEN card_subjects.card_title IN ('Solo: A Star Wars Story', 'Han Solo: A Star Wars Story', 'Solo')
                        THEN 'Solo: A Star Wars Story'
                    WHEN card_subjects.card_title IN ('Rogue One: A Star Wars Story', 'Rogue One')
                        THEN 'Rogue One: A Star Wars Story'
                    WHEN card_subjects.card_title IN
                         ('Star Wars Battlefron II', 'Star Wars Battlefront II', 'Battlefront II', 'Star Wars: Battlefront II')
                        THEN 'Star Wars Battlefront II'
                    WHEN card_subjects.card_title IN ('Jedi Fallen Order') THEN 'Jedi Fallen Order'
                    WHEN card_subjects.card_title IN ('Star Wars Resistance', 'Resistance') THEN 'Star Wars Resistance'
                    WHEN card_subjects.card_title IN ('Star Wars: A New Hope', 'A New Hope')
                        THEN 'Star Wars: A New Hope'
                    WHEN card_subjects.card_title IN ('Star Wars: Attack of the Clones', 'Attack of the Clones')
                        THEN 'Star Wars: Attack of the Clones'
                    WHEN card_subjects.card_title IN ('Star Wars: Rebels', 'Rebels', 'Star Wars Rebels')
                        THEN 'Star Wars: Rebels'
                    WHEN card_subjects.card_title IN ('Star Wars: Return of the Jedi', 'Return of the Jedi')
                        THEN 'Star Wars: Return of the Jedi'
                    WHEN card_subjects.card_title IN ('Star Wars: Revenge of the Sith', 'Revenge of the Sith')
                        THEN 'Star Wars: Revenge of the Sith'
                    WHEN card_subjects.card_title IN ('Star Wars: The Bad Batch', 'The Bad Batch')
                        THEN 'Star Wars: The Bad Batch'
                    WHEN card_subjects.card_title IN ('Star Wars: The Clone Wars', 'The Clone Wars', 'Clone Wars')
                        THEN 'Star Wars: The Clone Wars'
                    WHEN card_subjects.card_title IN
                         ('Star Wars: The Empire Strikes Back', 'The Empire Strikes Back', 'Empire Strikes Back')
                        THEN 'Star Wars: The Empire Strikes Back'
                    WHEN card_subjects.card_title IN
                         ('Star Wars: The Force Awakens', 'The Force Awakens', 'Force Awakens')
                        THEN 'Star Wars: The Force Awakens'
                    WHEN card_subjects.card_title IN ('Star Wars: The Last Jedi', 'The Last Jedi')
                        THEN 'Star Wars: The Last Jedi'
                    WHEN card_subjects.card_title IN ('Star Wars: The Phantom Menace', 'The Phantom Menace')
                        THEN 'Star Wars: The Phantom Menace'
                    WHEN card_subjects.card_title IN
                         ('Star Wars: The Rise of Skywalker', 'The Rise of Skywalker', 'Star Wars: Rise of Skywalker')
                        THEN 'Star Wars: The Rise of Skywalker'
                    WHEN card_subjects.card_title IN
                         ('The Mandalorian', '"The Mandalorian, Season 1"', '"The Mandalorian, Season 2"',
                          'The Mandalorian Season 2', 'The Mandalorian Season 1', 'The Mandalorian, Season 1',
                          'The Mandalorian, Season 2') THEN 'The Mandalorian'
                    WHEN card_subjects.card_title IN ('Forces of Destiny') THEN 'Forces of Destiny'
                    WHEN card_subjects.card_title IN ('Star Wars: Droids', 'Driods') THEN 'Star Wars: Droids'
                    WHEN card_subjects.card_title IN ('The Book of Boba Fett', 'Star Wars: The Book of Boba Fett') THEN 'Star Wars: The Book of Boba Fett'
                    WHEN card_subjects.card_title IN ('Obi-Wan Kenobi') THEN 'Obi-Wan Kenobi'
                    WHEN card_subjects.card_title IN ('Andor', 'Star Wars: Andor') THEN 'Star Wars: Andor'
                    WHEN card_subjects.card_title IN ('Star Wars: Ewoks', 'Ewoks') THEN 'Star Wars: Ewoks'
                    WHEN card_subjects.team IN ('Solo: A Star Wars Story', 'Han Solo: A Star Wars Story', 'Solo')
                        THEN 'Solo: A Star Wars Story'
                    WHEN card_subjects.team IN ('Rogue One: A Star Wars Story', 'Rogue One')
                        THEN 'Rogue One: A Star Wars Story'
                    WHEN card_subjects.team IN
                         ('Star Wars Battlefron II', 'Star Wars Battlefront II', 'Battlefront II', 'Star Wars: Battlefront II')
                        THEN 'Star Wars Battlefront II'
                    WHEN card_subjects.team IN ('Jedi Fallen Order') THEN 'Jedi Fallen Order'
                    WHEN card_subjects.team IN ('Star Wars Resistance', 'Resistance') THEN 'Star Wars Resistance'
                    WHEN card_subjects.team IN ('Star Wars: A New Hope', 'A New Hope')
                        THEN 'Star Wars: A New Hope'
                    WHEN card_subjects.team IN ('Star Wars: Attack of the Clones', 'Attack of the Clones')
                        THEN 'Star Wars: Attack of the Clones'
                    WHEN card_subjects.team IN ('Star Wars: Rebels', 'Rebels', 'Star Wars Rebels')
                        THEN 'Star Wars: Rebels'
                    WHEN card_subjects.team IN ('Star Wars: Return of the Jedi', 'Return of the Jedi')
                        THEN 'Star Wars: Return of the Jedi'
                    WHEN card_subjects.team IN ('Star Wars: Revenge of the Sith', 'Revenge of the Sith')
                        THEN 'Star Wars: Revenge of the Sith'
                    WHEN card_subjects.team IN ('Star Wars: The Bad Batch', 'The Bad Batch')
                        THEN 'Star Wars: The Bad Batch'
                    WHEN card_subjects.team IN ('Star Wars: The Clone Wars', 'The Clone Wars', 'Clone Wars')
                        THEN 'Star Wars: The Clone Wars'
                    WHEN card_subjects.team IN
                         ('Star Wars: The Empire Strikes Back', 'The Empire Strikes Back', 'Empire Strikes Back')
                        THEN 'Star Wars: The Empire Strikes Back'
                    WHEN card_subjects.team IN
                         ('Star Wars: The Force Awakens', 'The Force Awakens', 'Force Awakens')
                        THEN 'Star Wars: The Force Awakens'
                    WHEN card_subjects.team IN ('Star Wars: The Last Jedi', 'The Last Jedi')
                        THEN 'Star Wars: The Last Jedi'
                    WHEN card_subjects.team IN ('Star Wars: The Phantom Menace', 'The Phantom Menace')
                        THEN 'Star Wars: The Phantom Menace'
                    WHEN card_subjects.team IN
                         ('Star Wars: The Rise of Skywalker', 'The Rise of Skywalker', 'Star Wars: Rise of Skywalker')
                        THEN 'Star Wars: The Rise of Skywalker'
                    WHEN card_subjects.team IN
                         ('The Mandalorian', '"The Mandalorian, Season 1"', '"The Mandalorian, Season 2"',
                          'The Mandalorian Season 2', 'The Mandalorian Season 1', 'The Mandalorian, Season 1',
                          'The Mandalorian, Season 2') THEN 'The Mandalorian'
                    WHEN card_subjects.team IN ('Forces of Destiny') THEN 'Forces of Destiny'
                    WHEN card_subjects.team IN ('Star Wars: Droids', 'Driods') THEN 'Star Wars: Droids'
                    WHEN card_subjects.team IN ('The Book of Boba Fett', 'Star Wars: The Book of Boba Fett') THEN 'Star Wars: The Book of Boba Fett'
                    WHEN card_subjects.team IN ('Obi-Wan Kenobi') THEN 'Obi-Wan Kenobi'
                    WHEN card_subjects.team IN ('Andor', 'Star Wars: Andor') THEN 'Star Wars: Andor'
                    WHEN card_subjects.team IN ('Star Wars: Ewoks', 'Ewoks') THEN 'Star Wars: Ewoks'
                    WHEN card_subjects.position IN ('Solo: A Star Wars Story', 'Han Solo: A Star Wars Story', 'Solo')
                        THEN 'Solo: A Star Wars Story'
                    WHEN card_subjects.position IN ('Rogue One: A Star Wars Story', 'Rogue One')
                        THEN 'Rogue One: A Star Wars Story'
                    WHEN card_subjects.position IN
                         ('Star Wars Battlefron II', 'Star Wars Battlefront II', 'Battlefront II', 'Star Wars: Battlefront II')
                        THEN 'Star Wars Battlefront II'
                    WHEN card_subjects.position IN ('Jedi Fallen Order') THEN 'Jedi Fallen Order'
                    WHEN card_subjects.position IN ('Star Wars Resistance', 'Resistance') THEN 'Star Wars Resistance'
                    WHEN card_subjects.position IN ('Star Wars: A New Hope', 'A New Hope')
                        THEN 'Star Wars: A New Hope'
                    WHEN card_subjects.position IN ('Star Wars: Attack of the Clones', 'Attack of the Clones')
                        THEN 'Star Wars: Attack of the Clones'
                    WHEN card_subjects.position IN ('Star Wars: Rebels', 'Rebels', 'Star Wars Rebels')
                        THEN 'Star Wars: Rebels'
                    WHEN card_subjects.position IN ('Star Wars: Return of the Jedi', 'Return of the Jedi')
                        THEN 'Star Wars: Return of the Jedi'
                    WHEN card_subjects.position IN ('Star Wars: Revenge of the Sith', 'Revenge of the Sith')
                        THEN 'Star Wars: Revenge of the Sith'
                    WHEN card_subjects.position IN ('Star Wars: The Bad Batch', 'The Bad Batch')
                        THEN 'Star Wars: The Bad Batch'
                    WHEN card_subjects.position IN ('Star Wars: The Clone Wars', 'The Clone Wars', 'Clone Wars')
                        THEN 'Star Wars: The Clone Wars'
                    WHEN card_subjects.position IN
                         ('Star Wars: The Empire Strikes Back', 'The Empire Strikes Back', 'Empire Strikes Back')
                        THEN 'Star Wars: The Empire Strikes Back'
                    WHEN card_subjects.position IN
                         ('Star Wars: The Force Awakens', 'The Force Awakens', 'Force Awakens')
                        THEN 'Star Wars: The Force Awakens'
                    WHEN card_subjects.position IN ('Star Wars: The Last Jedi', 'The Last Jedi')
                        THEN 'Star Wars: The Last Jedi'
                    WHEN card_subjects.position IN ('Star Wars: The Phantom Menace', 'The Phantom Menace')
                        THEN 'Star Wars: The Phantom Menace'
                    WHEN card_subjects.position IN
                         ('Star Wars: The Rise of Skywalker', 'The Rise of Skywalker', 'Star Wars: Rise of Skywalker')
                        THEN 'Star Wars: The Rise of Skywalker'
                    WHEN card_subjects.position IN
                         ('The Mandalorian', '"The Mandalorian, Season 1"', '"The Mandalorian, Season 2"',
                          'The Mandalorian Season 2', 'The Mandalorian Season 1', 'The Mandalorian, Season 1',
                          'The Mandalorian, Season 2') THEN 'The Mandalorian'
                    WHEN card_subjects.position IN ('Forces of Destiny') THEN 'Forces of Destiny'
                    WHEN card_subjects.position IN ('Star Wars: Droids', 'Driods') THEN 'Star Wars: Droids'
                    WHEN card_subjects.position IN ('The Book of Boba Fett', 'Star Wars: The Book of Boba Fett') THEN 'Star Wars: The Book of Boba Fett'
                    WHEN card_subjects.position IN ('Obi-Wan Kenobi') THEN 'Obi-Wan Kenobi'
                    WHEN card_subjects.position IN ('Andor', 'Star Wars: Andor') THEN 'Star Wars: Andor'
                    WHEN card_subjects.position IN ('Star Wars: Ewoks', 'Ewoks') THEN 'Star Wars: Ewoks'
                    END                                         AS movie_tv_game_name,
                CASE
                    WHEN subset_variables.source_field IS NOT NULL
                        THEN TRIM(card_subjects.card_title) END AS character_name
FROM card_subjects
         INNER JOIN card_panels
                    ON card_panels.id = card_subjects.card_panel_id
         INNER JOIN cards ON cards.id = card_panels.card_id
         INNER JOIN subsets ON subsets.id = cards.subset_id
         INNER JOIN components ON components.id = subsets.component_id
         INNER JOIN projects ON projects.id = components.project_id
         INNER JOIN project_categories ON projects.project_category_id = project_categories.id
         INNER JOIN subset_panels ON card_panels.subset_panel_id = subset_panels.id
         LEFT JOIN subset_variables
                   ON subset_variables.subset_panel_id = subset_panels.id
                       AND subset_variables.source_table = 'card_subjects'
                       AND subset_variables.source_field = 'card_title'
                       AND (subset_variables.name LIKE '%name%' OR subset_variables.name LIKE '%character%' OR
                            subset_variables.name LIKE '%as%')
WHERE cards.active
  AND projects.active
  AND card_subjects.alternate = ''
  AND (project_categories.name = 'Star Wars'
    OR SUBSTRING(projects.code
           , 3
           , 2) = 'SW')
  AND projects.is_test_project = 0
  AND (TRIM(card_subjects.first_name) <> ''
    OR TRIM(card_subjects.last_name) <> '')
ORDER BY card_subjects.first_name, card_subjects.last_name, movie_tv_game_name, character_name;



SELECT TRIM(card_subjects.card_title)                                   as card_title,
       TRIM(card_subjects.team)                                         as team,
       TRIM(card_subjects.position)                                     as position
FROM card_subjects
         INNER JOIN card_panels ON card_panels.id = card_subjects.card_panel_id
         INNER JOIN cards ON cards.id = card_panels.card_id
         INNER JOIN subsets ON subsets.id = cards.subset_id
         INNER JOIN components ON components.id = subsets.component_id
         INNER JOIN projects ON projects.id = components.project_id
         INNER JOIN project_categories ON projects.project_category_id = project_categories.id
WHERE cards.active
  AND projects.active
  AND card_subjects.inactive = ''
  AND card_subjects.alternate = ''
  AND (project_categories.name = 'Star Wars' OR SUBSTRING(projects.code, 3, 2) = 'SW')
  AND (TRIM(card_subjects.card_title) != '' OR TRIM(card_subjects.team) != '' OR TRIM(card_subjects.position) != '')
ORDER BY card_subjects.id DESC;