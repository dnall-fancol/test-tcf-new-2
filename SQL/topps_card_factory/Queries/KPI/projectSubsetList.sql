select pr.id                                as project_id,
       pr.code                              as project_code,
       pr.name                              as project_name,
       pr.coa_code                          as project_coa_code,
       co.id                                as component_id,
       co.name                              as component_name,
       su.id                                as subset_id,
       su.name                              as subset_name,
       su.num_cards_expected                as num_cards_expected_project_admin,
       pr.dt_updated                        as project_updated_at,
       co.dt_updated                        as component_updated_at,
       su.dt_updated                        as subset_updated_at,
       greatest(pr.dt_updated,
                co.dt_updated,
                su.dt_updated)              as updated_at,
       users_pc.username                    as production_coordinator,
       ss.front_images_expected,
       ss.back_images_expected,
       ss.front_pickups,
       ss.back_pickups,
       ss.schedule_imagesSent               as 'Images Supplied',
       ss.schedule_getSubsetVariablesStatus as 'Text Content Supplied',
       ss.schedule_getSubjectListStatus     as 'Subject List Upload',
       ss.schedule_getFilesToPrinter        as 'Files to Printer',
       ss.schedule_getReturnedStatusR2      as 'R2 Returned',
       ss.schedule_getProofStatusR2         as 'R2 Proofs',
       ss.schedule_getReturnedStatusR1      as 'R1 Returned',
       ss.schedule_getProofStatusR1         as 'R1 Proofs',
       ss.schedule_getLicensorStatus        as 'Licensor Proofs',
       ss.schedule_getImposedStatusR1       as 'Imposed R1 Published'
from projects pr
         inner join components co on pr.id = co.project_id
         inner join subsets su on co.id = su.component_id
         left join users users_pc on pr.production_coordinator = users_pc.id
         left join subset_status ss on su.id = ss.subset_id
where pr.active = 1
  and pr.shipped_product = 0;