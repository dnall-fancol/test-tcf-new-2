<?php

class CfApiAuth
{
    protected static function getKey()
    {
        $apiKeyFromHeader = null;

        if (!empty($_SERVER['HTTP_X_API_KEY'])) {
            $authHeader = trim($_SERVER['HTTP_X_API_KEY']);

            if (strlen($authHeader)) {
                $apiKeyFromHeader = $authHeader;
            }
        }

        return $apiKeyFromHeader;
    }

    protected static function checkKey($key, $moduleName)
    {
        $keys = array(
            'AD2F5B14-6FF0-4DD4-AB7B-26D2C6AF9308' => array(
                'modules' => array(
                    'checklist',
                    'projectlist',
                    'cpsstatus',
                ),
            ),
            'F583C974-7A43-40AB-BAF6-1BE7074510BA' => array( // Sawyer Liu
                'modules' => array(
                    'checklist',
                    'projectlist',
                    'cpsstatus',
                ),
            ),
        );

        return array_key_exists($key, $keys) && in_array($moduleName, $keys[$key]['modules'], true);
    }

    public static function validateKey($moduleName, CfApiResponse $response)
    {
        $apiKey = CfApiAuth::getKey();

        if (!$apiKey) {
            $response->withErrors(
                'Unable to get api key from header.',
                null,
                '401'
            );
        }

        if (!CfApiAuth::checkKey($apiKey, $moduleName)) {
            $response->withErrors(
                'Key is not authorized',
                null,
                '401'
            );
        }
    }
}
