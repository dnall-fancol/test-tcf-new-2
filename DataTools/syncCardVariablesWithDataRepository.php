<?php
require_once('../includes/config.inc.php');
require_once('../includes/functions.common.php');

//make sure that data_repository.card_variable_id is indexed
buildIndex('topps_card_factory', 'data_repository', 'card_variable_id', 'card_variable_id');

//query to insert anything from card vars that is not linked by var id with the repo
$query = "INSERT INTO data_repository
			(project_id, topps_card_id, variable_type_id, data_format, variable_value,
				note, card_variable_id, updated_by)
			SELECT components.project_id, cards.topps_card_id, subset_variables.variable_type, 'plain',
				card_variables.variable_value, CONCAT('variable import ', CURDATE()), card_variables.id, 1
			FROM card_variables
			INNER JOIN subset_variables ON subset_variables.id = card_variables.subset_variable_id
			INNER JOIN card_panels ON card_panels.id = card_variables.card_panel_id
			INNER JOIN cards ON cards.id = card_panels.card_id
			INNER JOIN subsets ON subsets.id = cards.subset_id
			INNER JOIN components ON components.id = subsets.component_id
			WHERE card_variables.id NOT IN (
				SELECT DISTINCT dr2.card_variable_id
				FROM data_repository dr2
				WHERE dr2.card_variable_id IS NOT NULL
				AND dr2.card_variable_id != 0
			)
			AND card_variables.variable_value IS NOT NULL
			AND TRIM(card_variables.variable_value) != ''
			AND cards.active";

//execute query
$dbCardFactory->query($query);

//if var types change, then they should change in the repo as well for those that are already linked to card vars
$query = "UPDATE data_repository
			SET data_repository.variable_type_id =
				IFNULL((SELECT subset_variables.variable_type
					FROM subset_variables
					INNER JOIN card_variables ON subset_variables.id = card_variables.subset_variable_id
					WHERE card_variables.id = data_repository.card_variable_id), data_repository.variable_type_id)
			WHERE data_repository.card_variable_id IS NOT NULL";

//execute query
$dbCardFactory->query($query);
