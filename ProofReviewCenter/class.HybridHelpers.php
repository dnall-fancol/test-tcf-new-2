<?php

class HybridHelpers
{
    public static function getVersionNumberFromHybridUrl($url)
    {
        $matches = array();
        $t = preg_match('/\/v (\d+)\//', $url, $matches);

        if (isset($matches[1])) {
            return intval($matches[1]);
        }

        return 0;
    }

    public static function getHybridAPIBaseUrl()
    {
        if (TCF_APP_ENV === 'PROD') {
            $baseUrl = "http://10.224.160.25/ToppsERQ/hybrid/";
        } else {
            $baseUrl = "http://10.224.160.25/ToppsERQ/hybrid/";
            //$baseUrl = "http://cfexternalrequestspublicfolder.test/";
        }

        return $baseUrl;
    }

    public static function getHybridSourceBaseUrl()
    {
        $baseUrl = "https://tnt-0282.mycloudflow.hybridsoftware.com/portal.cgi?";
        return $baseUrl;
    }

    public static function quickPost($url, $fields = array())
    {
        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_POST, 1);
        curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($fields));
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, 0);
        $server_output = curl_exec($ch);
        curl_close($ch);
        return $server_output;
    }

    public static function generateLicensorsFromStitchJob($erqId)
    {
        $url = self::getHybridAPIBaseUrl() . "generateLicensorsFromStitch.php";

        $res = self::quickPost($url, array(
            'id' => $erqId,
            'api_key' => ERQ_API_KEY,
        ));

        if ($res === false) {
            //ApiResponses::apiReturnError(array("Error making request to create hybrid folders."));
        }

        if (empty($res)) {
            //ApiResponses::apiReturnError(array("No response from ERQ for folder creation. {$cardInfoStr}"));
        } else {
            $resJ = json_decode($res, true);

            if (!$resJ || !is_array($resJ) || !isset($resJ['error'])) {
                //ApiResponses::apiReturnError(array("Bad response from ERQ. {$cardInfoStr}"));
            } else if ($resJ['error']) {
                //$error = implode(" ", $resJ['messages']);
                //ApiResponses::apiReturnError(array("Error response from folder creation request: {$error} {$cardInfoStr}"));
            } else if (!empty($resJ['data']) && array_key_exists('ids', $resJ['data'])) {
                //return $resJ['data']['id'];
            } else {
                //ApiResponses::apiReturnError(array("Unknown response from ERQ. {$cardInfoStr}"));
            }
        }
    }

    public static function generateStitchFromImposition($proofSetId, $fileName, $side, $erqId)
    {
        $url = self::getHybridAPIBaseUrl() . "generateImpoStitchFromImpoProof.php";

        $res = self::quickPost($url, array(
            'id' => $erqId,
            'proof_set_id' => $proofSetId,
            'file_name' => $fileName,
            'side' => $side,
            'api_key' => ERQ_API_KEY,
        ));

        if ($res === false) {
            //ApiResponses::apiReturnError(array("Error making request to create hybrid folders."));
        }

        if (empty($res)) {
            //ApiResponses::apiReturnError(array("No response from ERQ for folder creation. {$cardInfoStr}"));
        } else {
            $resJ = json_decode($res, true);

            if (!$resJ || !is_array($resJ) || !isset($resJ['error'])) {
                //ApiResponses::apiReturnError(array("Bad response from ERQ. {$cardInfoStr}"));
            } else if ($resJ['error']) {
                //$error = implode(" ", $resJ['messages']);
                //ApiResponses::apiReturnError(array("Error response from folder creation request: {$error} {$cardInfoStr}"));
            } else if (!empty($resJ['data']) && array_key_exists('id', $resJ['data'])) {
                //return $resJ['data']['id'];
            } else {
                //ApiResponses::apiReturnError(array("Unknown response from ERQ. {$cardInfoStr}"));
            }
        }
    }

    /**
     * @param int $cardPanelId
     * @param string $side
     * @param int $version
     * @param User $user
     * @return string|null
     */
    public static function getProofscopeUrl($cardPanelId, $side, $version, $user)
    {
        $fullName = urlencode($user->getFullName());
        $email = urlencode($user->email);
        $url = self::getHybridAPIBaseUrl() . "proofscope/cps-version-url/?cardPanelId={$cardPanelId}&version={$version}&side={$side}&email={$email}&fullName={$fullName}&api_key=" . ERQ_API_KEY;
        $res = file_get_contents($url);
        $psUrl = null;

        if ($res) {
            $resJ = json_decode($res, true);

            if ($resJ
                && is_array($resJ)
                && isset($resJ['error'])
                && !$resJ['error']
                && !empty($resJ['data']['url'])) {
                $psUrl = $resJ['data']['url'];
            }
        }

        return $psUrl;
    }

    public static function getPackzTemplateList()
    {
        $url = self::getHybridAPIBaseUrl() . "packz/template-list/?api_key=" . ERQ_API_KEY;
        $res = file_get_contents($url);
        $templates = array();

        if ($res) {
            $resJ = json_decode($res, true);

            if ($resJ
                && is_array($resJ)
                && isset($resJ['error'])
                && !$resJ['error']
                && !empty($resJ['data']['templates'])) {
                $templates = $resJ['data']['templates'];
            }
        }

        return $templates;
    }

    public static function getPackzPlaceholders($template)
    {
        $template = urlencode($template);
        $url = self::getHybridAPIBaseUrl() . "packz/template-placeholders/?templatePath={$template}&api_key=" . ERQ_API_KEY;
        $res = file_get_contents($url);
        $placeholderNames = array();

        if ($res) {
            $resJ = json_decode($res, true);

            if ($resJ
                && is_array($resJ)
                && isset($resJ['error'])
                && !$resJ['error']) {
                $placeholderNames = $resJ['data'];
            }
        }

        return $placeholderNames;
    }
}
