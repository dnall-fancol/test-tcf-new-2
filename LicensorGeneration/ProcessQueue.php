<?php

require_once '../includes/class.LicensorGenerationSides.php';
require_once 'UpdateLicensorPreview.php';

class ProcessQueue
{
    const STATUS_QUEUED = 0;
    const STATUS_PROCESSING = 1;
    const STATUS_ERROR = 2;
    const STATUS_COMPLETE = 3;

    public function __construct()
    {

    }

    public function handle()
    {
        $lgsT = new LicensorGenerationSides();
        $cardPansT = new CardPanels();
        $adapter = $lgsT->getAdapter();

        foreach ($lgsT->fetchForProcessQueue(self::STATUS_QUEUED) as $side) {
            $side->status = self::STATUS_PROCESSING;
            $side->started_at = date('Y-m-d H:i:s');
            $side->save();

            $adapter->beginTransaction();

            try {
                $cardPanel = $cardPansT->fetchById($side->card_panel_id);

                if (!$cardPanel) {
                    throw new Exception("Card panel not found ({$side->card_panel_id}).");
                }

                $licensorUpdater = new UpdateLicensorPreview($cardPanel, $side->side, $side->force_generate);
                $licensorUpdater->updateLicensorIfNecessary();

                $side->status = self::STATUS_COMPLETE;
                $side->completed_at = date('Y-m-d H:i:s');

                $side->result_info = json_encode(array(
                    'log_entries' => $licensorUpdater->getLogEntries(),
                ));

                $side->save();

                $adapter->commit();
            } catch (Exception $e) {
                $adapter->rollback();
                error_log($e);
                $side->status = self::STATUS_ERROR;
                $side->completed_at = date('Y-m-d H:i:s');

                $side->result_info = json_encode(array(
                    'error_message' => $e->getMessage(),
                    'stack_trace' => $e->getTraceAsString(),
                ));

                $side->save();
            }
        }
    }
}
