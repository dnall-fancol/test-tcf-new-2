<?php

class CfApiResponse
{
    protected $success;
    protected $message;
    protected $data;
    protected $topLevelData;

    protected static $headerCodes = array(
        '401' => "HTTP/1.1 401 Unauthorized",
        '400' => "HTTP/1.1 400 Bad Request",
        '500' => "HTTP/1.1 500 Internal Server Error"
    );

    public function withErrors($error, $data = null, $headerCode = null, $forceErrorMessageString = true)
    {
        $this->success = 0;
        $this->data = $data;

        if (is_array($error) && $forceErrorMessageString) {
            $this->message = implode(' ', $error);
        } else {
            $this->message = $error;
        }

        if ($headerCode && array_key_exists($headerCode, self::$headerCodes)) {
            header(self::$headerCodes[$headerCode]);
        }

        header('Content-Type: application/json');

        echo json_encode($this->buildResponse());
        exit();
    }

    public function success($data = null, $topLevelData = array(), $message = '')
    {
        $this->success = 1;
        $this->message = $message;
        $this->data = $data;
        $this->topLevelData = (array)$topLevelData;

        header('Content-Type: application/json');
        echo json_encode($this->buildResponse());
        exit();
    }

    protected function buildResponse()
    {
        $res = array(
            'success' => $this->success,
            'message' => $this->message,
        );

        if ($this->data !== null) {
            $res['data'] = $this->data;
        }

        if ($this->topLevelData && count($this->topLevelData)) {
            $res = array_merge($res, $this->topLevelData);
        }

        return $res;
    }
}