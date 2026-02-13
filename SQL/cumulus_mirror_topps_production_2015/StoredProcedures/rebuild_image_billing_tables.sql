DROP PROCEDURE IF EXISTS `rebuild_image_billing_tables`;
DELIMITER //
CREATE DEFINER=`rexuser`@`XMPIE` PROCEDURE `rebuild_image_billing_tables`(IN rec_id INT UNSIGNED, IN intext TEXT, IN project_code TEXT, IN component_name TEXT, IN subset_name TEXT, IN image_name TEXT)
BEGIN
	DECLARE topps_card_id CHAR(4) DEFAULT '';
	DECLARE panel_code CHAR(4) DEFAULT '';
	DECLARE card_panel_side CHAR(1) DEFAULT '';
	DECLARE image_position CHAR(1) DEFAULT '';
	
	DECLARE endofline INT DEFAULT 0;
	DECLARE intextlen INT DEFAULT 0;
	DECLARE revtext TEXT DEFAULT '';
	DECLARE line TEXT DEFAULT '';

	DECLARE current_file_type TEXT DEFAULT '';
	DECLARE previous_file_type TEXT DEFAULT '';
	DECLARE file_type_found TINYINT DEFAULT 0;
	DECLARE highest_level_retouch INT DEFAULT 0;
	DECLARE highest_level_correction INT DEFAULT 0;
	DECLARE highest_level_special_effect INT DEFAULT 0;
	DECLARE num_pip INT DEFAULT 0;
	DECLARE action_position INT DEFAULT 0;
	DECLARE action_level_str TEXT DEFAULT '';
	DECLARE action_level_int INT DEFAULT 0;
	
	DECLARE num_rt_l1 INT DEFAULT 0;
	DECLARE num_rt_l2 INT DEFAULT 0;
	DECLARE num_rt_l3 INT DEFAULT 0;
	DECLARE num_rt_l4 INT DEFAULT 0;

	DECLARE num_cx_l1 INT DEFAULT 0;
	DECLARE num_cx_l2 INT DEFAULT 0;
	DECLARE num_cx_l3 INT DEFAULT 0;
	DECLARE num_cx_l4 INT DEFAULT 0;

	DECLARE num_se_l1 INT DEFAULT 0;
	DECLARE num_se_l2 INT DEFAULT 0;
	DECLARE num_se_l3 INT DEFAULT 0;
	DECLARE num_se_l4 INT DEFAULT 0;
	
	#we will delete and rebuild the billing data
	DELETE FROM cumulus_image_version_history WHERE RECORD_ID = rec_id;
	DELETE FROM cumulus_image_billing WHERE RECORD_ID = rec_id;

	#extract image info from image name
	#but only if image name is qualified
	SET topps_card_id = SUBSTR(image_name, 8, 4);
	IF LENGTH(image_name) = 14 THEN
		SET panel_code = SUBSTR(image_name, 12, 1);
		SET card_panel_side = SUBSTR(image_name, 13, 1);
		SET image_position = SUBSTR(image_name, 14, 1);
	ELSEIF LENGTH(image_name) = 13 THEN
		SET panel_code = 'A';
		SET card_panel_side = SUBSTR(image_name, 12, 1);
		SET image_position = SUBSTR(image_name, 13, 1);
	END IF;
	
	#normalize our end of line character
	SET intext = REPLACE(intext, '\r\n', '\n');
	
	#reverse the line order of the version _history text
	WHILE CHAR_LENGTH(intext) DO
		SET endofline = INSTR(intext, '\n');
		SET intextlen = LENGTH(intext);
		
		#if no end of line character is found, then add one
		IF endofline = 0 THEN
			SET intext = CONCAT(intext, '\n');
			#increment by one for new end of line character
			SET intextlen = intextlen + 1;
			SET endofline = intextlen;
		END IF;
		
		#prepend the line to the existing lines
		SET revtext = CONCAT(SUBSTRING(intext, 1, endofline), revtext);
		
		#if we are at the end of our input text 
		IF endofline = intextlen THEN
			#then set it to an empty string to break teh while loop
			SET intext = '';
		ELSE
			#othewise, truncate line from beginning of remaining input text
			SET intext = SUBSTRING(intext, endofline+1);
		END IF;
	END WHILE;
	
	#reinit vars
	SET intext = revtext;
	SET revtext = '';

	#insert into billing table for each line
	WHILE CHAR_LENGTH(intext) DO
		SET endofline = INSTR(intext, '\n');
		SET intextlen = LENGTH(intext);
		
		#if no end of line character is found, then add one
		IF endofline = 0 THEN
			SET intext = CONCAT(intext, '\n');
			#increment by one for new end of line character
			SET intextlen = intextlen + 1;
			SET endofline = intextlen;
		END IF;
		
		SET line = SUBSTRING(intext, 1, endofline);
		
		#if we are at the end of our input text 
		IF endofline = intextlen THEN
			#then set it to an empty string to break teh while loop
			SET intext = '';
		ELSE
			#othewise, truncate line from beginning of remaining input text
			SET intext = SUBSTRING(intext, endofline+1);
		END IF;

		#insert the reversed text into the billing table
		IF LENGTH(TRIM(REPLACE(line, '\n', ''))) > 0 THEN
			INSERT INTO cumulus_image_version_history 
				(`mirror_name`, `RECORD_ID`, `project_code`, `component_name`, `subset_name`, `topps_card_id`, `panel_code`, `card_panel_side`, `image_position`, `image_name`, `action`) 
				VALUES 
				(DATABASE(), rec_id, project_code, component_name, subset_name, topps_card_id, panel_code, card_panel_side, image_position, image_name, line);
		END IF;
		
		SET file_type_found = 0;
		
		IF INSTR(line, 'NEW:L') > 0 AND INSTR(line, '| Original from Topps') = 0 THEN
			SET previous_file_type = current_file_type;
			SET current_file_type = 'NEW';
			SET file_type_found = 1;
		ELSEIF INSTR(line, 'REP:L') > 0 AND INSTR(line, '| Original from Topps') = 0 THEN
			SET previous_file_type = current_file_type;
			SET current_file_type = 'REP';
			SET file_type_found = 1;
		ELSEIF INSTR(line, 'PU:L') > 0 THEN
			SET previous_file_type = current_file_type;
			SET current_file_type = 'PU';
			SET file_type_found = 1;
		ELSEIF LENGTH(current_file_type) > 0 THEN
			SET action_position = 0;
			SET action_level_str = '';
			SET action_level_int = 0;

			SET action_position = INSTR(line, 'RT:L');
			SET action_level_str = '';
			SET action_level_int = 0;
			IF action_position > 0 THEN
				SET action_level_str = SUBSTRING(line, action_position + 4, 1);
				IF (action_level_str = '1') OR (action_level_str = '2') OR (action_level_str = '3')  OR (action_level_str = '4') THEN
					SET action_level_int = CAST(action_level_str AS UNSIGNED);
					IF action_level_int > highest_level_retouch THEN
						SET highest_level_retouch = action_level_int;
					END IF;
					IF (action_level_int = 1) THEN
						SET num_rt_l1 = num_rt_l1 + 1;
					ELSEIF (action_level_int = 2) THEN
						SET num_rt_l2 = num_rt_l2 + 1;
					ELSEIF (action_level_int = 3) THEN
						SET num_rt_l3 = num_rt_l3 + 1;
					ELSEIF (action_level_int = 4) THEN
						SET num_rt_l4 = num_rt_l4 + 1;
					END IF;
				END IF;
			END IF;
			
			SET action_position = INSTR(line, 'CX:L');
			SET action_level_str = '';
			SET action_level_int = 0;
			IF action_position > 0 THEN
				SET action_level_str = SUBSTRING(line, action_position + 4, 1);
				IF (action_level_str = '1') OR (action_level_str = '2') OR (action_level_str = '3')  OR (action_level_str = '4') THEN
					SET action_level_int = CAST(action_level_str AS UNSIGNED);
					IF action_level_int > highest_level_correction THEN
						SET highest_level_correction = action_level_int;
					END IF;
					IF (action_level_int = 1) THEN
						SET num_cx_l1 = num_cx_l1 + 1;
					ELSEIF (action_level_int = 2) THEN
						SET num_cx_l2 = num_cx_l2 + 1;
					ELSEIF (action_level_int = 3) THEN
						SET num_cx_l3 = num_cx_l3 + 1;
					ELSEIF (action_level_int = 4) THEN
						SET num_cx_l4 = num_cx_l4 + 1;
					END IF;
				END IF;
			END IF;
			
			SET action_position = INSTR(line, 'SE:L');
			SET action_level_str = '';
			SET action_level_int = 0;
			IF action_position > 0 THEN
				SET action_level_str = SUBSTRING(line, action_position + 4, 1);
				IF (action_level_str = '1') OR (action_level_str = '2') OR (action_level_str = '3')  OR (action_level_str = '4') THEN
					SET action_level_int = CAST(action_level_str AS UNSIGNED);
					IF action_level_int > highest_level_special_effect THEN
						SET highest_level_special_effect = action_level_int;
					END IF;
					IF (action_level_int = 1) THEN
						SET num_se_l1 = num_se_l1 + 1;
					ELSEIF (action_level_int = 2) THEN
						SET num_se_l2 = num_se_l2 + 1;
					ELSEIF (action_level_int = 3) THEN
						SET num_se_l3 = num_se_l3 + 1;
					ELSEIF (action_level_int = 4) THEN
						SET num_se_l4 = num_se_l4 + 1;
					END IF;
				END IF;
			END IF;
			
			IF INSTR(line, 'PIP:L') > 0 THEN
				SET num_pip = num_pip + 1;
			END IF;
		END IF;
		

		IF (file_type_found = 1 AND previous_file_type != '') OR intext = '' THEN
			IF intext = '' THEN
				SET previous_file_type = current_file_type;
			END IF;

			INSERT INTO cumulus_image_billing 
				(`mirror_name`, `RECORD_ID`, `project_code`, `component_name`, `subset_name`, `topps_card_id`, `panel_code`, `card_panel_side`, `image_position`, `image_name`, 
				 `file_type`, `highest_level_retouch`, `highest_level_correction`, `highest_level_special_effect`, `num_pip`,
				 `num_rt_l1`, `num_rt_l2`, `num_rt_l3`, `num_rt_l4`, `num_cx_l1`, `num_cx_l2`, `num_cx_l3`, `num_cx_l4`, `num_se_l1`, `num_se_l2`, `num_se_l3`, `num_se_l4`) 
				VALUES 
				(DATABASE(), rec_id, project_code, component_name, subset_name, topps_card_id, panel_code, card_panel_side, image_position, image_name, 
				 previous_file_type, highest_level_retouch, highest_level_correction, highest_level_special_effect, num_pip,
				 num_rt_l1, num_rt_l2, num_rt_l3, num_rt_l4, num_cx_l1, num_cx_l2, num_cx_l3, num_cx_l4, num_se_l1, num_se_l2, num_se_l3, num_se_l4);

				SET highest_level_retouch = 0;
			SET highest_level_correction = 0;
			SET highest_level_special_effect = 0;

			SET num_pip = 0;

			SET num_rt_l1 = 0;
			SET num_rt_l2 = 0;
			SET num_rt_l3 = 0;
			SET num_rt_l4 = 0;

			SET num_cx_l1 = 0;
			SET num_cx_l2 = 0;
			SET num_cx_l3 = 0;
			SET num_cx_l4 = 0;

			SET num_se_l1 = 0;
			SET num_se_l2 = 0;
			SET num_se_l3 = 0;
			SET num_se_l4 = 0;
		END IF;
		
		
	END WHILE;

END
//
DELIMITER ;
