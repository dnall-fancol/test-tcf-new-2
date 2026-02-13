<?php

require_once('CardImageVersion.php');
require_once('CumulusCIPImageInfoGatherer.php');

class CumulusCIPFuncs
{
    public static $debug = false;
    public static $debugLog = array();

    /**
     * @param string $imageName
     * @return CumulusCIPSearchInfo|null
     */
    public static function searchInfoFromName($imageName,
                                              $onlySearchProduction = false)
    {
        $gathererInfo = CumulusCIPImageInfoGatherer::checkCache($imageName);

        if ($gathererInfo !== false) {
            if (self::$debug) {
                CumulusCIPFuncs::$debugLog['indv_name_with_cache'][] = $imageName;
            }

            if ($gathererInfo) {
                return $gathererInfo->searchInfo;
            }

            return null;
        }

        if (self::$debug) {
            CumulusCIPFuncs::$debugLog['indv_name_no_cache'][] = $imageName;
        }

        if ($res = self::searchInfoFromCatalogAndName('_topps_production', $imageName)) {
            return $res;
        }

        if (!$onlySearchProduction) {
            $projectYearCode = substr($imageName, 0, 2);

            if ($res = self::searchInfoFromCatalogAndName("_topps_archive_20{$projectYearCode}", $imageName)) {
                return $res;
            }

            if ($res = self::searchInfoFromCatalogAndName("_topps_archive", $imageName)) {
                return $res;
            }
        }

        return null;
    }

    /**
     * @param string $catalogName
     * @param string $imageName
     * @return CumulusCIPSearchInfo|null
     */
    protected static function searchInfoFromCatalogAndName($catalogName, $imageName)
    {
        if (strpos($imageName, '.') === false) {
            $imageName .= '.PSD';
        }

        $cacheKey = "{$catalogName}_{$imageName}";

        if (isset(self::$searchInfoCache[$cacheKey])) {
            return self::$searchInfoCache[$cacheKey];
        }

        $searchInfo = null;
        $q = "https://dam.rex3.com/CIP/metadata/search/{$catalogName}?querystring=";
        $qq = '"{af4b2e00-5f6a-11d2-8f20-0000c0e166dc}:Record Name" == "' . $imageName . '"';
        $res = self::quickPostCIP($q . urlencode($qq));
        $result = json_decode($res, true);

        if ($result
            && isset($result['ids'])
            && is_array($result['ids'])
            && count($result['ids']) === 1
            && (int)$result['ids'][0] > 0) {
            $searchInfo = new CumulusCIPSearchInfo((int)$result['ids'][0], $catalogName, $imageName);
        }

        self::$searchInfoCache[$cacheKey] = $searchInfo;
        return $searchInfo;
    }

    public static function searchAssetPropertiesFromName($imageName, $onlySearchProduction = false)
    {
        $cumulusCIPProperties = null;
        $gathererInfo = CumulusCIPImageInfoGatherer::checkCache($imageName);

        if ($gathererInfo !== false) {
            if ($gathererInfo) {
                $cumulusCIPProperties = $gathererInfo->assetProperties;
            }

            if (self::$debug) {
                CumulusCIPFuncs::$debugLog['indv_asset_props_with_cache'][] = $imageName;
            }

            return $cumulusCIPProperties;
        }

        if (self::$debug) {
            CumulusCIPFuncs::$debugLog['indv_asset_props_no_cache'][] = $imageName;
        }

        $cumulusCIPSearchInfo = self::searchInfoFromName($imageName, $onlySearchProduction);

        if ($cumulusCIPSearchInfo) {
            $cumulusCIPProperties = self::searchAssetProperties($cumulusCIPSearchInfo);
        }

        return $cumulusCIPProperties;
    }

    /**
     * @param CumulusCIPSearchInfo $cumulusCIPSearchInfo
     * @return CumulusCIPAssetProperties|null
     */
    protected static function searchAssetProperties(CumulusCIPSearchInfo $cumulusCIPSearchInfo)
    {
        $cacheKey = "{$cumulusCIPSearchInfo->getCatalog()}_{$cumulusCIPSearchInfo->getId()}";

        if (isset(self::$searchAssetPropertiesCache[$cacheKey])) {
            return self::$searchAssetPropertiesCache[$cacheKey];
        }

        $ap = self::searchAssetPropertiesCIP($cumulusCIPSearchInfo);

        self::$searchAssetPropertiesCache[$cacheKey] = $ap;
        return $ap;
    }

    protected static function searchAssetPropertiesCIP(CumulusCIPSearchInfo $cumulusCIPSearchInfo)
    {
        $url = "https://dam.rex3.com/CIP/metadata/getfieldvalues/{$cumulusCIPSearchInfo->getCatalog()}/topps_digital_fields_details/{$cumulusCIPSearchInfo->getId()}";
        $contents = file_get_contents($url, false, self::defaultFGCStreamContext());
        $cumulusCIPAssetProperties = null;

        if ($contents) {
            $decoded = json_decode($contents, true);

            if ($decoded
                && is_array($decoded)
                && count($decoded)) {
                $cumulusCIPAssetProperties = new CumulusCIPAssetProperties($decoded, $cumulusCIPSearchInfo);
            }
        }

        return $cumulusCIPAssetProperties;
    }

    protected static function defaultFGCStreamContext()
    {
        return stream_context_create(
            array('http' =>
                array(
                    'timeout' => 60,
                ),
            )
        );
    }

    /**
     * @param CumulusCIPSearchInfo $cumulusCIPSearchInfo
     * @return CardImageVersion[]
     */
    public static function searchVersions(CumulusCIPSearchInfo $cumulusCIPSearchInfo)
    {
        $gathererInfo = CumulusCIPImageInfoGatherer::checkCache($cumulusCIPSearchInfo->getSearchedName());

        if ($gathererInfo !== false) {
            $gathererVersions = array();

            if (self::$debug) {
                CumulusCIPFuncs::$debugLog['indv_versions_with_cache'][] = $cumulusCIPSearchInfo->getSearchedName();
            }

            if ($gathererInfo) {
                $gathererVersions = $gathererInfo->versions;
            }

            return $gathererVersions;
        }

        if (self::$debug) {
            CumulusCIPFuncs::$debugLog['indv_versions_no_cache'][] = $cumulusCIPSearchInfo->getSearchedName();
        }

        $cacheKey = "{$cumulusCIPSearchInfo->getCatalog()}_{$cumulusCIPSearchInfo->getId()}";

        if (isset(self::$searchVersionsCache[$cacheKey])) {
            return self::$searchVersionsCache[$cacheKey];
        }

        $versions = array();

        $url = "https://dam.rex3.com/CIP/asset/getversions/{$cumulusCIPSearchInfo->getCatalog()}/{$cumulusCIPSearchInfo->getId()}";
        $dec = json_decode(
            file_get_contents($url, false, self::defaultFGCStreamContext()),
            true
        );

        if ($dec
            && is_array($dec)
            && !empty($dec['versions'])) {
            foreach ($dec['versions'] as $decVersion) {
                $ver = new CardImageVersion(
                    $cumulusCIPSearchInfo,
                    (int)$decVersion['versionnumber'],
                    $decVersion['user'],
                    $decVersion['comment'],
                    $decVersion['date']
                );

                $versions[] = $ver;
            }
        }

        self::$searchVersionsCache[$cacheKey] = $versions;
        return $versions;
    }

    public static $searchVersionsCache = array();
    public static $searchAssetPropertiesCache = array();
    public static $searchInfoCache = array();

    public static function resetCaches()
    {
        self::$searchVersionsCache = array();
        self::$searchAssetPropertiesCache = array();
        self::$searchInfoCache = array();
    }

    private static function quickPostCIP($url, $fields = array())
    {
        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_POST, 1);
        curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($fields));
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 15);
        curl_setopt($ch, CURLOPT_TIMEOUT, 90);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, 0);
        $server_output = curl_exec($ch);
        curl_close($ch);
        return $server_output;
    }
}

class CumulusCIPSearchInfo
{
    private $id;
    private $catalog;
    private $searchedName;

    public function __construct($id, $catalog, $searchedName)
    {
        $this->id = (int)$id;
        $this->catalog = $catalog;
        $this->searchedName = $searchedName;
    }

    public function getId()
    {
        return $this->id;
    }

    public function getCatalog()
    {
        return $this->catalog;
    }

    public function getSearchedName()
    {
        return $this->searchedName;
    }
}

class CumulusCIPAssetProperties
{
    private $cumulusCIPSearchInfo;
    private $recordCreated;
    private $staged = false;
    private $versions;

    /**
     * @param array $properties
     */
    public function __construct($properties,
                                CumulusCIPSearchInfo $cumulusCIPSearchInfo)
    {
        $this->cumulusCIPSearchInfo = $cumulusCIPSearchInfo;

        if (isset($properties['DetailsCollector'])
            && stripos($properties['DetailsCollector'], 'staged') !== false) {
            $this->staged = true;
        }

        // Is RecordCreated returning the date it was added to the archive catalog instead of the
        // date it was ever first created regardless of catalog?
        // For now, we are also fetching the first version of the image and using that date if it's earlier.
        // The version date seems to be more accurate for images in the archive.

        // I don't know why some catalogs have it labeled RecordCreated and others use Record Creation Date.
        // So just use the first one we know exists in the result.
        foreach (array('RecordCreated', 'Record Creation Date') as $recordCreatedPossibleColumn) {
            if (isset($properties[$recordCreatedPossibleColumn]) && $properties[$recordCreatedPossibleColumn]) {
                if (strpos($properties[$recordCreatedPossibleColumn], 'Date') !== false) {
                    $RCTimestamp = preg_replace('/[^0-9]/', '', $properties[$recordCreatedPossibleColumn]) / 1000;
                } else {
                    $RCTimestamp = $properties[$recordCreatedPossibleColumn];
                }

                if ($RCTimestamp) {
                    $recordCreatedDate = date('Y-m-d H:i:s', $RCTimestamp);

                    if ($recordCreatedDate && strpos($recordCreatedDate, '1969') === false) {
                        $this->recordCreated = $recordCreatedDate;
                        break;
                    }
                }
            }
        }
    }

    public function confirmRecordCreatedWithVersions()
    {
        $versions = $this->getVersions();

        if ($versions && count($versions)) {
            $firstVersionDate = $versions[0]->getDate();

            if ($firstVersionDate
                && (!$this->recordCreated || $firstVersionDate < $this->recordCreated)) {
                $this->recordCreated = $firstVersionDate;
            }
        }
    }

    public function getRecordCreated()
    {
        $this->confirmRecordCreatedWithVersions();
        return $this->recordCreated;
    }

    public function getStaged()
    {
        return $this->staged;
    }

    public function getVersions()
    {
        if ($this->versions === null) {
            $this->versions = CumulusCIPFuncs::searchVersions($this->cumulusCIPSearchInfo);
        }

        return $this->versions;
    }

    public function getCumulusCIPSearchInfo()
    {
        return $this->cumulusCIPSearchInfo;
    }
}
