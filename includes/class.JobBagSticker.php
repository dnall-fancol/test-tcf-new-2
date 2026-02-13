<?php
require_once('class.ProjectSticker.php');
require_once('../Scheduling/class.ScheduleAPI.php');

abstract class JobBagSticker extends ProjectSticker {
    protected $side = null;
    protected $side_long = null;

    protected $additional_text = '';

    public function __construct($side, $additional_text = '') {
        parent::__construct();
        $this->additional_text = $additional_text;
        $this->side = $side;
        if($side === 'F')
            $this->side_long = 'FRONTS';
        else if($side === 'B')
            $this->side_long = 'BACKS';
        else if($side === 'F & B')
            $this->side_long = 'FRONT & BACK';
        else if($side === 'L, R, O')
            $this->side_long = 'Left, Right & Outside';
        else if($side === 'Impo')
            $this->side_long = 'IMPOSITION';
        else
            $this->side_long = 'UNKNOWN';
    }
}

class JobBagStickerSubset extends JobBagSticker {
    protected $subset = null;
    protected $component = null;
    protected $board = 0;

    public function __construct($side, $subset, $additional_text = '', $board = 0) {
        parent::__construct($side, $additional_text);
        $this->subset = $subset;
        $this->component = $subset->getComponent();
        $this->project = $this->component->getProject();
        $this->board = intval($board);
        $this->getTDSProjectColors();
    }

    public function getStickerPDFEntry($pdf) {
        $projectCD = $this->project->code;
        $projectND = $this->getProjectName();
        $componentD = $this->component->name;
        $subsetD = $this->subset->name;
        if($this->board) {
            $subsetD .= ': Board '.$this->board;
        }
        $pdf->SetTextColorArray($this->hex2rgb($this->getTextColor()));

        $pdf->SetFont('freesans', 'BI', 32);
        $pdf->Write($h=0, $projectCD, $link='', $fill=0, $align='L', $ln=false, $stretch=0, $firstline=false, $firstblock=false, $maxh=0);

        $pdf->Ln(1);

        $pdf->SetFont('freesans', 'BI', 20);
        $pdf->Write($h=0, $projectND, $link='', $fill=0, $align='R', $ln=true, $stretch=0, $firstline=false, $firstblock=false, $maxh=0);

        $pdf->Ln(1);

        $pdf->SetFont('freesans', 'BI', 20);
        $pdf->Write($h=0, $componentD, $link='', $fill=0, $align='L', $ln=true, $stretch=0, $firstline=false, $firstblock=false, $maxh=0);

        $pdf->SetFont($this->fixedWithFontName, 'B', 25);
        $newLIneOnGroup = (strlen($subsetD) > 39) ? false : true;
        if(strlen($subsetD) > 82) {
            $subsetD = substr($subsetD, 0, 74).'...';
        }
        $pdf->Write($h=0, $subsetD, $link='', $fill=0, $align='L', $ln=$newLIneOnGroup, $stretch=0, $firstline=false, $firstblock=false, $maxh=0);

        if(strlen($this->additional_text) > 0) {
            $pdf->SetFont('freesans', 'BI', 18);
            $pdf->Write($h=0, $this->additional_text, $link='', $fill=0, $align='L', $ln=true, $stretch=0, $firstline=false, $firstblock=false, $maxh=0);
        } else {
            $pdf->Ln(8);
        }

        $pdf->SetFont('freesans', 'BI', 32);
        $pdf->Write($h=0, $this->side_long, $link='', $fill=0, $align='L', $ln=true, $stretch=0, $firstline=false, $firstblock=false, $maxh=0);

        $pdf->Ln(15);
    }
}

class JobBagStickerImposition extends JobBagSticker {
    public $impositionTdsRow;

    public static $projectsClass = null;

    public function __construct($side, $tdsRowId, $additional_text = '') {
        parent::__construct($side, $additional_text);
        if(!self::$projectsClass) self::$projectsClass = new Projects();
        $this->impositionTdsRow = self::$tdsRowsClass->fetchById($tdsRowId);
        $this->project = self::$projectsClass->fetchById($this->impositionTdsRow->project_id);
        $this->getTDSProjectColors();
    }

    public function getStickerPDFEntry($pdf) {
        $projectCD = $this->project->code;
        $projectND = $this->getProjectName();
        $impoD = $this->impositionTdsRow->imposition_name;
        $pdf->SetTextColorArray($this->hex2rgb($this->getTextColor()));

        $pdf->SetFont('freesans', 'BI', 32);
        $pdf->Write($h=0, $projectCD, $link='', $fill=0, $align='L', $ln=false, $stretch=0, $firstline=false, $firstblock=false, $maxh=0);

        $pdf->Ln(1);

        $pdf->SetFont('freesans', 'BI', 20);
        $pdf->Write($h=0, $projectND, $link='', $fill=0, $align='R', $ln=true, $stretch=0, $firstline=false, $firstblock=false, $maxh=0);

        $pdf->Ln(1);

        $pdf->SetFont($this->fixedWithFontName, 'B', 25);
        $newLIneOnGroup = (strlen($impoD) > 39) ? false : true;
        if(strlen($impoD) > 82) {
            $impoD = substr($impoD, 0, 74).'...';
        }
        $pdf->Write($h=0, $impoD, $link='', $fill=0, $align='L', $ln=$newLIneOnGroup, $stretch=0, $firstline=false, $firstblock=false, $maxh=0);

        if(strlen($this->additional_text) > 0) {
            $pdf->SetFont('freesans', 'BI', 18);
            $pdf->Write($h=0, $this->additional_text, $link='', $fill=0, $align='L', $ln=true, $stretch=0, $firstline=false, $firstblock=false, $maxh=0);
        } else {
            $pdf->Ln(8);
        }

        $pdf->SetFont('freesans', 'BI', 32);
        $pdf->Write($h=0, $this->side_long, $link='', $fill=0, $align='L', $ln=true, $stretch=0, $firstline=false, $firstblock=false, $maxh=0);
        $pdf->Ln(28);
    }
}
