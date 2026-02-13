<?php

require_once('../includes/config.inc.php');
require_once('../includes/class.CardTypes.php');

$cardTypesT = new CardTypes();
$cardTypes = $cardTypesT->fetchAll();

foreach ($cardTypes as $cardType) {
    $basicRes = mysql_query("select * from basic_card_types where id = {$cardType->id}");
    $basicRow = mysql_fetch_assoc($basicRes);

    if (!$basicRow) {
        mysql_query("insert into basic_card_types 
                            (id, dt_updated, name, description, front_required, back_required, alternate_front_required, alternate_back_required, common_front_required, common_back_required, updated_by) 
                            values ({$cardType->id}, now(), '{$cardType->name}', '{$cardType->description}', {$cardType->front_required}, {$cardType->back_required}, {$cardType->alternate_front_required}, {$cardType->alternate_back_required}, {$cardType->common_front_required}, {$cardType->common_back_required}, 68)");
    }
}
