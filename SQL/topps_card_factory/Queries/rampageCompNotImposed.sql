select pr.code as project_code, su.name
from projects pr
         inner join components co on pr.id = co.project_id
         inner join subsets su
                    on co.id = su.component_id
                        and su.name not like 'zzz%'
                        and su.name != 'packaging'
                        and su.name != 'sell sheet'
         inner join subset_status ss
                    on su.id = ss.subset_id
                        and ss.dash_total_imposed = 0
                        and ss.dash_total_card_panel_sides > 0
                        and ss.all_dnc = 0
where pr.active = 1
  and pr.shipped_product = 0
  and pr.is_test_project = 0
  and pr.code not in ('22FAKE')
  and pr.code not like 'T%'
  and pr.composition_system = 'RAMPAGE';