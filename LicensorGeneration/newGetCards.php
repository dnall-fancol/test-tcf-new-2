<?php
require_once('../includes/config.inc.php');
require_once('../includes/class.Subsets.php');

$subsetId = null;
$side = null;

if (isset($_GET['subsetId'])) {
    $subsetId = (int)$_GET['subsetId'];
}

if (isset($_GET['side'])) {
    $side = $_GET['side'];
}

if (!$subsetId) {
    throw new Exception("No subset id provided.");
}

if (!in_array($side, array('FR', 'BK'))) {
    throw new Exception("No side provided.");
}

$subsetsT = new Subsets();
$subset = $subsetsT->fetchById($subsetId);

if (!$subset) {
    throw new Exception("No subset found.");
}

$dbCardFactory = Zend_Registry::get('dbCardFactory');
$sideSearch = ($side === 'FR') ? 'F' : 'B';

$q = "SELECT DISTINCT psp.project_code, psp.topps_card_id, psp.card_panel_code, psp.card_panel_id
FROM proof_sets ps
         INNER JOIN proof_set_pages psp on ps.id = psp.proof_set_id
         INNER JOIN card_panels cp on psp.card_panel_id = cp.id
         INNER JOIN cards c on cp.card_id = c.id
         INNER JOIN subsets s on c.subset_id = s.id
WHERE s.id = {$subset->id}
  AND psp.card_panel_side = '{$sideSearch}'
  AND psp.is_blank = 0";

$stmt = $dbCardFactory->query($q);
$result = array();

foreach ($stmt->fetchAll() as $cardInfo) {
    $result[] = array(
        'project_code' => $cardInfo['project_code'],
        'topps_card_id' => $cardInfo['topps_card_id'],
        'card_panel_code' => $cardInfo['card_panel_code'],
        'card_panel_id' => $cardInfo['card_panel_id'],
        'side' => $side,
    );
}

echo json_encode($result);
