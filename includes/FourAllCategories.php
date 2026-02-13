<?php

require_once('function.createExternalRequest.php');

class FourAllCategories
{
    private $path = array();
    private $paths = array();

    public function __construct()
    {

    }

    public function addToPath($folder)
    {
        $this->path[] = $folder;
    }

    public function addProjectTaxonomy(Project $project, $code = null)
    {
        if ($code === null) {
            $code = $project->code;
        }

        /*if ($category = $project->getProjectCategory()) {
            $this->addToPath($category->name);
        }*/

        //$projectYearTwo = substr($code, 0, 2);
        //$projectYearFour = '20' . $projectYearTwo;

        //$this->addToPath($projectYearFour);
        $this->addToPath($code);
    }

    public function pathStr()
    {
        return '/' . implode('/', $this->path);
    }

    public function finalizePath()
    {
        $this->paths[] = $this->pathStr();
        $this->path = array();
    }

    public function create($username)
    {
        if (count($this->path)) {
            $this->finalizePath();
        }

        createExternalRequest(
            'FourAllProjectCategoryCreateStructure',
            array('pathsToCreate' => $this->paths),
            $username,
            null,
            null,
            1
        );

        $this->paths = array();
    }

    public function rename(FourAllCategories $fourAllCategories, $username)
    {
        $renames = array($this->pathStr() => $fourAllCategories->pathStr());

        createExternalRequest(
            'FourAllProjectCategoryRename',
            array(
                'pathsToRename' => $renames,
            ),
            $username,
            null,
            null,
            1
        );
    }
}
