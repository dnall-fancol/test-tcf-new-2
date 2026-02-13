<?php
	require_once('../includes/config.inc.php');
	require_once('../includes/class.Components.php');
	require_once('../includes/class.Subsets.php');
	require_once('../includes/class.SubsetVariables.php');
	require_once('../includes/class.CardVariables.php');
	require_once('../includes/class.CardImages.php');
	switch($_REQUEST["fetch"])
	{
		case "subsetMultiSelect":
			$componentsClass = new Components();
			$subsetsClass = new Subsets();
			$response_string = "";
			$response_string_dnc = "";
			$components = $componentsClass->fetchByProject($_REQUEST["id"]);
			foreach($components as $component)
			{
				$subsets = $subsetsClass->fetchByComponent($component->id);
				foreach($subsets as $subset)
				{
					if($subset->all_dnc()) {
						$response_string_dnc .= $subset["id"]."~".$component->name." - ".$subset["name"]." (DNC)|";
					} else {
						$response_string .= $subset["id"]."~".$component->name." - ".$subset["name"]."|";
					}
				}
			}
			$response_string .= $response_string_dnc;
			$response_string = substr($response_string, 0, -1);
			echo rawurlencode($response_string);
		break;
        case "boardMultiSelect":
            $response_string = "";

            $boardsRes = mysql_query("select distinct cp.board
                            from projects pr
                            inner join components co on pr.id = co.project_id
                            inner join subsets su on co.id = su.component_id
                            inner join cards ca on su.id = ca.subset_id and ca.active = 1
                            inner join card_panels cp on ca.id = cp.card_id and cp.board != 0
                            where pr.id = {$_REQUEST['id']}
                            order by cp.board");

            while ($boardRow = mysql_fetch_assoc($boardsRes)) {
                $response_string .= $boardRow['board'] . "|";
            }

            if (strlen($response_string)) {
                $response_string = substr($response_string, 0, -1);
            }

            echo rawurlencode($response_string);
            break;
		case "subsetMultiSelectDupe":
			$componentsClass = new Components();
			$subsetsClass = new Subsets();
			$response_string = "";
			$components = $componentsClass->fetchByProject($_REQUEST["id"]);
			foreach($components as $component)
			{
				$subsets = $subsetsClass->fetchByComponent($component->id);
				foreach($subsets as $subset)
				{
				    $response_string .= $subset["id"]."~".$component->name." - ".$subset["name"]."|";
				}
			}
			$response_string = $_REQUEST["srcdes"].'|'.substr($response_string, 0, -1);
			echo rawurlencode($response_string);
		break;
        case "templateType":
            $subsetId = null;

            if (!empty($_REQUEST['boardNum'])) {
                $boardNum = (int)$_REQUEST['boardNum'];
                $projectId = (int)$_REQUEST['projectId'];

                if ($boardNum && $projectId) {
                    $subsetFromBoardRes = mysql_query("SELECT su.id
                                                    FROM projects pr
                                                    INNER JOIN components co ON pr.id = co.project_id
                                                    INNER JOIN subsets su ON co.id = su.component_id
                                                    INNER JOIN cards ca ON su.id = ca.subset_id and ca.active = 1
                                                    INNER JOIN card_panels cp ON ca.id = cp.card_id
                                                    WHERE
                                                        pr.id = {$projectId}
                                                        AND cp.board = {$boardNum}
                                                    LIMIT 1");

                    $subsetFromBoardRow = mysql_fetch_assoc($subsetFromBoardRes);

                    if ($subsetFromBoardRow) {
                        $subsetId = $subsetFromBoardRow['id'];
                    }
                }
            }

            if (!$subsetId && !empty($_REQUEST['subsetId'])) {
                $subsetId = (int)$_REQUEST['subsetId'];
            }

            $subsetsT = new Subsets();

            if ($subsetId && $subset = $subsetsT->fetchById($subsetId)) {
                $user = $subset->getTemplateBillingUser($_REQUEST['side']);
                if ($user) $user = $user->toArray();
                echo json_encode(array(
                    'type' => $subset->getTemplateBillingType($_REQUEST['side']),
                    'user' => $user
                ));
            }
            break;
		case "component":
			$components = new Components();
			$subsetsClass = new Subsets();
			$result = $components->fetchByProject($_REQUEST["id"]);
			$values_array = array();
			foreach($result as $component)
			{
				$subsets = $subsetsClass->fetchByComponent($component->id);
				foreach($subsets as $subset)
				{
					$key_value = $component->id."-".$subset->id;
					$values_array[$key_value] = $component->name." - ".$subset->name;
				}
			}
			asort($values_array);
			//print_r($values_array);
			$response_string = "";
			foreach($values_array as $key => $value)
			{
				$response_string .= $key."~".$value."|";
			}
			$response_string = substr($response_string, 0, -1);
			//echo "<br>".$response_string;
			echo rawurlencode($response_string);
		break;
        case "component_with_boards":
            $projects = new Projects();
            $components = new Components();
            $subsetsClass = new Subsets();
            $project = $projects->fetchById((int)$_REQUEST['id']);
            $response_string = "";

            if ($project) {
                $result = $components->fetchByProject($project->id);
                $values_array = array();

                foreach ($result as $component) {
                    $subsets = $subsetsClass->fetchByComponent($component->id);

                    foreach ($subsets as $subset) {
                        $key_value = $component->id . "-" . $subset->id;
                        $values_array[$key_value] = $component->name . " - " . $subset->name;
                    }
                }

                asort($values_array);

                foreach ($values_array as $key => $value) {
                    $response_string .= $key . "~" . $value . "|";
                }

                foreach ($project->getBoardNumbers(1) as $boardNumber) {
                    $response_string .= "board_{$boardNumber}~Board {$boardNumber}|";
                }

                $response_string = substr($response_string, 0, -1);
            }

            echo rawurlencode($response_string);
            break;
	}
