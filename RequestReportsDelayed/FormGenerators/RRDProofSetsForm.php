<div>
    <form action="index.php?view=ProofSets" method="post">
        <div>
            <label for="project_code">Project</label>

            <select name="settings[project_code]" id="project_code">
                <option value="">All</option>

                <?php
                require_once('../includes/class.Projects.php');
                $projectsT = new Projects();

                foreach ($projectsT->fetchAllProjects('code') as $project) {
                    echo "<option value='{$project->code}'>{$project->code}</option>";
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
            <input type="hidden" name="generator" value="RRDProofSetsGenerator">
            <input type="submit" value="Request Proof Sets Report" name="requestReport">
        </div>
    </form>
</div>