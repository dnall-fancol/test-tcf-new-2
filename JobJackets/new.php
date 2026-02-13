<?php
require_once('../login/loginChecker.php');
require_once('../includes/class.JobJackets.php');

$projectsT = new Projects();
$jobJacketTypesT = new JobJacketTypes();

$allProjects = $projectsT->fetchActiveAndNotShipped('code');
$allJobJacketTypes = $jobJacketTypesT->fetchAll();
$allSides = array('F', 'B');
?>
    <!DOCTYPE html
            PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
    <html xmlns="http://www.w3.org/1999/xhtml">
    <head>
        <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
        <title>Job Jacket: Create</title>
        <link rel="stylesheet" type="text/css" media="all" href="../css/styles.css"/>
        <link rel="stylesheet" href="job_jackets.css"/>
    </head>
<body>
<div id="contatiner">
<?php include('../includes/header.php'); ?>
<?php include('../includes/menu.php'); ?>
    <div id="content">
        <div id="main_content">
            <div>
                <h5>Add New Job Jacket</h5>
            </div>
            <div>
                <form action="new.php" method="post">
                    <div class="form-group">
                        <label for="job_jacket_project_id">Project</label>

                        <select name="jobJacket[project_id]" id="job_jacket_project_id">
                            <option value=""></option>
                            <?php foreach ($allProjects as $allProject) { ?>
                                <option
                                        value="<?php echo $allProject->id; ?>"><?php echo $allProject->code; ?></option>
                            <?php } ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="job_jacket_job_jacket_type_id">Type</label>

                        <select name="jobJacket[job_jacket_type_id]" id="job_jacket_job_jacket_type_id">
                            <?php foreach ($allJobJacketTypes as $allJobJacketType) { ?>
                                <option
                                        value="<?php echo $allJobJacketType->id; ?>"><?php echo $allJobJacketType->name; ?></option>
                            <?php } ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="job_jacket_card_panel_side">Side</label>

                        <select name="jobJacket[card_panel_side]" id="job_jacket_card_panel_side">
                            <option value="both">Both</option>

                            <?php foreach ($allSides as $allSide) { ?>
                                <option
                                        value="<?php echo $allSide; ?>"><?php echo $allSide; ?></option>
                            <?php } ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <span class="inline-form-ele"><span class="inline-form-title">Dept.:</span> <span
                                    id="department_wrap"></span></span>
                        <span class="inline-form-ele"><span class="inline-form-title">Assignee:</span> <span
                                    id="assignee_wrap"></span></span>
                    </div>

                    <div class="form-group">
                        <label for="job_jacket_proofgroup">Proofgroup (Subset/Board/Imposition)</label>

                        <select name="jobJacket[proofgroup]" id="job_jacket_proofgroup"></select>
                    </div>

                    <div class="form-group">
                        <label for="job_jacket_job_number">Job #</label>

                        <input type="text" name="jobJacket[jobNumber]" id="job_jacket_job_number"/>
                    </div>

                    <div class="form-group">
                        <label for="job_jacket_job_part">Part</label>

                        <input type="text" name="jobJacket[jobPart]" id="job_jacket_job_part"/>
                    </div>

                    <div class="form-group">
                        <label for="job_jacket_note">RT/PC Note (optional)</label>

                        <textarea name="jobJacket[note]" id="job_jacket_note" cols="50"
                                  rows="3"></textarea>
                    </div>

                    <div class="form-group">
                        <label for="job_jacket_note_vds_qc">VDS/QC Note (optional)</label>

                        <textarea name="jobJacket[note_vds_qc]" id="job_jacket_note_vds_qc" cols="50"
                                  rows="3"></textarea>
                    </div>

                    <div class="form-group">
                        <input id="submit_new_job_jacket" type="submit" name="NewSubmit" value="Create Job Jacket">
                        <span id="creating_loading">Creating new job jacket...</span>
                    </div>
                </form>
            </div>
        </div>
    </div>
    <script type="text/javascript" src="assets/jquery-1.9.1.min.js"></script>
    <script type="text/javascript" src="../script/moment2.min.js"></script>
    <script type="text/javascript" src="new.js?v=3"></script>
<?php include('../includes/footer.php'); ?>