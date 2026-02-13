<?php

class ProofSetQCListFuncs
{
    public static function proofSetsAwaitingReview($forName = null)
    {
        $nameQ = '';

        if ($forName) {
            $nameQ = "and ps.file_name = '{$forName}'";
        }

        return mysql_query(
            "select ps.id, 
                     ps.file_name,
                     count(distinct psp.id) as num_proof_set_pages,
                     er.created_at erq_created_at,
                     er.created_by erq_created_by,
                     er.status erq_status
                  from proof_sets ps
                  left join proof_set_pages psp on ps.id = psp.proof_set_id
                  left join external_requests er on ps.stitcher_id = er.id
                  where
                    ps.date_published = '0000-00-00 00:00:00'
                    and ps.queue = 'zPublished'
                    and ps.note = 'Awaiting QC'
                    {$nameQ}
                  group by ps.id
                  order by ps.date_published");
    }

    public static function stitchJobsPending()
    {
        return mysql_query(
            "select er.created_at, 
                        er.created_by, 
                        er.status,
                        er.data_request
                    from external_requests er
                    where
                        er.status in ('queue', 'start', 'poll', 'fail')
                        and er.processor_request = 'CloudHybridStitcher'
                    order by er.created_at
                        ");
    }

    public static function isFileNamePendingQC($fileName)
    {
        $qAwaitingReviewRes = self::proofSetsAwaitingReview($fileName);

        if (mysql_fetch_assoc($qAwaitingReviewRes)) {
            return true;
        }

        $pendingJobsRes = self::stitchJobsPending();

        while ($erqRow = mysql_fetch_assoc($pendingJobsRes)) {
            $dataRequest = json_decode($erqRow['data_request'], true);

            if ($dataRequest
                && is_array($dataRequest)
                && !empty($dataRequest['cf'])
                && !empty($dataRequest['cf']['proof_set_data'])) {
                $erqFileName = basename($dataRequest['cf']['proof_set_data']['file_path']);

                if ($erqFileName === $fileName) {
                    return true;
                }
            }
        }

        return false;
    }
}
