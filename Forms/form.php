<?php
require_once('../login/loginChecker.php');
require_once('../includes/class.Forms.php');

$formsT = new Forms();

if (!$formsT->userHasAccessToViewForms($User)) {
    die('Please request access to this page by contacting dev.');
}

if (empty($_GET['formId'])) {
    die('No form id provided');
}

$formId = (int)$_GET['formId'];

if (!$formId || $formId < 1) {
    die('Invalid form id');
}

/**
 * @var Form $form
 */
$form = $formsT->fetchById($formId);

if (!$form) {
    die('Form not found');
}

$project = $form->getProject();
?>
    <!DOCTYPE html
            PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
    <html xmlns="http://www.w3.org/1999/xhtml">
    <head>
        <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
        <title>Forms: <?php echo "{$project->code} - {$form->name}"; ?></title>
        <link rel="stylesheet" type="text/css" media="all" href="../css/styles.css"/>
        <link rel="stylesheet" type="text/css" media="all" href="../css/page_full_width_flow.css"/>
        <link rel="stylesheet" type="text/css" media="all" href="css/form.css"/>
    </head>
<body>
<div id="contatiner">
<?php include('../includes/header.php'); ?>
<?php include('../includes/menu.php'); ?>
    <div id="content">
        <div id="main_content" class="fullwidth">
            <div>
                <h5>Form <b><?php echo "{$project->code} - {$form->name}"; ?></b></h5>
            </div>
            <div class="filter-form">
                <label for="subsetSearch">Find Subset</label>

                <input type="text" id="subsetSearch" name="subsetSearch"
                       placeholder="Component/Subset Name Search"/>
            </div>
            <div class="clearfix"></div>
            <div class="form-subset-entry-container">
                <?php foreach ($form->getFormSubsets() as $formSubset) { ?>
                    <?php
                    $subset = $formSubset->getSubset();
                    $component = $subset->getComponent();
                    ?>
                    <div class="form-subset-entry"
                         data-form-subset-id="<?php echo $formSubset->id; ?>"
                         data-form-subset-name="<?php echo "{$component->name} {$subset->name}"; ?>"
                         id="form_subset_<?php echo $formSubset->id; ?>">
                        <div class="form-subset-entry-header">
                            <h3>
                                <a href="../Dashboard/DashSubsetDetails.php?subsetId=<?php echo $subset->id; ?>"
                                   class="dashboard-link"
                                   title="View Dashboard"
                                   target="_blank">
                                    <img src="../images/icons/board.png" alt="View Dashboard"/>
                                </a>

                                <?php echo "{$component->name}: {$subset->name}"; ?>
                            </h3>
                        </div>
                        <div class="form-subset-cards-wrap">
                            <table class="form-subset-cards-list">
                                <thead>
                                <tr>
                                    <th>Card</th>
                                    <th>Panel</th>
                                    <th></th>
                                </tr>
                                </thead>
                                <tbody>
                                <?php foreach ($formSubset->getCards() as $cardRow) { ?>
                                    <tr class="form-subset-row"
                                        data-form-subset-rex-card-id="<?php echo $cardRow['rex_card_id']; ?>"
                                        data-form-subset-rex-card-panel-id="<?php echo $cardRow['rex_card_panel_id']; ?>"
                                        data-form-subset-panel-code="<?php echo $cardRow['panel_code']; ?>"
                                        data-form-subset-topps-card-id="<?php echo $cardRow['topps_card_id']; ?>">
                                        <td><?php echo $cardRow['topps_card_id']; ?></td>
                                        <td><?php echo $cardRow['panel_code']; ?></td>
                                        <td>
                                            <a href="../Dashboard/DashSubsetDetails.php?subsetId=<?php echo $subset->id; ?>&cardId=<?php echo $cardRow['rex_card_id']; ?>"
                                               title="View Dashboard"
                                               class="dashboard-link"
                                               target="_blank">
                                                <img src="../images/icons/board.png" alt="View Dashboard"/>
                                            </a>
                                        </td>
                                    </tr>
                                <?php } ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                <?php } ?>
            </div>
            <div class="clearfix"></div>
        </div>
    </div>
    <script type="text/javascript" src="//code.jquery.com/jquery-1.9.1.min.js"></script>
    <script type="text/javascript" src="js/form.js"></script>
<?php include('../includes/footer.php'); ?>