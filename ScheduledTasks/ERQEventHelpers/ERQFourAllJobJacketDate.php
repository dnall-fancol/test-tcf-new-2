<?php

require_once(PATH_APPLICATION_BASE . 'includes\\function.createExternalRequest.php');

class ERQFourAllJobJacketDate
{
    protected $requestProps;
    protected $jobJacket;
    protected $by = '';

    public function __construct(JobJacket $jobJacket, $by = '')
    {
        $this->jobJacket = $jobJacket;

        $this->requestProps = array(
            'job_jacket_id' => (int)$jobJacket->id,
            'rt_due' => $jobJacket->rt_due,
            'card_images' => array(),
        );

        $this->by = $by;
    }

    protected function addCardImages()
    {
        if (!$this->jobJacket) {
            return;
        }

        $this->requestProps['card_images'] = $this->jobJacket->getCardImages();
    }

    public function createRequest()
    {
        $this->addCardImages();

        if (count($this->requestProps['card_images'])) {
            createExternalRequest(
                'FourAllJobJacketDate',
                $this->requestProps,
                $this->by,
                null,
                null,
                1
            );
        }
    }
}