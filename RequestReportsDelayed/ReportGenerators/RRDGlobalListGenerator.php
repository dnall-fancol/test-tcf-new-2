<?php

require_once('RRDReportGeneratorAbstract.php');
require_once(PATH_APPLICATION_BASE . "includes/class.Projects.php");
require_once(PATH_APPLICATION_BASE . "Excel_V2/phpexcel/Classes_new/PHPExcel.php");
require_once(PATH_APPLICATION_BASE . "Excel_V2/phpexcel/Classes_new/PHPExcel/Reader/Excel5.php");
require_once(PATH_APPLICATION_BASE . "Excel_V2/phpexcel/Classes_new/PHPExcel/Cell/AdvancedValueBinder.php");
require_once(PATH_APPLICATION_BASE . "Excel_V2/phpexcel/Classes_new/PHPExcel/IOFactory.php");
require_once(PATH_APPLICATION_BASE . "Excel_V2/phpexcel/Classes_new/PHPExcel/Writer/Excel5.php");
require_once(PATH_APPLICATION_BASE . "SchedulingGlobalList/GlobalListProcessor.php");

class RRDGlobalListGenerator extends RRDReportGeneratorAbstract
{
    public function generate()
    {
        $settings = $this->getSettings();
        $projectsT = new Projects();

        if (isset($settings['cy']) && strlen(trim($settings['cy'])) > 0) {
            $q = $projectsT->select();
            $q->where("projects.code like ?", "{$settings['cy']}%");
            $q->where("projects.is_test_project = 0");

            if (!empty($settings['active'])) {
                if ($settings['active'] === 'active') {
                    $q->where("projects.active = 1");
                } else if ($settings['active'] === 'inactive') {
                    $q->where("projects.active = 0");
                }
            }

            if (!empty($settings['shipped_product'])) {
                if ($settings['shipped_product'] === 'unshipped') {
                    $q->where("projects.shipped_product = 0");
                } else if ($settings['shipped_product'] === 'shipped') {
                    $q->where("projects.shipped_product = 1");
                }
            }

            $projects = $projectsT->fetchAll($q);
        } else if (isset($settings['projects']) && strlen(trim($settings['projects'])) > 0) {
            $projectsText = trim($settings['projects']);

            if (strpos($projectsText, "\r\n") !== false) {
                $projectsText = str_replace("\r\n", ',', $projectsText);
            } else if (strpos($projectsText, "\n") !== false) {
                $projectsText = str_replace("\n", ',', $projectsText);
            } else if (strpos($projectsText, "\r") !== false) {
                $projectsText = str_replace("\r", ',', $projectsText);
            }

            $projectsList = explode(',', $projectsText);
            $projects = array();

            foreach ($projectsList as $projectCode) {
                $projectCode = trim($projectCode);

                if ($projectCode) {
                    $project = $projectsT->fetchByCode($projectCode);

                    if ($project) {
                        if (!empty($settings['active'])) {
                            if ($settings['active'] === 'active' && !$project->active) {
                                continue;
                            } else if ($settings['active'] === 'inactive' && $project->active) {
                                continue;
                            }
                        }

                        if (!empty($settings['shipped_product'])) {
                            if ($settings['shipped_product'] === 'unshipped' && $project->shipped_product) {
                                continue;
                            } else if ($settings['shipped_product'] === 'shipped' && !$project->shipped_product) {
                                continue;
                            }
                        }

                        $projects[] = $project;
                    }
                }
            }
        } else {
            $q = $projectsT->select();
            $q->where("projects.is_test_project = 0");

            if (!empty($settings['active'])) {
                if ($settings['active'] === 'active') {
                    $q->where("projects.active = 1");
                } else if ($settings['active'] === 'inactive') {
                    $q->where("projects.active = 0");
                }
            }

            if (!empty($settings['shipped_product'])) {
                if ($settings['shipped_product'] === 'unshipped') {
                    $q->where("projects.shipped_product = 0");
                } else if ($settings['shipped_product'] === 'shipped') {
                    $q->where("projects.shipped_product = 1");
                }
            }

            $projects = $projectsT->fetchAll($q);
        }

        $gl = new GlobalListProcessor($projects);
        $this->filePathFromCF = $gl->handle();
    }
}