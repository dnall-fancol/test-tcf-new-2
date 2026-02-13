<?php

require_once('../login/loginChecker.php');
require_once('../includes/class.PCRRequests.php');

$overrideT = new PCRProjectDistributionOverrides();

if (empty($_POST['overrideIds']) || !is_array($_POST['overrideIds'])) {
    throw new Exception("No override ids provided.");
}

foreach ($_POST['overrideIds'] as $contactId) {
    $contactId = (int)$contactId;

    if ($contactId) {
        $override = $overrideT->fetchById($contactId);

        if ($override) {
            $override->delete();
        }
    }
}
