<?php

abstract class EventProofPublished
{
    /**
     * @var ProofSet
     */
    protected $proof;

    /**
     * @var ProofSetType
     */
    protected $proofSetType;

    /**
     * @var Proof
     */
    protected $proofReviewProof;

    /**
     * @param ProofSet $proof
     */
    public function __construct($proof)
    {
        $this->proof = $proof;
        $this->proofSetType = $proof->getProofSetType();
        $this->proofReviewProof = $proof->getProofReviewCenterProof();

        $this->start();
        $this->end();
    }

    abstract protected function start();

    protected function end()
    {
        $this->proof->event_published = 1;
        $this->proof->save();
    }
}
