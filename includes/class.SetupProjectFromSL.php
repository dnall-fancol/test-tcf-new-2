<?php

    require_once('class.SetupFromSL.php');

    class SetupProjectFromSL extends SetupFromSL {

        public function __construct($excel_file_name) {
            $this->construct_shared($excel_file_name);
            $this->instance_setup();
        }

        protected function instance_setup() {
            $this->parse_subject_list_array();
            if($this->project_exists())
                $this->err("Project already exists.");

            $this->insert_new_project();
            echo "Project added: <a href=\"../ObjectManagementTools/specificProject.php?projectId={$this->project_id}\">View in project admin</a>";
        }

        protected function insert_new_project() {
            mysql_query("INSERT INTO projects SET
                         code='{$this->project['code']}',
                         name='',
                         project_category_id='1',
                         production_coordinator='68',
                         production_coordinator_topps='68',
                         assistant_brand_manager='68',
                         art_director='68',
                         lead_designer='68',
                         subject_list_editor='68'");

            $this->project_id = mysql_insert_id();

            foreach($this->project['components'] as $component) {
                mysql_query("INSERT INTO components SET
                             project_id='{$this->project_id}',
                             name='{$component['name']}'");
                $component_id = mysql_insert_id();
                if(!isset($component['subsets'])) continue;
                foreach($component['subsets'] as $subset) {
                    mysql_query("INSERT INTO subsets SET
                                 component_id='{$component_id}',
                                 name='{$subset['name']}'");

                    $subset_id = mysql_insert_id();

                    if(isset($subset['subset_panels']) && count($subset['subset_panels'])) {
                        foreach($subset['subset_panels'] as $panel_code => $subset_panel) {
                            mysql_query("INSERT INTO subset_panels SET
                                 subset_id={$subset_id},
                                 panel_code='{$panel_code}'");
                        }
                    }

                    if(!isset($subset['subset_subject_images'])) continue;

                    foreach($subset['subset_subject_images'] as $panel_code=>$subset_panel) {
                        $num_front_ = 0;
                        $num_back_ = 0;

                        foreach($subset_panel['subjects'] as $panel_subject) {
                            $num_front_ += $panel_subject['num_img_F'];
                            $num_back_ += $panel_subject['num_img_B'];
                        }

                        if($num_front_ == 0)
                            $num_front_ = 1;

                        $res_check_if_exists = mysql_query("SELECT id FROM subset_panels
                                                            WHERE
                                                                subset_id={$subset_id}
                                                                AND panel_code='{$panel_code}'");

                        if(mysql_num_rows($res_check_if_exists)) {
                            $row_check_exists = mysql_fetch_assoc($res_check_if_exists);
                            $subset_panel_id = $row_check_exists['id'];

                            mysql_query("UPDATE subset_panels SET
                                     num_images_front='{$num_front_}',
                                     num_images_back='{$num_back_}'
                                     WHERE id = {$subset_panel_id}");
                        } else {
                            mysql_query("INSERT INTO subset_panels SET
                                     subset_id='{$subset_id}',
                                     panel_code='{$panel_code}',
                                     num_images_front='{$num_front_}',
                                     num_images_back='{$num_back_}'");

                            $subset_panel_id = mysql_insert_id();
                        }

                        SaveEdit::editCardImagesAfterSubsetPanelEdit($subset_panel_id, false);
                    }
                }
            }

            mysql_query("INSERT INTO
                            subject_lists
                        SET
                            project_id='{$this->project_id}',
                            file_name='{$this->file_name}',
                            list_version='1',
                            notes='Created project with SL',
                            user_id='{$this->user_id_uploading}',
                            started_verification='1',
                            completed_verification='1',
                            started_upload='1',
                            started_upload='1',
                            field_mapping='',
                            inserted=NOW()");

            $transport = new Zend_Mail_Transport_Smtp('192.168.14.244');
            Zend_Mail::setDefaultTransport($transport);
            $mail = new Zend_Mail();

            if(TCF_APP_ENV == 'PROD') {
                $mail->addTo("vsita@collectfanatics.com", "Vince Sita");
                $mail->addTo("bross@collectfanatics.com", "Brad Ross");
            }

            $mail->setFrom("noreply@rex3.com", "TCF");
            $mail->setSubject("New Project Created: {$this->project['code']}");

            @session_start();
            $res_user = mysql_query("SELECT * FROM users WHERE id={$_SESSION['Login']['UserID']}");
            $user_ = mysql_fetch_assoc($res_user);

            $mail->setBodyHtml("{$user_['username']} created this project.");
            try {
                $mail->send();
            } catch (Exception $e) {
                error_log($e);
                $notT = new Notifications();
                $notT->createFromZendMail($mail);
            }
        }
    }

?>