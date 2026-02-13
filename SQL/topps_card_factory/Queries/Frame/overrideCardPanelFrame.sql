select card_panels.*
from card_panels
         inner join cards on card_panels.card_id = cards.id
         inner join subsets on cards.subset_id = subsets.id
         inner join components on subsets.component_id = components.id
         inner join projects on components.project_id = projects.id
where projects.code = '25TBB2'
  and cards.topps_card_id = '8911';

update card_panels
    inner join cards on card_panels.card_id = cards.id
    inner join subsets on cards.subset_id = subsets.id
    inner join components on subsets.component_id = components.id
    inner join projects on components.project_id = projects.id
set frame_override_front = '_25TBB1_BASE_V_F_CROP3_FRAME.png'
where projects.code = '25TBB2'
  and cards.topps_card_id = '8911';