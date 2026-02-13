<?php

require_once('../includes/class.ProofSetTypes.php');
require_once('class.HybridHelpers.php');
require_once('class.ProofSetQCListFuncs.php');

class CreateProofFromCardPanelSides
{
    /**
     * @var CardPanelSide[]
     */
    private $cardPanelSides;

    /**
     * @var ProofSetType
     */
    private $proofSetType;
    private $fileName;
    private $round;
    private $userCreating;
    private $projectCode;
    private $groupNoRound;
    private $filePath;

    public function __construct($cardPanelSides, User $user)
    {
        $this->cardPanelSides = $cardPanelSides;
        $this->userCreating = $user;

        if (!count($this->cardPanelSides)) {
            throw new Exception("No card panel sides provided.");
        }

        if (!array_key_exists(0, $this->cardPanelSides)) {
            throw new Exception("Card panels sides not formatted correctly");
        }
    }

    public function invoke()
    {
        $this->gatherProofInfo();

        if (ProofSetQCListFuncs::isFileNamePendingQC($this->fileName)) {
            throw new Exception("File name {$this->fileName} is pending QC. Please review the QC list.");
        }

        $this->sortCPSs();
        $this->generateFilePath();
        return $this->createERQEntry();
    }

    private function sortCPSs()
    {
        usort($this->cardPanelSides, function ($a, $b) {
            if ($a->topps_card_id !== $b->topps_card_id) {
                return (int)$a->topps_card_id - (int)$b->topps_card_id;
            }

            if ($a->card_panel_code !== $b->card_panel_code) {
                return strcmp($a->card_panel_code, $b->card_panel_code);
            }

            return strcmp($a->card_panel_side, $b->card_panel_side);
        });
    }

    private function createERQEntry()
    {
        $files = array();

        $variables = array(
            'moveToLocation' => $this->filePath,
        );

        $emails = array(
            array('email' => $this->userCreating->email, 'name' => $this->userCreating->getFullName()),
        );

        foreach ($this->cardPanelSides as $cardPanelSide) {
            $files[] = $cardPanelSide->latest_hybrid_url;
        }

        $proofSetData = array(
            'file_name' => $this->fileName,
            'version' => $this->round,
            'file_path' => $this->filePath,
            'date_published' => '0000-00-00 00:00:00',
            'proof_set_type' => $this->proofSetType->id,
            'updated_by' => $this->userCreating->id,
            'created_by' => $this->userCreating->id,
            'queue' => 'zPublished',
            'note' => 'Awaiting QC',
            'create_licensors' => 0,
        );

        $proofSetPageData = $this->getProofSetPageData();

        $dataRequest = array(
            'whitepaper_name' => CLOUDFLOW_WHITEPAPER_NAME_STITCHER,
            'input_name' => CLOUDFLOW_INPUT_NAME_STITCHER,
            'variables' => $variables,
            'time_out' => CLOUDFLOW_TIME_OUT_STITCHER,
            'files' => $files,
            'cf' => array(
                'notifications' => array('emails' => $emails),
                'proof_set_data' => $proofSetData,
                'proof_set_page_data' => $proofSetPageData,
                'project_code' => $this->projectCode,
                'group_no_round' => $this->groupNoRound,
            ),
        );

        return createExternalRequest(
            'CloudHybridStitcher',
            $dataRequest,
            $this->userCreating->username,
            'CloudHybridStitcherCheck'
        );
    }

    private function getProofSetPageData()
    {
        $rows = array();
        $page = 1;

        foreach ($this->cardPanelSides as $cardPanelSide) {
            $proofSetPage = array();
            $proofSetPage['status'] = 'P';
            $proofSetPage['page_number'] = $page;
            $proofSetPage['project_code'] = $cardPanelSide->project_code;
            $proofSetPage['topps_card_id'] = $cardPanelSide->topps_card_id;
            $proofSetPage['card_panel_id'] = $cardPanelSide->card_panel_id;
            $proofSetPage['alternate'] = 0;
            $proofSetPage['common'] = 0;
            $proofSetPage['card_panel_side'] = $cardPanelSide->card_panel_side;
            $proofSetPage['version'] = HybridHelpers::getVersionNumberFromHybridUrl($cardPanelSide->latest_hybrid_url);
            $proofSetPage['card_panel_code'] = $cardPanelSide->card_panel_code;
            $proofSetPage['error_log'] = '';

            $rows[] = $proofSetPage;
            $page++;
        }

        return $rows;
    }

    private function generateFilePath()
    {
        $folder = "cloudflow://TOPPS_Cards/{$this->projectCode}/{$this->projectCode}_PDF_Proofs/{$this->groupNoRound}/";
        $this->filePath = $folder . $this->fileName;
    }

    private static function quickPost($url, $fields = array())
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

    private function gatherProofInfo()
    {
        $cps = $this->cardPanelSides[0];
        $this->projectCode = $cps->project_code;
        $proofSetTypesT = new ProofSetTypes();
        $this->proofSetType = $proofSetTypesT->fetchByName($cps->group_type);

        if (!$this->proofSetType) {
            throw new Exception("Unable to identify proof set type {$cps->group_type}");
        }

        $this->groupNoRound = "{$cps->project_code}_{$cps->proof_group_name_for_proof_set}";
        $fileNameWheres = array("ps.file_name like '{$this->groupNoRound}_R%'");

        foreach ($cps->proof_group_name_for_proof_set_alternates as $pgNameAlt) {
            $fileNameWheres[] = "ps.file_name like '{$cps->project_code}_{$pgNameAlt}_R%'";
        }

        $fileNameWhere = implode(" OR ", $fileNameWheres);

        $lastRoundRes = mysql_query(
            "select ps.version 
                        from proof_sets ps 
                        where ({$fileNameWhere}) 
                            and ps.date_published != '0000-00-00 00:00:00' 
                            and ps.proof_set_type = {$this->proofSetType->id} 
                            order by ps.version desc 
                            limit 1");

        $lastRoundRow = mysql_fetch_assoc($lastRoundRes);

        if ($lastRoundRow) {
            $this->round = (int)$lastRoundRow['version'] + 1;
        } else {
            $this->round = 1;
        }

        $this->fileName = $this->groupNoRound . "_R{$this->round}.pdf";
    }
}
