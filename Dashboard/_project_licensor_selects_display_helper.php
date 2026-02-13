<span id="project_info_holder">
    <b>Project:</b>
    <select id="project_licensor_select">
    <option value="0">Project</option>
    <?php
    foreach ($projects as $project_) {
        if ((isset($projectOption) && $project_['id'] == $projectOption['id']) || (isset($project) && $project_['id'] == $project['id']))
            $selected = " selected='selected' ";
        else
            $selected = '';

        echo "<option {$selected} value='{$project_['id']}'>{$project_['code']}</option>";
    }
    ?>
    </select>
    <?php if ($load_by_board == 1) {
        $print = 'Board: ';
    } else {
        $print = 'Subset: ';
    }
    ?>
    <!-- <b id="component_select_label_wrap"><?php //echo ($load_by_board == 1) ? 'Board:' : 'Subset:'; ?></b> -->
    <b id="component_select_label_wrap"><?php echo $print; ?></b>
    
    <select id="component_select">        
    <?php

    if ($load_by_board == 1) {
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
                                projects.id='{$project_id}'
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

            if (isset($board_id) && $board_id == $board['board']) {
                $options .= "<option value='board_{$board['board']}' selected>{$name}</option>";
            } else {
                $options .= "<option value='board_{$board['board']}'>{$name}</option>";
            }
        }

        echo $options;
    } else {
        foreach ($components as $component_) {
            echo "<optgroup  label='{$component_['name']}'>";

            $subsets_c = $subsetsTable->fetchByComponent($component_);

            foreach ($subsets_c as $subset_) {
                if (isset($subset) && $subset_['id'] == $subset['id'])
                    $selected = " selected='selected' ";
                else
                    $selected = '';

                echo "<option {$selected} value='{$subset_['id']}'>{$subset_['name']}</option>";
            }

            echo "</optgroup>";
        }

        if (((isset($load_by) && $load_by === 'team') || (isset($projectIsTeamMode)) && $projectIsTeamMode)
                && isset($project_id)
                && $project_id) {
            mysql_query("SET NAMES utf8");

            $resTeam = mysql_query("SELECT
                                    card_subjects.team
                                FROM projects
                                INNER JOIN components ON projects.id = components.project_id
                                INNER JOIN subsets ON components.id = subsets.component_id
                                INNER JOIN cards ON subsets.id = cards.subset_id 
                                INNER JOIN card_panels ON cards.id = card_panels.card_id
                                INNER JOIN card_subjects ON card_panels.id = card_subjects.card_panel_id
                                WHERE
                                    projects.id='{$project_id}'
                                    AND card_subjects.team != ''
                                GROUP BY card_subjects.team
                                ORDER BY card_subjects.team");

            $options = "";
            $options .= "<optgroup  label='Team Mode'>";

            while ($rowTeam = mysql_fetch_assoc($resTeam)) {
                if ($projectTeam == $rowTeam['team']) {
                    $options .= "<option value='team_{$rowTeam['team']}' selected>{$rowTeam['team']}</option>";
                } else {
                    $options .= "<option value='team_{$rowTeam['team']}'>{$rowTeam['team']}</option>";
                }
            }

            $options .= "</optgroup>";

            echo $options;
        }
    }

    ?>
    </select>

    <?php if (($load_by_board == 1)) { ?>
        <b id="select_subset_board" class=""><u>(Show Subsets Instead)</u></b>
    <?php } else { ?>
        <b id="select_subset_board" class=""><u>(Show Boards Instead)</u></b>
    <?php } ?>
</span>