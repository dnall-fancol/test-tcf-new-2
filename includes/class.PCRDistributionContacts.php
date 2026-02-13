<?php

require_once('class.PCRDistributionContact.php');

class PCRDistributionContacts extends TableBaseAbstract
{
    protected $_name = 'pcr_distribution_contacts';
    protected $_rowClass = 'PCRDistributionContact';

    /**
     * @param int $id
     * @return PCRDistributionContact|null
     */
    public function fetchById($id)
    {
        return $this->fetchRow($this->select()->where('id = ?', $id));
    }

    /**
     * @param int $distTypeId
     * @param int $emailId
     * @param string $contact
     * @return PCRDistributionContact|null
     */
    public function fetchByDistributionTypeIdEmailAndContact($distTypeId, $emailId, $contact)
    {
        return $this->fetchRow(
            $this->select()
                ->where('pcr_distribution_type_id = ?', $distTypeId)
                ->where('pcr_email_id = ?', $emailId)
                ->where('contact = ?', $contact)
        );
    }

    /**
     * @param int $distTypeId
     * @param int $emailId
     * @return PCRDistributionContact[]
     */
    public function fetchAllByDistributionTypeIdAndEmail($distTypeId, $emailId)
    {
        return $this->fetchAll(
            $this->select()
                ->where('pcr_distribution_type_id = ?', $distTypeId)
                ->where('pcr_email_id = ?', $emailId)
        );
    }

    public function acceptableProjectContacts()
    {
        return array(
            'production_coordinator',
            'production_coordinator_topps',
            'project_manager_topps',
            'brand_manager',
            'assistant_brand_manager',
            'art_director',
            'lead_designer',
            'designer',
            'subject_list_editor',
            'associate_project_manager',
            'production_assistant',
            'mastered_by',
        );
    }

    public function contactInfoError($contactInfo)
    {
        $aCons = $this->acceptableProjectContacts();

        if (!in_array($contactInfo, $aCons, true)
            && !filter_var($contactInfo, FILTER_VALIDATE_EMAIL)) {
            return "Please provide an email address or an acceptable project contact.";
        }

        return false;
    }
}
