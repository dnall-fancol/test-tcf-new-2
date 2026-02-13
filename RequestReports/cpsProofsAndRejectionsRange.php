<?php
require_once('../login/loginChecker.php');

if (isset($_POST) && isset($_POST['start'])) {
    $start = $_POST['start'];
    $end = $_POST['end'];

    $q = "
        SELECT
            pst.name proof_set_type_name,
            psp.project_code,
            psp.topps_card_id,
            psp.card_panel_code,
            psp.card_panel_side,
            psp.version,
            psp.status,
            ps.date_published
        FROM proof_sets ps
        INNER JOIN proof_set_pages psp ON ps.id = psp.proof_set_id
        INNER JOIN proof_set_types pst ON ps.proof_set_type = pst.id
        WHERE
            psp.is_blank=0
            AND ps.robot_round_letter=''
            AND ps.date_published >= STR_TO_DATE('{$start}', '%m/%d/%Y')
            AND ps.date_published <= STR_TO_DATE('{$end}', '%m/%d/%Y')
            AND ps.licensor_num=0
            AND ps.date_published!='0000-00-00 00:00:00'
            AND (pst.name = 'subset' OR pst.name='board')
        ORDER BY
            ps.date_published,
            psp.project_code,
            psp.topps_card_id,
            psp.card_panel_code,
            psp.card_panel_side,
            psp.version
    ";

    $res = mysql_query($q);
    $posted = true;
} else {
    $start = date('m/d/Y', strtotime('-1 week'));
    $end = date('m/d/Y', strtotime('now'));
    $posted = false;
}
?>
    <!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN"
            "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
    <html xmlns="http://www.w3.org/1999/xhtml">
    <head>
        <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
        <title>TCF</title>
        <script src="../ProofReviewCenter/js/jquery-1.4.2.min.js"></script>
        <link rel="stylesheet" type="text/css" media="all" href="../css/styles.css"/>

        <style type="text/css">
            table tbody td {
                padding: 2px 5px;
            }

            table thead tr th {
                padding: 4px;
            }

            #result, #result_numbers {
                margin-top: 15px;
            }
        </style>
    </head>
<body>
<div id="contatiner">
<?php include('../includes/header.php'); ?>
<?php include('../includes/menu.php'); ?>
    <div id="content">
        <div id="main_content" class="fullwidth">
            <p>The number of CPS published (subset or board proof sets) and rejected during a given date range.</p>
            <form method="post" action="">
                <input name="start" value="<?php echo $start; ?>"/> to
                <input name="end" value="<?php echo $end; ?>"/>
                <input type="submit" value="Search"/>
            </form>
            <div id="result">
                <?php if ($posted) { ?>
                    <table>
                        <thead>
                        <tr>
                            <th>Project</th>
                            <th>Card</th>
                            <th>Code</th>
                            <th>Side</th>
                            <th>Version</th>
                            <th>PS Type</th>
                            <th>Pub Date</th>
                        </tr>
                        </thead>
                        <tbody>
                        <?php
                        $publishedTotal = 0;
                        $rejectedTotal = 0;
                        $publishedUnique = 0;
                        $rejectedUnique = 0;

                        $publishedHolder = array();
                        $rejectedHolder = array();

                        while ($row = mysql_fetch_assoc($res)) {
                            echo "<tr>";
                            echo "<td>{$row['project_code']}</td>";
                            echo "<td>{$row['topps_card_id']}</td>";
                            echo "<td>{$row['card_panel_code']}</td>";
                            echo "<td>{$row['card_panel_side']}</td>";
                            echo "<td>{$row['version']}</td>";
                            echo "<td>{$row['proof_set_type_name']}</td>";
                            echo "<td>" . date("m/d/Y", strtotime($row['date_published'])) . "</td>";
                            echo "</tr>";

                            $unqCps = $row['project_code'] . '-' . $row['topps_card_id'] . '-' . $row['card_panel_code'] . '-' . $row['card_panel_side'];

                            $publishedTotal++;
                            if (!isset($publishedHolder[$unqCps])) $publishedUnique++;
                            $publishedHolder[$unqCps] = true;

                            if ($row['status'] == 'R') {
                                $rejectedTotal++;
                                if (!isset($rejectedHolder[$unqCps])) $rejectedUnique++;
                                $rejectedHolder[$unqCps] = true;
                            }
                        }
                        ?>
                        </tbody>
                    </table>
                <?php } ?>
            </div>
        </div>
    </div>
    <script type="text/javascript">
        var publishedTotal = <?php echo $publishedTotal; ?>;
        var publishedUnique = <?php echo $publishedUnique; ?>;
        var rejectedTotal = <?php echo $rejectedTotal; ?>;
        var rejectedUnique = <?php echo $rejectedUnique; ?>;

        $(document).ready(function () {
            $('<div id="result_numbers"/>')
                .append('<b>Published Total:</b> ' + publishedTotal + '<br/>')
                .append('<b>Published Unique:</b> ' + publishedUnique + '<br/>')
                .append('<b>Rejected Total:</b> ' + rejectedTotal + '<br/>')
                .append('<b>Rejected Unique:</b> ' + rejectedUnique + '<br/>')
                .insertBefore("#result");
        });
    </script>
<?php include('../includes/footer.php'); ?>