<div class="design-schedule-header" id="title_top_line">
    <h5><?php include '_ds_project_picker.php';
        echo $project->name; ?></h5>

    <div class="float_right">
        <span>
            <b>AD:</b>
            <?php
            if ($ad = $project->get_manager('art_director')) {
                echo $ad->getFirstInitialLastName();
            }
            ?>
        </span>
        <span>
            <b>APM:</b>
            <?php
            if ($apm = $project->get_manager('associate_project_manager')) {
                echo $apm->getFirstInitialLastName();
            }
            ?>
        </span>
        <span>
            <b>Designer 1:</b>
            <?php
            if ($leadDesigner = $project->get_manager('lead_designer')) {
                echo $leadDesigner->getFirstInitialLastName();
            }
            ?>
        </span>
        <span>
            <b>Designer 2:</b>
            <?php
            if ($designer = $project->get_manager('designer')) {
                echo $designer->getFirstInitialLastName();
            }
            ?>
        </span>
        <span>
            <b>Masterer:</b>
            <?php
            if ($masterer = $project->get_manager('mastered_by')) {
                echo $masterer->getFirstInitialLastName();
            }
            ?>
        </span>
    </div>
</div>