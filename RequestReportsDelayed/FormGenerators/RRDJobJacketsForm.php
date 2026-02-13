<div>
    <form action="index.php?view=JobJackets" method="post">
        <div>
            <label for="active">Project Active</label>

            <select name="settings[active]" id="active">
                <option value="active_only">Active Only</option>
                <option value="inactive_only">Inactive Only</option>
                <option value="any">Any</option>
            </select>
        </div>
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
        <div style="margin-top: 20px;">
            <input type="hidden" name="generator" value="RRDJobJacketsGenerator">
            <input type="submit" value="Request Job Jackets Report" name="requestReport">
        </div>
    </form>
</div>