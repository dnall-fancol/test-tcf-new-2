<?php
require_once('../login/loginChecker.php');
require_once('../includes/class.ParallelCards.php');

$parallelCardsTable = new ParallelCards();
$parallelCard = $parallelCardsTable->fetchById(242);
$parallelCard->setup_completion_stats();
if($parallelCard->is_complete)
{
    // it's ready to ship (complete)
    echo $parallelCard->completed_display; // some info about the last person to inspect the card and when...
}
else
{
    // it's NOT ready to ship (incomplete)
}
