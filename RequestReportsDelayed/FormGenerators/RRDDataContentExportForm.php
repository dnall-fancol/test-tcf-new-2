<div>
    <form action="index.php?view=DataContentExport" method="post">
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

            <select name="settings[subset_name]" id="subset_name">
                <option value="">Subset Name (optional)</option>
            </select>
        </div>
        <div style="margin-top: 20px;">
            <input type="hidden" name="generator" value="RRDDataContentExportGenerator">
            <input type="submit" value="Request Data Content Export" name="requestReport">
        </div>
    </form>
</div>

<script type="text/javascript">
    $(document).ready(function () {
        let $project = $('#project_code')
        let $subsetName = $('#subset_name')

        $project.change(function () {
            let projectCode = $project.val()

            $.getJSON(
                '_getSubsetsForProjectCode.php',
                {
                    project_code: projectCode,
                },
                function (results) {
                    $subsetName.empty();
                    $subsetName.append(`<option value="">Subset Name (optional)</option>`)

                    for (let subsetName of results) {
                        $subsetName.append(`<option value="${subsetName}">${subsetName}</option>`)
                    }
                }
            )
        })

        $project.trigger('change')
    })
</script>