<?php

require_once('CardImageVersionOperation.php');

class CardImageVersion
{
    private $cumulusCIPSearchInfo;
    private $versionNumber;
    private $user;
    private $comment;
    private $date;
    private $downloadUrl;
    private $type = '';
    private $isPickupType = false;
    private $isRetouchType = false;

    public function __construct(CumulusCIPSearchInfo $cumulusCIPSearchInfo,
                                                     $versionNumber,
                                                     $user, $comment, $date)
    {
        $this->cumulusCIPSearchInfo = $cumulusCIPSearchInfo;
        $this->versionNumber = $versionNumber;
        $this->user = $user;
        $this->comment = $comment;
        $this->date = $date;
        $this->formatDate();
        $this->formatDownloadUrl();
        $this->formatType();
        $this->setIsRetouchType();
    }

    private function formatType()
    {
        if (self::commentContains($this->comment, "NEW:L")) {
            $this->type = 'new'; // New Image
        } else if (self::commentContains($this->comment, "REP:L")) {
            $this->type = 'replacement'; // Replacement Image
        } else if ((self::commentContains($this->comment, "RT:L")
                || self::commentContains($this->comment, "CX:L")
                || self::commentContains($this->comment, "SGN:L"))
            && self::commentDoesntContain($this->comment, "RM")) {
            $this->type = 'retouched'; // Retouching
            //$this->type = 'correction'; // Correction
            //$this->type = 'signature'; // Signature
        } else if (self::commentContains($this->comment, "SE:L")) {
            $this->type = 'special effect'; // Special Effect
        } else if (self::commentContains($this->comment, "PIP:L")) {
            $this->type = "cropped"; // PIP'd
        } else if (self::commentContains($this->comment, "PU:L")) {
            $this->isPickupType = true;

            if (self::commentContains($this->comment, "PIP")) {
                $this->type = "cropped"; // Pickup PIP'd
            } else if (self::commentContains($this->comment, "RM")) {
                $this->type = 'retouch master'; // Pickup Retouch Master
            } else if (self::commentContains($this->comment, "SE")) {
                $this->type = 'special effect'; // Pickup Special Effect
            } else {
                $this->type = 'pickup';
            }
        } else if (self::commentContains($this->comment, 'RM')) {
            $this->type = 'retouch master';
        }
    }

    public static function commentContains($comment, $search, $caseSensitive = true)
    {
        if ($caseSensitive) {
            return (strpos($comment, $search) !== false);
        } else {
            return (stripos($comment, $search) !== false);
        }
    }

    public static function commentDoesntContain($comment, $search)
    {
        return (strpos($comment, $search) === false);
    }

    /**
     * @return CardImageVersionOperation[]
     */
    public function operations()
    {
        return CardImageVersionOperation::fromVersionComment($this->comment);
    }

    public function getType()
    {
        return $this->type;
    }

    public function getIsPickupType()
    {
        return $this->isPickupType;
    }

    public function getComment()
    {
        return $this->comment;
    }

    public function getUser()
    {
        return $this->user;
    }

    public function getCumulusCIPSearchInfo()
    {
        return $this->cumulusCIPSearchInfo;
    }

    private function setIsRetouchType()
    {
        foreach (array(':RM:', 'RT:', 'OUCH MASTER') as $keywordRT) {
            if (strpos($this->comment, $keywordRT) !== false) {
                $this->isRetouchType = true;
                break;
            }
        }
    }

    public function getIsRetouchType()
    {
        return $this->isRetouchType;
    }

    private function formatDate()
    {
        if ($this->date) {
            if (strpos($this->date, '/Date(') === 0) {
                $matches = array();
                preg_match('/[0-9]+/', $this->date, $matches);

                if (count($matches)) {
                    $this->date = date('Y-m-d H:i:s', $matches[0] / 1000);
                } else {
                    $this->date = '';
                }
            } else {
                $time = strtotime($this->date);

                if ($time) {
                    $this->date = date('Y-m-d H:i:s', $time);
                } else {
                    $this->date = '';
                }
            }
        }
    }

    public function getDate()
    {
        return $this->date;
    }

    public function getVersionNumber()
    {
        return $this->versionNumber;
    }

    private function formatDownloadUrl()
    {
        $bucketName = $this->formatCatalogNameToAWSBucketName();
        $this->downloadUrl = "https://{$bucketName}.s3.amazonaws.com/{$bucketName}/{$this->cumulusCIPSearchInfo->getId()}-version-{$this->getVersionNumber()}";
    }

    private function formatCatalogNameToAWSBucketName()
    {
        $cat = $this->cumulusCIPSearchInfo->getCatalog();

        if (strlen($cat)) {
            $cat = ltrim($cat, '_');
            $cat = strtolower(str_replace('_', '-', $cat));
        }

        return $cat;
    }

    public function getDownloadUrl()
    {
        return $this->downloadUrl;
    }
}
