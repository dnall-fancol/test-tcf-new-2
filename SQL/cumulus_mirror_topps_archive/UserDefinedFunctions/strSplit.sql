DROP FUNCTION IF EXISTS `strSplit`;
DELIMITER //
CREATE DEFINER=`rexuser`@`%` FUNCTION `strSplit`(x varchar(255), delim varchar(12), pos int) RETURNS varchar(255) CHARSET latin1
RETURN REPLACE(SUBSTRING(SUBSTRING_INDEX(x, delim, pos), LENGTH(SUBSTRING_INDEX(x, delim, pos - 1)) + 1), delim, '')
//
DELIMITER ;