<?php

require_once(PATH_APPLICATION_BASE . 'includes\\function.createExternalRequest.php');

class ERQFourAllPrepressDate
{
    protected $requestProps;
    protected $by = '';

    public function __construct($subsetId, $boardNumber, $by = '')
    {
        $this->requestProps = array(
            'subset_id' => (int)$subsetId,
            'board_number' => (int)$boardNumber,
            'proofgroup_milestones' => array(),
            'card_images' => array(),
        );

        $this->by = $by;
    }

    public function setProofgroupMilestoneChange($milestoneSystemName, $estimatedDate)
    {
        $this->requestProps['proofgroup_milestones'][] = array(
            'system_name' => $milestoneSystemName,
            'estimated_date' => $estimatedDate,
        );
    }

    protected function addCardImages()
    {
        if (empty($this->requestProps['subset_id'])) {
            return;
        }

        $this->requestProps['card_images'] = array();

        $qBoard = "";

        if (!empty($this->requestProps['board_number'])) {
            $qBoard = " AND cap.board = {$this->requestProps['board_number']}";
        }

        $resCardImages = mysql_query("SELECT ci.image_name
            FROM cards ca
            INNER JOIN card_panels cap ON ca.id = cap.card_id
            INNER JOIN card_images ci ON ci.card_panel_id = cap.id
            WHERE ca.subset_id = {$this->requestProps['subset_id']}
                {$qBoard}");

        while ($rowCardImage = mysql_fetch_assoc($resCardImages)) {
            $this->requestProps['card_images'][] = $rowCardImage;
        }
    }

    public function createRequest()
    {
        $this->addCardImages();

        if (count($this->requestProps['card_images'])) {
            createExternalRequest(
                'FourAllPrepressScheduleDate',
                $this->requestProps,
                $this->by,
                null,
                null,
                1
            );
        }
    }
}