<?php

abstract class ALInterfaceDefault
{
    /**
     * @return string
     */
    abstract public function uniqueName();

    /**
     * @return string
     */
    abstract public function fetchUrl();

    /**
     * @param Project $project
     * @return string
     */
    abstract public function fetchQuery(Project $project);

    /**
     * @param Projects $projectsT
     * @return Project[]
     */
    abstract public function projectList(Projects $projectsT);

    /**
     * @return string
     */
    public function title()
    {
        return $this->uniqueName();
    }

    public function showBoardColumn()
    {
        return true;
    }
}

class ALInterfaceBoard extends ALInterfaceDefault
{
    public function uniqueName()
    {
        return AGGridStates::INTERFACE_AL_BOARD;
    }

    public function fetchUrl()
    {
        return '_boardFetch.php';
    }

    public function fetchQuery(Project $project)
    {
        return "SELECT 
                ca.topps_card_id AS 'Card', 
                sp.panel_code AS 'Panel', 
                GROUP_CONCAT(DISTINCT TRIM(CONCAT(cs.first_name, ' ', cs.last_name)) SEPARATOR ', ') AS 'Name',
                GROUP_CONCAT(DISTINCT cs.team SEPARATOR ', ') AS 'Team',
                c.name AS 'Component',
                s.name AS 'Subset',
                TRIM(CONCAT(cp.board, ' ', cs.team)) AS 'Board',
                cp.board AS 'Board Num',
                sssps.card_panel_side AS 'Side',
                sssps.card_object AS 'Card Object'
            FROM projects pr 
            INNER JOIN components c ON pr.id = c.project_id
            INNER JOIN subsets s ON c.id = s.component_id
            INNER JOIN cards ca ON s.id = ca.subset_id
            INNER JOIN card_panels cp ON ca.id = cp.card_id
            INNER JOIN subset_panels sp on cp.subset_panel_id = sp.id
            INNER JOIN subset_status_summary_panel_side sssps on cp.id = sssps.card_panel_id
            INNER JOIN card_subjects cs ON cp.id = cs.card_panel_id
            WHERE 
                pr.id = {$project->id}
                AND ca.active = 1
                AND s.proof_by_board = 1
                AND cp.board <> 0
                AND ca.do_not_compose = ''
            GROUP BY cp.id, sssps.card_panel_side";
    }

    public function projectList(Projects $projectsT)
    {
        return $projectsT->fetchHasBoards();
    }
}

class ALInterfaceTeam extends ALInterfaceDefault
{
    public function uniqueName()
    {
        return AGGridStates::INTERFACE_AL_TEAM;
    }

    public function fetchUrl()
    {
        return '_teamFetch.php';
    }

    public function fetchQuery(Project $project)
    {
        return "SELECT 
                ca.topps_card_id AS 'Card', 
                sp.panel_code AS 'Panel', 
                GROUP_CONCAT(DISTINCT TRIM(CONCAT(cs.first_name, ' ', cs.last_name)) SEPARATOR ', ') AS 'Name',
                GROUP_CONCAT(DISTINCT cs.team SEPARATOR ', ') AS 'Team',
                c.name AS 'Component',
                s.name AS 'Subset',
                TRIM(CONCAT(cp.board, ' ', cs.team)) AS 'Board',
                cp.board AS 'Board Num',
                sssps.card_panel_side AS 'Side',
                sssps.card_object AS 'Card Object'
            FROM projects pr 
            INNER JOIN components c ON pr.id = c.project_id
            INNER JOIN subsets s ON c.id = s.component_id
            INNER JOIN cards ca ON s.id = ca.subset_id
            INNER JOIN card_panels cp ON ca.id = cp.card_id
            INNER JOIN subset_panels sp on cp.subset_panel_id = sp.id
            INNER JOIN subset_status_summary_panel_side sssps on cp.id = sssps.card_panel_id
            INNER JOIN card_subjects cs ON cp.id = cs.card_panel_id
            WHERE 
                pr.id = {$project->id}
                AND ca.active = 1
                AND ca.do_not_compose = ''
                AND cs.team != ''
            GROUP BY cp.id, sssps.card_panel_side";
    }

    public function projectList(Projects $projectsT)
    {
        return $projectsT->fetchHasTeamMode();
    }

    public function showBoardColumn()
    {
        return false;
    }
}

class ALInterfaceAll extends ALInterfaceDefault
{
    public function uniqueName()
    {
        return AGGridStates::INTERFACE_AL_ALL;
    }

    public function fetchUrl()
    {
        return '_allFetch.php';
    }

    public function fetchQuery(Project $project)
    {
        return "SELECT 
                ca.topps_card_id AS 'Card', 
                sp.panel_code AS 'Panel', 
                GROUP_CONCAT(DISTINCT TRIM(CONCAT(cs.first_name, ' ', cs.last_name)) SEPARATOR ', ') AS 'Name',
                GROUP_CONCAT(DISTINCT cs.team SEPARATOR ', ') AS 'Team',
                c.name AS 'Component',
                s.name AS 'Subset',
                CASE WHEN cp.board <> 0 THEN TRIM(CONCAT(cp.board, ' ', cs.team)) ELSE '' END AS 'Board',
                CASE WHEN cp.board <> 0 THEN cp.board ELSE '' END AS 'Board Num',
                sssps.card_panel_side AS 'Side',
                sssps.card_object AS 'Card Object'
            FROM projects pr 
            INNER JOIN components c ON pr.id = c.project_id
            INNER JOIN subsets s ON c.id = s.component_id
            INNER JOIN cards ca ON s.id = ca.subset_id
            INNER JOIN card_panels cp ON ca.id = cp.card_id
            INNER JOIN subset_panels sp on cp.subset_panel_id = sp.id
            INNER JOIN subset_status_summary_panel_side sssps on cp.id = sssps.card_panel_id    
            INNER JOIN card_subjects cs ON cp.id = cs.card_panel_id
            WHERE 
                pr.id = {$project->id}
                AND ca.active = 1
                AND ca.do_not_compose = ''
            GROUP BY cp.id, sssps.card_panel_side";
    }

    public function projectList(Projects $projectsT)
    {
        return $projectsT->fetchActiveAndNotShipped('code');
    }
}
