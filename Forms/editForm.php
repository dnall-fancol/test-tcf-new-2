<?php
require_once('../login/loginChecker.php');
require_once('../includes/class.Forms.php');
require_once('AssignPACKZTemplateToForm.php');

$formsT = new Forms();

if (!$formsT->userHasAccessToManageForms($User)) {
    die('Please request access to this page by contacting dev.');
}

$form = null;

if (!empty($_GET['formId'])) {
    $form = $formsT->fetchById((int)$_GET['formId']);
}

if (!$form) {
    throw new Exception('Invalid form id');
}

$project = $form->getProject();

if (!empty($_POST['submit'])) {
    $form->name_description = trim($_POST['name_description']);
    $form->description_alt = trim($_POST['description_alt']);
    $form->num_slots_total = (int)$_POST['num_slots_total'];
    $form->num_slots_wide = (int)$_POST['num_slots_wide'];

    if (empty($form->num_slots_total) || empty($form->num_slots_wide)) {
        throw new Exception('Number of slots total and number of slots wide must be provided');
    }

    if ($form->num_slots_wide > $form->num_slots_total) {
        throw new Exception('Number of slots wide cannot be greater than total number of slots');
    }

    if (empty($form->description_alt)) {
        $form->description_alt = new Zend_Db_Expr('NULL');
    }

    if (!empty($_POST['bleed'])) {
        $form->bleed = (float)trim($_POST['bleed']);

        if (!$form->bleed) {
            $form->bleed = new Zend_Db_Expr('NULL');
        }
    } else {
        $form->bleed = new Zend_Db_Expr('NULL');
    }

    if (!empty($_POST['sheet_size_w'])) {
        $form->sheet_size_w = (float)trim($_POST['sheet_size_w']);

        if (!$form->sheet_size_w) {
            $form->sheet_size_w = new Zend_Db_Expr('NULL');
        }
    } else {
        $form->sheet_size_w = new Zend_Db_Expr('NULL');
    }

    if (!empty($_POST['sheet_size_h'])) {
        $form->sheet_size_h = (float)trim($_POST['sheet_size_h']);

        if (!$form->sheet_size_h) {
            $form->sheet_size_h = new Zend_Db_Expr('NULL');
        }
    } else {
        $form->sheet_size_h = new Zend_Db_Expr('NULL');
    }

    if (!empty($_POST['gutter_cut'])) {
        $form->gutter_cut = trim($_POST['gutter_cut']);

        if (empty($form->gutter_cut)) {
            $form->gutter_cut = new Zend_Db_Expr('NULL');
        }
    } else {
        $form->gutter_cut = new Zend_Db_Expr('NULL');
    }

    if (!empty($_POST['gripper'])) {
        $form->gripper = (float)trim($_POST['gripper']);

        if (empty($form->gripper)) {
            $form->gripper = new Zend_Db_Expr('NULL');
        }
    } else {
        $form->gripper = new Zend_Db_Expr('NULL');
    }

    if (!empty($_POST['vendor'])) {
        $form->vendor = trim($_POST['vendor']);

        if (empty($form->vendor)) {
            $form->vendor = new Zend_Db_Expr('NULL');
        }
    } else {
        $form->vendor = new Zend_Db_Expr('NULL');
    }

    if (!empty($_POST['printer'])) {
        $form->printer = trim($_POST['printer']);

        if (empty($form->printer)) {
            $form->printer = new Zend_Db_Expr('NULL');
        }
    } else {
        $form->printer = new Zend_Db_Expr('NULL');
    }

    if (!empty($_POST['card_size_w'])) {
        $form->card_size_w = trim($_POST['card_size_w']);

        if (empty($form->card_size_w)) {
            $form->card_size_w = new Zend_Db_Expr('NULL');
        }
    } else {
        $form->card_size_w = new Zend_Db_Expr('NULL');
    }

    if (!empty($_POST['card_size_h'])) {
        $form->card_size_h = trim($_POST['card_size_h']);

        if (empty($form->card_size_h)) {
            $form->card_size_h = new Zend_Db_Expr('NULL');
        }
    } else {
        $form->card_size_h = new Zend_Db_Expr('NULL');
    }

    if (!empty($_POST['space_between_v'])) {
        $form->space_between_v = (float)trim($_POST['space_between_v']);

        if (empty($form->space_between_v)) {
            $form->space_between_v = new Zend_Db_Expr('NULL');
        }
    } else {
        $form->space_between_v = new Zend_Db_Expr('NULL');
    }

    if (!empty($_POST['space_between_h'])) {
        $form->space_between_h = (float)trim($_POST['space_between_h']);

        if (empty($form->space_between_h)) {
            $form->space_between_h = new Zend_Db_Expr('NULL');
        }
    } else {
        $form->space_between_h = new Zend_Db_Expr('NULL');
    }

    $previousPackzTemplate = null;
    $newPackzTemplate = null;

    if (is_string($form->packz_template_path)
            && strlen($form->packz_template_path)) {
        $previousPackzTemplate = $form->packz_template_path;
    }

    if (!empty($_POST['packz_template_path'])) {
        $form->packz_template_path = trim($_POST['packz_template_path']);

        if (empty($form->packz_template_path)) {
            $form->packz_template_path = new Zend_Db_Expr('NULL');
        } else {
            $newPackzTemplate = $form->packz_template_path;
        }
    } else {
        $form->packz_template_path = new Zend_Db_Expr('NULL');
    }

    if (!empty($_POST['slug_visible'])) {
        $form->slug_visible = 1;
    } else {
        $form->slug_visible = 0;
    }

    if ($newPackzTemplate !== $previousPackzTemplate) {
        $assigner = new AssignPACKZTemplateToForm($form);
        $assigner->assign();
    }

    $form->save();
    header("Location: manageGrid.php?formId={$form->id}");
    exit();
}

$packzTemplates = HybridHelpers::getPackzTemplateList();

?>
    <!DOCTYPE html
            PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
    <html xmlns="http://www.w3.org/1999/xhtml">
    <head>
        <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
        <title>Forms: Edit</title>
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
                <h5>
                    Edit Form
                    <?php echo "{$project->code} {$form->name}"; ?>

                    <?php if ($form->name_description) { ?>
                        <br/><b><?php echo $form->name_description; ?></b>
                    <?php } ?>
                </h5>
            </div>
            <div class="add-form-form">
                <form action="editForm.php?formId=<?php echo $form->id; ?>" method="post">
                    <div class="add-form-form-group">
                        <label>Form Name</label>

                        <input type="text" name="name_description"
                               value="<?php echo $form->name_description; ?>"
                               placeholder="<?php echo $form->getFormNameFormatted(); ?>"/>
                    </div>

                    <div class="add-form-form-group">
                        <label>Form Description</label>

                        <input type="text" name="description_alt"
                               value="<?php echo $form->description_alt; ?>"
                               placeholder=""/>
                    </div>

                    <div class="add-form-form-group">
                        <label>Slots Total</label>

                        <input type="number" name="num_slots_total"
                               value="<?php echo $form->num_slots_total; ?>"
                               placeholder="100"/>
                    </div>

                    <div class="add-form-form-group">
                        <label>Slots Wide</label>

                        <input type="number" name="num_slots_wide"
                               value="<?php echo $form->num_slots_wide; ?>"
                               placeholder="20"/>
                    </div>

                    <div class="add-form-form-group">
                        <label>Sheet Size Wide</label>

                        <input type="text" name="sheet_size_w"
                               value="<?php echo $form->sheet_size_w; ?>"
                               placeholder="40"/>
                    </div>

                    <div class="add-form-form-group">
                        <label>Sheet Size Height</label>

                        <input type="text" name="sheet_size_h"
                               value="<?php echo $form->sheet_size_h; ?>"
                               placeholder="28"/>
                    </div>

                    <div class="add-form-form-group">
                        <label>Bleed</label>

                        <input type="text" name="bleed"
                               value="<?php echo $form->bleed; ?>"
                               placeholder="<?php echo $form->getDefaultBleed(); ?>"/>
                    </div>

                    <div class="add-form-form-group">
                        <label>Gutter Cut</label>

                        <input type="text" name="gutter_cut"
                               value="<?php echo $form->gutter_cut; ?>"
                               placeholder="100 up"/>
                    </div>

                    <div class="add-form-form-group">
                        <label>Gripper (MM)</label>

                        <input type="text" name="gripper"
                               value="<?php echo $form->gripper; ?>"
                               placeholder="<?php echo Form::$defaultGripper; ?>"/>
                    </div>

                    <div class="add-form-form-group">
                        <label>Vendor</label>

                        <input type="text" name="vendor"
                               value="<?php echo $form->vendor; ?>"
                               placeholder="GCP"/>
                    </div>

                    <div class="add-form-form-group">
                        <label>Printer</label>

                        <input type="text" name="printer"
                               value="<?php echo $form->printer; ?>"
                               placeholder="GCP"/>
                    </div>

                    <div class="add-form-form-group">
                        <label>Card Size Wide</label>

                        <input type="text" name="card_size_w"
                               value="<?php echo $form->card_size_w; ?>"
                               placeholder="2.5"/>
                    </div>

                    <div class="add-form-form-group">
                        <label>Card Size Height</label>

                        <input type="text" name="card_size_h"
                               value="<?php echo $form->card_size_h; ?>"
                               placeholder="3.5"/>
                    </div>

                    <div class="add-form-form-group">
                        <label>Space Between H</label>

                        <input type="text" name="space_between_h"
                               value="<?php echo $form->space_between_h; ?>"
                               placeholder="<?php echo Form::$defaultSpaceBetween; ?>"/>
                    </div>

                    <div class="add-form-form-group">
                        <label>Space Between V</label>

                        <input type="text" name="space_between_v"
                               value="<?php echo $form->space_between_v; ?>"
                               placeholder="<?php echo Form::$defaultSpaceBetween; ?>"/>
                    </div>

                    <div class="add-form-form-group">
                        <label>Slug Visible</label>

                        <input type="checkbox" name="slug_visible"
                               value="1" <?php if ($form->slug_visible) echo "checked"; ?>/>
                    </div>

                    <div class="add-form-form-group">
                        <label>Packz Template</label>

                        <select name="packz_template_path">
                            <option value="">None</option>
                            <?php foreach ($packzTemplates as $packzTemplate) { ?>
                                <option value="<?php echo $packzTemplate['path']; ?>"
                                        <?php if ($form->packz_template_path == $packzTemplate['path']) echo "selected"; ?>>
                                    <?php echo $packzTemplate['name']; ?>
                                </option>
                            <?php } ?>
                        </select>
                    </div>

                    <div class="add-form-form-group">
                        <input type="submit" name="submit" value="Save Form Settings"/>
                    </div>
                </form>
            </div>
        </div>
    </div>
    <script type="text/javascript" src="//code.jquery.com/jquery-1.9.1.min.js"></script>

    <script type="text/javascript">

    </script>
<?php include('../includes/footer.php'); ?>