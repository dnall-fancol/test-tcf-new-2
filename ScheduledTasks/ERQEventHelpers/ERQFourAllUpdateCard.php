<?php

require_once(PATH_APPLICATION_BASE . 'includes\\function.createExternalRequest.php');

class ERQFourAllUpdateCard
{
    protected $requestProps;
    protected $by = '';

    public function __construct($cardId, $by = '')
    {
        $this->requestProps = array(
            'card_id' => (int)$cardId,
            'card_images' => array(),
        );

        $this->by = $by;
    }

    public function setActiveChange($active)
    {
        $this->requestProps['active'] = (int)$active;
    }

    protected function addCardImages()
    {
        if (empty($this->requestProps['card_id'])) {
            return;
        }

        $this->requestProps['card_images'] = array();

        $resCardImages = mysql_query("SELECT ci.image_name
            FROM card_panels cap 
            INNER JOIN card_images ci ON ci.card_panel_id = cap.id
            WHERE cap.card_id = {$this->requestProps['card_id']}");

        while ($rowCardImage = mysql_fetch_assoc($resCardImages)) {
            $this->requestProps['card_images'][] = $rowCardImage;
        }
    }

    public function createRequest()
    {
        $this->addCardImages();

        if (count($this->requestProps['card_images'])) {
            createExternalRequest(
                'FourAllCardPropertiesChange',
                $this->requestProps,
                $this->by,
                null,
                null,
                1
            );
        }
    }
}