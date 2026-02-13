<?php
require_once('../login/loginChecker.php');
require_once('../includes/class.ParallelSubsetManager.php');

$parallelSubsetT = new ParallelSubsets();

if (isset($_POST['parallel_subset_id'])) {
    $parallelSubsetDel = $parallelSubsetT->fetchById($_POST['parallel_subset_id']);

    if ($parallelSubsetDel && $User->username === 'krio') {
        $parallelSubsetDel->delete();
        echo 'Parallel subset deleted.';
    }

    exit();
}

$parallelSubset = $parallelSubsetT->fetchById($_GET['parallel_subset_id']);

if(!$parallelSubset) {
    die('Parallel subset not found.');
}

?>
<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN"
    "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <title>Delete Parallel Subset</title>
    <link rel="stylesheet" type="text/css" media="all" href="../css/styles.css"/>
    <link rel="stylesheet" type="text/css" media="all" href="../css/page_full_width_flow.css"/>
    <link rel="stylesheet" type="text/css" media="all" href="../css/flick/jquery-ui-1.10.2.custom.min.css"/>
</head>
<body>
<div id="contatiner">
    <?php include('../includes/header.php'); ?>
    <?php include('../includes/menu.php'); ?>
    <div id="content">
        <div id="main_content" class="fullwidth">
            <table style="width: auto;">
                <thead>
                <tr>
                    <th>Project</th>
                    <th>Subset</th>
                    <th>Type</th>
                    <th></th>
                </tr>
                </thead>
                <tbody>
                <tr>
                    <td><?php echo $parallelSubset->fetchProject()->code ?></td>
                    <td><?php echo $parallelSubset->fetchSubset()->name ?></td>
                    <td><?php echo $parallelSubset->fetchParallelType()->name ?></td>
                    <td>
                        <form action="" method="post">
                            <input type="hidden" name="parallel_subset_id" value="<?php echo $parallelSubset->id ?>">
                            <input type="submit" name="delete_psi" value="Delete">
                        </form>
                    </td>
                </tr>
                </tbody>
            </table>

        </div>
    </div>

    <script type="text/javascript" src="../script/jquery-2.0.3.min.js"></script>
    <script type="text/javascript" src="../script/jquery-ui-1.10.2.custom.min.js"></script>

<?php include('../includes/footer.php'); ?>