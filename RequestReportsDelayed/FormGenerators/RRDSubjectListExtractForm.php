<div>
    <form action="index.php?view=SubjectListExtract" method="post">
        <div>
            <p style="font-weight: bold;">Please select a CY OR project code.</p>
        </div>
        <div>
            <label for="cy">CY</label>
            <select name="settings[cy]" id="cy">
                <option value=""></option>
                <?php
                $curYr = (int)date('y');
                $endYr = $curYr + 2;

                for ($i = 10; $i <= $endYr; $i++) {
                    echo "<option value='{$i}'>{$i}</option>";
                }
                ?>
            </select>
        </div>
        <div>
            <label for="project_code">Project Code</label>
            <select name="settings[project_code]" id="project_code">
                <option value=""></option>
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
            <input type="hidden" name="generator" value="RRDSubjectListExtractGenerator">
            <input type="submit" value="Request Subject List Extract" name="requestReport">
        </div>
    </form>
</div>