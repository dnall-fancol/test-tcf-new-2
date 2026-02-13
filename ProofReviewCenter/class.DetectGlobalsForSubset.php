<?php

require_once('../includes/class.ProofSetPageAnnotationCategories.php');

class DetectGlobalsForSubset
{
    protected $subset;
    protected $allCardPanelSides;

    protected static $categoriesT;

    public function __construct(Subset $subset, $allCardPanelSides)
    {
        $this->subset = $subset;
        $this->allCardPanelSides = $allCardPanelSides;
    }

    public function detect()
    {
        if (!$this->subset) {
            return;
        }

        $minNumberOfCPSToConsiderGlobal = 2;

        if (!self::$categoriesT) {
            self::$categoriesT = new ProofSetPageAnnotationCategories();
        }

        foreach ($this->allCardPanelSides as $cardPanelCode => $panelSides) {
            /**
             * @var CardPanelSide[] $cardPanelSides
             */
            foreach ($panelSides as $sideName => $cardPanelSides) {
                $numCPSTotal = 0;
                $numCPSRejected = 0;
                $annoCPSRejHolder = array();
                $categoriesForAnno = array();
                $proofSetPagesWithAnno = array();
                $annotationIdsWithAnno = array();

                foreach ($cardPanelSides as $cardPanelSide) {
                    $numCPSTotal++;

                    if ($cardPanelSide->status === 'R') {
                        $numCPSRejected++;

                        $annosInCPS = array();

                        /**
                         * @var CardPanelSideAnnotation $annotation
                         */
                        foreach ($cardPanelSide->annotations as $annotation) {
                            if ($annotation->is_stetted || $annotation->status !== 'open') {
                                continue;
                            }

                            $annotationText = str_replace('Licensor Annotation: ', '', $annotation->annotation);
                            $annotationText = str_replace('Approval Override Annotation: ', '', $annotationText);
                            $annotationText = trim($annotationText);
                            $annosInCPS[] = $annotationText;

                            if ($annotation->category_id) {
                                $annoCat = self::$categoriesT->fetchById($annotation->category_id, true);

                                if ($annoCat
                                    && (!isset($categoriesForAnno[$annotationText])
                                        || !in_array($annoCat->name, $categoriesForAnno[$annotationText], true))) {
                                    $categoriesForAnno[$annotationText][] = $annoCat->name;
                                }
                            }

                            $proofSetPagesWithAnno[$annotationText][] = (int)$annotation->proof_set_page_id;
                            $annotationIdsWithAnno[$annotationText][] = (int)$annotation->id;
                        }

                        $annosInCPS = array_unique($annosInCPS);

                        foreach ($annosInCPS as $annoTxt) {
                            if (!isset($annoCPSRejHolder[$annoTxt])) {
                                $annoCPSRejHolder[$annoTxt] = 0;
                            }

                            $annoCPSRejHolder[$annoTxt]++;
                        }
                    }
                }

                foreach ($annoCPSRejHolder as $annotationTxt => $numCPSWithAnno) {
                    if ($numCPSWithAnno >= $minNumberOfCPSToConsiderGlobal
                        && $numCPSWithAnno === $numCPSRejected
                        && $numCPSWithAnno === $numCPSTotal) {
                        $annoTxtReal = mysql_real_escape_string($annotationTxt);

                        $qDet = "SELECT *
                                   FROM global_annotations
                                   WHERE
                                        subset_id = '{$this->subset->id}'
                                        AND panel_code = '{$cardPanelCode}'
                                        AND panel_side = '{$sideName}'
                                        AND annotation_text = '{$annoTxtReal}'
                                    ORDER BY id DESC
                                    LIMIT 1
                                   ";

                        $existsRes = mysql_query($qDet);

                        if ($existsRes === false) {
                            error_log("Global anno detection query returning false: {$qDet}");
                        } else {
                            $existsRow = mysql_fetch_assoc($existsRes);

                            if (!$existsRow) {
                                $catsQ = '';
                                $highestProofRoundForPages = 0;

                                if (!empty($categoriesForAnno[$annotationTxt])) {
                                    sort($categoriesForAnno[$annotationTxt]);
                                    $catsStr = implode(',', $categoriesForAnno[$annotationTxt]);
                                    $catsQ = " annotation_category = '{$catsStr}', ";
                                }

                                if (!empty($proofSetPagesWithAnno[$annotationTxt])) {
                                    $proofSetPagesWithAnno[$annotationTxt] = array_unique($proofSetPagesWithAnno[$annotationTxt]);
                                    $highestProofRoundForPages = self::highestProofRoundForPages($proofSetPagesWithAnno[$annotationTxt]);
                                }

                                mysql_query("INSERT INTO global_annotations 
                                            SET subset_id = '{$this->subset->id}',
                                                panel_code = '{$cardPanelCode}',
                                                panel_side = '{$sideName}',
                                                annotation_text = '{$annoTxtReal}',
                                                {$catsQ}
                                                num_cps_total = {$numCPSTotal},
                                                proof_set_round = {$highestProofRoundForPages},
                                                detected_at = NOW()
                                            ");

                                $newGlobalAnnotationId = mysql_insert_id();

                                foreach ($annotationIdsWithAnno[$annotationTxt] as $annoId) {
                                    mysql_query("INSERT INTO global_annotation_annotations
                                                    SET global_annotation_id = {$newGlobalAnnotationId},
                                                    proof_set_page_annotation_id = {$annoId}");
                                }
                            }
                        }
                    }
                }
            }
        }
    }

    protected static function highestProofRoundForPages($proofSetPageIds)
    {
        $sqlIds = implode(',', $proofSetPageIds);

        $res = mysql_query("SELECT ps.version 
                                    FROM proof_set_pages psp 
                                    INNER JOIN proof_sets ps ON psp.proof_set_id = ps.id 
                                    WHERE psp.id IN ({$sqlIds}) 
                                    ORDER BY ps.version DESC 
                                    LIMIT 1");

        $row = mysql_fetch_assoc($res);
        $round = 0;

        if ($row) {
            $round = (int)$row['version'];
        }

        return $round;
    }
}
