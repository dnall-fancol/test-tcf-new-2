<?php

class QCCompleteCheck
{
    public static $testersOnly = true;

    /**
     * @var JobJacket $jobJacket
     */
    private $jobJacket;

    private $paceJob;
    private $paceJobPart;

    private $errors = array();

    private $proofSetsData = array();

    public function __construct(JobJacket $jobJacket)
    {
        $this->jobJacket = $jobJacket;
        $this->paceJob = $this->jobJacket->paceJob();
        $this->paceJobPart = $this->jobJacket->paceJobPart();
    }

    public function check()
    {
        $this->errors = array();
        $this->checkProofStatus();
        $this->checkLicensors();
    }

    public function hasErrors()
    {
        return (count($this->errors));
    }

    public function getErrors()
    {
        return $this->errors;
    }

    private function checkLicensors()
    {
        foreach ($this->proofSetsData as $proofSetData) {
            $pspRes = mysql_query("SELECT psp.project_code,
                                                psp.topps_card_id,
                                                psp.card_panel_code,
                                                psp.card_panel_side,
                                                psp.page_number,
                                                psp.card_panel_id,
                                                psp.version
                                            FROM proof_set_pages psp
                                            WHERE psp.proof_set_id = {$proofSetData['id']}
                                                  AND psp.is_blank = 0");

            if (mysql_num_rows($pspRes)) {
                while ($pspRow = mysql_fetch_assoc($pspRes)) {
                    $sideTwo = ($pspRow['card_panel_side'][0] === 'F') ? 'FR' : 'BK';

                    $cardRes = mysql_query("SELECT sub.rampage_name
                                            FROM card_panels cap
                                            INNER JOIN cards ca ON cap.card_id = ca.id
                                            INNER JOIN subsets sub ON ca.subset_id = sub.id
                                            WHERE cap.id = {$pspRow['card_panel_id']}");

                    $cardRow = mysql_fetch_assoc($cardRes);

                    if ($cardRow && $cardRow['rampage_name']) {
                        $baseFolder = '\\\\192.168.14.202\main\t\topps\CARDS\\' . $pspRow['project_code'] . '\\';

                        $licensorPDFPath = self::findLicensorPDFPath(
                            $baseFolder,
                            $pspRow['project_code'],
                            $cardRow['rampage_name'],
                            $pspRow['topps_card_id'],
                            $pspRow['card_panel_code'],
                            $sideTwo
                        );

                        if ($licensorPDFPath) {
                            if (file_exists($licensorPDFPath)) {
                                // for round one just make sure it exists
                                if ($pspRow['version'] > 1) {
                                    // for subsequent rounds make sure the licensor was created after the previous round
                                    $licensorPDFTime = filemtime($licensorPDFPath);
                                    $prevVersion = $pspRow['version'] - 1;
                                    $previousRoundPS = $this->getLastProof($prevVersion);

                                    if ($previousRoundPS) {
                                        $prevProofPublishTime = strtotime($previousRoundPS['date_published']);

                                        if ($prevProofPublishTime > $licensorPDFTime) {
                                            $licensorPDFDate = date("Y-m-d", $licensorPDFTime);
                                            $prevProofPublishDate = date("Y-m-d", $prevProofPublishTime);
                                            $this->errors[] = "Licensor was created {$licensorPDFDate}, but previous version proof was published {$prevProofPublishDate} for page {$pspRow['page_number']} of {$proofSetData['file_name']} for {$pspRow['project_code']}_{$pspRow['topps_card_id']}{$pspRow['card_panel_code']}{$pspRow['card_panel_side']}";
                                        }
                                    } else {
                                        $this->errors[] = "Unable to find previous round proof set for page {$pspRow['page_number']} of {$proofSetData['file_name']} for {$pspRow['project_code']}_{$pspRow['topps_card_id']}{$pspRow['card_panel_code']}{$pspRow['card_panel_side']}";
                                    }
                                }
                            } else {
                                $this->errors[] = "Licensor PDF could not be found on path {$licensorPDFPath} for page {$pspRow['page_number']} of {$proofSetData['file_name']} for {$pspRow['project_code']}_{$pspRow['topps_card_id']}{$pspRow['card_panel_code']}{$pspRow['card_panel_side']}";
                            }
                        } else {
                            $this->errors[] = "Licensors (_Licensors / lic_1) folder path could not be found for page {$pspRow['page_number']} of {$proofSetData['file_name']} for {$pspRow['project_code']}_{$pspRow['topps_card_id']}{$pspRow['card_panel_code']}{$pspRow['card_panel_side']}";
                        }
                    } else {
                        $this->errors[] = "Rampage name not found on page {$pspRow['page_number']} of {$proofSetData['file_name']} for {$pspRow['project_code']}_{$pspRow['topps_card_id']}{$pspRow['card_panel_code']}{$pspRow['card_panel_side']}";
                    }
                }
            } else {
                $this->errors[] = "No proof set pages found in {$proofSetData['file_name']}";
            }
        }
    }

    private static function findLicensorPDFPath($baseFolder, $projectCode, $rampageName, $toppsCardId, $panelCode, $side)
    {
        $folder = $baseFolder . $projectCode . '_Licensors\\' . $rampageName . '\lic_1';

        if (file_exists($folder)) {
            if ($panelCode === 'A') {
                $name = "{$projectCode}_{$toppsCardId}_{$side}.pdf.pdf";
            } else {
                $name = "{$projectCode}_{$toppsCardId}{$panelCode}_{$side}.pdf.pdf";
            }

            return $folder . '\\' . $name;
        }

        return null;
    }

    private function checkProofStatus()
    {
        $latestProofRow = $this->getLastProof();

        if ($latestProofRow) {
            if ($latestProofRow['date_checked_in'] !== '0000-00-00 00:00:00') {
                $this->errors[] = "Latest proof set for job jacket group {$latestProofRow['file_name']} is not out for proof.";
            } else {
                $this->proofSetsData[] = $latestProofRow;
            }
        } else {
            $this->errors[] = "No proof set found for job jacket group.";
        }
    }

    private function getLastProof($pageVersion = null)
    {
        if ($pageVersion) {
            $pageVersionSql = " AND psp.version = {$pageVersion} ";
        } else {
            $pageVersionSql = " ";
        }

        if ($this->paceJobPart->subset_id) {
            $latestProofQ = "SELECT ps.id, ps.date_checked_in, ps.file_name, ps.date_published
                                FROM cards ca
                                INNER JOIN card_panels cp ON ca.id = cp.card_id
                                INNER JOIN subset_panels sp ON cp.subset_panel_id = sp.id
                                INNER JOIN subsets s ON ca.subset_id = s.id
                                                     AND s.proof_by_board=0
                                INNER JOIN components c ON s.component_id = c.id
                                INNER JOIN projects p ON c.project_id = p.id
                                INNER JOIN proof_set_pages psp ON psp.project_code = p.code
                                                              AND psp.topps_card_id = ca.topps_card_id
                                                              AND psp.card_panel_side='{$this->jobJacket->card_panel_side}'
                                                              AND psp.is_blank=0
                                                              {$pageVersionSql}
                                INNER JOIN proof_sets ps ON psp.proof_set_id = ps.id
                                                         AND ps.licensor_num=0
                                                         AND ps.imposition_id=0
                                                         AND ps.date_published!='0000-00-00 00:00:00'
                                INNER JOIN proof_set_types pst ON ps.proof_set_type = pst.id
                                WHERE
                                    s.id={$this->paceJobPart->subset_id}
                                    AND ca.active=1
                                    AND pst.name = 'subset'
                                ORDER BY ps.id DESC
                                LIMIT 1";
        } else if ($this->paceJob->project_id && $this->paceJobPart->imposition_id) {
            $latestProofQ = "SELECT ps.id, ps.date_checked_in, ps.file_name, ps.date_published
                                FROM cards ca
                                INNER JOIN card_panels cp ON ca.id = cp.card_id
                                INNER JOIN subset_panels sp ON cp.subset_panel_id = sp.id
                                INNER JOIN subsets s ON ca.subset_id = s.id
                                INNER JOIN components c ON s.component_id = c.id
                                INNER JOIN projects p ON c.project_id = p.id
                                INNER JOIN proof_set_pages psp ON psp.project_code = p.code
                                                              AND psp.topps_card_id = ca.topps_card_id
                                                              AND psp.card_panel_side='{$this->jobJacket->card_panel_side}'
                                                              AND psp.is_blank=0
                                                              {$pageVersionSql}
                                INNER JOIN proof_sets ps ON psp.proof_set_id = ps.id
                                                         AND ps.licensor_num=0
                                                         AND ps.imposition_id={$this->paceJobPart->imposition_id}
                                                         AND ps.date_published!='0000-00-00 00:00:00'
                                INNER JOIN proof_set_types pst ON ps.proof_set_type = pst.id
                                WHERE
                                    ca.active=1
                                    AND pst.name = 'imposed'
                                ORDER BY ps.id DESC
                                LIMIT 1";
        } else if ($this->paceJob->project_id && $this->paceJobPart->board_number) {
            $latestProofQ = "SELECT ps.id, ps.date_checked_in, ps.file_name, ps.date_published
                                FROM projects p
                                INNER JOIN components c ON p.id = c.project_id
                                INNER JOIN subsets s ON c.id = s.component_id
                                                     AND s.proof_by_board=1
                                INNER JOIN subset_panels sp ON s.id = sp.subset_id
                                INNER JOIN card_panels cp ON cp.subset_panel_id = sp.id
                                                          AND cp.board={$this->paceJobPart->board_number}
                                INNER JOIN cards ca ON cp.card_id = ca.id
                                INNER JOIN
                                    proof_set_pages psp ON psp.project_code = p.code
                                                        AND psp.topps_card_id = ca.topps_card_id
                                                        AND psp.card_panel_side='{$this->jobJacket->card_panel_side}'
                                                        AND psp.is_blank=0
                                                        {$pageVersionSql}
                                INNER JOIN proof_sets ps ON psp.proof_set_id = ps.id
                                                         AND ps.licensor_num=0
                                                         AND ps.imposition_id=0
                                                         AND ps.date_published!='0000-00-00 00:00:00'
                                INNER JOIN proof_set_types pst ON ps.proof_set_type = pst.id
                                WHERE
                                    p.id={$this->paceJob->project_id}
                                    AND ca.active=1
                                    AND pst.name = 'board'
                                ORDER BY ps.id DESC
                                LIMIT 1";
        } else {
            $this->errors[] = "Job Jacket configuration error.";
            return null;
        }

        $latestProofRes = mysql_query($latestProofQ);
        return mysql_fetch_assoc($latestProofRes);
    }
}
