<?php
require_once 'class.CardImages.php';
require_once('class.DashCronAPI.php');

class CardImagesCumulusData
{
    private $cardImage;
    private $structure;
    private $previousIsTPIA;

    const UNASSIGNED = 0;
    const ASSIGNED = 1;
    const CONFIRMED = 2;
    const RECEIVED = 3;
    const RETOUCHED = 4;
    const PIPD = 5;
    const STAGED = 6;
    const REJECTED = 99;

    const PU = 'PU';

    const PICKUP_TYPE_RM = 'RM';
    const PICKUP_TYPE_PIP = 'PIP';
    const PICKUP_TYPE_SE = 'SE';

    private static $cardImagesT = null;

    /**
     * @param CardImage|CardImagesNoZ|int $cardImage
     */
    public function __construct($cardImage)
    {
        if (is_int($cardImage)) {
            if (!self::$cardImagesT) self::$cardImagesT = new CardImages();
            $cardImage = self::$cardImagesT->fetchById($cardImage);
        }
        $this->cardImage = $cardImage;
        $this->structure = new DOMDocument();
        $this->structure->formatOutput = true;

        if ($this->cardImage->cumulus_data) {
            $this->structure->loadXML($this->cardImage->cumulus_data);
            if ($this->getIsTPIA()) {
                $this->previousIsTPIA = 1;
            } else {
                $this->previousIsTPIA = 0;
            }
        } else {
            $this->structure->loadXML(self::$defaultStructure);
            $this->previousIsTPIA = 0;
        }
    }

    public function getStatusDescription($showDate = false)
    {
        $status = $this->getStatus();
        $statusDesc = 'N/A';
        if ($status === CardImagesCumulusData::UNASSIGNED) {
            $statusDesc = 'Unassigned';
        } else if ($status === CardImagesCumulusData::ASSIGNED) {
            $statusDesc = 'Assigned';
        } else if ($status === CardImagesCumulusData::CONFIRMED) {
            $statusDesc = 'Confirmed';
        } else if ($status === CardImagesCumulusData::RECEIVED) {
            $statusDesc = 'Received';
        } else if ($status === CardImagesCumulusData::RETOUCHED) {
            $statusDesc = 'Retouched';
        } else if ($status === CardImagesCumulusData::PIPD) {
            $statusDesc = 'PIP\'d';
        } else if ($status === CardImagesCumulusData::STAGED) {
            $statusDesc = 'Staged';
        } else if ($status === CardImagesCumulusData::REJECTED) {
            $statusDesc = 'Rejected';
        }
        if ($showDate) {
            $statusDesc .= ' ' . $this->getLastStatusDate();
        }
        return $statusDesc;
    }

    public function getIsTPIA()
    {
        $isTPIAFlag = 0;
        $isTPIANode = $this->structure->getElementsByTagName('isTPIA')->item(0);

        if ($isTPIANode) {
            // we no longer respect the isTPIA flag
            // currently, we consider it TPIA if any data is present regardless of the flag
            $isTPIAFlag = intval($isTPIANode->nodeValue);

            if (!$isTPIAFlag
                && $this->getStatusNode()
                && $this->hasModificationNode()) {
                $isTPIAFlag = 1;
            }
        }

        return $isTPIAFlag;
    }

    public function getStatus()
    {
        return intval($this->getStatusNode()->nodeValue);
    }

    protected function getStatusNode()
    {
        return $this->structure->getElementsByTagName('status')->item(0);
    }

    protected function hasModificationNode()
    {
        $has = false;

        if ($modificationsNode = $this->structure->getElementsByTagName('modifications')->item(0)) {
            if ($modificationsNode->getElementsByTagName('modification')->item(0)) {
                $has = true;
            }
        }

        return $has;
    }

    public function getRetouched()
    {
        if ($this->structure->getElementsByTagName("retouched")->length == 0) {
            return 0;
        } else {
            return intval($this->structure->getElementsByTagName('retouched')->item(0)->nodeValue);
        }
    }

    protected function getElementAttributeValue($tag, $attribute)
    {
        $TPIANode = $this->structure->getElementsByTagName($tag)->item(0);
        if ($TPIANode && $TPIANode->hasAttribute($attribute)) {
            return $TPIANode->getAttribute($attribute);
        } else {
            return '';
        }
    }

    public function getLastRetouchedUser()
    {
        return $this->getElementAttributeValue('retouched', 'user');
    }

    public function getLastRetouchedDate()
    {
        return $this->getElementAttributeValue('retouched', 'date');
    }

    public function getIsPickup()
    {
        return ($this->getImageType() === CardImagesCumulusData::PU) ? true : false;
    }

    public function getSourceStatus()
    {
        $pu = '';

        if ($this->getIsPickup()) {
            $puMessageNodes = $this->structure->getElementsByTagName('puMessage');

            if ($puMessageNodes->length > 0) {
                $puMessageNode = $puMessageNodes->item(0);
                $childNodes = $puMessageNode->childNodes;
                $useMessageNode = false;

                for ($i = 0; $i < $childNodes->length; $i++) {
                    $childNode = $childNodes->item($i);

                    if ($childNode->nodeName === 'error') {
                        $error = intval($childNode->nodeValue);

                        if ($error === 0 && is_numeric($childNode->nodeValue)) {
                            $pu = 'Approved';
                            break;
                        } else if ($error === 1) {
                            $useMessageNode = true;
                            continue;
                        }
                    } else if ($childNode->nodeName === 'message' && $useMessageNode) {
                        $pu = $childNode->nodeValue;
                        break;
                    }
                }
            }
        }

        return $pu;
    }

    public function getPickupType()
    {
        $pickupType = '';

        if ($this->getIsPickup()) {
            $puMessageNodes = $this->structure->getElementsByTagName('puMessage');

            if ($puMessageNodes->length > 0) {
                $puMessageNode = $puMessageNodes->item(0);

                if ($puMessageNode->hasAttributes()) {
                    if ($puMessageNode->hasAttribute('puType')) {
                        $puTypeName = $puMessageNode->getAttribute('puType');

                        if ($puTypeName === self::PICKUP_TYPE_PIP) {
                            $pickupType = self::PICKUP_TYPE_PIP;
                        } else if ($puTypeName === self::PICKUP_TYPE_RM) {
                            $pickupType = self::PICKUP_TYPE_RM;
                        } else if ($puTypeName === self::PICKUP_TYPE_SE) {
                            $pickupType = self::PICKUP_TYPE_SE;
                        }
                    }
                }
            }
        }

        return $pickupType;
    }

    public function getSourceName()
    {
        $pu = '';

        if ($this->getIsPickup()) {
            $puMessageNodes = $this->structure->getElementsByTagName('puMessage');

            if ($puMessageNodes->length > 0) {
                $puMessageNode = $puMessageNodes->item(0);

                if ($puMessageNode->hasAttributes()) {
                    // new method is to use the puSrc attribute, which holds the source for all the types of PU's
                    // figure out the pickup type using the puType attribute
                    if ($puMessageNode->hasAttribute('puSrc')) {
                        $pu = $puMessageNode->getAttribute('puSrc');
                    }

                    // keep legacy checks in place for older images that might not have puSrc
                    if (empty($pu) && $puMessageNode->hasAttribute('srcRM')) {
                        $pu = $puMessageNode->getAttribute('srcRM');
                    }

                    if (empty($pu) && $puMessageNode->hasAttribute('srcPIP')) {
                        $pu = $puMessageNode->getAttribute('srcPIP');
                    }
                }
            }
        }

        return $pu;
    }

    public function isImageTypeIn($in)
    {
        return in_array($this->getImageType(), $in);
    }

    public function getImageType()
    {
        $type = '';
        $nodes = $this->structure->getElementsByTagName('imageType');
        if ($nodes->length > 0) {
            $type = $nodes->item(0)->nodeValue;
        }
        return $type;
    }

    public function getLastStatusDate()
    {
        return $this->getElementAttributeValue('status', 'date');
    }

    public function getIsReceived()
    {
        $status = $this->getStatus();
        if ($status >= 3 && $status !== CardImagesCumulusData::REJECTED) return true;
        return false;
    }

    public function getIsStaged()
    {
        return ($this->getStatus() === CardImagesCumulusData::STAGED) ? true : false;
    }

    public function setIsTPIA($setTo = null)
    {
        if (is_null($setTo)) {
            $TPIANode = $this->structure->getElementsByTagName('TPIA')->item(0);
            if (!$TPIANode->hasAttribute('user')) throw new Exception('TPIA node does not have user attribute.');
            $user = $TPIANode->getAttribute('user');
            if (substr(strtoupper($user), 0, 5) == 'TPIA-') {
                $this->structure->getElementsByTagName('isTPIA')->item(0)->nodeValue = 1;
            } else {
                $this->structure->getElementsByTagName('isTPIA')->item(0)->nodeValue = 0;
            }
        } else {
            $this->structure->getElementsByTagName('isTPIA')->item(0)->nodeValue = $setTo;
        }
    }

    public function setTPIANode($TPIANode)
    {
        $newNode = new DOMDocument();
        $newNode->loadXML($TPIANode);
        $newTPIANode = $newNode->getElementsByTagName('TPIA')->item(0);
        if (!$newTPIANode) throw new Exception('TPIA node not found in provided xml structure.');
        $importedNewNode = $this->structure->importNode($newTPIANode, true);
        $this->structure->getElementsByTagName('cumulus_data')->item(0)
            ->replaceChild($importedNewNode, $this->structure->getElementsByTagName('TPIA')->item(0));
    }

    public function hasSamePUMessage($TPIANode)
    {
        $newNode = new DOMDocument();
        $newNode->loadXML('<root>' . $TPIANode . '</root>');
        $newXpath = new DOMXpath($newNode);
        $currentXpath = new DOMXpath($this->structure);

        return @($currentXpath->query("*/puMessage/message")->item(0)->nodeValue == $newXpath->query("*/puMessage/message")->item(0)->nodeValue);
    }

    public function addModification($date, $time, $user, $value)
    {
        $modificationsNode = $this->structure->getElementsByTagName('modifications')->item(0);
        $modification = $this->structure->createElement('modification');
        $modification->setAttribute('date', $date);
        $modification->setAttribute('time', $time);
        $modification->setAttribute('user', $user);
        $modification->nodeValue = $value;
        $modificationsNode->appendChild($modification);
    }

    public function addModificationFromLastSetTPIANode()
    {
        $TPIANode = $this->structure->getElementsByTagName('TPIA')->item(0);
        if (!$TPIANode->hasAttributes()) throw new Exception('TPIA node does not have attributes set.');
        if (!$TPIANode->hasAttribute('user')) throw new Exception('TPIA node does not have user attribute.');
        if ($this->previousIsTPIA == 0) {
            $val = 'New TPIA details';
        } else {
            $val = 'Updated TPIA details';
        }
        $ts = strtotime('now');
        $date = date('m/d/Y', $ts);
        $time = date('H:i:s', $ts);
        $this->addModification($date, $time, $TPIANode->getAttribute('user'), $val);
    }

    public function setStatus($status, $modificationUser)
    {
        $status = intval($status);
        $originalStatus = $this->getStatus();

        if (($status < 0 || $status > 6) && ($status !== CardImagesCumulusData::REJECTED)) {
            throw new Exception('Status should be in range 0-5 or 99. Status provided was ' . $status);
        }
        if (($status >= 0 && $status < 7) || ($status === CardImagesCumulusData::REJECTED)) {
            $statusItem = $this->structure->getElementsByTagName('status')->item(0);
            $statusItem->nodeValue = $status;
            $ts = strtotime('now');
            $date = date('m/d/Y', $ts);
            $time = date('H:i:s', $ts);

            switch ($status) {
                case '0':
                    $statusItem->setAttribute('tpia', $status);
                    $statusItem->setAttribute('cropster', $status);
                    $statusItem->setAttribute('production', $status);
                    break;
                case '99':
                    $statusItem->setAttribute('tpia', $status);
                    $statusItem->setAttribute('production', $status);
                    break;
                case '1':
                case '2':
                case '3':
                    $statusItem->setAttribute('tpia', $status);
                    break;
                case '4':
                case '5':
                case '6':
                    $statusItem->setAttribute('production', $status);
                    break;
                case '7':
                case '8':
                    $statusItem->setAttribute('cropster', $status);
                    break;
                default:
                    break;
            }

            $statusItem->setAttribute('date', $date);
            $statusItem->setAttribute('time', $time);
            $statusItem->setAttribute('user', $modificationUser);

            if ($status !== $originalStatus) {
                $this->addModification($date, $time, $modificationUser, "Status updated to {$status}");
                DashCronAPI::queueRefreshesForCumulusDataUpdates(array($this->cardImage->image_name));
            }

            if ($status === CardImagesCumulusData::ASSIGNED
                || $status === CardImagesCumulusData::CONFIRMED
                || $status === CardImagesCumulusData::RECEIVED) {
                $this->clearRetouched();
            }

            if ($status === CardImagesCumulusData::RETOUCHED) {
                $this->setRetouched($modificationUser);
            }
        }
    }

    public function clearRetouched()
    {
        $retouchedNodeList = $this->structure->getElementsByTagName('retouched');
        if ($retouchedNodeList->length === 0) $this->createEmptyNode('retouched');
        $retouchedItem = $retouchedNodeList->item(0);
        $retouchedItem->nodeValue = 0;
        $retouchedItem->setAttribute('date', '');
        $retouchedItem->setAttribute('user', '');
    }

    public function setRetouched($modificationUser)
    {
        $retouchedNodeList = $this->structure->getElementsByTagName('retouched');
        if ($retouchedNodeList->length === 0) $this->createEmptyNode('retouched');
        $retouchedItem = $retouchedNodeList->item(0);
        $retouchedItem->nodeValue = 1;
        $dt = date('m/d/Y', strtotime('now'));
        $retouchedItem->setAttribute('date', $dt);
        $retouchedItem->setAttribute('user', $modificationUser);
    }

    public function createEmptyNode($nodeName)
    {
        $node = $this->structure->createElement($nodeName);
        $node->nodeValue = '';
        $this->structure->getElementsByTagName('cumulus_data')->item(0)->appendChild($node);
    }

    public function save()
    {
        $cardImage = $this->cardImage;
        if (!$cardImage instanceof CardImage) {
            if (!self::$cardImagesT) self::$cardImagesT = new CardImages();
            $cardImage = self::$cardImagesT->fetchById($cardImage->id);
        }
        $cardImage->cumulus_data = trim(str_replace("<?xml version=\"1.0\"?>\n", '', $this->structure->saveXML()));
        $cardImage->save();
    }

    private static $defaultStructure =
        '<cumulus_data>
            <isTPIA>0</isTPIA>
            <status tpia="0" cropster="0" production="0"></status>
            <retouched></retouched>
            <TPIA></TPIA>
            <modifications></modifications>
        </cumulus_data>';
}