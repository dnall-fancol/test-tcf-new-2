<?php

require_once('../includes/config.inc.php');
require_once('../includes/class.LicensorHelper.php');
require_once('../includes/class.Cards.php');

if (!isset($_GET['name'])) {
    die('Supply the licensor name.');
}

$cardsClass = new Cards();
$licensor = Licensor::fromName($_GET['name']);
$fileOnly = 0;
$subset = '';

if (!empty($_GET['fileOnly'])) {
    $fileOnly = (int)$_GET['fileOnly'];
}
if ($fileOnly === 1) {
    $fileLoc = $licensor->fileLoc('pdf');

    if ($fileLoc) {
        header("Content-type:application/pdf");
        readfile($fileLoc);
    }

    exit();
}
if (!empty($_GET['subset'])) {
    $subset = $_GET['subset'];
}

$card = $cardsClass->fetchByProjectCodeAndToppsCardId($licensor->getProjectCode(), $licensor->getToppsCardId());
?>
<!DOCTYPE HTML>
<html>
<head>
    <title><?php echo $licensor->getName(); ?> Licensor</title>

    <style type="text/css">
        div.arrow-wrap {
            width: 16px;
            height: 16px;
            margin-right: 10px;
            display: inline;
            float: left;
        }

        #created-wrap {
            margin-left: 45px;
            display: inline;
            float: left;
        }

        #licensor-image-wrap {
            display: block;
            width: 100%;
            clear: both;
            padding-top: 20px;
        }
    </style>
</head>
<body>
<?php
if ($card) {
    $next_card = $card->getNextCardInSubset('topps_card_id', false, false);
    $previous_card = $card->getNextCardInSubset('topps_card_id', true, false);

    echo "<div class='arrow-wrap'>";
    if ($previous_card) {
        $prevName = str_replace($card->topps_card_id, $previous_card->topps_card_id, $licensor->getName());
        echo "<a href='ShowLicensor.php?name={$prevName}'><img src='../images/scrollleft.png'/></a>";
    }
    echo "</div>";

    echo "<div class='arrow-wrap'>";
    if ($next_card) {
        $nextname = str_replace($card->topps_card_id, $next_card->topps_card_id, $licensor->getName());
        echo "<a href='ShowLicensor.php?name={$nextname}'><img src='../images/scrollright.png'/></a>";
    }
    echo "</div>";

    echo "<div id='created-wrap'>" . $licensor->created() . "</div>";

    echo "<div id='licensor-image-wrap'>";

    $proxy = $licensor->proxyHttpPDF(false, $subset);
    
    if ($proxy) {
		echo '<embed src="'.$proxy.'#toolbar=0&navpanes=0&scrollbar=0&zoom=180" type="application/pdf" width="100%" height="750px" />';
    } else {
        echo "Licensor not found.<br/>";

        if (!$licensor->useCloudHybridERQ()) {
            if (isset($_GET['refreshStatus'])) {
                if (empty($_GET['refreshStatus'])) {
                    echo $_GET['refreshResponse'];
                }
            } else {
                echo "<a href='../includes/class.LicensorHelper.php?api_req=1&refresh_licensor={$licensor->getName()}&redirect_to=../Dashboard/ShowLicensorPDF.php?name={$licensor->getName()}'>Try to refresh</a>.";
            }
        }
    }
    echo "</div>";
} else {
    echo "This card could not be found.";
}
?>
</body>
</html>