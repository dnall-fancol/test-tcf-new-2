delete subset_panels
from subset_panels
         inner join subsets on subset_panels.subset_id = subsets.id
         inner join components on subsets.component_id = components.id
         inner join projects on components.project_id = projects.id
where projects.code = '24TTTB'
  and (subsets.name = 'TRIPLE THREADS AUTOGRAPH DECA RELIC BOOK CARDS')
  and (subset_panels.panel_code = 'D' or subset_panels.panel_code = 'E');

delete card_panels
from card_panels
         inner join subset_panels on card_panels.subset_panel_id = subset_panels.id
         inner join subsets on subset_panels.subset_id = subsets.id
         inner join components on subsets.component_id = components.id
         inner join projects on components.project_id = projects.id
where projects.code = '24TTTB'
  and (subsets.name = 'TRIPLE THREADS AUTOGRAPH DECA RELIC BOOK CARDS')
  and (subset_panels.panel_code = 'D' or subset_panels.panel_code = 'E');

delete card_variables
from card_variables
         inner join card_panels on card_variables.card_panel_id = card_panels.id
         inner join subset_panels on card_panels.subset_panel_id = subset_panels.id
         inner join subsets on subset_panels.subset_id = subsets.id
         inner join components on subsets.component_id = components.id
         inner join projects on components.project_id = projects.id
where projects.code = '24TTTB'
  and (subsets.name = 'TRIPLE THREADS AUTOGRAPH DECA RELIC BOOK CARDS')
  and (subset_panels.panel_code = 'D' or subset_panels.panel_code = 'E');



delete subset_panels
from subset_panels
         inner join subsets on subset_panels.subset_id = subsets.id
         inner join components on subsets.component_id = components.id
         inner join projects on components.project_id = projects.id
where projects.code = '25SWRS'
  and (subsets.name = 'HYPERSPACE SHADOWBOX')
  and (subset_panels.panel_code = 'D');

delete card_panels
from card_panels
         inner join subset_panels on card_panels.subset_panel_id = subset_panels.id
         inner join subsets on subset_panels.subset_id = subsets.id
         inner join components on subsets.component_id = components.id
         inner join projects on components.project_id = projects.id
where projects.code = '25SWRS'
  and (subsets.name = 'HYPERSPACE SHADOWBOX')
  and (subset_panels.panel_code = 'D');

delete card_variables
from card_variables
         inner join card_panels on card_variables.card_panel_id = card_panels.id
         inner join subset_panels on card_panels.subset_panel_id = subset_panels.id
         inner join subsets on subset_panels.subset_id = subsets.id
         inner join components on subsets.component_id = components.id
         inner join projects on components.project_id = projects.id
where projects.code = '25SWRS'
  and (subsets.name = 'HYPERSPACE SHADOWBOX')
  and (subset_panels.panel_code = 'D');



delete subset_panels
from subset_panels
         inner join subsets on subset_panels.subset_id = subsets.id
         inner join components on subsets.component_id = components.id
         inner join projects on components.project_id = projects.id
where projects.code = '25MARM'
  and subsets.name = 'SDCC EXCLUSIVE DOCTOR DOOM CHROME CARD'
  and subset_panels.panel_code IN ('B', 'C', 'D');

delete card_panels
from card_panels
         inner join subset_panels on card_panels.subset_panel_id = subset_panels.id
         inner join subsets on subset_panels.subset_id = subsets.id
         inner join components on subsets.component_id = components.id
         inner join projects on components.project_id = projects.id
where projects.code = '25MARM'
  and subsets.name = 'SDCC EXCLUSIVE DOCTOR DOOM CHROME CARD'
  and subset_panels.panel_code IN ('B', 'C', 'D');

delete card_variables
from card_variables
         inner join card_panels on card_variables.card_panel_id = card_panels.id
         inner join subset_panels on card_panels.subset_panel_id = subset_panels.id
         inner join subsets on subset_panels.subset_id = subsets.id
         inner join components on subsets.component_id = components.id
         inner join projects on components.project_id = projects.id
where projects.code = '25MARM'
  and subsets.name = 'SDCC EXCLUSIVE DOCTOR DOOM CHROME CARD'
  and subset_panels.panel_code IN ('B', 'C', 'D');

select card_subjects.*
from card_subjects
         inner join card_panels on card_subjects.card_panel_id = card_panels.id
         inner join subset_panels on card_panels.subset_panel_id = subset_panels.id
         inner join subsets on subset_panels.subset_id = subsets.id
         inner join components on subsets.component_id = components.id
         inner join projects on components.project_id = projects.id
where projects.code = '25RWWE'
  and (subsets.name = 'DUAL SUPERSTAR RELIC AUTOGRAPHS')
  and subset_panels.panel_code = 'L'
  and card_subjects.subject_number = 2;

delete card_subjects
from card_subjects
         inner join card_panels on card_subjects.card_panel_id = card_panels.id
         inner join subset_panels on card_panels.subset_panel_id = subset_panels.id
         inner join subsets on subset_panels.subset_id = subsets.id
         inner join components on subsets.component_id = components.id
         inner join projects on components.project_id = projects.id
where projects.code = '25RWWE'
  and (subsets.name = 'DUAL SUPERSTAR RELIC AUTOGRAPHS')
  and subset_panels.panel_code = 'L'
  and card_subjects.subject_number = 2;



select subset_panels.*
from subset_panels
         inner join subsets on subset_panels.subset_id = subsets.id
         inner join components on subsets.component_id = components.id
         inner join projects on components.project_id = projects.id
where projects.code = '25SUFC'
  and (subsets.name = 'DYNASTY AND DESTINY')
  and (subset_panels.panel_code = 'A');

delete subset_panels
from subset_panels
         inner join subsets on subset_panels.subset_id = subsets.id
         inner join components on subsets.component_id = components.id
         inner join projects on components.project_id = projects.id
where projects.code = '25SWRS'
  and (subsets.name = 'HYPERSPACE SHADOWBOX')
  and (subset_panels.panel_code = 'D');

delete card_panels
from card_panels
         inner join subset_panels on card_panels.subset_panel_id = subset_panels.id
         inner join subsets on subset_panels.subset_id = subsets.id
         inner join components on subsets.component_id = components.id
         inner join projects on components.project_id = projects.id
where subset_panels.id = 47838;

select *
from card_images
where card_panel_id in
      (1365048, 1365049, 1365050, 1365051, 1365052, 1365053, 1365054, 1365055, 1365056, 1365057, 1365058, 1365059,
       1365060, 1365061, 1365062, 1381466, 1381467, 1381468, 1381469, 1381470);

delete card_images
from card_images
         inner join card_panels on card_images.card_panel_id = card_panels.id
         inner join subset_panels on card_panels.subset_panel_id = subset_panels.id
         inner join subsets on subset_panels.subset_id = subsets.id
         inner join components on subsets.component_id = components.id
         inner join projects on components.project_id = projects.id
where subset_panels.id = 47838;

delete card_variables
from card_variables
         inner join card_panels on card_variables.card_panel_id = card_panels.id
         inner join subset_panels on card_panels.subset_panel_id = subset_panels.id
         inner join subsets on subset_panels.subset_id = subsets.id
         inner join components on subsets.component_id = components.id
         inner join projects on components.project_id = projects.id
where subset_panels.id = 47838;



select card_subjects.*
from card_subjects
         inner join card_panels on card_subjects.card_panel_id = card_panels.id
         inner join subset_panels on card_panels.subset_panel_id = subset_panels.id
         inner join subsets on subset_panels.subset_id = subsets.id
         inner join components on subsets.component_id = components.id
         inner join projects on components.project_id = projects.id
where projects.code = '25HBHN'
  and (subsets.name = 'CLUBHOUSE COLLECTION DUAL RELICS'
    or subsets.name = 'CLUBHOUSE COLLECTION TRIPLE RELICS'
    or subsets.name = 'CLUBHOUSE COLLECTION QUAD RELICS')
  and subset_panels.panel_code = 'A'
  and card_subjects.plate_number > 1;

delete card_subjects
from card_subjects
         inner join card_panels on card_subjects.card_panel_id = card_panels.id
         inner join subset_panels on card_panels.subset_panel_id = subset_panels.id
         inner join subsets on subset_panels.subset_id = subsets.id
         inner join components on subsets.component_id = components.id
         inner join projects on components.project_id = projects.id
where projects.code = '25HBHN'
  and (subsets.name = 'CLUBHOUSE COLLECTION DUAL RELICS'
    or subsets.name = 'CLUBHOUSE COLLECTION TRIPLE RELICS'
    or subsets.name = 'CLUBHOUSE COLLECTION QUAD RELICS')
  and subset_panels.panel_code = 'A'
  and card_subjects.plate_number > 1;

delete card_subjects
from card_subjects
         inner join card_panels on card_subjects.card_panel_id = card_panels.id
         inner join subset_panels on card_panels.subset_panel_id = subset_panels.id
         inner join subsets on subset_panels.subset_id = subsets.id
         inner join components on subsets.component_id = components.id
         inner join projects on components.project_id = projects.id
where subset_panels.id = 47838;