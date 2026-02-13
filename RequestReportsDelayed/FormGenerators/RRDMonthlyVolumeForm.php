<div>
    <form action="index.php?view=MonthlyVolume" method="post">
        <div>
            <label for="project_category_name">Project Category</label>

            <select name="settings[project_category_name]" id="project_category_name">
                <?php
                require_once('../includes/class.ProjectCategories.php');
                $projectCategoriesT = new ProjectCategories();

                foreach ($projectCategoriesT->fetchActive() as $projectCategory) {
                    $sel = ($projectCategory->name === 'MLB') ? "selected='selected'" : '';
                    echo "<option value='{$projectCategory->name}' {$sel}>{$projectCategory->name}</option>";
                }
                ?>
            </select>
        </div>
        <div>
            <?php
            $estStartDefault = date('Y-m-d', strtotime('first day of this month'));
            ?>
            <label for="estimate_start">Estimate Start</label>
            <input type="date" name="settings[estimate_start]" id="estimate_start"
                   value="<?php echo $estStartDefault; ?>">
        </div>
        <div>
            <?php
            $estEndDefault = date('Y-m-d', strtotime('last day of this month'));
            ?>
            <label for="estimate_end">Estimate End</label>
            <input type="date" name="settings[estimate_end]" id="estimate_end" value="<?php echo $estEndDefault; ?>">
        </div>
        <div style="margin-top: 20px;">
            <input type="hidden" name="generator" value="RRDMonthlyVolumeGenerator">
            <input type="submit" value="Request Monthly Volume Report" name="requestReport">
        </div>
    </form>
</div>