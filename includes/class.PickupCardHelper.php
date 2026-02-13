<?php

// A function library for manipulating PU card information
// Mostly for the SL uploader

class PickupCardHelper {
    public static function expandPickupCardName($pickupCardName, $targetCardName) {
        $pickupCardName = trim($pickupCardName);
        if(empty($pickupCardName)) return $pickupCardName;
        $pickupCardName = strtoupper($pickupCardName);
        // if a full length name, return it.. 11THBB_1001AF
        if(strlen($pickupCardName) >= 13) return $pickupCardName;

        $targetProjectCode = substr($targetCardName, 0, 6);
        $targetPanelCode = substr($targetCardName, 11, 1);
        $targetPanelSide = substr($targetCardName, 12, 1);

        // add project code if it does not exist
        if(stripos($pickupCardName, '_') === false)
            $pickupCardName = $targetProjectCode.'_'.$pickupCardName;
        else if(substr($pickupCardName, 0, 1) == '_') // if no project code, but an _, add just the code
            $pickupCardName = $targetProjectCode.$pickupCardName;

        if(strlen($pickupCardName) == 11) {
            $pickupCardName = $pickupCardName.$targetPanelCode.$targetPanelSide;
        } else if(strlen($pickupCardName) == 12) {
            // Need to figure out if we have the panel or the side
            $last_char = substr($pickupCardName, -1, 1);

            if($last_char == 'F' || $last_char == 'B') // have the side, so insert the target panel
                $pickupCardName = substr($pickupCardName, 0, -1).$targetPanelCode.$last_char;
            else // have the panel, so insert the side
                $pickupCardName .= $targetPanelSide;
        }

        return $pickupCardName;
    }
}

?>