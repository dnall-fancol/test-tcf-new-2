DROP TRIGGER IF EXISTS licensor_pages_before_update
$$
CREATE TRIGGER licensor_pages_before_update
	BEFORE UPDATE ON licensor_pages
FOR EACH ROW
BEGIN 
	insert into _his_licensor_pages
	(licensor_page_id, dt_added, licensor_id, page_number, project_code, topps_card_id, card_panel_code, card_panel_side, version, file_stitched, why_not_stitched) values (old.id, old.dt_added, old.licensor_id, old.page_number, old.project_code, old.topps_card_id, old.card_panel_code, old.card_panel_side, old.version, old.file_stitched, old.why_not_stitched);  
END;
$$