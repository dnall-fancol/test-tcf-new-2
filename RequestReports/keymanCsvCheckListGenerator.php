<?php
require_once('../login/loginChecker.php');
require_once('../libs/phpQuery.php');

$cardsInfo = array();
$specialA = utf8_decode('?');

for($year=1983;$year<=2000;$year++) {
    $pageContents = file_get_contents("http://keymancollectibles.com/baseballcards/{$year}toppsbaseballcardchecklist.htm");
    phpQuery::newDocumentHTML($pageContents, 'UTF-8');

    $allListItems = pq('li');
    foreach($allListItems as $listItem) {
        $liHtml = utf8_decode(trim(preg_replace('!\s+!', ' ', pq($listItem)->text())));
        $liHtml = str_replace($specialA, '', $liHtml);

        $liArr = explode(' ', $liHtml);
        if(count($liArr) > 1) {
            $indexOneOriginal = $liArr[1];
            $cardNum = array_shift($liArr);
            $name = implode(' ', $liArr);
            if(is_numeric($cardNum) && $indexOneOriginal != '-') {
                $cardsInfo[] = array(
                    'year' => $year,
                    'number' => intval($cardNum),
                    'name' => $name
                );
            }
        }
    }
}

usort($cardsInfo, function($a, $b) {
    if($a['year'] == $b['year']) {
        if($a['number'] == $b['number']) {
            return strcmp($a['name'], $b['name']);
        } else {
            return ($a['number'] < $b['number']) ? -1 : 1;
        }
    } else {
        return ($a['year'] < $b['year']) ? -1 : 1;
    }
});

$fileLoc = '../UploadedFiles/TempGarbage/keymanCards_'.strtotime('now').'.csv';
$out = fopen($fileLoc, 'w');
foreach ($cardsInfo as $fields) {
    fputcsv($out, $fields);
}
fclose($out);
header("Location: ".$fileLoc);