<?php

class FormGridSlot
{
    protected $position;

    /**
     * @var FormCard|null
     */
    protected $formCard;

    public function __construct($position, $formCard = null)
    {
        $this->position = $position;
        $this->formCard = $formCard;
    }

    /**
     * @return FormCard|null
     */
    public function getFormCard()
    {
        return $this->formCard;
    }

    public function getPosition()
    {
        return $this->position;
    }

    public function toGrid()
    {
        return array(
            'position' => $this->position,
            'formCard' => ($this->formCard ? $this->formCard->toGrid() : null),
        );
    }

    public function hasCPSAssignment()
    {
        $formCard = $this->getFormCard();
        return $formCard && $formCard->card_panel_id;
    }
}
