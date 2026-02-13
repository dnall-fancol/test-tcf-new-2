<?php

require_once '../includes/class.CardPanels.php';

class UpdateLicensorPreview
{
    private $toppsCardId;
    private $panelCode;
    private $projectCode;
    private $subsetRampageName;
    private $baseFolder;
    private $side;
    private $licensorJPEGPath;
    private $licensorJPEGExists = false;
    private $licensorJPEGThumbPath;
    private $licensorJPEGThumbExists = false;
    private $licensorPDFPath;
    private $forceGenerate;
    private $logEntries;

    const FRONT_SIDE = 'FR';
    const BACK_SIDE = 'BK';

    public function __construct(CardPanel $cardPanel, $side, $forceGenerate)
    {
        $this->logEntries = array();
        $this->side = $side;
        $this->forceGenerate = $forceGenerate;

        if (!in_array($side, array(self::FRONT_SIDE, self::BACK_SIDE), true)) {
            throw new Exception("Side ({$side}) not allowed.");
        }

        $subsetPanel = $cardPanel->getSubsetPanel();

        if ($subsetPanel) {
            $this->panelCode = $subsetPanel->panel_code;

            $card = $cardPanel->getCard();

            if ($card) {
                $this->toppsCardId = $card->topps_card_id;

                $subset = $card->getSubset();

                if ($subset && $subset->rampage_name) {
                    $this->subsetRampageName = $subset->rampage_name;

                    $component = $subset->getComponent();

                    if ($component) {
                        $project = $component->getProject();

                        if ($project) {
                            $this->projectCode = $project->code;
                        }
                    }
                }
            }
        }

        if (!$this->toppsCardId) {
            throw new Exception("Topps card id not found.");
        }

        if (!$this->panelCode) {
            throw new Exception("Panel code not found.");
        }

        if (!$this->projectCode) {
            throw new Exception("Project code not found for card panel.");
        }

        if (!$this->subsetRampageName) {
            throw new Exception("Rampage name not found for subset.");
        }

        $this->baseFolder = '\\\\192.168.14.202\main\t\topps\CARDS\\' . $this->projectCode . '\\';
        $this->findLicensorJPEGPath();
        $this->findLicensorPDFPath();
    }

    public function updateLicensorIfNecessary()
    {
        if ($this->shouldUpdateLicensorJPEG()) {
            $this->convertLicensorPDFToJPEG();
        }
    }

    private function findLicensorJPEGPath()
    {
        $folder = $this->baseFolder . $this->projectCode . '_Forms\images';

        if (file_exists($folder)) {
            if ($this->panelCode === 'A') {
                $name = "{$this->projectCode}_{$this->toppsCardId}_{$this->side}.jpg";
            } else {
                $name = "{$this->projectCode}_{$this->toppsCardId}{$this->panelCode}_{$this->side}.jpg";
            }

            $this->licensorJPEGPath = $folder . '\\' . $name;
            $this->licensorJPEGThumbPath = $folder . '\\' . 'th' . $name;

            if (file_exists($this->licensorJPEGPath)) {
                $this->licensorJPEGExists = true;
            }

            if (file_exists($this->licensorJPEGThumbPath)) {
                $this->licensorJPEGThumbExists = true;
            }
        } else {
            throw new Exception("Licensor JPEG folder does not exist: {$folder}.");
        }
    }

    private function findLicensorPDFPath()
    {
        $folder = $this->baseFolder . $this->projectCode . '_Licensors\\' . $this->subsetRampageName . '\lic_1';

        if (file_exists($folder)) {
            if ($this->panelCode === 'A') {
                $name = "{$this->projectCode}_{$this->toppsCardId}_{$this->side}.pdf.pdf";
            } else {
                $name = "{$this->projectCode}_{$this->toppsCardId}{$this->panelCode}_{$this->side}.pdf.pdf";
            }

            $this->licensorPDFPath = $folder . '\\' . $name;
        } else {
            throw new Exception("Licensor PDF folder does not exist: {$folder}.");
        }
    }

    private function shouldUpdateLicensorJPEG()
    {
        $shouldUpdate = false;

        if (file_exists($this->licensorPDFPath)) {
            if ($this->forceGenerate) {
                $this->logger("Updating because force generate is enabled.");
                $shouldUpdate = true;
            } else if (!$this->licensorJPEGExists) {
                $this->logger("Updating because no jpeg exists.");
                $shouldUpdate = true;
            } else {
                $jpegTime = filemtime($this->licensorJPEGPath);
                $pdfTime = filemtime($this->licensorPDFPath);

                if ($pdfTime > $jpegTime) {
                    $this->logger("Updating based on file time comparison.");
                    $shouldUpdate = true;
                } else {
                    $this->logger("Licensor JPEG was generated after licensor PDF. No update necessary.");
                }
            }
        } else {
            $this->logger("Licensor PDF does not exist.");
        }

        return $shouldUpdate;
    }

    private function convertLicensorPDFToJPEG()
    {
        if ($this->licensorJPEGExists) {
            unlink($this->licensorJPEGPath);
        }

        if ($this->licensorJPEGThumbExists) {
            unlink($this->licensorJPEGThumbPath);
        }

        $this->logger("Converting pdf ({$this->licensorPDFPath}) to jpeg ({$this->licensorJPEGPath}).");

        $cmd = "magick convert -density 150 -colorspace rgb \"{$this->licensorPDFPath}\"[0] -quality 100 \"{$this->licensorJPEGPath}\"";
        $res = shell_exec($cmd);
        //$this->logger($res);

        $cmd = "magick convert -density 32 -colorspace rgb \"{$this->licensorPDFPath}\"[0] -quality 90 \"{$this->licensorJPEGThumbPath}\"";
        $res = shell_exec($cmd);
        //$this->logger($res);
        // convert -verbose -density 150 – colorspace rgb {pdf} {jpg}
        // convert -verbose -density 32 – colorspace rgb {pdf} {jpg}
    }

    private function logger($message)
    {
        $this->logEntries[] = $message;
        //echo $message . "<br/>";
    }

    public function getLogEntries()
    {
        return $this->logEntries;
    }
}
