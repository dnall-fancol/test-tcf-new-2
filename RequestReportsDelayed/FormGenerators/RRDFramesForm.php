<div>
    <form action="index.php?view=Frames" method="post">
        <div>
            <label for="project_code">Project</label>

            <select name="settings[project_code]" id="project_code">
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
            <input type="hidden" name="generator" value="RRDFramesGenerator">
            <input type="submit" value="Request Frames Report" name="requestReport">
        </div>
    </form>
</div>