select subset_variables.name
from subset_variables
inner join subset_panels on subset_variables.subset_panel_id = subset_panels.id
inner join subsets ON subset_panels.subset_id = subsets.id
inner join components on subsets.component_id = components.id
inner join projects on components.project_id = projects.id
inner join project_categories on projects.project_category_id = project_categories.id
where (project_categories.name = 'Star Wars' OR SUBSTRING(projects.code, 3, 2) = 'SW')
  AND projects.is_test_project = 0
group by name