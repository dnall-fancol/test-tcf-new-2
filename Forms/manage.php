<?php
require_once('../login/loginChecker.php');
require_once('../includes/class.Forms.php');

$formsT = new Forms();

if (!$formsT->userHasAccessToManageForms($User)) {
    die('Please request access to this page by contacting dev.');
}

$projectsT = new Projects();
$formNameSearch = null;
$formNumberSearch = null;
$focusFormId = null;
$project = null;

if (!empty($_GET['projectId'])) {
    $project = $projectsT->fetchById((int)$_GET['projectId']);
}

if (!$project) {
    throw new Exception('Invalid project id');
}

$formsQ = $formsT->select()->where('project_id = ?', $project->id)->order('name');

if (!empty($_GET['formNameSearch'])) {
    $formNameSearch = trim($_GET['formNameSearch']);

    if ($formNameSearch) {
        $formsQ->where('name_description like ?', "%{$formNameSearch}%");
    }
}

if (!empty($_GET['formNumberSearch'])) {
    $formNumberSearch = (int)trim($_GET['formNumberSearch']);

    if ($formNumberSearch) {
        $formsQ->where('name = ?', $formNumberSearch);
    }
}

if (!empty($_GET['focusFormId'])) {
    $focusFormId = (int)$_GET['focusFormId'];
}

/**
 * @var Form[] $forms
 */
$forms = $formsT->fetchAll($formsQ);

$subsetsForSel = array();
$subsetsForSelRes = mysql_query("SELECT su.id AS id, CONCAT(co.name, ': ', su.name) AS name
                                    FROM projects pr
                                    INNER JOIN components co ON pr.id = co.project_id
                                    INNER JOIN subsets su ON co.id = su.component_id
                                    WHERE pr.id = {$project->id}
                                        AND su.name NOT LIKE 'zzz%'
                                        ORDER BY name");

while ($subsetsForSelRow = mysql_fetch_assoc($subsetsForSelRes)) {
    $subsetsForSel[] = $subsetsForSelRow;
}
?>
    <!DOCTYPE html
            PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
    <html xmlns="http://www.w3.org/1999/xhtml">
    <head>
        <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
        <title>Forms: Manage</title>
        <link rel="stylesheet" type="text/css" media="all" href="../css/styles.css"/>
        <link rel="stylesheet" type="text/css" media="all" href="../css/page_full_width_flow.css"/>
        <link rel="stylesheet" type="text/css" media="all" href="css/manage.css"/>
    </head>
<body>
<div id="contatiner">
<?php include('../includes/header.php'); ?>
<?php include('../includes/menu.php'); ?>
    <div id="content">
        <div id="main_content" class="fullwidth">
            <div>
                <h5>Manage Forms for <b><?php echo $project->code; ?></b></h5>
            </div>
            <div class="add-form-form">
                <div>
                    <h6>Create New Form</h6>
                </div>

                <div class="add-form-form-group">
                    <input type="number" class="add-form-name" id="form_name"
                           placeholder="Form Number"/>
                </div>

                <div class="add-form-form-group">
                    <input type="text" class="add-form-name-" id="form_name_description"
                           placeholder="Form Name"/>
                </div>

                <div class="add-form-form-group">
                    <input type="number" class="add-form-num-slots-total" id="form_num_slots_total"
                           placeholder="Total Number Of Slots"/>
                </div>

                <div class="add-form-form-group">
                    <input type="number" class="add-form-num-slots-wide" id="form_num_slots_wide"
                           placeholder="Number Of Slots Wide"/>
                </div>

                <div class="add-form-form-group">
                    <button id="add-form">Create Form</button>
                </div>
            </div>
            <form class="filter-form" action="manage.php" method="get">
                <label for="formNameSearch">Find Form</label>

                <input type="number" id="formNumberSearch" name="formNumberSearch"
                       value="<?php if ($formNumberSearch) echo $formNumberSearch; ?>"
                       placeholder="Form Number"/>

                <input type="text" id="formNameSearch" name="formNameSearch"
                       value="<?php if ($formNameSearch) echo $formNameSearch; ?>"
                       placeholder="Form Name"/>

                <input type="hidden"
                       name="projectId"
                       value="<?php echo $project->id; ?>"/>

                <input type="submit" value="Search"/>
            </form>
            <div class="clearfix"></div>
            <div class="form-entry-container">
                <?php foreach ($forms as $form) { ?>
                    <div class="form-entry" data-form-id="<?php echo $form->id; ?>"
                         id="form_<?php echo $form->id; ?>">
                        <div class="form-entry-header">
                            <h3>
                                <?php
                                echo $form->name;

                                if ($form->name_description) {
                                    echo "<br/>{$form->name_description}";
                                }
                                ?>
                            </h3>

                            <span class="form-entry-view-details">
                                <a href="form.php?formId=<?php echo $form->id; ?>"
                                   target="_blank">SL Cards</a>

                                <?php if ($form->num_slots_total && $form->num_slots_wide) { ?>
                                    <a href="manageGrid.php?formId=<?php echo $form->id; ?>"
                                       target="_blank">Form Cards</a>
                                <?php } ?>
                            </span>
                        </div>
                        <div>
                            <div>
                                <b>Name</b>: <input type="text" class="form-name-description"
                                                    value="<?php echo $form->name_description; ?>"/>
                            </div>

                            <div>
                                <b>Slots Total</b>: <input type="number" class="form-num-slots"
                                                           data-form-num-slots-prop="num_slots_total"
                                                           value="<?php echo $form->num_slots_total; ?>"/>
                            </div>

                            <div>
                                <b>Slots Wide</b>: <input type="number" class="form-num-slots"
                                                          data-form-num-slots-prop="num_slots_wide"
                                                          value="<?php echo $form->num_slots_wide; ?>"/>
                            </div>
                        </div>
                        <div class="subsets-header"><h4>Subsets</h4></div>
                        <div class="add-subset-form">
                            <select class="add-subset-select">
                                <option value="">Select a subset</option>

                                <?php foreach ($subsetsForSel as $subsetInfo) { ?>
                                    <option value="<?php echo $subsetInfo['id']; ?>"><?php echo $subsetInfo['name']; ?></option>
                                <?php } ?>
                            </select>

                            <button class="add-subset">Add Subset</button>
                        </div>
                        <div class="subsets-wrap">
                            <table class="subsets-list">
                                <tbody>
                                <?php foreach ($form->getFormSubsets() as $formSubset) { ?>
                                    <tr class="form-subset-row" data-form-subset-id="<?php echo $formSubset->id; ?>">
                                        <td><?php echo $formSubset->getSubset()->name; ?></td>
                                        <td>
                                            <button class="remove-form-subset-button"
                                                    title="Remove Subset From Form">
                                                x
                                            </button>
                                        </td>
                                    </tr>
                                <?php } ?>
                                </tbody>
                            </table>
                        </div>
                        <div>
                            <button class="remove-form-button" title="Delete Form Permanently">Delete Form</button>
                        </div>
                    </div>
                <?php } ?>
            </div>
            <div class="clearfix"></div>
        </div>
    </div>
    <script type="text/javascript" src="//code.jquery.com/jquery-1.9.1.min.js"></script>

    <script type="text/javascript">
        let formNameSearch = <?php echo json_encode($formNameSearch); ?>;
        let formNumberSearch = <?php echo json_encode($formNumberSearch); ?>;
        let focusFormId = <?php echo json_encode($focusFormId); ?>;
        let projectId = <?php echo json_encode($project->id); ?>;
    </script>

    <script type="text/javascript" src="js/manage.js"></script>
<?php include('../includes/footer.php'); ?>