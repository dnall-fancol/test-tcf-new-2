<?php

class RemoveNotesFromCropsterData
{
    protected $cardImage;
    protected $previousCropsterData;
    protected $newCropsterData;
    protected $changed = false;

    public function __construct(CardImage $cardImage)
    {
        $this->cardImage = $cardImage;
    }

    public function remove()
    {
        if ($this->cardImage && $this->cardImage->cropster_data) {
            $this->previousCropsterData = $this->cardImage->cropster_data;
            $structure = new DOMDocument();
            $structure->formatOutput = true;
            $structure->loadXML($this->cardImage->cropster_data);

            $nodes = $structure->getElementsByTagName('notes');

            if ($nodes->length > 0) {
                $notesVal = $nodes->item(0)->nodeValue;
                
                if ($notesVal !== null && strlen($notesVal) > 0) {
                    $newNode = $structure->createElement('notes');
                    $nodes->item(0)->parentNode->replaceChild($newNode, $nodes->item(0));
                    $this->newCropsterData = trim(str_replace('<?xml version="1.0"?>', '', $structure->saveXML()));
                    $this->changed = true;
                }
            }
        }
    }

    public function saveIfChanged()
    {
        if ($this->changed
            && $this->previousCropsterData
            && $this->previousCropsterData !== $this->newCropsterData) {
            $this->cardImage->cropster_data = $this->newCropsterData;
            $this->cardImage->save();
        }
    }
}
