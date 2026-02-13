<?php

require_once '../includes/class.CardImagesCumulusData.php';

class ProofReviewPickups
{
    protected $proofSetPageIds;
    protected $pspPickups = array();

    /**
     * ProofReviewPickups constructor.
     * @param int[] $proofSetPageIds
     */
    public function __construct($proofSetPageIds)
    {
        $this->proofSetPageIds = $proofSetPageIds;
    }

    public function handle()
    {
        foreach ($this->proofSetPageIds as $proofSetPageId) {
            $proofSetPageId = intval($proofSetPageId);

            if ($proofSetPageId) {
                $res = mysql_query("SELECT ci.id, ci.image_position, ci.cumulus_data, ci.pickup_image
                                FROM proof_set_pages psp
                                INNER JOIN card_panels cp ON psp.card_panel_id = cp.id
                                INNER JOIN card_images ci ON ci.card_panel_id = cp.id AND psp.card_panel_side = ci.card_panel_side
                                WHERE
                                    psp.id = {$proofSetPageId}");

                while ($row = mysql_fetch_assoc($res)) {
                    $sourceName = '';
                    $sourceStatus = '';
                    $pickupType = '';

                    if (!empty($row['cumulus_data'])) {
                        $data = new CardImagesCumulusData(intval($row['id']));

                        if ($data->getIsTPIA() && $data->getIsPickup()) {
                            $sourceName = $data->getSourceName();

                            if (!empty($sourceName)) {
                                $sourceStatus = $data->getSourceStatus();
                            }

                            $pickupType = $data->getPickupType();
                        }
                    }

                    if (empty($sourceName) && !empty($row['pickup_image'])) {
                        $sourceName = $row['pickup_image'];
                    }

                    if (!empty($sourceName)) {
                        if (!isset($this->pspPickups[$proofSetPageId])) {
                            $this->pspPickups[$proofSetPageId] = array();
                        }

                        $this->pspPickups[$proofSetPageId][] = array(
                            'source_name' => $sourceName,
                            'source_status' => $sourceStatus,
                            'pickup_type' => $pickupType,
                            'image_position' => $row['image_position'],
                        );
                    }
                }
            }
        }
    }

    public function getPickups()
    {
        return $this->pspPickups;
    }
}