<?php

require_once(PATH_APPLICATION_BASE . 'includes\\function.createExternalRequest.php');

class ERQFourAllUpdateCPS
{
    protected $requestProps;
    protected $by = '';

    public function __construct($cardPanelId, $side, $by = '')
    {
        $this->requestProps = array(
            'card_panel_id' => (int)$cardPanelId,
            'side' => $side,
            'card_images' => array(),
            'proof_status' => null,
        );

        $this->by = $by;
    }

    public function setProofStatusChange($proofStatus)
    {
        $this->requestProps['proof_status'] = $proofStatus;
    }

    protected function addCardImages()
    {
        if (empty($this->requestProps['card_panel_id'])) {
            return;
        }

        if (empty($this->requestProps['side'])) {
            return;
        }

        $this->requestProps['card_images'] = array();

        $resCardImages = mysql_query("SELECT ci.image_name
            FROM card_images ci
            WHERE ci.card_panel_id = {$this->requestProps['card_panel_id']}
                AND ci.card_panel_side = '{$this->requestProps['side']}'");

        while ($rowCardImage = mysql_fetch_assoc($resCardImages)) {
            $this->requestProps['card_images'][] = $rowCardImage;
        }
    }

    public function createRequest()
    {
        if (empty($this->requestProps['proof_status'])) return;

        $this->addCardImages();

        if (count($this->requestProps['card_images'])) {
            createExternalRequest(
                'FourAllCardPanelSidePropertiesChange',
                $this->requestProps,
                $this->by,
                null,
                null,
                1
            );
        }
    }
}