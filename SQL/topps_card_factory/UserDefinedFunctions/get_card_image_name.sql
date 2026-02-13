DROP FUNCTION IF EXISTS get_card_image_name
$$
CREATE DEFINER=`rexuser`@`XMPIE` FUNCTION `get_card_image_name`(card_panel_id INT, card_panel_side TEXT, image_position INT) RETURNS varchar(14) CHARSET utf8
BEGIN
   DECLARE project_code TEXT;
   DECLARE topps_card_id TEXT;
   DECLARE panel_code TEXT;
   DECLARE card_image_name VARCHAR(14);
   
   SELECT projects.code, cards.topps_card_id, subset_panels.panel_code
   INTO project_code, topps_card_id, panel_code
   FROM card_panels
   LEFT JOIN subset_panels ON subset_panels.id = card_panels.subset_panel_id
   LEFT JOIN cards ON cards.id = card_panels.card_id
   LEFT JOIN subsets ON subsets.id = cards.subset_id
   LEFT JOIN components ON components.id = subsets.component_id
   LEFT JOIN projects ON projects.id = components.project_id
   WHERE card_panels.id = card_panel_id;
   
   # make sure null is converted to string or concat will return null
   # we'll use asterisks in place of null value to maintain string length
   # and indicate something is missing
   IF project_code IS NULL THEN
       SET project_code = '******';
   END IF;
   
   # make sure null is converted to string or concat will return null
   # we'll use asterisks in place of null value to maintain string length
   # and indicate something is missing
   IF topps_card_id IS NULL THEN
       SET topps_card_id = '****';
   END IF;
   
   # make sure null is converted to string or concat will return null
   # we'll use asterisks in place of null value to maintain string length
   # and indicate something is missing
   IF panel_code IS NULL THEN
       SET panel_code = '*';
   END IF;
   
   SET card_image_name = CONCAT(project_code, '_', topps_card_id, panel_code, card_panel_side, image_position);
   
   RETURN card_image_name;    
END;
$$