<?php

class CumulusCIPImageInfo
{
    public $searchInfo;
    public $assetProperties;
    public $versions = array();

    public function __construct($searchedName,
                                $cipResponseItem,
                                $catalogName)
    {
        $this->searchInfo = new CumulusCIPSearchInfo(
            (int)$cipResponseItem['id'],
            $catalogName,
            $searchedName
        );

        $this->assetProperties = new CumulusCIPAssetProperties(
            array(
                'DetailsCollector' => (isset($cipResponseItem['DetailsCollector'])) ? $cipResponseItem['DetailsCollector'] : '',
                'RecordCreated' => (isset($cipResponseItem['RecordCreated'])) ? $cipResponseItem['RecordCreated'] : '',
            ),
            $this->searchInfo
        );

        $vh = (isset($cipResponseItem['VH'])) ? $cipResponseItem['VH'] : '';
        $versionLines = explode("\n", $vh);
        $versions = array();

        foreach ($versionLines as $versionLine) {
            $versionTabs = explode("\t", $versionLine);

            if (count($versionTabs) > 3) {
                $versionNum = (int)array_shift($versionTabs);
                $versionDate = array_shift($versionTabs);
                $versionUser = array_shift($versionTabs);
                $versionComment = implode("\t", $versionTabs);

                if ($versionNum) {
                    $ver = new CardImageVersion(
                        $this->searchInfo,
                        $versionNum,
                        $versionUser,
                        $versionComment,
                        $versionDate
                    );

                    $versions[] = $ver;
                }
            }
        }

        $this->versions = array_reverse($versions);
    }
}
