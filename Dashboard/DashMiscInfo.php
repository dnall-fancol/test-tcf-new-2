<?php
require_once('../includes/config.inc.php');
require_once('../includes/class.Cards.php');
require_once('../includes/class.Projects.php');
require_once('../includes/class.Subsets.php');
require_once('../includes/class.Impositions.php');
require_once('../includes/class.ProofSets.php');
require_once('../includes/class.Vendors.php');
require_once('../includes/class.Users.php');
require_once('../Dashboard/class.CardImagesNoZ.php');
require_once('../ProofReviewCenter/class.MiscProof.php');
require_once('../Dashboard/helper.SLDownload.php');

    class GetMiscInfo
    {
        public static function getComponents($projectId)
        {
            $res = mysql_query("SELECT components.name FROM components WHERE components.project_id='$projectId' ORDER BY components.name ASC");

            $data = array('names' => array());

            while($row = mysql_fetch_assoc($res))
            {
                $data['names'][] = $row['name'];
            }

            echo json_encode($data);
        }

        public static function subscribeUserToProject($user_id, $project_id) {
            $res = mysql_query("SELECT id FROM project_subscriptions WHERE user_id={$user_id} AND project_id={$project_id}");
            if(mysql_num_rows($res))
                mysql_query("DELETE FROM project_subscriptions WHERE user_id={$user_id} AND project_id={$project_id}");
            else
                mysql_query("INSERT INTO project_subscriptions SET user_id={$user_id}, project_id={$project_id}");
        }

        public static function getProjectsUserSubscribed($currentUID)
        {
            $projectsSubbedTo = Array();
            $res = mysql_query("SELECT ps.project_id
                                FROM project_subscriptions ps
                                WHERE ps.user_id={$currentUID}");

            while($row = mysql_fetch_assoc($res))
                $projectsSubbedTo[] = $row['project_id'];

            return $projectsSubbedTo;
        }

        public static function recursiveCardSearchPanelSide($topps_card_id, $panel_code, $panel_side, $projectId) {
            $res = mysql_query("SELECT
                                    subsets.name AS subset,
                                    CONCAT(card_subjects.first_name, ' ', card_subjects.last_name) AS name,
                                    cards.active,
                                    cards.do_not_compose,
                                    psp.id AS proof_set_page_id,
                                    ps.version as proof_set_round,
                                    ps.imposition_shipped,
                                    cards.topps_card_id,
                                    subset_panels.panel_code AS card_panel_code,
                                    subset_panels.id AS subset_panel_id,
                                    subsets.id AS subset_id,
                                    pst.name AS proof_set_type,
                                    card_panels.id AS card_panel_id
                                FROM cards
                                INNER JOIN card_panels ON cards.id = card_panels.card_id
                                INNER JOIN card_subjects ON card_subjects.card_panel_id = card_panels.id
                                INNER JOIN subset_panels ON subset_panels.id = card_panels.subset_panel_id
                                INNER JOIN subsets ON cards.subset_id = subsets.id
                                INNER JOIN components ON subsets.component_id = components.id
                                INNER JOIN projects ON components.project_id = projects.id
                                LEFT JOIN proof_set_pages psp ON projects.code = psp.project_code
                                                              AND cards.topps_card_id = psp.topps_card_id
                                                              AND subset_panels.panel_code = psp.card_panel_code
                                                              AND psp.card_panel_side='{$panel_side}'
                                                              AND psp.is_blank=0
                                LEFT JOIN proof_sets ps ON psp.proof_set_id = ps.id
                                LEFT JOIN proof_set_types pst ON ps.proof_set_type = pst.id
                                WHERE
                                    projects.id={$projectId}
                                    AND cards.topps_card_id='{$topps_card_id}'
                                    AND subset_panels.panel_code='{$panel_code}'
                                    AND (ps.date_published!='0000-00-00 00:00:00' OR ps.id IS NULL)
                                    AND (pst.name = 'subset' OR pst.name = 'board' OR pst.name = 'imposed' OR pst.name IS NULL)
                                ORDER BY cards.active DESC, psp.id DESC
                                LIMIT 1");

            $jsonArr = array();
            if(mysql_num_rows($res) > 0) {
                $row = mysql_fetch_assoc($res);
                $jsonArr["error"] = null;
                $jsonArr["proof_set_round"] = (int)$row['proof_set_round'];

                if($row['do_not_compose']) {
                    $jsonArr["error"] = 'card_is_dnc';
                } else if($row['active'] == '0') {
                    $jsonArr["error"] = 'inactive';
                } else if(empty($row['proof_set_page_id'])) {
                    $jsonArr["error"] = 'not_proofed';
                } else if($row['proof_set_type'] == 'imposed') {
                    if($row['imposition_shipped'])
                        $jsonArr["error"] = 'last_on_imposed_shipped';
                    else
                        $jsonArr["error"] = 'last_on_imposed';
                }

                if (empty($jsonArr["error"])
                    && $jsonArr['proof_set_round'] >= 3) {
                    $jsonArr["error"] = 'ps_round_explanation_required';
                }

                $jsonArr["name"] = $row['name'];
                $jsonArr["subset"] = $row['subset'];
                $jsonArr["subset_id"] = $row['subset_id'];
                $jsonArr["proof_set_page_id"] = $row['proof_set_page_id'];
                $jsonArr["topps_card_id"] = $row['topps_card_id'];
                $jsonArr["card_panel_code"] = $row['card_panel_code'];
                $jsonArr["subset_panel_id"] = $row['subset_panel_id'];
                $jsonArr["licensor_version"] = MiscProof::get_subset_panel_ink_max_version($row['subset_panel_id'], $panel_side);

                $jsonArr['subjects'] = array();

                $res_sub = mysql_query("SELECT
                                            id,
                                            CONCAT(first_name, ' ', last_name) AS `name`
                                        FROM card_subjects
                                        WHERE card_panel_id={$row['card_panel_id']}");

                while($row_sub = mysql_fetch_assoc($res_sub))
                    $jsonArr['subjects'][] = $row_sub;

            } else {
                $jsonArr["error"] = 'none';
            }

            echo json_encode($jsonArr);
        }

        public static function recursiveCardSearch($searchString, $projectId = null)
        {
			if(stripos($searchString, '|') !== false) {
                echo self::recursiveCardSearchForProofs($searchString, $projectId);
                return;
            }

            $cardsTable = new Cards();
            $cardsToSearchForArr = explode(',', str_replace(' ', '', $searchString));

            $cardsResponseRes = $cardsTable->fetchAllByToppsCardId($cardsToSearchForArr, $projectId);
            $jsonArr = array();
            $i = 0;

            while($row = mysql_fetch_assoc($cardsResponseRes))
            {
                $jsonArr[$i]["topps_card_id"] = $row['topps_card_id'];
                $jsonArr[$i]["card_id"] = $row['cardId'];
                $jsonArr[$i]["project_code"] = $row['project_code'];
                $jsonArr[$i]["project_id"] = $row['project_id'];
                $jsonArr[$i]["subset_name"] = $row['subset_name'];
                $jsonArr[$i]["subset_id"] = $row['subset_id'];
                $i++;
            }

            echo json_encode($jsonArr);
        }

		public static function recursiveCardSearchForProofs($searchString, $projectId = null) {
			$cardsTable = new Cards();
			$searchString = str_replace("|", '', $searchString);
            $cardsToSearchForArr = explode(',', str_replace(' ', '', $searchString));

            $cardsResponseRes = $cardsTable->fetchAllByToppsCardIdForProofs($cardsToSearchForArr, $projectId);
            $jsonArr = array();
            $i = 0;
            while($row = mysql_fetch_assoc($cardsResponseRes))
            {
                $jsonArr[$i]["topps_card_id"] = $row['topps_card_id'];
                $jsonArr[$i]["card_id"] = $row['cardId'];
                $jsonArr[$i]["project_code"] = $row['project_code'];
                $jsonArr[$i]["project_id"] = $row['project_id'];
                $jsonArr[$i]["subset_name"] = $row['subset_name'];
                $jsonArr[$i]["subset_id"] = $row['subset_id'];
				$jsonArr[$i]["proof_set_id"] = $row['proof_set_id'];
				$jsonArr[$i]["proof_set_name"] = $row['proof_set_name'];
				$jsonArr[$i]["proof_set_page_id"] = $row['proof_set_page_id'];
                $i++;
            }

            return json_encode($jsonArr);
		}

        public static function getProjects()
        {
            $res = mysql_query("SELECT projects.code, projects.id FROM projects WHERE active='1' ORDER BY projects.code ASC");

            $data = array('names' => array());

            while($row = mysql_fetch_assoc($res))
            {
                $data['names'][] = "{$row['id']}~{$row['code']}";
            }

            echo json_encode($data);
        }

        public static function getSubsets($subsetId)
        {
            $res2 = mysql_query("SELECT
                                    projects.id
                                FROM
                                    subsets
                                INNER JOIN
                                    components ON subsets.component_id = components.id
                                INNER JOIN
                                    projects ON components.project_id = projects.id
                                WHERE
                                    subsets.id='$subsetId'");

            $obj = mysql_fetch_object($res2);

            if(is_object($obj))
            {
                $res = mysql_query("SELECT
                                        subsets.name,
                                        subsets.id
                                    FROM
                                        projects
                                    INNER JOIN
                                        components ON projects.id = components.project_id
                                    INNER JOIN
                                        subsets ON components.id = subsets.component_id
                                    WHERE
                                        projects.id='{$obj->id}'");

                $data = array('names' => array());

                while($row = mysql_fetch_assoc($res))
                {
                    $data['names'][] = "{$row['id']}~{$row['name']}";
                }

                echo json_encode($data);
            }
        }

        public static function getSubjectList($projectId, $upload_only = false)
        {
            return SLDownload::getSubjectList($projectId, $upload_only);
        }

        public static function getProjectFromSubset($subsetId)
        {
            $res = mysql_query("SELECT projects.code, projects.id
                                FROM subsets
                                INNER JOIN components ON subsets.component_id = components.id
                                INNER JOIN projects ON components.project_id = projects.id
                                WHERE subsets.id={$subsetId}");
            if($obj = mysql_fetch_object($res))
            {
                return $obj->id;
            }
            return null;
        }

		public static function getVarsImageFromCount($count)
		{
			if($count > 0)
			{
				return "<img width=\"20\" class=\"imageStatus varStatus\" title=\"Some Received\" src=\"../ProofReviewCenter/img/yellowCircle.png\">";
			}
			else
			{
				return "<img width=\"20\" class=\"imageStatus\" title=\"Not Received\" src=\"../ProofReviewCenter/img/redCircle.png\">";
			}
		}

        public static function getComponentFromSubset($subsetId)
        {
            $res = mysql_query("SELECT
                                    components.name
                                FROM
                                    subsets
                                INNER JOIN
                                    components ON subsets.component_id = components.id
                                WHERE
                                    subsets.id='$subsetId'");

            $obj = mysql_fetch_object($res);

            if(is_object($obj))
            {
                return $obj->name;
            }

        }

		public static function removeColumnFromView($viewId, $columnName) {
            mysql_query("UPDATE dashboard_views SET {$columnName}='0' WHERE id='{$viewId}'");
        }

        public static function approve_all_in_imposition($imposition_id, $side, $note = '') {
            $proofSetsTable = new ProofSets();
            $impositions = Imposition::get_by_id($imposition_id);
            $imposition = $impositions[0];
            $proof_groups = Array();
            $proof_group_info = Array();
            $subsets_in_impo = Array();
            @session_start();
            $user_id = (isset($_SESSION['Login']['UserID'])) ? $_SESSION['Login']['UserID'] : 0;
            foreach($imposition->slots[$side] as $slot) {
                if(is_null($slot->topps_card_id)) { continue; }
                if($slot->status != 'Approved' && $slot->status != 'A' && $slot->status != 'Accepted') {
                    // if not approved - approve it!
                    $cps_str = "{$slot->topps_card_id}-{$slot->panel_code}-{$slot->panel_side}";
                    $group_str = "{$slot->project_code}_{$slot->proof_group_name}";
                    $proof_groups[$group_str][$cps_str] = $slot;
                    if($slot->proof_by_board == 1) {
                        $proof_group_info[$group_str]['proof_by'] = 'board';
                        $proof_group_info[$group_str]['ident'] = $slot->board;
                    } else {
                        $proof_group_info[$group_str]['proof_by'] = 'subset';
                        $proof_group_info[$group_str]['ident'] = $slot->subset_id;
                    }
                    if(!in_array($slot->subset_id, $subsets_in_impo)) {
                        $subsets_in_impo[] = $slot->subset_id;
                    }
                    $proof_group_info[$group_str]['project_code'] = $slot->project_code;
                    $proof_group_info[$group_str]['panel_code'] = $slot->panel_code;
                    $proof_group_info[$group_str]['panel_side'] = $slot->panel_side;
                }
            }
            foreach($proof_groups as $group_name => $group) {
                // create robot proofset for this group
                $proof_version = $proofSetsTable->get_latest_proof_version_for_group($proof_group_info[$group_name]['project_code'], $proof_group_info[$group_name]['panel_code'],
                                                                                     $proof_group_info[$group_name]['panel_side'], $proof_group_info[$group_name]['proof_by'],
                                                                                     $proof_group_info[$group_name]['ident']) + 1;

                $proof_set_type = ($proof_group_info[$group_name]['proof_by'] == 'board') ? '2' : '1';
                $file_name = str_replace(' ', '_', "{$group_name}_RobotImpoPg_{$proof_version}.pdf");

                mysql_query("INSERT INTO proof_sets
                             SET
                                file_name='{$file_name}',
                                version='{$proof_version}',
                                file_path='',
                                assigned_to='0',
                                date_published=NOW(),
                                date_checked_out=NOW(),
                                date_checked_in=NOW(),
                                proof_set_type='{$proof_set_type}',
                                proof_set_log='Robot proofset initialized by imposition details page. NOTE: {$note}',
                                updated_by='{$user_id}',
                                checked_out_by='{$user_id}',
                                checked_in_by='{$user_id}'");

                $ps_id = mysql_insert_id();
                $pg_num = 1;

                foreach($group as $cps) {
                    $cps_version = $proofSetsTable->get_latest_cps_version(Array('card_panel_code' => $cps->panel_code, 'card_panel_side' => $cps->panel_side, 'topps_card_id' => $cps->topps_card_id, 'project_code' => $cps->project_code),
                                                                           Array('by' => $proof_group_info[$group_name]['proof_by'], 'ident' => $proof_group_info[$group_name]['ident'])) + 1;

                    mysql_query("INSERT INTO proof_set_pages
                                 SET
                                    proof_set_id='{$ps_id}',
                                    page_number='{$pg_num}',
                                    project_code='{$cps->project_code}',
                                    topps_card_id='{$cps->topps_card_id}',
                                    card_panel_code='{$cps->panel_code}',
                                    card_panel_side='{$cps->panel_side}',
                                    version='{$cps_version}',
                                    status='A',
                                    updated_by='{$user_id}',
                                    status_updated_by='{$user_id}'");
                    $pg_num++;
                }
            }
            return $subsets_in_impo;
        }

        public static function get_all_subset_cps($subset_id, $panel_code, $card_panel_side = 'F')
        {
            $jsonArr = array();
            $cpsOnImpo = array();

            $res_on_impos = mysql_query("SELECT
                                            card_panels.id AS card_panel_id, 
                                            psp.card_panel_side
                                        FROM cards
                                        INNER JOIN card_panels ON cards.id = card_panels.card_id
                                        INNER JOIN proof_set_pages psp ON card_panels.id = psp.card_panel_id
                                                                      AND psp.card_panel_code = '{$panel_code}'
                                                                      AND psp.card_panel_side = '{$card_panel_side}'
                                                                      AND psp.is_blank=0
                                        INNER JOIN proof_sets ps ON psp.proof_set_id = ps.id
                                        INNER JOIN proof_set_types pst ON ps.proof_set_type = pst.id
                                        WHERE
                                            cards.subset_id={$subset_id}
                                            AND pst.name = 'imposed'
                                            AND ps.date_published<>'0000-00-00 00:00:00'
                                        ");

            while($row_on_impo = mysql_fetch_assoc($res_on_impos)) {
                $cpsOnImpo[] = $row_on_impo['card_panel_id'];
            }

            $res = mysql_query("SELECT
                                    subsets.name AS subset_name,
                                    CONCAT(card_subjects.first_name, ' ', card_subjects.last_name) AS name,
                                    cards.id AS card_id,
                                    cards.topps_card_id,
                                    card_panels.id AS card_panel_id,
                                    subset_panels.id AS subset_panel_id,
                                    psp.id AS proof_set_page_id,
                                    ps.version as proof_set_round
                                FROM cards
                                INNER JOIN card_panels ON cards.id = card_panels.card_id
                                INNER JOIN card_subjects ON card_subjects.card_panel_id = card_panels.id
                                INNER JOIN subset_panels ON subset_panels.id = card_panels.subset_panel_id
                                INNER JOIN subsets ON cards.subset_id = subsets.id
                                INNER JOIN components ON subsets.component_id = components.id
                                INNER JOIN projects ON components.project_id = projects.id
                                LEFT JOIN proof_set_pages psp ON projects.code = psp.project_code
                                                              AND cards.topps_card_id = psp.topps_card_id
                                                              AND subset_panels.panel_code = psp.card_panel_code
                                                              AND psp.card_panel_side='{$card_panel_side}'
                                                              AND psp.is_blank=0
                                LEFT JOIN proof_sets ps ON psp.proof_set_id = ps.id
                                LEFT JOIN proof_set_types pst ON ps.proof_set_type = pst.id
                                WHERE
                                    subsets.id={$subset_id}
                                    AND cards.active=1
                                    AND cards.do_not_compose = ''
                                    AND subset_panels.panel_code='{$panel_code}'
                                ORDER BY psp.id DESC");

            if (!mysql_num_rows($res)) {
                $jsonArr['error'] = 'no_panel_code_exists';
            } else {
                while ($row = mysql_fetch_assoc($res)) {
                    if (array_key_exists($row['topps_card_id'], $jsonArr)) {
                        continue;
                    }

                    if (!empty($row['proof_set_page_id']) && !in_array($row['card_panel_id'], $cpsOnImpo)) {
                        $jsonArr[$row['topps_card_id']]["name"] = $row['name'];
                        $jsonArr[$row['topps_card_id']]["subset"] = $row['subset_name'];
                        $jsonArr[$row['topps_card_id']]["topps_card_id"] = $row['topps_card_id'];
                        $jsonArr[$row['topps_card_id']]["subset_panel_id"] = $row['subset_panel_id'];
                        $jsonArr[$row['topps_card_id']]["card_panel_code"] = $panel_code;
                        $jsonArr[$row['topps_card_id']]["proof_set_round"] = (int)$row['proof_set_round'];
                        $jsonArr[$row['topps_card_id']]["licensor_version"] = MiscProof::get_subset_panel_ink_max_version($row['subset_panel_id'], $card_panel_side);

                        if ($jsonArr[$row['topps_card_id']]["proof_set_round"] >= 3) {
                            $jsonArr['error'] = 'ps_round_explanation_required';
                        }
                    }
                }
            }

            echo json_encode($jsonArr);
        }

        public static function get_all_subset_cps_with_imposed($subset_id, $panel_code, $card_panel_side = 'F')
        {
            $jsonArr = array();

            $res = mysql_query("SELECT
                                    subsets.name AS subset_name,
                                    CONCAT(card_subjects.first_name, ' ', card_subjects.last_name) AS name,
                                    cards.id AS card_id,
                                    cards.topps_card_id,
                                    subset_panels.id AS subset_panel_id,
                                    psp.id AS proof_set_page_id,
                                    ps.version as proof_set_round
                                FROM cards
                                INNER JOIN card_panels ON cards.id = card_panels.card_id
                                INNER JOIN card_subjects ON card_subjects.card_panel_id = card_panels.id
                                INNER JOIN subset_panels ON subset_panels.id = card_panels.subset_panel_id
                                INNER JOIN subsets ON cards.subset_id = subsets.id
                                INNER JOIN components ON subsets.component_id = components.id
                                INNER JOIN projects ON components.project_id = projects.id
                                INNER JOIN proof_set_pages psp ON projects.code = psp.project_code
                                                              AND cards.topps_card_id = psp.topps_card_id
                                                              AND subset_panels.panel_code = psp.card_panel_code
                                                              AND psp.card_panel_side='{$card_panel_side}'
                                                              AND psp.is_blank=0
                                INNER JOIN proof_sets ps ON psp.proof_set_id = ps.id
                                INNER JOIN proof_set_types pst ON ps.proof_set_type = pst.id
                                WHERE
                                    subsets.id={$subset_id}
                                    AND cards.active=1
                                    AND cards.do_not_compose = ''
                                    AND subset_panels.panel_code='{$panel_code}'
                                    AND pst.name = 'imposed'
                                ORDER BY psp.id DESC");

            while ($row = mysql_fetch_assoc($res)) {
                if (array_key_exists($row['topps_card_id'], $jsonArr)) {
                    continue;
                }

                if (!empty($row['proof_set_page_id'])) {
                    $jsonArr[$row['topps_card_id']]["name"] = $row['name'];
                    $jsonArr[$row['topps_card_id']]["subset"] = $row['subset_name'];
                    $jsonArr[$row['topps_card_id']]["topps_card_id"] = $row['topps_card_id'];
                    $jsonArr[$row['topps_card_id']]["subset_panel_id"] = $row['subset_panel_id'];
                    $jsonArr[$row['topps_card_id']]["card_panel_code"] = $panel_code;
                    $jsonArr[$row['topps_card_id']]["proof_set_round"] = (int)$row['proof_set_round'];
                    $jsonArr[$row['topps_card_id']]["licensor_version"] = MiscProof::get_subset_panel_ink_max_version($row['subset_panel_id'], $card_panel_side);

                    if ($jsonArr[$row['topps_card_id']]["proof_set_round"] >= 3) {
                        $jsonArr['error'] = 'ps_round_explanation_required';
                    }
                }
            }

            echo json_encode($jsonArr);
        }

        public static function get_subsets_from_project($project_id)
        {
            $res = mysql_query("SELECT su.id, su.name
                                FROM projects pr
                                INNER JOIN components co ON pr.id = co.project_id
                                INNER JOIN subsets su ON co.id = su.component_id
                                WHERE pr.id={$project_id}
                                ORDER BY su.name");

            $s = array();

            while ($row = mysql_fetch_assoc($res)) {
                $s[] = array('id' => $row['id'], 'name' => $row['name']);
            }

            echo json_encode($s);
        }

        public static function get_current_status_of_impo_by_project($project_id) {
            return Imposition::get_current_status_of_impo_by_project($project_id);
        }

        public static function check_project_code_exists($project_code) {
            $projectsClass = new Projects();
            $project = $projectsClass->fetchByCode($project_code);
            $response = array();

            if($project)
                $response['exists'] = true;
            else
                $response['exists'] = false;

            echo json_encode($response);
        }

        public static function get_vendor_list() {
            $res = mysql_query("SELECT * FROM vendors");
            $vendors = array();

            while($row = mysql_fetch_assoc($res)) {
                $vendors[] = $row;
            }

            echo json_encode($vendors);
        }

        public static function get_subset_panel_designers() {
            $usersT = new Users();
            $users = $usersT->getUsersByRoleName('Designer');
            $designers = array();

            foreach($users as $user) {
                $designers[] = array('id' => $user->id, 'initial_name' => $user->getFirstInitialLastName());
            }

            echo json_encode($designers);
        }

        public static function update_vendor($vendor) {
            $vendorClass = new Vendors();

            if(isset($vendor['id']) && !empty($vendor['id']) && is_numeric($vendor['id'])) {
                $vendor_ = $vendorClass->fetchById($vendor['id']);
                foreach($vendor as $ven_attr=>$ven_val) {
                    if($vendor_[$ven_attr] != $ven_val)
                        $vendor_[$ven_attr] = $ven_val;
                }
                $vendor_->save();
            } else {
                if(isset($vendor['id']))
                    unset($vendor['id']);

                $vendor['id'] = $vendorClass->insert($vendor);
            }

            echo json_encode($vendor);
        }
    }

    if(isset($_REQUEST['getComponents']))
        GetMiscInfo::getComponents($_REQUEST['projectId']);
    else if (isset($_REQUEST['getProjects']))
        GetMiscInfo::getProjects();
    else if (isset($_REQUEST['getSubsets']))
        GetMiscInfo::getSubsets($_REQUEST['subsetId']);
    else if (isset($_REQUEST['getSubjectList']))
        GetMiscInfo::getSubjectList($_REQUEST['projectId']);
    else if (isset($_REQUEST['getProjectFromSubset']))
        GetMiscInfo::getProjectFromSubset($_REQUEST['subsetId']);
	else if (isset($_REQUEST['cardSearch']) && isset($_REQUEST['projectId']))
        GetMiscInfo::recursiveCardSearch($_REQUEST['cardSearch'], $_REQUEST['projectId']);
    else if (isset($_REQUEST['cardSearch']))
        GetMiscInfo::recursiveCardSearch($_REQUEST['cardSearch']);
	else if (isset($_REQUEST['removeColumnFromView']))
        GetMiscInfo::removeColumnFromView($_REQUEST['removeColumnFromView'], $_REQUEST['columnName']);
    else if (isset($_REQUEST['CPScardSearch'])) {
        GetMiscInfo::recursiveCardSearchPanelSide($_REQUEST['topps_card_id'], $_REQUEST['card_panel_code'], $_REQUEST['card_panel_side'], $_REQUEST['projectId']);
    } else if (isset($_REQUEST['get_all_subset_cards'])) {
        $card_panel_side = (isset($_REQUEST['card_panel_side'])) ? $_REQUEST['card_panel_side'] : 'F';
        GetMiscInfo::get_all_subset_cps($_REQUEST['subset_id'], $_REQUEST['card_panel_code'], $card_panel_side);
    } else if (isset($_REQUEST['get_all_subset_cards_with_imposed'])) {
        $card_panel_side = (isset($_REQUEST['card_panel_side'])) ? $_REQUEST['card_panel_side'] : 'F';
        GetMiscInfo::get_all_subset_cps_with_imposed($_REQUEST['subset_id'], $_REQUEST['card_panel_code'], $card_panel_side);
    } else if (isset($_REQUEST['get_subs_from_proj'])) {
        GetMiscInfo::get_subsets_from_project($_REQUEST['project_id']);
    } else if (isset($_REQUEST['get_current_status_of_impo_by_project'])) {
        GetMiscInfo::get_current_status_of_impo_by_project($_REQUEST['get_current_status_of_impo_by_project']);
    } else if (isset($_REQUEST['subscribeUserToProject'])) {
        GetMiscInfo::subscribeUserToProject($_REQUEST['user_id'], $_REQUEST['project_id']);
    } else if (isset($_REQUEST['approve_all_in_imposition'])) {
        $imposition_arr = json_decode($_REQUEST['approve_all_in_imposition'], true);
        $subsets_to_update = Array();
        $subsets_to_update_response = Array();
        foreach($imposition_arr as $impo_arr) {
            $subsets_to_update_response = GetMiscInfo::approve_all_in_imposition($impo_arr['imposition_id'], $impo_arr['imposition_side'], $impo_arr['note']);
            $subsets_to_update = array_merge($subsets_to_update, $subsets_to_update_response);
        }
        echo json_encode($subsets_to_update);
    } else if (isset($_REQUEST['check_subset_has_image_errors'])) {
        $projectsTable = new Projects();
        $subsetsTable = new Subsets();
        $project = $projectsTable->fetchById($_REQUEST['project_id']);
        $subset = $subsetsTable->fetchById($_REQUEST['subset_id']);
        if(CardImagesNoZ::doesSubsetHaveImagesErrors($subset, $project))
            echo json_encode(array('has_warnings'=>true));
        else
            echo json_encode(array('has_warnings'=>false));
    } else if (isset($_REQUEST['check_project_code_exists'])) {
        GetMiscInfo::check_project_code_exists($_REQUEST['check_project_code_exists']);
    } else if (isset($_REQUEST['get_vendor_list'])) {
        GetMiscInfo::get_vendor_list();
    } else if (isset($_REQUEST['update_vendor'])) {
        GetMiscInfo::update_vendor(json_decode($_REQUEST['update_vendor'], true));
    } else if(isset($_REQUEST['get_subset_panel_designers'])) {
        GetMiscInfo::get_subset_panel_designers();
    }
?>