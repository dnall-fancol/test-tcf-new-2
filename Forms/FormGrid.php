<?php

require_once 'FormGridSlot.php';

class FormGrid
{
    protected $form;
    protected $grid = array();
    protected $immediateGridArr = true;

    public function __construct(Form $form, $immediateGridArr = true)
    {
        $this->form = $form;
        $this->immediateGridArr = $immediateGridArr;

        if (!$this->form->num_slots_total) {
            throw new Exception('Form has no num slots total set.');
        }

        if (!$this->form->num_slots_wide) {
            throw new Exception('Form has no num slots wide set.');
        }

        if ($this->form->num_slots_wide > $this->form->num_slots_total) {
            throw new Exception('Form num slots wide is greater than num slots total.');
        }

        $this->buildGrid();
    }

    protected function buildGrid()
    {
        $formCardsByPosition = $this->getFormCardIndexedByPosition();
        $curPosition = 1;
        $curRow = array();

        while ($curPosition <= $this->form->num_slots_total) {
            $formCardForSlot = null;

            if (isset($formCardsByPosition[$curPosition])) {
                $formCardForSlot = $formCardsByPosition[$curPosition];
            }

            $slot = new FormGridSlot($curPosition, $formCardForSlot);

            if ($this->immediateGridArr) {
                $curRow[] = $slot->toGrid();
            } else {
                $curRow[] = $slot;
            }

            if (count($curRow) >= $this->form->num_slots_wide) {
                $this->grid[] = $curRow;
                $curRow = array();
            }

            $curPosition += 1;
        }
    }

    protected function getFormCardIndexedByPosition()
    {
        $formCardsByPosition = array();

        foreach ($this->form->getFormCards() as $formCard) {
            $formCardsByPosition[$formCard->position] = $formCard;
        }

        return $formCardsByPosition;
    }

    public function getGrid()
    {
        return $this->grid;
    }

    public function toGrid()
    {
        return array(
            'form' => $this->form->toArray(),
            'project' => $this->form->getProject()->toArray(),
            'grid' => $this->grid,
        );
    }

    public function getForm()
    {
        return $this->form;
    }
}
