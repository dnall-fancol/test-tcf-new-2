<select class="hide_from_input_watcher_leaver" id="project_select">
	<option value="">Projects</option>
	<?php
	foreach ($selectable_projects as $selectable_project) {
		$selected = '';

		if (isset($project) && $project && $selectable_project->id == $project->id) {
			$selected = 'selected="selected"';
		}

		echo '<option ' . $selected . ' value="' . $selectable_project->id . '">' . $selectable_project->code . '</option>';
	}
	?>
</select>