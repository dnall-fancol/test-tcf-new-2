<?php
ini_set("max_execution_time", "60");
set_time_limit(60);

require_once('../login/loginChecker.php');
require_once('../includes/class.Projects.php');
require_once('../includes/class.CardImages.php');
require_once('../Dashboard/class.CardImagesNoZ.php');

$projectsT = new Projects();
$projects = $projectsT->fetchActiveAndNotShipped('code');
$selectedProject = null;

/**
 * @var CardImagesNoZ[]|null $cardImageZs
 */
$cardImageZs = null;

if (!empty($_GET['projectCode'])) {
    $selectedProjectCode = trim($_GET['projectCode']);

    if (!empty($selectedProjectCode)) {
        $selectedProject = $projectsT->fetchByCode($selectedProjectCode);
    }
}

if ($selectedProject) {
    $resImages = CardImagesNoZ::getImageStatusDisplayProject($selectedProject);

    $cardImageZs = CardImagesNoZ::load_res_full_info(
        $resImages,
        array('code' => $selectedProject->code),
        false,
        false,
        true
    );
}

?>
    <!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN"
            "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
    <html xmlns="http://www.w3.org/1999/xhtml">
    <head>
        <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
        <title>TCF Ready For Comp Summary</title>
        <link rel="stylesheet" type="text/css" media="all" href="../css/styles.css"/>
        <link rel="stylesheet" type="text/css" media="all" href="../css/page_full_width_flow.css"/>
        <link rel="stylesheet" type="text/css" media="all" href="../css/subset_images_styles.css"/>
        <link rel="stylesheet" type="text/css" media="all" href="../script/tablesorter-2.17.3/css/theme.default.css"/>
        <style type="text/css">
            #main_content {
                width: 99% !important;
            }

            .summary-wrap {
                margin-top: 10px;
            }

            .summary-table {
                width: auto;
            }

            .filters {
                margin-top: 10px;
            }

            .clearfix:after {
                content: ".";
                visibility: hidden;
                display: block;
                height: 0;
                clear: both;
            }
        </style>
    </head>
<body>
<div id="contatiner">
<?php include('../includes/header.php'); ?>
<?php include('../includes/menu.php'); ?>
    <div id="content">
        <div id="main_content" class="fullwidth">
            <h5>Ready For Comp Summary</h5>
            <div class="filters">
                <form method="get" action="readyForComp.php">
                    <div class="filter-inline">
                        <label for="project_code_filter">Project</label>
                        <select id="project_code_filter" name="projectCode">
                            <option value="">Select a project</option>

                            <?php foreach ($projects as $project) { ?>
                                <option <?php if ($selectedProject && $selectedProject['code'] === $project['code']) echo 'selected'; ?>
                                        value="<?php echo $project['code']; ?>"><?php echo $project['code']; ?></option>
                            <?php } ?>
                        </select>
                    </div>
                    <div class="filter-inline">
                        <input type="submit" value="Submit" class="">
                    </div>
                </form>
            </div>
            <div class="clearfix"></div>
            <?php if ($cardImageZs) { ?>
                <div class="summary-wrap">
                    <table class="summary-table">
                        <thead>
                        <tr>
                            <th>Project</th>
                            <th>Image</th>
                            <th>Ready?</th>
                            <th>TPIA?</th>
                            <th>TPIA Status</th>
                        </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($cardImageZs as $cardImgZ) { ?>
                            <tr class="summary-row">
                                <td><?php echo $cardImgZ->project_code; ?></td>
                                <td><?php echo $cardImgZ->image_name; ?></td>
                                <td>
                                    <?php
                                    if ($cardImgZ->isReadyForComposition()) {
                                        echo "READY";
                                    }
                                    ?>
                                </td>
                                <td>
                                    <?php
                                    if ($cardImgZ->isTPIA) {
                                        echo "TPIA";
                                    }
                                    ?>
                                </td>
                                <td>
                                    <?php
                                    $tpia = $cardImgZ->getTPIA();

                                    if ($tpia) {
                                        echo $tpia->getStatus();
                                    }
                                    ?>
                                </td>
                            </tr>
                        <?php } ?>
                        </tbody>
                    </table>
                </div>
            <?php } ?>
        </div>
    </div>
    <script src="../script/jquery-1.9.1.min.js"></script>
    <script src="../script/jquery-migrate-1.2.1.min.js"></script>
<?php include('../includes/footer.php'); ?>