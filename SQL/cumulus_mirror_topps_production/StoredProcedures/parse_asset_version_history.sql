DROP PROCEDURE IF EXISTS `parse_asset_version_history`;
DELIMITER //
CREATE DEFINER=`rexuser`@`%` PROCEDURE `parse_asset_version_history`(IN intext MEDIUMTEXT, IN rec_id INT UNSIGNED, IN project_code TEXT, IN subset_name TEXT, IN image_name TEXT)
BEGIN
	DECLARE endofline INT DEFAULT 0;
	DECLARE intextlen INT DEFAULT 0;
	DECLARE revtext MEDIUMTEXT DEFAULT '';
	DECLARE line TEXT DEFAULT '';

	DECLARE current_file_type TEXT DEFAULT '';
	DECLARE previous_file_type TEXT DEFAULT '';
	DECLARE file_type_found TINYINT DEFAULT 0;
	DECLARE highest_level_retouch INT DEFAULT 0;
	DECLARE highest_level_correction INT DEFAULT 0;
	DECLARE highest_level_special_effect INT DEFAULT 0;
	DECLARE action_position INT DEFAULT 0;
	DECLARE action_level_str TEXT DEFAULT '';
	DECLARE action_level_int INT DEFAULT 0;
	
	DECLARE action_date TEXT DEFAULT '0000-00-00 00:00:00';
	DECLARE action_user TEXT DEFAULT '';

	DECLARE num_pip INT DEFAULT 0;
	DECLARE num_pct INT DEFAULT 0;

	DECLARE num_rt_silo INT DEFAULT 0;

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

	-- if we get an error #1411 (ER_WRONG_VALUE_FOR_TYPE) when converting the date using STR_TO_DATE,
	-- then use a handler to set the action_date to its default value
	DECLARE CONTINUE HANDLER FOR SQLSTATE 'HY000' SET action_date = '0000-00-00 00:00:00';
          
	-- we will delete and rebuild the billing data
	DELETE FROM image_version_history WHERE RECORD_ID = rec_id;
	DELETE FROM image_billing WHERE RECORD_ID = rec_id;

	-- normalize our end of line character
	SET intext = REPLACE(intext, '\r\n', '\n');
	
	-- reverse the line order of the version _history text
	WHILE CHAR_LENGTH(intext) DO
		SET endofline = INSTR(intext, '\n');
		SET intextlen = LENGTH(intext);
		
		-- if no end of line character is found, then add one
		IF endofline = 0 THEN
			SET intext = CONCAT(intext, '\n');
			-- increment by one for new end of line character
			SET intextlen = intextlen + 1;
			SET endofline = intextlen;
		END IF;
		
		-- prepend the line to the existing lines
		SET revtext = CONCAT(SUBSTRING(intext, 1, endofline), revtext);
		
		-- if we are at the end of our input text 
		IF endofline = intextlen THEN
			-- then set it to an empty string to break teh while loop
			SET intext = '';
		ELSE
			-- othewise, truncate line from beginning of remaining input text
			SET intext = SUBSTRING(intext, endofline+1);
		END IF;
	END WHILE;
	
	-- reinit vars
	SET intext = revtext;
	SET revtext = '';

	-- insert into billing table for each line
	WHILE CHAR_LENGTH(intext) DO
		SET endofline = INSTR(intext, '\n');
		SET intextlen = LENGTH(intext);
		
		-- if no end of line character is found, then add one
		IF endofline = 0 THEN
			SET intext = CONCAT(intext, '\n');
			-- increment by one for new end of line character
			SET intextlen = intextlen + 1;
			SET endofline = intextlen;
		END IF;
		
		SET line = SUBSTRING(intext, 1, endofline);
		
		-- if we are at the end of our input text 
		IF endofline = intextlen THEN
			-- then set it to an empty string to break teh while loop
			SET intext = '';
		ELSE
			-- othewise, truncate line from beginning of remaining input text
			SET intext = SUBSTRING(intext, endofline+1);
		END IF;

		-- insert the reversed text into the billing table
		IF LENGTH(TRIM(REPLACE(line, '\n', ''))) > 0 THEN
		
			-- get action_date from second position in tab delimited line
			-- convert date string in line to MySQL data format (ex. Jul 5, 2011 4:55:46 PM)
			-- function usage: http://dev.mysql.com/doc/refman/5.5/en/date-and-time-functions.html#function_str-to-date
			-- date format specifiers: http://dev.mysql.com/doc/refman/5.6/en/date-and-time-functions.html#function_date-format
			SET action_date = STR_TO_DATE(strSplit(line, '\t', 2), '%b %e, %Y %l:%i:%s %p');
			
			-- date cannot be NULL so convert to default value if NULL is returned from STR_TO_DATE
			IF action_date IS NULL THEN
				SET action_date = '0000-00-00 00:00:00';
			END IF;
	
			-- get action_user from third position in tab delimited line
			SET action_user = strSplit(line, '\t', 3);
		
			INSERT INTO image_version_history (`RECORD_ID`, `project_code`, `subset_name`, `image_name`, `action`, `action_date`, `action_user`) 
				VALUES (rec_id, project_code, subset_name, image_name, line, action_date, action_user);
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
		ELSEIF INSTR(line, 'PU:L') > 0 OR INSTR(line, 'PU:SE:') > 0 THEN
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
				-- WARNING: If we start counting L0 retouching, then watch out below for "RT:L0::SILO".
				-- Currently, we are only counting retouching > L0 following this line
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
			
			IF INSTR(line, 'RT:L0::SILO') > 0 THEN
				SET num_rt_silo = num_rt_silo + 1;
			END IF;
			
			IF INSTR(line, 'PIP:L') > 0 THEN
				SET num_pip = num_pip + 1;
			END IF;
			
			IF INSTR(line, 'PCT:L') > 0 THEN
				SET num_pct = num_pct + 1;
			END IF;
		END IF;
		

		IF (file_type_found = 1 AND previous_file_type != '') OR intext = '' THEN
			IF intext = '' THEN
				SET previous_file_type = current_file_type;
			END IF;

			INSERT INTO image_billing (`RECORD_ID`, `project_code`, `subset_name`, `image_name`, `file_type`, `highest_level_retouch`, `highest_level_correction`, `highest_level_special_effect`, 
									   `num_pip`, `num_pct`, `num_rt_silo`, 
									   `num_rt_l1`, `num_rt_l2`, `num_rt_l3`, `num_rt_l4`, 
									   `num_cx_l1`, `num_cx_l2`, `num_cx_l3`, `num_cx_l4`, 
									   `num_se_l1`, `num_se_l2`, `num_se_l3`, `num_se_l4`) 
				VALUES (rec_id, project_code, subset_name, image_name, previous_file_type, highest_level_retouch, highest_level_correction, highest_level_special_effect, 
						num_pip, num_pct, num_rt_silo, 
						num_rt_l1, num_rt_l2, num_rt_l3, num_rt_l4, 
						num_cx_l1, num_cx_l2, num_cx_l3, num_cx_l4, 
						num_se_l1, num_se_l2, num_se_l3, num_se_l4);

				SET highest_level_retouch = 0;
			SET highest_level_correction = 0;
			SET highest_level_special_effect = 0;

			SET num_pip = 0;
			SET num_pct = 0;

			SET num_rt_silo = 0;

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