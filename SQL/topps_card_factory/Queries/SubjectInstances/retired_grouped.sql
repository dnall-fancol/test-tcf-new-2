/*
 I am looking for a list of all the retired stars and number of components
 we have or plan to use in 2024 and 2025 BASEBALL products.
Would need list of First Name, Last Name, Team, Subset, and Legal
 (not rookie, prospect, or veteran).
 Would prefer these grouped also by product release year
 (Product code that starts 24 and then product code that starts with 25).
 */
select distinct left(pr.code, 2)    as CY,
                TRIM(cs.first_name) as first_name,
                TRIM(cs.last_name)  as last_name,
                TRIM(cs.team)       as team,
                TRIM(cs.legal)      as legal,
                pr.code             as project_code,
                co.name             as component_name,
                su.name             as subset_name
from projects pr
         inner join components co on pr.id = co.project_id
         inner join subsets su on co.id = su.component_id
         inner join cards ca on su.id = ca.subset_id and ca.active = 1
         inner join card_panels cap on ca.id = cap.card_id
         inner join card_subjects cs
                    on cap.id = cs.card_panel_id
                        and cs.inactive = ''
                        AND cs.alternate = ''
                        AND cs.legal = 'Retired'
                        AND TRIM(CONCAT(cs.first_name, ' ', cs.last_name)) <> ''
WHERE pr.project_category_id in (1, 30)
  AND (pr.code LIKE '24%' or pr.code LIKE '25%')
ORDER BY CY,
         first_name,
         last_name,
         team,
         legal,
         project_code,
         component_name,
         subset_name;


/*
 I am looking for a list of all the retired stars and number of components
 we have or plan to use in 2024 and 2025 BASEBALL products.
Would need list of First Name, Last Name, Team, Subset, and Legal
 (not rookie, prospect, or veteran).
 Would prefer these grouped also by product release year
 (Product code that starts 24 and then product code that starts with 25).
 */
select left(pr.code, 2)                                     as CY,
       TRIM(cs.first_name)                                  as first_name,
       TRIM(cs.last_name)                                   as last_name,
       TRIM(cs.team)                                        as team,
       TRIM(cs.legal)                                       as legal,
       group_concat(su.name order by su.name separator ',') as subset_name
from projects pr
         inner join components co on pr.id = co.project_id
         inner join subsets su on co.id = su.component_id
         inner join cards ca on su.id = ca.subset_id and ca.active = 1
         inner join card_panels cap on ca.id = cap.card_id
         inner join card_subjects cs
                    on cap.id = cs.card_panel_id
                        and cs.inactive = ''
                        AND cs.alternate = ''
                        AND cs.legal = 'Retired'
                        AND TRIM(CONCAT(cs.first_name, ' ', cs.last_name)) <> ''
WHERE pr.project_category_id in (1, 30)
  AND (pr.code LIKE '24%' or pr.code LIKE '25%')
group BY CY,
         first_name,
         last_name,
         team,
         legal
ORDER BY CY,
         first_name,
         last_name,
         team,
         legal;