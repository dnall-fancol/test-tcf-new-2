<?php

require_once('CumulusCIPImageInfo.php');

class CumulusCIPImageInfoGatherer
{
    private $imageNames;
    private $onlyCheckProductionNames;
    private $imageNamesToSearch = array();
    private $results = array();

    /**
     * @var CumulusCIPImageInfo[]
     */
    public static $cache = array();

    public function __construct($imageNames, $onlyCheckProductionNames = array())
    {
        $this->imageNames = $imageNames;
        $this->onlyCheckProductionNames = $onlyCheckProductionNames;
        $this->checkIfAnyInCache();
    }

    public function search()
    {
        $this->sendRequest('_topps_production', $this->imageNamesToSearch);

        if (count($this->imageNamesToSearch)) {
            $this->removeOnlySearchProductionImagesFromToSearch();
            $imageNamesToSearchYears = $this->splitImageNamesToSearchIntoArchiveYears();

            foreach ($imageNamesToSearchYears as $projectYearCode => $imageNames) {
                if (count($imageNames)) {
                    $this->sendRequest("_topps_archive_20{$projectYearCode}", $imageNames);
                }
            }

            if (count($this->imageNamesToSearch)) {
                $this->sendRequest("_topps_archive", $this->imageNamesToSearch);
            }
        }

        self::$cache = array_merge(self::$cache, $this->results);
    }

    public function removeOnlySearchProductionImagesFromToSearch()
    {
        if (count($this->onlyCheckProductionNames) && count($this->imageNamesToSearch)) {
            $this->imageNamesToSearch = array_diff($this->imageNamesToSearch, $this->onlyCheckProductionNames);
        }
    }

    public function getResults()
    {
        return $this->results;
    }

    public static function getCache()
    {
        return self::$cache;
    }

    public static function clearCache()
    {
        self::$cache = array();
    }

    public static function checkCache($imageName)
    {
        $imageName = str_replace('*', '', $imageName);

        if (array_key_exists($imageName, self::$cache)) {
            return self::$cache[$imageName];
        }

        return false;
    }

    private function splitImageNamesToSearchIntoArchiveYears()
    {
        $arr = array();

        foreach ($this->imageNamesToSearch as $imageNamesToSearch) {
            $projectYearCode = substr($imageNamesToSearch, 0, 2);

            if (!isset($arr[$projectYearCode])) {
                $arr[$projectYearCode] = array();
            }

            $arr[$projectYearCode][] = $imageNamesToSearch;
        }

        return $arr;
    }

    private function checkIfAnyInCache()
    {
        foreach ($this->imageNames as $INI => $imageName) {
            $imageName = str_replace('*', '', $imageName);
            $this->imageNames[$INI] = $imageName;

            if (array_key_exists($imageName, self::$cache)) {
                $this->results[$imageName] = self::$cache[$imageName];
            } else {
                if ($imageName !== 'undefined') {
                    $this->imageNamesToSearch[] = $imageName;
                }

                $this->results[$imageName] = null;
            }
        }
    }

    private function sendRequest($catalog, $imageNamesToSearch)
    {
        $addPsdExtensionToSearch = true;

        if ($addPsdExtensionToSearch) {
            $imageNamesWithExtensions = array();

            foreach ($imageNamesToSearch as $imageNameToSearch) {
                if (strpos($imageNameToSearch, '.') === false) {
                    $imageNameToSearch = $imageNameToSearch . '.PSD';
                }

                $imageNamesWithExtensions[] = $imageNameToSearch;
            }
        } else {
            $imageNamesWithExtensions = $imageNamesToSearch;
        }

        if (count($imageNamesWithExtensions) && $catalog) {
            $imageNameSep = "+";
            $imageNamesSep = implode($imageNameSep, $imageNamesWithExtensions);
            $imageNamesSep = trim($imageNamesSep);

            if (!empty($imageNamesSep)) {
                $url = "https://dam.rex3.com/CIP/metadata/rexthreemetadata/{$catalog}/topps_digital_fields_details_v2/v2/" . $imageNamesSep;

                $ctx = stream_context_create(array('http' =>
                    array(
                        'timeout' => 240,
                    )
                ));

                $res = file_get_contents($url, false, $ctx);

                if ($res) {
                    $arr = json_decode($res, true);

                    if (CumulusCIPFuncs::$debug === true) {
                        CumulusCIPFuncs::$debugLog['gatherer_calls'][$url] = $arr;
                    }

                    if ($arr
                        && is_array($arr)
                        && is_array($arr['items'])) {
                        foreach ($arr['items'] as $item) {
                            $nameSplit = explode('.', $item['name']);
                            $ciImageName = array_shift($nameSplit);

                            if (in_array($ciImageName, $imageNamesToSearch, true)
                                && (!array_key_exists($ciImageName, $this->results)
                                    || !$this->results[$ciImageName])) {
                                $this->results[$ciImageName] = new CumulusCIPImageInfo($ciImageName, $item, $catalog);
                                //self::$cache[$ciImageName] = $this->results[$ciImageName];
                                $asRes = array_search($ciImageName, $this->imageNamesToSearch);

                                if ($asRes !== false) {
                                    unset($this->imageNamesToSearch[$asRes]);
                                }
                            }
                        }
                    }
                } else {
                    if (CumulusCIPFuncs::$debug === true) {
                        CumulusCIPFuncs::$debugLog['gatherer_calls'][$url] = $res;
                    }
                }
            }
        }
    }
}
