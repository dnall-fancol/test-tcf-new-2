<?php

class SendHybridFilesFormat
{
    /**
     * @var FormGrid $formGrid
     */
    protected $formGrid;
    protected $form;
    protected $grid;
    protected $indexedPositions;
    protected $files = array();

    public function __construct(FormGrid $formGrid)
    {
        $this->formGrid = $formGrid;
        $this->form = $this->formGrid->getForm();
        $this->grid = $this->formGrid->getGrid();
    }

    public function format()
    {
        $this->indexedPositions = $this->form->getPositionIndexedFormCards();
        $this->formatDefault();
        return $this->files;
    }

    public function formatTemplate()
    {
        $this->indexedPositions = $this->form->getPositionIndexedFormCardsTemplate();
        $this->formatDefaultTemplate();
        return $this->files;
    }

    public function formatDefaultTemplate()
    {
        $this->files = array();

        foreach ($this->grid as $row) {
            foreach ($row as $slot) {
                $formCard = $slot->getFormCard();
                $slotPos = (int)$slot->getPosition();

                if ($formCard && isset($this->indexedPositions[$slotPos])) {
                    $this->files[] = $this->indexedPositions[$slotPos];
                } else {
                    $this->files[] = array(
                        "project_code" => null,
                        "rampage_name" => null,
                        "topps_card_id" => null,
                        "card_panel_code" => null,
                        "card_panel_side" => null,
                        'position' => $slotPos,
                        'rotation' => 'D',
                        'hide_panel_code' => 0,
                    );
                }
            }
        }
    }

    public function formatDefault()
    {
        $this->files = array();

        foreach ($this->grid as $row) {
            foreach ($row as $slot) {
                $formCard = $slot->getFormCard();
                $slotPos = (int)$slot->getPosition();

                if ($formCard && isset($this->indexedPositions[$slotPos])) {
                    $this->files[] = $this->indexedPositions[$slotPos];
                } else {
                    $this->files[] = null;
                }
            }
        }
    }
}
