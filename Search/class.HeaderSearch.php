<?php
class HeaderSearch {
    private $searchTerm;
    private $searchTermLength = 0;
    private $user;

    private $project = null;
    private $projectCode = null;
    private $card = null;
    private $toppsCardId = null;
    private $panelCode = null;
    private $side = null;
    private $sideTwo = null;
    private $imagePosition = null;

    private $proofs = array();
    private $images = array();
    private $subsetPanels = array();

    public function __construct($searchTerm, $user) {
        $this->searchTerm = strtoupper(trim($searchTerm));
        $this->user = $user;
        $this->searchTermLength = strlen($this->searchTerm);

        if($this->searchTermLength >= 6) {
            $this->findProject();

            if($this->project) {
                if($this->searchTermLength >= 11) {
                    $this->findCard();
                    if($this->card) {
                        $this->findSubsePanels();
                        $this->findImages();
                    }
                }
                $this->findProofs();
            }
        }
    }

    private function findProject() {
        $this->projectCode = substr($this->searchTerm, 0, 6);
        $res = mysql_query("SELECT id, code, `name`, active FROM projects WHERE code = '{$this->projectCode}' LIMIT 1");
        $this->project = mysql_fetch_assoc($res);

        if(!$this->project) {
            $this->projectCode = null;
        }
    }

    private function findCard() {
        $this->toppsCardId = substr($this->searchTerm, 7, 4);
        $res = mysql_query("SELECT ca.id, ca.topps_card_id, ca.active, ca.subset_id
                            FROM cards ca
                            INNER JOIN subsets su ON ca.subset_id = su.id
                            INNER JOIN components co ON su.component_id = co.id
                            WHERE
                                co.project_id = {$this->project['id']}
                                AND ca.topps_card_id = '{$this->toppsCardId}'
                            ORDER BY ca.active DESC
                            LIMIT 1");

        $this->card = mysql_fetch_assoc($res);

        if($this->card) {
            if($this->searchTermLength >= 11) {
                $this->panelCode = substr($this->searchTerm, 11, 1);
                if($this->searchTermLength >= 12) {
                    $this->side = substr($this->searchTerm, 12, 1);
                    $this->sideTwo = ($this->side == 'F') ? 'FR' : 'BK';
                    if($this->searchTermLength >= 13) {
                        $this->imagePosition = substr($this->searchTerm, 13, 1);
                    }
                }
            }
        } else {
            $this->toppsCardId = null;
        }
    }

    private function findProofs() {
        $whereExt = '';
        if($this->card) $whereExt .= " AND psp.topps_card_id = '{$this->toppsCardId}' ";
        if($this->panelCode) $whereExt .= " AND psp.card_panel_code = '{$this->panelCode}' ";
        if($this->side) $whereExt .= " AND psp.card_panel_side = '{$this->side}' ";

        $res = mysql_query("SELECT ps.id, ps.file_name, ps.date_published, ps.date_checked_out, ps.date_checked_in
                            FROM proof_sets ps
                            INNER JOIN proof_set_pages psp ON ps.id = psp.proof_set_id
                            WHERE
                                psp.project_code = '{$this->project['code']}'
                                {$whereExt}
                            GROUP BY ps.id
                            ORDER BY ps.date_published DESC");
        while($row = mysql_fetch_assoc($res)) {
            $this->proofs[] = $row;
        }
    }

    private function findImages() {
        $whereExt = $this->projectCode.'_'.$this->toppsCardId;
        if($this->panelCode) $whereExt .= $this->panelCode;
        if($this->side) $whereExt .= $this->side;
        if($this->imagePosition) $whereExt .= $this->imagePosition;

        $res = mysql_query("SELECT img.image_name
                            FROM card_images img
                            WHERE img.image_name LIKE '{$whereExt}%'
                            ORDER BY img.image_name ASC");

        while($row = mysql_fetch_assoc($res)) {
            $this->images[] = $row;
        }
    }

    private function findSubsePanels() {
        $res = mysql_query("SELECT sp.panel_code
                            FROM subset_panels sp
                            INNER JOIN card_panels cp ON sp.id = cp.subset_panel_id
                            WHERE cp.card_id = {$this->card['id']}
                            ORDER BY sp.panel_code ASC");

        while($row = mysql_fetch_assoc($res)) {
            $this->subsetPanels[] = $row;
        }
    }

    private function getProofsResults() {
        $results = array();
        foreach($this->proofs as $proof) {
            $results[] = new HeaderSearchResult($proof['file_name'],
                '../Dashboard/routing.php?goto_anno_center_from_ps_id='.$proof['id']);
        }
        return $results;
    }

    private function getImagesResults() {
        $results = array();
        if(count($this->images)) {
            $cardImages = array_map(function($a) {
                return $a['image_name'];
            }, $this->images);
            $results[] = new HeaderSearchResult('Image View - '.implode(' ', $cardImages), '../Dashboard/SubsetImagesInfo.php?subset_id='.$this->card['subset_id']);
        }
        return $results;
    }

    public function getResults() {
        $results = array();
        if($this->project) {
            if($this->user->has_perm('Project Management')) {
                $results[] = new HeaderSearchResult('Project Admin', '../ObjectManagementTools/specificProject.php?projectId='.$this->project['id']);
            }
            if($this->card) {
                if($this->panelCode && $this->side) {
                    $results[] = new HeaderSearchResult('Card Page History', '../Dashboard/DashPageHistory.php?cardId='.$this->card['id'].'&panelCode='.$this->panelCode.'&panelSide='.$this->sideTwo);
                } else {
                    if($this->panelCode) {
                        $panelsSearchFor = array(array('panel_code' => $this->panelCode));
                    } else {
                        $panelsSearchFor = $this->subsetPanels;
                    }
                    if($this->side) {
                        $sideSearchFor = array($this->sideTwo);
                    } else {
                        $sideSearchFor = array('FR', 'BK');
                    }
                    foreach($panelsSearchFor as $subsetPanel) {
                        foreach($sideSearchFor as $side_) {
                            $results[] = new HeaderSearchResult('Card Page History - '.$subsetPanel['panel_code'].' '.$side_, '../Dashboard/DashPageHistory.php?cardId='.$this->card['id'].'&panelCode='.$subsetPanel['panel_code'].'&panelSide='.$side_);
                        }
                    }
                }
                $results[] = new HeaderSearchResult('Subset Details', '../Dashboard/DashSubsetDetails.php?subsetId='.$this->card['subset_id']);
                $results[] = new HeaderSearchResult('OSLE', '../Dashboard/SubjectListView.php?subsetId='.$this->card['subset_id']);
            } else {
                $results[] = new HeaderSearchResult('Project Details', '../Dashboard/DashProjectDetails.php?projectId='.$this->project['id']);
            }
            $results = array_merge($results, $this->getImagesResults());
            $results = array_merge($results, $this->getProofsResults());
        }
        return $results;
    }
}

class HeaderSearchResult {
    public $text = '';
    public $link = '';

    public function __construct($text, $link) {
        $this->text = $text;
        $this->link = $link;
    }
}