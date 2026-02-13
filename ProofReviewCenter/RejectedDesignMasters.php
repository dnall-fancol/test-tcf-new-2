<?php
require_once('../login/loginChecker.php');
require_once('../ObjectManagementTools/Save.php');

$usersT = new Users();
$projectsT = new Projects();
$projectsFilters = $projectsT->fetchActiveAndNotShipped('code');

$filteredProject = null;
$filteredLeadDesigner = null;

if(!empty($_GET['project_id'])) {
    $filteredProject = $projectsT->fetchById(intval($_GET['project_id']));
}

if(!empty($_GET['lead_designer_id'])) {
    $filteredLeadDesigner = $usersT->fetchById(intval($_GET['lead_designer_id']));
}

$dateStart = date('Y-m-d', strtotime('-2 months'));
$dateEnd = date('Y-m-d', strtotime('now'));

if(!empty($_GET['dateStart'])) {
    $dateStartTime = strtotime($_GET['dateStart']);

    if($dateStartTime) {
        $dateStart = date('Y-m-d', $dateStartTime);
    }
}

if(!empty($_GET['dateEnd'])) {
    $dateEndTime = strtotime($_GET['dateEnd']);

    if($dateEndTime) {
        $dateEnd = date('Y-m-d', $dateEndTime);
    }
}

$leadDesigners = SaveEdit::getNamesByRole_new('Designer');

$extraAnd = '';

if($filteredProject) {
    $extraAnd .= " AND d.project_id = {$filteredProject->id}";
}

if($filteredLeadDesigner) {
    $extraAnd .= " AND p.mastered_by = {$filteredLeadDesigner->id}";
}

$designMastersQ = mysql_query("
            SELECT d.id, u.username AS returned_by_username, u2.username AS mastered_by_username, d.uploaded_name, d.dt_published, d.dt_returned, d.version
            FROM documents d
            INNER JOIN projects p ON d.project_id = p.id
            INNER JOIN users u ON d.returned_by = u.id
            LEFT JOIN users u2 ON p.mastered_by = u2.id
            WHERE
              d.published = 1
              AND d.returned = 1
              AND DATE(d.dt_published) >= DATE('{$dateStart}')
              AND DATE(d.dt_published) <= DATE('{$dateEnd}')
              {$extraAnd}
            ORDER BY d.uploaded_name ASC, d.version ASC");

$designMasters = array();

while($dm = mysql_fetch_assoc($designMastersQ)) {
    if(isset($designMasters[$dm['uploaded_name']])) {
        $designMasters[$dm['uploaded_name']] = array();
    }

    $designMasters[$dm['uploaded_name']][$dm['version']] = $dm;
}

//echo "<pre>"; print_r($designMasters); exit();
$total = 0;
?>
<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
    <title>Rejected Design Masters</title>
    <link href="../css/styles.css" rel="stylesheet" media="all" type="text/css" />
    <link href="css/proof_review_center.css" rel="stylesheet" media="all" type="text/css" />
    <script src="js/jquery-1.4.2.min.js"></script>
    <style type="text/css">
        #rejected_design_masters_filers {
            margin-top: 15px;
            margin-bottom: 15px;
        }

        #rejected_design_masters_filers label {
            display: inline;
            margin-right: 10px;
        }

        #rejected_design_masters_filers input, #rejected_design_masters_filers select {
            margin-right: 20px;
            width: 80px;
        }
    </style>
</head>
<body>
<div id="contatiner">
<?php include('../includes/header.php'); ?>
<?php include('../includes/menu.php'); ?>
    <div id="content">
        <div id="main_content" class="fullwidth">
            <div>
                <h1>Rejected Design Masters</h1>
            </div>
            <div>
                <form action="RejectedDesignMasters.php" method="get" id="rejected_design_masters_filers">
                    <label for="">Project</label>
                    <select name="project_id" id="">
                        <option value=""></option>

                        <?php foreach($projectsFilters as $projectFilter) { ?>
                            <?php $sel = ($filteredProject && $filteredProject->id === $projectFilter->id) ? 'selected="selected"' : ''; ?>
                            <option <?php echo $sel; ?> value="<?php echo $projectFilter->id; ?>"><?php echo $projectFilter->code; ?></option>
                        <?php } ?>
                    </select>

                    <label for="">Designers</label>
                    <select name="lead_designer_id" id="">
                        <option value=""></option>

                        <?php foreach($leadDesigners as $leadDesigner) { ?>
                            <?php $sel = ($filteredLeadDesigner && $filteredLeadDesigner->id === $leadDesigner['id']) ? 'selected="selected"' : ''; ?>
                            <option <?php echo $sel; ?> value="<?php echo $leadDesigner['id']; ?>"><?php echo $leadDesigner['name']; ?></option>
                        <?php } ?>
                    </select>

                    <label for="">Date Start</label>
                    <input type="text" name="dateStart" value="<?php echo date('m/d/Y', strtotime($dateStart)); ?>" />

                    <label for="">Date End</label>
                    <input type="text" name="dateEnd" value="<?php echo date('m/d/Y', strtotime($dateEnd)); ?>" />

                    <input type="submit" name="submit" value="Search">
                </form>
            </div>
            <div>
                <table>
                    <thead>
                    <tr>
                        <th>Name</th>
                        <th>Published</th>
                        <th>Returned</th>
                        <th>Returned By</th>
                        <th>Mastered By</th>
                        <th>Version</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php foreach($designMasters as $designMasterVersions) { ?>
                        <?php foreach($designMasterVersions as $designMaster) { ?>
                            <?php
                            $designMasterNextVersionQ = mysql_query("
                                SELECT d.id
                                FROM documents d
                                WHERE
                                  d.published = 1
                                  AND d.uploaded_name = '{$designMaster['uploaded_name']}'
                                  AND d.version > {$designMaster['version']}");

                            if(mysql_num_rows($designMasterNextVersionQ)) {
                                continue;
                            }

                            $designMasterHasUnaddressedQ = mysql_query("
                                SELECT dpa.id
                                FROM document_pages dp
                                INNER JOIN document_page_annotations dpa ON dp.id = dpa.document_page_id
                                WHERE
                                  dp.document_id = {$designMaster['id']}
                                  AND dpa.addressed = 0");

                            if(mysql_num_rows($designMasterHasUnaddressedQ) === 0) {
                                continue;
                            }

                            $total++;

                            ?>
                            <tr>
                                <td>
                                    <a href="<?php echo URL_APPLICATION_BASE; ?>ProofReviewCenter/DocumentReview.php?document_id=<?php echo $designMaster['id']; ?>"><?php echo $designMaster['uploaded_name']; ?></a>
                                </td>
                                <td><?php echo date('n/j g:i A', strtotime($designMaster['dt_published'])); ?></td>
                                <td><?php echo date('n/j g:i A', strtotime($designMaster['dt_returned'])); ?></td>
                                <td><?php echo $designMaster['returned_by_username']; ?></td>
                                <td><?php echo $designMaster['mastered_by_username']; ?></td>
                                <td><?php echo $designMaster['version']; ?></td>
                            </tr>
                        <?php } ?>
                    <?php } ?>
                    </tbody>
                </table>
            </div>
            <div>
                <?php
                echo "Total: " . $total;
                ?>
            </div>
        </div>
    </div>
<?php include('../includes/footer.php'); ?>