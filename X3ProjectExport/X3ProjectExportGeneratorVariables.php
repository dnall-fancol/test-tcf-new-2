<?php

require_once('X3ProjectExportGenerator.php');

class X3ProjectExportGeneratorVariables extends X3ProjectExportGenerator
{
    protected function generateSaveFileName()
    {
        $this->saveFileName = $this->project->code .
            '_X3Export_' .
            str_replace(' ', '_', $this->exportFile->modules) .
            '_' .
            date('Y-m-d_H_i_s') .
            '_' .
            $this->exportFile->id .
            '.xml';
    }

    public function generate()
    {
        $addCdata = $this->buildCDataFu();
        $subsetVariablesT = new SubsetVariables();
        $cardVariablesT = new CardVariables();
        $this->xml = new SimpleXMLElement('<xml version="1.0" encoding="utf-8"/>');
        $root = $this->xml->addChild('root');
        $project = $root->addChild('Project');
        $project->addAttribute('cardFactoryId', $this->project->id);
        $project->addChild('code', $this->project->code);
        $designGroups = $project->addChild('DesignGroups');

        foreach ($this->project->getComponents('name') as $component) {
            $designGroup = $designGroups->addChild('DesignGroup');
            $designGroup->addAttribute('cardFactoryId', $component->id);
            $addCdata('name', $component->name, $designGroup);
            $componentHasVar = false;

            foreach ($component->getSubsets('name') as $subset) {
                $design = $designGroup->addChild('Design');
                $design->addAttribute('cardFactoryId', $subset->id);
                $addCdata('name', $subset->name, $design);
                $designPanels = $design->addChild('DesignPanels');
                $subsetHasVar = false;

                foreach ($subset->getPanels() as $subsetPanel) {
                    $designPanel = $designPanels->addChild('DesignPanel');
                    $designPanel->addAttribute('cardFactoryId', $subsetPanel->id);
                    $designPanel->addChild('code', $subsetPanel->panel_code);
                    $desPanDesignVariables = $designPanel->addChild('DesignVariables');

                    foreach ($subsetVariablesT->fetchBySubsetPanelId($subsetPanel->id) as $subsetVariable) {
                        $desPanDesignVariable = $desPanDesignVariables->addChild('DesignVariable');
                        $desPanDesignVariable->addAttribute('cardFactoryId', $subsetVariable->id);
                        $addCdata('name', $subsetVariable->name, $desPanDesignVariable);
                        $desPanDesignVariable->addChild('sourceTable', $subsetVariable->source_table);
                        $desPanDesignVariable->addChild('sourceField', $subsetVariable->source_field);
                        $desPanDesignVariable->addChild('sourcePosition', $subsetVariable->source_position);
                        $desPanDesignVariable->addChild('plateNumber', $subsetVariable->plate_number);
                        $desPanDesignVariable->addChild('compositionDataTargetField', $subsetVariable->composition_data_target_field);
                        $desPanDesignVariable->addChild('isCsv', $subsetVariable->is_csv);
                        $desPanDesignVariable->addChild('dataParserMethod', $subsetVariable->data_parser_method);

                        $varType = $subsetVariable->getVariableType();
                        $varTypeName = '';

                        if ($varType) {
                            $varTypeName = $varType->name;
                        }

                        $desPanDesignVariable->addChild('variableType', $varTypeName);

                        $varFormat = ($subsetVariable->is_csv) ? 'CSV' : 'Plain';
                        $desPanDesignVariable->addChild('format', $varFormat);

                        $varPos = '';

                        if ($subsetVariable->on_front && $subsetVariable->on_back) {
                            $varPos = 'Both';
                        } else if ($subsetVariable->on_back) {
                            $varPos = 'Back';
                        } else if ($subsetVariable->on_front) {
                            $varPos = 'Both';
                        }

                        $desPanDesignVariable->addChild('position', $varPos);
                        $subsetHasVar = true;
                        $componentHasVar = true;
                    }
                }

                $cards = $design->addChild('Cards');

                foreach ($subset->getCards(false) as $subCard) {
                    $card = $cards->addChild('Card');
                    $card->addAttribute('cardFactoryId', $subCard->id);
                    $card->addChild('toppsCardId', $subCard->topps_card_id);
                    $cardPanels = $card->addChild('CardPanels');
                    $cardHasVar = false;

                    foreach ($subCard->getCardPanels() as $subCardPanel) {
                        $cardPanel = $cardPanels->addChild('CardPanel');
                        $cardPanel->addAttribute('cardFactoryId', $subCardPanel->id);
                        $subsetPanelForCAP = $subCardPanel->getSubsetPanel();
                        $cardPanel->addChild('designPanel', $subsetPanelForCAP->id);

                        $cardVariables = $cardPanel->addChild('CardVariables');

                        foreach ($cardVariablesT->fetchByCardPanelId($subCardPanel->id) as $subCardVariable) {
                            $cardVariable = $cardVariables->addChild('CardVariable');
                            $cardVariable->addAttribute('cardFactoryId', $subCardVariable->id);
                            $subVar = $subCardVariable->getSubsetVariable();
                            $cardVariable->addChild('designVariable', $subVar->id);
                            $varVal = $subCardVariable->variable_value;

                            if ($varVal === null || $varVal === '') {
                                if ($subVar->source_table === 'card_subjects') {
                                    foreach ($subCardPanel->getSubjects() as $caPanSubject) {
                                        if ((int)$caPanSubject->subject_number === (int)$subVar->source_position
                                            && isset($caPanSubject[$subVar->source_field])) {
                                            $varVal = $caPanSubject[$subVar->source_field];
                                            break;
                                        }
                                    }
                                }
                            }

                            $addCdata('variableValue', $varVal, $cardVariable);
                            $cardHasVar = true;
                            $componentHasVar = true;
                            $subsetHasVar = true;
                        }
                    }

                    if (!$cardHasVar) {
                        unset($card[0]);
                    }
                }

                if (!$subsetHasVar) {
                    unset($design[0]);
                }
            }

            if (!$componentHasVar) {
                unset($designGroup[0]);
            }
        }

        $this->saveFile();
    }
}
