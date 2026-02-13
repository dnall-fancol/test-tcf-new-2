<?php

class CorrectionsByMonth
{
    private $startDate;
    private $endDate;
    private $numbers = array();

    public function __construct($startDate, $endDate)
    {
        $this->startDate = $startDate;
        $this->endDate = $endDate;
        $resSubBoard = $this->qNumCompositionsSubsetBoard();

        while ($rowSubBoard = mysql_fetch_assoc($resSubBoard)) {
            if (!isset($this->numbers[$rowSubBoard['project_code']])) {
                $this->numbers[$rowSubBoard['project_code']] = 0;
            }

            $this->numbers[$rowSubBoard['project_code']]++;
        }

        $resImpo = $this->qNumCompositionsImpo();

        while ($rowImpo = mysql_fetch_assoc($resImpo)) {
            $isNewImpComp = $this->parseNumCompositionsImpo($rowImpo);

            if ($isNewImpComp) {
                if (!isset($this->numbers[$rowImpo['project_code']])) {
                    $this->numbers[$rowImpo['project_code']] = 0;
                }

                $this->numbers[$rowImpo['project_code']]++;
            }
        }
    }

    public function getNumbers()
    {
        return $this->numbers;
    }

    private function qNumCompositionsSubsetBoard()
    {
        return mysql_query("SELECT
                                proof_set_pages.project_code
							FROM proof_sets
							INNER JOIN proof_set_pages ON proof_sets.id = proof_set_pages.proof_set_id
							INNER JOIN proof_set_types ON proof_sets.proof_set_type = proof_set_types.id
							WHERE
							    date(proof_sets.date_published) BETWEEN '{$this->startDate}' AND '{$this->endDate}'
							    AND proof_set_pages.is_blank=0
							    AND proof_sets.robot_round_letter=''
							    AND proof_sets.date_published !='0000-00-00 00:00:00'
                                AND (proof_set_types.name='subset' OR proof_set_types.name='board')");
    }

    private function qNumCompositionsImpo()
    {
        return mysql_query("SELECT 
                                psp.id, 
                                psp.project_code, 
                                psp.topps_card_id, 
                                psp.card_panel_code, 
                                psp.card_panel_side, 
                                ps.version as proof_version
                            FROM proof_sets ps
                            INNER JOIN proof_set_pages psp ON ps.id = psp.proof_set_id
                            INNER JOIN proof_set_types pst ON ps.proof_set_type = pst.id
                            WHERE
                                date(ps.date_published) BETWEEN '{$this->startDate}' AND '{$this->endDate}'
                                AND ps.imposition_id != 0
                                AND psp.is_blank=0
                                AND ps.date_published !='0000-00-00 00:00:00'
                                AND pst.name='imposed'");
    }

    private function parseNumCompositionsImpo($row)
    {
        $isNewComposition = false;
        $lastImpoStatus = $this->lastImpoProofStatus($row);

        if ($lastImpoStatus === 'NP') {
            $lastNonImpoStatus = $this->lastNonImpoProofStatus($row);

            if ($lastNonImpoStatus === 'NP' || $lastNonImpoStatus === 'R') {
                $isNewComposition = true;
            }
        } else if ($lastImpoStatus === 'R') {
            $isNewComposition = true;
        }

        return $isNewComposition;
    }

    private function lastImpoProofStatus($row)
    {
        $q = "SELECT psp.status
                FROM proof_set_pages psp
                INNER JOIN proof_sets ps ON psp.proof_set_id = ps.id
                INNER JOIN proof_set_types pst ON ps.proof_set_type = pst.id
                WHERE
                    psp.project_code = '{$row['project_code']}'
                    AND psp.topps_card_id = '{$row['topps_card_id']}'
                    AND psp.card_panel_code = '{$row['card_panel_code']}'
                    AND psp.card_panel_side = '{$row['card_panel_side']}'
                    AND ps.imposition_id != 0
                    AND psp.is_blank = 0
                    AND pst.name='imposed'
                    AND ps.date_published !='0000-00-00 00:00:00'
                    AND psp.id < {$row['id']}
                ORDER BY psp.id DESC
                LIMIT 1";

        $res = mysql_query($q);
        $rowS = mysql_fetch_assoc($res);

        if ($rowS) {
            return $rowS['status'];
        }

        return 'NP';
    }

    private function lastNonImpoProofStatus($row)
    {
        $q = "SELECT psp.status
                FROM proof_set_pages psp
                INNER JOIN proof_sets ps ON psp.proof_set_id = ps.id
                INNER JOIN proof_set_types pst ON ps.proof_set_type = pst.id
                WHERE
                    psp.project_code = '{$row['project_code']}'
                    AND psp.topps_card_id = '{$row['topps_card_id']}'
                    AND psp.card_panel_code = '{$row['card_panel_code']}'
                    AND psp.card_panel_side = '{$row['card_panel_side']}'
                    AND psp.is_blank = 0
                    AND (pst.name='subset' OR pst.name='board')
                    AND ps.date_published !='0000-00-00 00:00:00'
                ORDER BY psp.id DESC
                LIMIT 1";

        $res = mysql_query($q);
        $rowS = mysql_fetch_assoc($res);

        if ($rowS) {
            return $rowS['status'];
        }

        return 'NP';
    }
}





