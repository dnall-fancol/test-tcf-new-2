<?php

require_once 'config.inc.php';
require_once 'class.Cumulus_Queue_Actions.php';
require_once 'class.CumulusQueueImportDumps.php';
require_once 'class.CumulusQueuePreapprovedCropsters.php';

class CumulusQueueAPIHelper
{
    protected $requestData;

    public function __construct($requestData)
    {
        $this->requestData = $requestData;
    }

    public function checkIfAuthenticated()
    {
        $authenticated = false;

        if ($this->requestData && is_array($this->requestData) && !empty($this->requestData['auth_key'])) {
            $providedAuthKey = trim($this->requestData['auth_key']);

            if (strlen($providedAuthKey)) {
                if (!defined('CUMULUS_QUEUE_API_AUTH_KEY')) {
                    throw new Exception("Please define the queue api key in the config file.");
                }

                if ($providedAuthKey === CUMULUS_QUEUE_API_AUTH_KEY) {
                    $authenticated = true;
                }
            }
        }

        return $authenticated;
    }

    public function authenticateOrRedirect()
    {
        $authenticated = $this->checkIfAuthenticated();

        if (!$authenticated) {
            $this->sendErrorResponse("Unable to authenticate.");
        }
    }

    public function sendErrorResponse($message)
    {
        $this->sendResponse(true, $message);
    }

    public function sendSuccessResponse($message, $data = array())
    {
        $this->sendResponse(false, $message, $data);
    }

    protected function sendResponse($error, $message, $data = array()) {
        header('Content-Type: application/json');

        echo json_encode(array(
            'error' => $error,
            'message' => $message,
            'data' => $data,
        ));

        exit();
    }
}
