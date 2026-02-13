<?php

require_once('../includes/config.inc.php');
require_once('../includes/class.Subsets.php');

$projectCode = '24TBB1';

$subsetNames = array(
    'zzz_REMOVED_VETERANS I TOPPS NFT VARIATION CODE CARD',
    'zzz_REMOVED_VETERANS II TOPPS NFT VARIATION CODE CARD',
    'zzz_REMOVED_VETERANS III TOPPS NFT VARIATION CODE CARD',
    'zzz_REMOVED_FUTURE STARS TOPPS NFT VARIATION CODE CARD',
    'zzz_REMOVED_ROOKIES TOPPS NFT VARIATION CODE CARD',
    'zzz_REMOVED_TEAM CARDS TOPPS NFT VARIATION CODE CARD',
    'zzz_REMOVED_COMBO CARDS TOPPS NFT VARIATION CODE CARD',
    'zzz_REMOVED_VETERANS I PLAYER PERFORMANCE PLATINUM VARIATION',
    'zzz_REMOVED_VETERANS II PLAYER PERFORMANCE PLATINUM VARIATION',
    'zzz_REMOVED_VETERANS III PLAYER PERFORMANCE PLATINUM VARIATION',
    'zzz_REMOVED_FUTURE STARS PLAYER PERFORMANCE PLATINUM VARIATION',
    'zzz_REMOVED_ROOKIES PLAYER PERFORMANCE PLATINUM VARIATION',
    'zzz_REMOVED_TEAM CARDS PLAYER PERFORMANCE PLATINUM VARIATION',
    'ZZZ_REMOVED_VETERANS I ADVANCED STATS VARIATION',
    'ZZZ_REMOVED_VETERANS II ADVANCED STATS VARIATION',
    'ZZZ_REMOVED_VETERANS III ADVANCED STATS VARIATION',
    'ZZZ_REMOVED_FUTURE STARS ADVANCED STATS VARIATION',
    'ZZZ_REMOVED_ROOKIES ADVANCED STATS VARIATION',
    'zzz_REMOVED_MANUFACTURED ICE CREAM HELMET',
    'zzz_REMOVED_MANUFACTURED SILVER SLUGGER AWARD PATCH',
);

$subsetsT = new Subsets();
$projectsT = new Projects();
$cardsT = new Cards();

$project = $projectsT->fetchByCode($projectCode);

if ($project) {
    foreach ($subsetNames as $subsetName) {
        $subset = $subsetsT->fetchByNameAndProject($subsetName, $project->id);

        if ($subset) {
            $inactiveCards = $cardsT->fetchDeactivatedCardsBySubest($subset->id);

            foreach ($inactiveCards as $inactiveCard) {
                foreach ($inactiveCard->getCardPanels() as $cardPanel) {
                    foreach ($cardPanel->getSubjects() as $cardSubject) {
                        $cardSubject->delete();
                    }

                    foreach ($cardPanel->getVariables() as $cardVariable) {
                        $cardVariable->delete();
                    }

                    foreach ($cardPanel->getImages() as $cardImage) {
                        $cardImage->delete();
                    }

                    $cardPanel->delete();
                }

                $inactiveCard->delete();
            }
        }
    }
}
