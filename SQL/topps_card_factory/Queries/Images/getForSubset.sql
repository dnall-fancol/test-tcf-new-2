SELECT ci.image_name,
       ci.card_panel_side,
       su.name AS subset_name,
       pr.code AS project_code,
       co.name AS component_name,
       sp.panel_code
FROM projects pr
         INNER JOIN components co ON pr.id = co.project_id
         INNER JOIN subsets su ON co.id = su.component_id
         INNER JOIN subset_panels sp ON su.id = sp.subset_id
         INNER JOIN card_panels cp ON sp.id = cp.subset_panel_id
         INNER JOIN card_images ci ON cp.id = ci.card_panel_id
         INNER JOIN cards ca ON ca.id = cp.card_id
WHERE su.id = 21300
  AND ca.active = 1
  AND ci.card_panel_side = 'F'
ORDER BY ci.image_name ASC