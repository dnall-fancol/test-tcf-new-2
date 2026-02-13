<?php

require_once('class.Users.php');
require_once('../PriorityTracker/services/function.deactivatePriority.php');

class EventProofPublishedPrepressPriorities extends EventProofPublished
{
    protected function getPrepressPriority()
    {
        $prepressPriority = null;
        $this->proofReviewProof->get_proofed_by();

        if ($this->proofReviewProof->proof_by_ident) {
            if ($this->proofReviewProof->proof_set_type_name === 'subset') {
                $ppRes = mysql_query("SELECT pp.id, 
                            pp.priority_order, 
                            pp.notes,
                            pp.updated_at,
                            pr.code as project_code, 
                            pr.id as project_id,
                            su.name as group_name,
                            pp.group_side,
                            pp.group_id,
                            pp.group_type
                        FROM prepress_priorities pp
                        INNER JOIN projects pr ON pp.project_id = pr.id
                        INNER JOIN components co ON pr.id = co.project_id
                        INNER JOIN subsets su ON co.id = su.component_id and su.id = pp.group_id
                        WHERE
                            pp.project_id = {$this->proofReviewProof->project_id}
                            and pp.group_id = {$this->proofReviewProof->proof_by_ident}
                            and pp.group_side = '{$this->proofReviewProof->card_panel_side}'
                            and pp.active = 1
                            and pp.group_type = 'subset'
                        limit 1");

                $prepressPriority = mysql_fetch_assoc($ppRes);
            } else if ($this->proofReviewProof->proof_set_type_name === 'board') {
                $ppRes = mysql_query("SELECT pp.id, 
                            pp.priority_order, 
                            pp.notes,
                            pp.updated_at,
                            pr.code as project_code, 
                            pr.id as project_id,
                            concat('Board ', cap.board) as group_name,
                            pp.group_side,
                            pp.group_id,
                            pp.group_type
                        FROM prepress_priorities pp
                        INNER JOIN projects pr ON pp.project_id = pr.id
                        INNER JOIN components co ON pr.id = co.project_id
                        INNER JOIN subsets su ON co.id = su.component_id
                        INNER JOIN cards ca ON su.id = ca.subset_id
                        INNER JOIN card_panels cap ON ca.id = cap.card_id AND cap.board = pp.group_id
                        WHERE
                            pp.project_id = {$this->proofReviewProof->project_id}
                            and pp.group_id = {$this->proofReviewProof->proof_by_ident}
                            and pp.group_side = '{$this->proofReviewProof->card_panel_side}'
                            and pp.active = 1
                            and pp.group_type = 'board'
                        limit 1");

                $prepressPriority = mysql_fetch_assoc($ppRes);
            }
        }

        return $prepressPriority;
    }

    protected function start()
    {
        $prepressPriority = $this->getPrepressPriority();

        if (!$prepressPriority) {
            self::log("Prepress priority not found");
            return;
        }

        self::log("Prepress priority found {$prepressPriority['id']}");

        $user = null;
        $usersT = new Users();
        $userIdCreatedProof = $this->proofReviewProof->created_by;

        if (!$userIdCreatedProof) {
            $userIdCreatedProof = $this->proofReviewProof->checked_out_by;
        }

        if ($userIdCreatedProof) {
            $user = $usersT->fetchById($userIdCreatedProof);
        }

        mysql_query("START TRANSACTION");

        try {
            deactivatePriority($prepressPriority, $user, "Proof published {$this->proofReviewProof->file_name}");
            mysql_query("COMMIT");
        } catch (Exception $e) {
            mysql_query("ROLLBACK");
            error_log($e);
        }
    }

    protected static function log($msg)
    {
        if (TCF_APP_ENV === 'DEV') {
            echo $msg . "\n <br/>";
        }
    }
}