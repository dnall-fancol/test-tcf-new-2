<span id="project_info_holder">
    <b>Project:</b>
    <select id="project_select">
    <option value="0">Project</option>
    <?php
    foreach($projects as $project_) {
        if(isset($project) && $project_['id'] == $project['id'])
            $selected = " selected='selected' ";
        else
            $selected = '';

        echo "<option {$selected} value='{$project_['id']}'>{$project_['code']}</option>";
    }
    ?>
    </select>
    <b id="component_select_label_wrap">Component:</b>
    <select id="component_select">
    <?php
    foreach($components as $component_) {
        if(isset($component) && $component_['id'] == $component['id'])
            $selected = " selected='selected' ";
        else
            $selected = '';

        echo "<option {$selected} value='{$component_['id']}'>{$component_['name']}</option>";
    }
    ?>
    </select>
    <b id="subset_select_label_wrap">Subset:</b>
    <select id="subset_select">
    <?php
    foreach($subsets as $subset_) {
        if(isset($subset) && $subset_['id'] == $subset['id'])
            $selected = " selected='selected' ";
        else
            $selected = '';

        echo "<option {$selected} value='{$subset_['id']}'>{$subset_['name']}</option>";
    }
    ?>
    </select>
</span>