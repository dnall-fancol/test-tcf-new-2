<?php
require_once('class.CumulusAssetRecords.php');

class ImageCropData {
    protected $imageName;
    protected $carsImage = null;
    protected $carToUse = null;
    protected $layout = null;

    public $cropData = array();

    protected static $_carsNew = null;
    protected static $_carsArchive = null;

    public function __construct($imageName) {
        $this->imageName = $imageName;

        if(!self::$_carsNew)
            self::$_carsNew = new CumulusAssetRecords('cumulus_mirror_topps_production');

        if(!self::$_carsArchive)
            self::$_carsArchive = new CumulusAssetRecords('cumulus_mirror_topps_archive');

        $this->carsImage = self::$_carsNew->fetchRow(
            self::$_carsNew->select()->where(self::$_carsNew->getColumnName('NameNoExt') . ' = ?', $this->imageName)
        );

        if(!$this->carsImage) {
            $this->carsImage = self::$_carsArchive->fetchRow(
                self::$_carsArchive->select()->where(
                    self::$_carsArchive->getColumnName('NameNoExt') . ' = ?', $this->imageName
                )
            );
            if($this->carsImage) {
                $this->carToUse = self::$_carsArchive;
            }
        } else {
            $this->carToUse = self::$_carsNew;
        }

        if($this->carToUse === null) return;
        $this->getLayout();
        if(!isset($this->layout['User']) ||
            !isset($this->layout['Host Item ID -1']) ||
            !isset($this->layout['Date'])) {
            return;
        }
        $this->getCropData();
    }

    public function getCropData() {
        $this->cropData = array();
        $q = "
            SELECT
                {$this->layout['User']},
                {$this->layout['Comments']},
                DATE_ADD(DATE_ADD(DATE('1970-01-01'), INTERVAL {$this->layout['Date']} SECOND), INTERVAL - 4 HOUR) As Date
            FROM ".$this->carToUse->getDBName().".cudbm_tab_2
            WHERE {$this->layout['Host Item ID -1']} = {$this->carsImage['RECORD_ID']}";
        //echo $q;
        $res = mysql_query($q);
        echo mysql_error();
        while($row = mysql_fetch_assoc($res)) {
            $this->cropData[] = array(
                'user' => $row[$this->layout['User']],
                'comments' => $row[$this->layout['Comments']],
                'date' => $row['Date']
            );
        }
    }

    public function getLayout() {
        $res = mysql_query("SELECT NAME, DATA_TABLE_COL FROM ".$this->carToUse->getDBName().".cudbm_lay_tab_2");
        while($row = mysql_fetch_assoc($res)) {
            $this->layout[$row['NAME']] = $row['DATA_TABLE_COL'];
        }
    }
}
