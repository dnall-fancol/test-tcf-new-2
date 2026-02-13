<?php


require_once('../includes/config.inc.php');
require_once('../includes/class.ParallelTypes.php');

$parallelTypesT = new ParallelTypes();

$typesBlob = "
Fuchsia Black Ripples
Aqua Black Ripples
Aqua Purple Ripples
Orange Yellow Ripples
Orange Black Ripples
Base Red Ink
Base Green Ink
Base Purple Ink
Black Red Ink
Black Green Ink
Black Purple Ink
Red Red Ink
Red Green Ink
Red Purple Ink
Gold Red Ink
Gold Green Ink
Gold Purple Ink
Base Silver Ink
Base Gold Ink
Black Silver Ink
Black Gold Ink
Red Silver Ink
Red Gold Ink
Gold Silver Ink
Gold Gold Ink
Pristine
Canary
";

$typesArr = explode("\n", $typesBlob);

foreach ($typesArr as $typeName) {
    $typeName = trim($typeName);

    if ($typeName) {
        $pt = $parallelTypesT->fetchByName($typeName);

        if (!$pt) {
            $parallelTypesT->insert(array(
                'name' => $typeName,
            ));
        }
    }
}
