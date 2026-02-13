DROP TRIGGER IF EXISTS subset_variables_after_update;
DELIMITER //
CREATE TRIGGER subset_variables_after_update
	AFTER UPDATE ON subset_variables
FOR EACH ROW BEGIN
	#update subset panel variable requirements if the side of the panel is updated,
	#or if it changes from sourced to non-sourced or vice versa
	IF (OLD.on_front != NEW.on_front	
	OR OLD.on_back != NEW.on_back 
	OR OLD.source_table != NEW.source_table) THEN
		CALL update_subset_panel_variables_not_required(NEW.subset_panel_id);
	END IF;
	
	#update both old and new subset panels if the subset panel id changes
	IF (OLD.subset_panel_id != NEW.subset_panel_id) THEN
		CALL update_subset_panel_variables_not_required(OLD.subset_panel_id);
		CALL update_subset_panel_variables_not_required(NEW.subset_panel_id);
	END IF;
END
//
DELIMITER ;