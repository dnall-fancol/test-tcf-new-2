<?php

require_once('../includes/class.ProofSets.php');
require_once('../ProofReviewCenter/class.HybridHelpers.php');

class Licensor
{
    private $projectCode;
    private $toppsCardId;
    private $panelCode;
    private $panelCodeNameDisplay;
    private $side;
    private $sideSingle;
    private $name;
    private $rdmLicensorNum = null;
    private $rampageSubsetName = null;
    private $refreshStatus = null;
    private $refreshResponse = null;

    private $_useCloudHybrid = null;

    private $cardTypeName = null;

    public function __construct($projectCode, $toppsCardId, $panelCode, $side, $cardTypeName = null)
    {
        $this->projectCode = $projectCode;
        $this->toppsCardId = $toppsCardId;
        $this->panelCode = $panelCode;
        $this->side = strtoupper($side);
        $this->sideSingle = $this->side[0];
        $this->cardTypeName = ($cardTypeName) ? $cardTypeName : self::getCardType($this->projectCode, $this->toppsCardId);

        if ($this->panelCode === 'A' && $this->cardTypeName === 'Normal') {
            $this->panelCodeNameDisplay = '';
        } else {
            $this->panelCodeNameDisplay = $this->panelCode;
        }

        $this->name = "{$this->projectCode}_{$this->toppsCardId}{$this->panelCodeNameDisplay}_{$this->side}";
    }

    public static function getCardType($projectCode, $toppsCardId)
    {
        $res_card_type = mysql_query("SELECT ct.name
                                        FROM projects pr
                                        INNER JOIN components co ON pr.id = co.project_id
                                        INNER JOIN subsets su ON co.id = su.component_id
                                        INNER JOIN cards ca ON su.id = ca.subset_id
                                        INNER JOIN card_types ct ON su.card_type = ct.id
                                        WHERE
                                            pr.code='{$projectCode}'
                                            AND ca.topps_card_id='{$toppsCardId}'
                                        ORDER BY ca.active DESC
                                        LIMIT 1");

        $row_card_type = mysql_fetch_assoc($res_card_type);
        return ($row_card_type) ? $row_card_type['name'] : 'Normal';
    }

    public function useCloudHybridERQ()
    {
        if ($this->_useCloudHybrid !== null) {
            return $this->_useCloudHybrid;
        }

        $this->_useCloudHybrid = ProofSet::shouldProjectUseERQ($this->projectCode);
        return $this->_useCloudHybrid;
    }

    public function getProjectCode()
    {
        return $this->projectCode;
    }

    public function getToppsCardId()
    {
        return $this->toppsCardId;
    }

    public function getName()
    {
        return $this->name;
    }

    public function getRampageSubsetName()
    {
        if($this->rampageSubsetName !== null) return $this->rampageSubsetName;
        $resSub = mysql_query(
            "SELECT su.rampage_name
            FROM projects pr
            INNER JOIN components co ON pr.id = co.project_id
            INNER JOIN subsets su ON co.id = su.component_id
            INNER JOIN cards ca ON su.id = ca.subset_id
            WHERE
                pr.code='{$this->projectCode}'
                AND ca.topps_card_id='{$this->toppsCardId}'
            ORDER BY ca.active DESC
            LIMIT 1");
        $rowSub = mysql_fetch_assoc($resSub);
        if($rowSub)
        {
            $this->rampageSubsetName = $rowSub['rampage_name'];
        }
        else
        {
            throw new Exception('Could not locate subset for this card.');
        }

        return $this->rampageSubsetName;
    }

    public function getRdmLicensorNum()
    {
        if($this->rdmLicensorNum !== null) return $this->rdmLicensorNum;
        $this->rdmLicensorNum = 0;
        $resRdm = mysql_query(
            "SELECT
                lic_1_generated, lic_2_generated, lic_3_generated, lic_4_generated, lic_5_generated,
                lic_6_generated, lic_7_generated, lic_8_generated, lic_9_generated
            FROM rdm_file_status
            WHERE
                project_code = '{$this->projectCode}'
                AND topps_card_id = {$this->toppsCardId}
                AND card_panel_code='{$this->panelCode}'
                AND card_panel_side='{$this->sideSingle}'
            LIMIT 1"
        );
        $rowRdm = mysql_fetch_assoc($resRdm);
        if($rowRdm)
        {
            for($ri=9;$ri>0;$ri--)
            {
                if($rowRdm["lic_{$ri}_generated"])
                {
                    $this->rdmLicensorNum = $ri;
                    break;
                }
            }
        }
        return $this->rdmLicensorNum;
    }

    public function getRefreshStatus()
    {
        return $this->refreshStatus;
    }

    public function getRefreshResponse()
    {
        return $this->refreshResponse;
    }

    public function getInferredLicensorNum()
    {
        $licensorNumToGen = $this->getRdmLicensorNum();
        if(!$licensorNumToGen)
        {
            $licensorNumToGen = 1;
        }
        else if($licensorNumToGen > 1)
        {
            if(!file_exists($this->pdfLocProduction($licensorNumToGen)) && !file_exists($this->pdfLocArchive($licensorNumToGen)))
            {
                $firstExisting = $this->getFirstExistingLicensorNumPdf($licensorNumToGen);
                if($firstExisting)
                {
                    $licensorNumToGen = $firstExisting;
                }
            }
        }
        if($licensorNumToGen < 1) $licensorNumToGen = 1;
        return $licensorNumToGen;
    }

    private function getFirstExistingLicensorNumPdf($num)
    {
        for($i=$num;$i>0;--$i)
        {
            if(file_exists($this->pdfLocProduction($i)) || file_exists($this->pdfLocArchive($i)))
            {
                return $i;
            }
        }
        return null;
    }

    private function pdfLocProduction($num)
    {
        $loc = "\\\\desktopserver\\main\\t\\topps\\CARDS\\{$this->projectCode}\\{$this->projectCode}_Licensors\\{$this->name}.pdf";
        if (!file_exists($loc)) {
            $loc = "\\\\desktopserver\\main\\t\\topps\\CARDS\\{$this->projectCode}\\{$this->projectCode}_Licensors\\{$this->getRampageSubsetName()}\\lic_{$num}\\{$this->name}.pdf.pdf";
        }
        return $loc;
    }

    private function pdfLocArchive($num)
    {
        $loc = "\\\\192.168.14.195\\Archives\\DesktopArchives_n-z\\t\\topps\\CARDS\\{$this->projectCode}\\{$this->projectCode}_Licensors\\{$this->name}.pdf";
        if (!file_exists($loc)) {
            $loc = "\\\\192.168.14.195\\Archives\\DesktopArchives_n-z\\t\\topps\\CARDS\\{$this->projectCode}\\{$this->projectCode}_Licensors\\{$this->getRampageSubsetName()}\\lic_{$num}\\{$this->name}.pdf.pdf";
        }
        return $loc;
    }

    public function refresh()
    {

        if (!$this->useCloudHybridERQ()) {
            $fp = $this->pdfLocProduction($this->getInferredLicensorNum());
            if(!file_exists($fp))
            {
                $fp = $this->pdfLocArchive($this->getInferredLicensorNum());
            }
            if(file_exists($fp))
            {
                $ep = "http://toppsscheduler.rex3.com/LicensorImages.asp?filepath=".$fp;
                $this->refreshResponse = file_get_contents($ep);
                $this->refreshStatus = (stripos($this->refreshResponse, 'was created') !== false) ? 1 : 0;
            }
            else
            {
                $this->refreshResponse = "Could not find pdf documents to refresh on the production or archive server.";
                $this->refreshStatus = 0;
            }
        }
    }

    private function getVersionPostFix()
    {
        return ''; // Todo: Quick override per Leo 5/5/14
        $licensorNumToGen = $this->getInferredLicensorNum();
        return ($licensorNumToGen === 1) ? '' : '_V'.$licensorNumToGen;
    }

    public function existsProduction()
    {
        return file_exists($this->fileLocProduction());
    }

    public function existsArchive()
    {
        return file_exists($this->fileLocArchive());
    }

    public function fileLocProduction()
    {
        $loc = "\\\\desktopserver\\main\\t\\topps\\CARDS\\{$this->projectCode}\\{$this->projectCode}_Licensors\\{$this->name}.jpeg";
        if (!file_exists($loc)) {
            $loc = "\\\\desktopserver\\main\\t\\topps\\CARDS\\{$this->projectCode}\\{$this->projectCode}_Forms\\images\\{$this->name}{$this->getVersionPostFix()}.jpg";
        }
        return $loc;
    }

    public function fileLocArchive()
    {
        $loc = "\\\\192.168.14.195\\Archives\\DesktopArchives_n-z\\t\\topps\\CARDS\\{$this->projectCode}\\{$this->projectCode}_Licensors\\{$this->name}.jpeg";
        if (!file_exists($loc)) {
            $loc = "\\\\192.168.14.195\\Archives\\DesktopArchives_n-z\\t\\topps\\CARDS\\{$this->projectCode}\\{$this->projectCode}_Forms\\images\\{$this->name}{$this->getVersionPostFix()}.jpg";
        }
        return $loc;
    }

    public function fileLoc($format = 'jpeg')
    {
        if ($this->useCloudHybridERQ()) {
            return HybridHelpers::getHybridAPIBaseUrl() . "licensorOutput.php?name={$this->name}&format={$format}";
        } else {
            if($this->existsProduction()) return $this->fileLocProduction();
            if($this->existsArchive()) return $this->fileLocArchive();
        }

        return null;
    }

    //DEV    
    public function existsProductionPDF($subset)
    {
        return file_exists($this->fileLocProductionPDF($subset));
    }

    public function existsArchivePDF($subset)
    {
        return file_exists($this->fileLocArchivePDF($subset));
    }

    public function fileLocProductionPDF($subset)
    {
        $loc = "\\\\desktopserver\\main\\t\\topps\\CARDS\\{$this->projectCode}\\{$this->projectCode}_Licensors\\{$this->name}.pdf";
        
        if (!file_exists($loc)) {
            $loc = "\\\\desktopserver\\main\\t\\topps\\CARDS\\{$this->projectCode}\\{$this->projectCode}_Licensors\\{$subset}\\lic_1\\{$this->name}{$this->getVersionPostFix()}.pdf.pdf";
        }elseif (!file_exists($loc)) {
            $subset = str_replace('VARIATION', 'VAR', $subset);
            $loc = "\\\\desktopserver\\main\\t\\topps\\CARDS\\{$this->projectCode}\\{$this->projectCode}_Licensors\\{$subset}\\lic_1\\{$this->name}{$this->getVersionPostFix()}.pdf.pdf";
        }
        return $loc;
    }

    public function fileLocArchivePDF($subset)
    {
        $loc = "\\\\192.168.14.195\\Archives\\DesktopArchives_n-z\\t\\topps\\CARDS\\{$this->projectCode}\\{$this->projectCode}_Licensors\\{$this->name}.pdf";
        return $loc;
    }


    public function fileLocPDF($subset)
    {
        if($this->existsProductionPDF($subset)) return $this->fileLocProductionPDF($subset);
        if($this->existsArchivePDF($subset)) return $this->fileLocArchivePDF($subset);
        return null;
    }

    /**
     * @param bool $forceProdAndDoNotCheckExists
     * @return string|null
     */
    public function proxyHttp($forceProdAndDoNotCheckExists = true)
    {
        $url = null;
        $loc = null;

        if ($this->useCloudHybridERQ()) {
            if ($forceProdAndDoNotCheckExists) {
                $url = URL_APPLICATION_BASE . "Dashboard/ShowLicensor.php?name=" . $this->name . "&fileOnly=1";

                if (strpos($url, 'http://') === 0) {
                    $url = str_replace('http://', 'https://', $url);
                }
            } else {
                $exists = $this->getHybridExists();

                if ($exists) {
                    if (!empty($exists['full'])) {
                        $url = $exists['full'];
                    } else if (!empty($exists['proxy'])) {
                        $url = $exists['proxy'];
                    }
                }
            }
        } else {
            if ($forceProdAndDoNotCheckExists) {
                $loc = $this->fileLocProduction();
            } else {
                $loc = $this->fileLoc();
            }
        }

        if ($loc && !$url) {
            $url = URL_APPLICATION_BASE . "ProofReviewCenter/licensorRed.php?licensorLoc=" . urlencode($loc);

            if (strpos($url, 'http://') === 0) {
                $url = str_replace('http://', 'https://', $url);
            }
        }

        return $url;
    }

    //PDF
    public function proxyHttpPDF($forceProdAndDoNotCheckExists = true, $subset)
    {
        $url = null;
        $loc = null;

        if ($this->useCloudHybridERQ()) {
            $exists = $this->getHybridExists('pdf');

            if ($exists) {
                if (!empty($exists['full'])) {
                    $url = $exists['full'];
                } else if (!empty($exists['proxy'])) {
                    $url = $exists['proxy'];
                }
            }
        } else {
            if ($forceProdAndDoNotCheckExists) {
                $loc = $this->fileLocProductionPDF($subset);
            } else {
                $loc = $this->fileLocPDF($subset);
            }
        }

        if ($loc && !$url) {
            $url =  URL_APPLICATION_BASE . "ProofReviewCenter/licensorRedPDF.php?licensorLoc=".urlencode($loc);
           
            if (strpos($url, 'http://') === 0) {
                $url = str_replace('http://', 'https://', $url);
            }
        }

        return $url;
    }

    public function exists()
    {
        $prod = $this->existsProduction();
        if($prod) return $prod;
        return $this->existsArchive();
    }

    public function httpLocProduction()
    {
        return "http://170.55.134.215/{$this->projectCode}/{$this->projectCode}_Forms/images/{$this->name}{$this->getVersionPostFix()}.jpg?".uniqid();
    }

    public function httpLocArchive()
    {
        return "http://64.135.71.232:8010/{$this->projectCode}/{$this->projectCode}_Forms/images/{$this->name}{$this->getVersionPostFix()}.jpg?".uniqid();
    }

    public function httpLoc()
    {
        if($this->existsProduction()) return $this->httpLocProduction();
        if($this->existsArchive()) return $this->httpLocArchive();
        return null;
    }

    public function created()
    {
        return self::get_file_creation_date($this->name);
    }

    public static function fromName($licensorName)
    {
        $split = explode('_', $licensorName);
        if(count($split) !== 3) throw new Exception("Licensor name is not formatted correctly.");
        $projectCode = $split[0];
        $toppsCardId = preg_replace('/[^0-9]+/', '', $split[1]);
        $panelCode = strtoupper(preg_replace('/[^A-Z]+/', '', $split[1]));
        if(empty($panelCode)) $panelCode = 'A';
        $side = $split[2];
        if($side !== 'FR' && $side != 'BK') throw new Exception("Licensor side not found.");
        return new Licensor($projectCode, $toppsCardId, $panelCode, $side);
    }

    /**
     * @param CardPanelSide[] $cardPanelSides
     * @return Licensor[]
     */
    public static function fromCardPanelSides($cardPanelSides)
    {
        $licensors = array();

        foreach ($cardPanelSides as $cps) {
            $sideLong = ($cps->card_panel_side === 'F') ? 'FR' : 'BK';
            $licensors[] = new Licensor($cps->project_code, $cps->topps_card_id, $cps->card_panel_code, $sideLong, $cps->card_type_name);
        }

        return $licensors;
    }

    /**
     * @param Licensor[] $licensors
     * @param bool $refreshOnlyIfNotExists
     */
    public static function refreshMultiple($licensors, $refreshOnlyIfNotExists = true)
    {
        foreach($licensors as $licensor)
        {
            if(!$refreshOnlyIfNotExists || !$licensor->exists())
            {
                $licensor->refresh();
            }
        }
    }

    /**
     * @param Proof $proof
     */
    public static function refreshAllInProof($proof)
    {
        $proof->get_card_panel_sides();
        if(count($proof->card_panel_sides)) {
            $licensors = self::fromCardPanelSides($proof->card_panel_sides);
            self::refreshMultiple($licensors);
        }
    }

    /**
     * @param Proof[] $proofs
     */
    public static function refreshAllInProofs($proofs)
    {
        $cardPanelSides = array();
        foreach($proofs as $proof)
        {
            $proof->get_card_panel_sides();
            foreach($proof->card_panel_sides as $cps)
            {
                if(!isset($cardPanelSides["{$cps->card_panel_id}_{$cps->card_panel_side}"]))
                {
                    $cardPanelSides["{$cps->card_panel_id}_{$cps->card_panel_side}"] = $cps;
                }
            }
        }
        $licensors = Licensor::fromCardPanelSides($cardPanelSides);
        Licensor::refreshMultiple($licensors);
    }

    public static function get_file_system_path_from_http_href($href)
    {
        return
            '\\\\desktopserver\main\t\topps\CARDS\\' .
            str_replace (
                array("http://170.55.134.215/","/"),
                array('', '\\'),
                $href
            );
    }

    public static function get_file_creation_date($image_str)
    {
        $str = '';

        if (ProofSet::shouldProjectUseERQ(substr($image_str, 0, 6))) {
            $licensor = self::fromName($image_str);
            $exists = $licensor->getHybridExists();

            if ($exists && !empty($exists['modification_at'])) {
                $str = $exists['modification_at'];
            }
        } else {
            $url = "http://toppslicensor.rex3.com/chklicensordate.asp?i={$image_str}";
            $ch = curl_init();
            curl_setopt($ch, CURLOPT_URL, $url);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
            $str = curl_exec($ch);

            if (curl_errno($ch)) {
                $errorMessage = curl_error($ch);
                error_log("Unable to get file creation date for licensors. {$errorMessage}");
                $str = 'Unable to fetch creation date from licensor creator.';
            } else if (strpos($str, 'Error 404') !== false) {
                error_log("Unable to get file creation date for licensors.");
                $str = 'Unable to fetch creation date from licensor creator.';
            } else {
                $str = trim($str);
            }

            curl_close($ch);
        }

        return $str;
    }

    private $_hybridExists = array(
        'jpeg' => null,
        'pdf' => null,
    );

    public function getHybridExists($format = 'jpeg')
    {
        if ($this->_hybridExists[$format] !== null) {
            return $this->_hybridExists[$format];
        }

        $url = HybridHelpers::getHybridAPIBaseUrl() . "licensorCheckExists.php?name={$this->name}&format={$format}";
        $res = file_get_contents($url);

        if ($res) {
            $resJ = json_decode($res, true);

            if ($resJ && is_array($resJ)) {
                if (!$resJ['error']) {
                    $this->_hybridExists[$format] = $resJ['data'];
                }
            }
        }

        return $this->_hybridExists[$format];
    }
}
