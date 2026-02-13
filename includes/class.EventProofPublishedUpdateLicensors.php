<?php

require_once('../includes/class.LicensorGenerationSides.php');

class EventProofPublishedUpdateLicensors extends EventProofPublished
{
    protected function start()
    {
        $lgsT = new LicensorGenerationSides();

        foreach ($this->proofReviewProof->card_panel_sides as $cps) {
            $side = ($cps->card_panel_side === 'F') ? 'FR' : 'BK';

            $lgsT->insert(array(
                'card_panel_id' => $cps->card_panel_id,
                'side' => $side,
            ));
        }
    }
}
