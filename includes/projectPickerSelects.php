<?php

require_once('../includes/config.inc.php');
require_once('../includes/class.Projects.php');
require_once('../includes/class.Components.php');
require_once('../includes/class.Subsets.php');
require_once('../includes/class.RampageToppsJobs.php');

class ProjectPickerSelects
{
    public static function getAvailableProjects()
    {
        $projectsTable = new Projects();
        $projects = $projectsTable->fetchActive('code ASC');

        return $projects;
    }

    public static function getAvailableComponents($projectId)
    {
        $componentsTable = new Components();
        $components = $componentsTable->fetchByProject($projectId, 'name ASC');

        return $components;
    }

    public static function getAvailableSubsets($projectId)
    {
        $subsetsTable = new Subsets();
        $subsets = $subsetsTable->fetchByProject($projectId, 'name ASC');

        return $subsets;
    }

    public static function buildProjectSelectJson()
    {
        $projects = self::getAvailableProjects();
        echo json_encode($projects);
    }

    public static function buildProjectSelect($projectId = null, $with_full_name = true)
    {
        $projects = self::getAvailableProjects();
        $optionsStr = "";

        if ($projectId != null) {
            $projId = $projectId;
        } else {
            $projId = 0;
        }

        foreach ($projects as $project) {
            if ($with_full_name)
                $project_nm = "{$project['code']} - {$project['name']}";
            else
                $project_nm = $project['code'];

            if ($projId == $project['id'])
                $optionsStr .= "<option selected='selected' value=\"{$project['id']}\">{$project_nm}</option>";
            else
                $optionsStr .= "<option value=\"{$project['id']}\">{$project_nm}</option>";
        }

        echo $optionsStr;
    }

    public static function buildComponentSelect($projectId, $componentId = null)
    {
        $components = self::getAvailableComponents($projectId);
        $optionsStr = "";

        foreach ($components as $component) {
            if ($componentId && $componentId == $component['id'])
                $optionsStr .= "<option selected value=\"{$component['id']}\">{$component['name']}</option>";
            else
                $optionsStr .= "<option value=\"{$component['id']}\">{$component['name']}</option>";
        }

        echo $optionsStr;
    }

    public static function buildImpositionSelect($projectId)
    {
        $optionsStr = "";

        $res = mysql_query("SELECT
                                    i.name,
                                    i.id AS imposition_id
                                FROM imposition AS i
                                WHERE
                                    i.project_id={$projectId}
                                    AND i.name NOT LIKE '%scat%' AND i.description NOT LIKE '%scat%'
                                GROUP BY i.name
                                ORDER BY i.name");

        while ($imposition = mysql_fetch_object($res)) {
            $optionsStr .= "<option value=\"{$imposition->imposition_id}\">{$imposition->name}</option>";
        }

        echo $optionsStr;
    }

    public static function buildScatterSelect($projectId)
    {
        $res = mysql_query("SELECT ps.id, ps.file_name job_name
                                FROM proof_sets ps
                                INNER JOIN proof_set_pages psp ON ps.id = psp.proof_set_id
                                INNER JOIN projects pr ON psp.project_code = pr.code
                                INNER JOIN proof_set_types pst ON ps.proof_set_type = pst.id
                                WHERE
                                    pr.id = {$projectId}
                                    AND pst.name = 'scatter'
                                GROUP BY ps.id");

        $optionsStr = "";

        while ($scatter = mysql_fetch_object($res)) {
            $jobnm = substr($scatter->job_name, 0, strpos($scatter->job_name, '.'));
            $optionsStr .= "<option value=\"{$scatter->id}\">{$jobnm}</option>";
        }

        echo $optionsStr;
    }

    public static function buildSubsetSelect($projectId, $use_array = false)
    {
        $subsets = self::getAvailableSubsets($projectId);
        $optionsStr = "";

        if ($use_array) {
            $subs = array();
            $i = 0;
            foreach ($subsets as $subset) {
                $subs[$i]['id'] = "{$subset['id']}";
                $subs[$i]['name'] = "{$subset['name']}";
                $i++;
            }
            echo json_encode($subs);
        } else {
            foreach ($subsets as $subset) {
                $optionsStr .= "<option value=\"{$subset['id']}\">{$subset['name']}</option>";
            }
            echo $optionsStr;
        }
    }

    public static function buildJobBagStickerGroupSelect($projectId)
    {
        $optionsStr = "";
        $subsets = self::getAvailableSubsets($projectId);
        foreach ($subsets as $subset) {
            $optionsStr .= "<option value=\"{$subset['id']}\">{$subset['name']}</option>";
        }
        $resTds = mysql_query("SELECT id, imposition_name FROM topps_daily_schedule_rows WHERE project_id={$projectId} AND imposition_name<>''");
        while ($row = mysql_fetch_assoc($resTds)) {
            $optionsStr .= "<option value=\"imposition_{$row['id']}\">{$row['imposition_name']}</option>";
        }
        echo $optionsStr;
    }

    public static function buildSubsetSelectPrefixComponent($projectId)
    {
        $subsetsTable = new Subsets();

        $res = mysql_query("SELECT su.name, su.id, co.name AS component_name
                                FROM projects pr
                                INNER JOIN components co ON pr.id = co.project_id
                                INNER JOIN subsets su ON co.id = su.component_id
                                WHERE
                                    pr.id={$projectId}
                                    AND su.is_master_multi=0
                                ORDER BY co.name, su.name");

        $optionsStr = "";

        while ($subset = mysql_fetch_assoc($res)) {
            $subset_o = $subsetsTable->fetchById($subset['id']);
            $subset_name_ = ($subset_o) ? $subset_o->gName() : $subset['name'];

            $optionsStr .= "<option value=\"{$subset['id']}\">{$subset['component_name']} - {$subset_name_}</option>";
        }

        echo $optionsStr;
    }

    public static function buildSubsetSelectComp($componentId)
    {
        $res = mysql_query("SELECT su.* FROM subsets su WHERE su.component_id={$componentId} ORDER BY su.name");
        $optionsStr = "";

        while ($subset = mysql_fetch_assoc($res)) {
            $optionsStr .= "<option value=\"{$subset['id']}\">{$subset['name']}</option>";
        }
        echo $optionsStr;
    }

    public static function buildBoardSelect($projectId)
    {
        $res = mysql_query("SELECT
                                    card_panels.board,
                                    projects.id,
                                    board_status.alias
                                FROM projects
                                INNER JOIN components ON projects.id = components.project_id
                                INNER JOIN subsets ON components.id = subsets.component_id
                                INNER JOIN cards ON subsets.id = cards.subset_id
                                INNER JOIN card_panels ON cards.id = card_panels.card_id
                                LEFT JOIN board_status ON projects.id = board_status.project_id
                                                       AND card_panels.board = board_status.board
                                WHERE
                                    projects.id='{$projectId}'
                                   AND card_panels.board!='0'");

        $subs = array();
        while ($board = mysql_fetch_assoc($res)) {
            $subs[$board['board']]['id'] = "{$board['board']}";

            if (!empty($board['alias']))
                $subs[$board['board']]['name'] = "{$board['alias']} (Board {$board['board']})";
            else
                $subs[$board['board']]['name'] = "{$board['board']}";
        }
        echo json_encode($subs);
    }

    public static function buildBoardSelectOptions($projectId)
    {
        $res = mysql_query("SELECT DISTINCT card_panels.board
                                FROM projects
                                INNER JOIN components ON projects.id = components.project_id
                                INNER JOIN subsets ON components.id = subsets.component_id
                                INNER JOIN cards ON subsets.id = cards.subset_id
                                INNER JOIN card_panels ON cards.id = card_panels.card_id
                                WHERE
                                    projects.id='{$projectId}'
                                    AND cards.active
                                   AND card_panels.board!='0'
                                ORDER BY card_panels.board");

        $options = "";

        while ($board = mysql_fetch_assoc($res)) {
            $options .= "<option value='{$board['board']}'>{$board['board']}</option>";
        }

        echo $options;
    }

    public static function buildBoardSubsetSelect($component_id)
    {
        $component_id = (int)$component_id;

        $resProject = mysql_query("SELECT projects.id, projects.code, projects.team_mode
            FROM components 
            INNER JOIN projects ON components.project_id = projects.id
            WHERE 
                components.id={$component_id}");

        $rowProject = mysql_fetch_assoc($resProject);

        $resBoard = mysql_query("SELECT
                                    card_panels.board,
                                    projects.id,
                                    board_status.alias
                                FROM projects
                                INNER JOIN components ON projects.id = components.project_id
                                INNER JOIN subsets ON components.id = subsets.component_id
                                INNER JOIN cards ON subsets.id = cards.subset_id
                                INNER JOIN card_panels ON cards.id = card_panels.card_id
                                LEFT JOIN board_status ON projects.id = board_status.project_id
                                                       AND card_panels.board = board_status.board
                                WHERE
                                    components.id='{$component_id}'
                                   AND card_panels.board!='0'
                                GROUP BY card_panels.board
                                ORDER BY board_status.alias, card_panels.board");

        $resSubset = mysql_query("SELECT
                                        su.name,
                                        su.id
                                      FROM projects
                                      INNER JOIN components ON projects.id = components.project_id
                                      INNER JOIN subsets su ON components.id = su.component_id
                                      WHERE components.id={$component_id}
                                      ORDER BY su.name");

        $options = "";

        while ($board = mysql_fetch_assoc($resBoard)) {
            if (!empty($board['alias']))
                $name = "{$board['alias']} (Board {$board['board']})";
            else
                $name = "Board {$board['board']}";

            $options .= "<option value='board_{$board['board']}'>{$name}</option>";
        }

        while ($subset = mysql_fetch_assoc($resSubset)) {
            $options .= "<option value='subset_{$subset['id']}'>{$subset['name']}</option>";
        }

        if ($rowProject && $rowProject['team_mode']) {
            mysql_query("SET NAMES utf8");

            $resTeams = mysql_query("SELECT DISTINCT 
                    cs.team
                FROM projects pr 
                INNER JOIN components c ON pr.id = c.project_id
                INNER JOIN subsets s ON c.id = s.component_id
                INNER JOIN cards ca ON s.id = ca.subset_id
                INNER JOIN card_panels cp ON ca.id = cp.card_id
                INNER JOIN card_subjects cs ON cp.id = cs.card_panel_id
                WHERE 
                    pr.id = {$rowProject['id']}
                    AND ca.active = 1
                    AND ca.do_not_compose = ''
                    AND cs.team != ''
                ORDER BY cs.team");

            $options .= "<optgroup label='Team Mode'>";

            while ($rowTeam = mysql_fetch_assoc($resTeams)) {
                $options .= "<option value='team_{$rowTeam['team']}'>{$rowTeam['team']}</option>";
            }

            $options .= "</optgroup>";
        }

        echo $options;
    }

    public static function buildPanelSelect($component_id, $group)
    {
        $where = "";

        $grp_a = explode('_', $group);
        if ($grp_a[0] == 'board') {
            $where .= "AND card_panels.board={$grp_a[1]}";
        } else {
            $where .= "AND subsets.id={$grp_a[1]}";
        }

        $res = mysql_query("SELECT DISTINCT
                                    subset_panels.panel_code
                                FROM projects
                                INNER JOIN components ON projects.id = components.project_id
                                INNER JOIN subsets ON components.id = subsets.component_id
                                INNER JOIN cards ON subsets.id = cards.subset_id
                                INNER JOIN card_panels ON cards.id = card_panels.card_id
                                INNER JOIN subset_panels ON card_panels.subset_panel_id = subset_panels.id
                                WHERE
                                    components.id='{$component_id}'
                                    {$where}
                                ORDER BY subset_panels.panel_code");

        $options = "";
        while ($row = mysql_fetch_assoc($res)) {
            $options .= "<option value='{$row['panel_code']}'>{$row['panel_code']}</option>";
        }

        echo $options;
    }


    public static function buildComponentSubsetSelect($projectId, $withTeams = false)
    {
        $components = self::getAvailableComponents($projectId);
        $optionsStr = "";

        $optionsStr .= "<option value='0'>Select...</option>";
        foreach ($components as $component) {

            if ($component['id']) {

                $optionsStr .= "<optgroup  label='{$component['name']}'>";

                $res = mysql_query("SELECT su.* FROM subsets su WHERE su.component_id={$component['id']} ORDER BY su.name");
                while ($subset = mysql_fetch_assoc($res)) {
                    $optionsStr .= "<option value=\"{$subset['id']}\">{$subset['name']}</option>";
                }
                $optionsStr .= "</optgroup>";
            }

        }

        if ($withTeams) {
            $resTeam = mysql_query("SELECT
                                    card_subjects.team
                                FROM projects
                                INNER JOIN components ON projects.id = components.project_id
                                INNER JOIN subsets ON components.id = subsets.component_id
                                INNER JOIN cards ON subsets.id = cards.subset_id 
                                INNER JOIN card_panels ON cards.id = card_panels.card_id
                                INNER JOIN card_subjects ON card_panels.id = card_subjects.card_panel_id
                                WHERE
                                    projects.id='{$projectId}'
                                    AND card_subjects.team != ''
                                GROUP BY card_subjects.team
                                ORDER BY card_subjects.team");

            $optionsStr .= "<optgroup  label='Team Mode'>";

            while ($rowTeam = mysql_fetch_assoc($resTeam)) {
                $optionsStr .= "<option value=\"team_{$rowTeam['team']}\">{$rowTeam['team']}</option>";
            }

            $optionsStr .= "</optgroup>";
        }

        echo $optionsStr;
    } 
    
    public static function buildComponentSubsetDNCSelect($projectId)
    {
        $components = self::getAvailableComponents($projectId);
        $optionsStr = "";

        $optionsStr .= "<option value='0'>Select...</option>";
        foreach ($components as $component) {

            if ($component['id']) {

                $optionsStr .= "<optgroup  label='{$component['name']}'>";

                $subsetsTable = new Subsets();
                $subsets = $subsetsTable->fetchByComponent($component['id'], 'name ASC');

                foreach($subsets as $subset){
                    if(!$subset->all_dnc()) { 
                        $optionsStr .= "<option value=\"{$subset['id']}\">{$subset['name']}</option>";
                    }
                }
                $optionsStr .= "</optgroup>";
            }

        }

        echo $optionsStr;
    }

    


    public static function existBoardbyProject($projectId)
    {
        $resBoard = mysql_query("SELECT
                                    count(*)
                                    FROM projects
                                    INNER JOIN components ON projects.id = components.project_id
                                    INNER JOIN subsets ON components.id = subsets.component_id
                                    INNER JOIN cards ON subsets.id = cards.subset_id
                                    INNER JOIN card_panels ON cards.id = card_panels.card_id
                                    LEFT JOIN board_status ON projects.id = board_status.project_id
                                                        AND card_panels.board = board_status.board
                                    WHERE
                                    projects.id='{$projectId}'
                                    AND card_panels.board!='0'
                                    GROUP BY card_panels.board
                                    ORDER BY board_status.alias, card_panels.board");


        $row = mysql_fetch_row($resBoard);
        // var_dump($row[0]);die;
        echo $row[0];
    }

    public static function buildPanelSelectAnyComponent($component_id, $group)
    {
        $grp_a = explode('_', $group);
        $csJoin = '';

        if ($grp_a[0] === 'board') {
            $where = " card_panels.board={$grp_a[1]} ";
            $componentsT = new Components();
            $component = $componentsT->fetchById($component_id, true);
            $project = $component->getProject();
            $where .= " AND projects.id = {$project->id} ";
        } else if ($grp_a[0] === 'team') {
            $csJoin = " INNER JOIN card_subjects ON card_panels.id = card_subjects.card_panel_id ";
            $where = " card_subjects.team='{$grp_a[1]}' ";
            $componentsT = new Components();
            $component = $componentsT->fetchById($component_id, true);
            $project = $component->getProject();
            $where .= " AND projects.id = {$project->id} ";
        } else {
            $where = " subsets.id={$grp_a[1]} ";
        }

        $res = mysql_query("SELECT DISTINCT
                                    subset_panels.panel_code
                                FROM projects
                                INNER JOIN components ON projects.id = components.project_id
                                INNER JOIN subsets ON components.id = subsets.component_id
                                INNER JOIN cards ON subsets.id = cards.subset_id
                                INNER JOIN card_panels ON cards.id = card_panels.card_id
                                INNER JOIN subset_panels ON card_panels.subset_panel_id = subset_panels.id
                                {$csJoin}
                                WHERE
                                    {$where}
                                ORDER BY subset_panels.panel_code");

        $options = "";

        while ($row = mysql_fetch_assoc($res)) {
            $options .= "<option value='{$row['panel_code']}'>{$row['panel_code']}</option>";
        }

        echo $options;
    }

    public static function buildComponentBoardSelect($projectId)
    {
        $resBoard = mysql_query("SELECT
                                    card_panels.board,
                                    projects.id,
                                    board_status.alias
                                FROM projects
                                INNER JOIN components ON projects.id = components.project_id
                                INNER JOIN subsets ON components.id = subsets.component_id
                                INNER JOIN cards ON subsets.id = cards.subset_id
                                INNER JOIN card_panels ON cards.id = card_panels.card_id
                                LEFT JOIN board_status ON projects.id = board_status.project_id
                                                       AND card_panels.board = board_status.board
                                WHERE
                                projects.id='{$projectId}'
                                   AND card_panels.board!='0'
                                GROUP BY card_panels.board
                                ORDER BY board_status.alias, card_panels.board");

        $options = "";
        $options .= "<option value='0'>Select...</option>";

        while ($board = mysql_fetch_assoc($resBoard)) {

            if (!empty($board['alias']))
                $name = "{$board['alias']} (Board {$board['board']})";
            else
                $name = "Board {$board['board']}";

            $options .= "<option value='board_{$board['board']}'>{$name}</option>";
        }

        echo $options;
    }

    //DEV
    public static function buildSubsetSelectPrefixComponentTable($projectId)
    {
        $subsetsTable = new Subsets();

        $query = "SELECT su.name, su.id, co.name AS component_name
        FROM projects pr
        INNER JOIN components co ON pr.id = co.project_id
        INNER JOIN subsets su ON co.id = su.component_id
        WHERE
            pr.id={$projectId}
            AND su.is_master_multi=0
        ORDER BY su.name";

        $res = mysql_query($query);

        if( mysql_fetch_assoc($res) == ""){
            $optionsStr = " <span style='font-weight: 900; color: red;'>Please select a project</span>";
        }else{
            $res = mysql_query($query);
            $optionsStr = " <table id='subset_select' style='width: auto;' class='table table-bordered table-condensed table-hover table-striped'>";
            $optionsStr .= "<thead>";
            $optionsStr .= "    <tr>";
            $optionsStr .= "        <th scope='col'>Select one or more subsets:</th>";
            $optionsStr .= "    </tr>";
            $optionsStr .= "</thead>";
            
            while ( $subset = mysql_fetch_assoc($res)) {

                $subset_o = $subsetsTable->fetchById($subset['id']);
                $subset_name_ = ($subset_o) ? $subset_o->gName() : $subset['name'];

                $optionsStr .= "<tr>";
                $optionsStr .= "  <td class='subset'><input class='subset_check' type='checkbox' id='{$subset['id']}'> <label for='{$subset['id']}' class='subset-label' data-id='{$subset['id']}'> {$subset_name_}</label></td>";
                $optionsStr .= "</tr>";
            }
            $optionsStr .= "</table>";
        }
        echo $optionsStr;
    }


    //DEV
    public static function buildComponentSellSheetSelect($project, $subset_id)
    {
        $optionsStr = '';
        $subsets = array();
        $images_arr = array();
        $subsetsTable = new Subsets();

        $dir = "\\\\192.168.14.202\\main\\t\\topps\CARDS\\Sales_Images";
        $files = glob($dir."\\{$project}*");

        echo "<option value=''>Select ...</option>";
            foreach($files as $files_) {    
                if($files_ == "." || $files_ == ".." || $files_ == ".DS_Store") continue;         
                if(is_dir($files_)) continue; 
                
                $img = str_replace($dir.'\\', '', $files_);
                $image = substr($img , 0, 11);
                $subset = $subsetsTable->getByCardName($image); 
                if(isset($subset->name)){
                    $images_arr[$subset->name][] = $img;   
                    if(substr_count($files_, '.psd') > 0)continue;            
                    if (!in_array($subset->name, $subsets)) {
                        array_push($subsets, $subset->name);
                        if($subset->id == $subset_id)
                            $selected = " selected='selected' ";
                        else
                            $selected = '';
                        echo "<option {$selected} value='{$subset->id}'>{$subset->name}</option>";
                    }
                }
            }
        echo $optionsStr;
    }
    

}

if (isset($_POST['getProjects'])) {
    if (isset($_POST['projectId']))
        ProjectPickerSelects::buildProjectSelect($_POST['projectId']);
    else if (isset($_POST['with_only_code']))
        ProjectPickerSelects::buildProjectSelect(null, false);
    else
        ProjectPickerSelects::buildProjectSelect();
} else if (isset($_POST['getProjectsJson'])) {
    ProjectPickerSelects::buildProjectSelectJson();
} else if (isset($_POST['getSubsetsFromProject'])) {
    if (isset($_POST['return_array']))
        ProjectPickerSelects::buildSubsetSelect($_POST['projectId'], true);
    else if (isset($_POST['prefix_component']))
        ProjectPickerSelects::buildSubsetSelectPrefixComponent($_POST['projectId']);
    else if (isset($_POST['buildJobBagStickerGroupSelect']))
        ProjectPickerSelects::buildJobBagStickerGroupSelect($_POST['projectId']);
    else if (isset($_POST['prefix_component_table']))//dev
        ProjectPickerSelects::buildSubsetSelectPrefixComponentTable($_POST['projectId']);
    else
        ProjectPickerSelects::buildSubsetSelect($_POST['projectId']);
} else if (isset($_POST['getBoardsFromProject'])) {
    ProjectPickerSelects::buildBoardSelect($_POST['projectId']);
} else if (isset($_POST['getBoardsFromProjectOptions'])) {
    ProjectPickerSelects::buildBoardSelectOptions($_POST['projectId']);
} else if (isset($_POST['projectId'])) {
    if (isset($_POST['componentId']))
        ProjectPickerSelects::buildComponentSelect($_POST['projectId'], $_POST['componentId']);
    else if (isset($_POST['get_impos']))
        ProjectPickerSelects::buildImpositionSelect($_POST['projectId']);
    else if (isset($_POST['get_scatters']))
        ProjectPickerSelects::buildScatterSelect($_POST['projectId']);
    else
        ProjectPickerSelects::buildComponentSelect($_POST['projectId']);
} else if (isset($_POST['projectId']))
    ProjectPickerSelects::buildSubsetSelect($_POST['projectId']);
else if (isset($_POST['componentId']))
    ProjectPickerSelects::buildBoardSubsetSelect($_POST['componentId']);
else if (isset($_POST['panelSelectComponentId']))
    ProjectPickerSelects::buildPanelSelect($_POST['panelSelectComponentId'], $_POST['panelSelectGroup']);
else if (isset($_POST['buildPanelSelectAnyComponent']))
    ProjectPickerSelects::buildPanelSelectAnyComponent($_POST['buildPanelSelectAnyComponent'], $_POST['panelSelectGroupId']);
else if (isset($_POST['fetchByComponent']))
    ProjectPickerSelects::buildSubsetSelectComp($_POST['fetchByComponent']);
else if (isset($_POST['projectLicensor'])) {
    $withTeams = !empty($_POST['withTeams']);

    ProjectPickerSelects::buildComponentSubsetSelect($_POST['projectLicensor'], $withTeams);

} else if (isset($_POST['existBoardbyProject'])) {
    ProjectPickerSelects::existBoardbyProject($_POST['existBoardbyProject']);

} else if (isset($_POST['boardLicensor'])) {
    ProjectPickerSelects::buildComponentBoardSelect($_POST['boardLicensor']);

}else if (isset($_POST['projectBilling'])) {
    ProjectPickerSelects::buildComponentSubsetDNCSelect($_POST['projectBilling']);

}else if (isset($_POST['projectSellSheet'])) {
    ProjectPickerSelects::buildComponentSellSheetSelect($_POST['project'], $_POST['subset_id']);

}

?>