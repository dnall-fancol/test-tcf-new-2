<?php
require_once('../login/loginChecker.php');
require_once('CoordinatorR1Processor.php');

if (isset($_POST['generateReport']) && !empty($_POST['userId'])) {
    $userIdReport = (int)$_POST['userId'];

    if ($userIdReport) {
        $usersT = new Users();
        $userForReport = $usersT->fetchById($userIdReport);

        if (!$userForReport) {
            throw new Exception("User not found.");
        }

        if (!$userForReport->hasRole('Rex Coordinator')) {
            die("User {$userForReport->username} is not a coordinator.");
        }

        $cutoffDate = date('Y-m-d');

        if (!empty($_POST['cutoff_date'])) {
            $cutoffDateTime = strtotime($_POST['cutoff_date']);

            if ($cutoffDateTime) {
                $cutoffDate = date('Y-m-d', $cutoffDateTime);
            }
        }

        $processor = new CoordinatorR1Processor($userForReport, $cutoffDate);
        $processor->invoke();

        header("Location: {$processor->saveFileDownloadPath()}");
        exit();
    }
}
?>
<html lang="en">
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <script src="../ProofReviewCenter/js/jquery-1.4.2.min.js"></script>
    <script src="../ProofReviewCenter/js/jquery-ui-1.8.1.custom.min.js"></script>
    <link rel="stylesheet" type="text/css" href="../css/styles.css"/>
    <link rel="stylesheet" href="//cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
    <title>Coordinator R1 Report</title>
</head>
<body>
<div id="contatiner">
    <?php include('../includes/header.php'); ?>
    <?php include('../includes/menu.php'); ?>
    <div id="content">
        <h3>Coordinator R1 Report</h3>

        <div class="div_separator">
            <div>
                <form action="CoordinatorR1.php" method="post">
                    <div>
                        <label for="cutoff_date">Cutoff Date</label>
                        <input type="text" name="cutoff_date" id="cutoff_date" value="<?php echo date('Y-m-d'); ?>"/>
                    </div>
                    <div style="margin-top: 20px;">
                        <input type="hidden" name="userId" value="<?php echo $User->id; ?>">
                        <input type="submit" value="Generate Report" name="generateReport">
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
<script src="//cdn.jsdelivr.net/npm/flatpickr"></script>
<script type="text/javascript" src="../script/moment2.min.js"></script>
<script type="text/javascript">
    $(document).ready(function () {
        $('#cutoff_date').flatpickr({
            altInput: true,
            altFormat: "F j, Y",
            dateFormat: "Y-m-d",
        })
    })
</script>
<?php include('../includes/footer.php'); ?>
</body>
</html>