<?php

class AssignPACKZTemplateToForm
{
    /**
     * @var Form
     */
    protected $form;

    public function __construct(Form $form)
    {
        $this->form = $form;
    }

    public function assign()
    {
        if (!$this->form->packz_template_path
            || !is_string($this->form->packz_template_path)
            || !strlen($this->form->packz_template_path)) {
            $this->form->packz_template_data = new Zend_Db_Expr('NULL');
            return;
        }

        $templateData = HybridHelpers::getPackzPlaceholders($this->form->packz_template_path);
        $this->form->packz_template_data = json_encode($templateData);
    }
}
