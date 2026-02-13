<?php

require_once('../ProofReviewCenter/class.CardPanelSide.php');

abstract class LicensorFinishedCards {
    public $project = null;
    public $finished = array();

    protected $players = array();

    public function __construct($project) {
        $this->project = $project;
        $this->get_finished();
    }

    protected function get_finished() {
        foreach($this->players as $player) {
            $more_where = $this->get_more_where();
            $more_where_alt = '';

            if(!empty($player['alternates'])) {
                foreach($player['alternates'] as $alt) {
                    $f_esc = mysql_real_escape_string($alt['first_name']);
                    $l_esc = mysql_real_escape_string($alt['last_name']);

                    $more_where_alt .= "
                        OR (cs.first_name = '{$alt['first_name']}'
                                AND cs.last_name = '{$alt['last_name']}')
                    ";
                }
            }

            $res = mysql_query($this->get_player_query($player, $more_where, $more_where_alt));

            while($row = mysql_fetch_assoc($res)) {
                $row['number_cards'] = 0;
                $row['player'] = $player;
                $this->get_number_cards($row);
                $this->finished[] = $row;
            }
        }
    }

    protected function get_player_query($player, $more_where, $more_where_alt) {
        $f_esc = mysql_real_escape_string($player['first_name']);
        $l_esc = mysql_real_escape_string($player['last_name']);

        return "
             SELECT
                su.name subset_name,
                ca.topps_card_id,
                cs.*
            FROM projects pr
            INNER JOIN components co ON pr.id = co.project_id
            INNER JOIN subsets su ON co.id = su.component_id
            INNER JOIN cards ca ON su.id = ca.subset_id
            INNER JOIN card_panels cp ON ca.id = cp.card_id
            INNER JOIN subset_panels sp ON cp.subset_panel_id = sp.id
            INNER JOIN card_subjects cs ON cp.id = cs.card_panel_id
            WHERE
                pr.id = {$this->project['id']}
                AND ca.active = 1
                AND (
                    (cs.first_name = '{$f_esc}'
                        AND cs.last_name = '{$l_esc}')
                    {$more_where_alt}
                )
                {$more_where}
        ";
    }

    protected function get_more_where() {
        return '';
    }

    public static function group_instances($instances) {
        $finished = array();

        foreach($instances as $instance) {
            $finished = array_merge($finished, $instance->finished);
        }

        return $finished;
    }
}

class LFCNumOfBase extends LicensorFinishedCards {
    protected $players = array(
        'Joe DiMaggio'              => array('first_name' => 'Joe', 'last_name' => 'DiMaggio', 'num' => 6),
        'Michael Phelps'            => array('first_name' => 'Michael', 'last_name' => 'Phelps', 'num' => 1000),
        'Ryan Lochte'               => array('first_name' => 'Ryan', 'last_name' => 'Lochte', 'num' => 500)
    );

    protected function get_number_cards(&$row) {
        if(stripos($row['subset_name'], 'relic') !== false)
            $row['number_cards'] = 0;
        else if(stripos($row['subset_name'], 'auto') !== false)
            $row['number_cards'] = 0;
        else if(stripos($row['subset_name'], 'base') !== false)
            $row['number_cards'] = $row['player']['num'];
    }
}

class LFCBabeRuth extends LicensorFinishedCards {
    protected $players = array(
        'Babe Ruth'                 => array('first_name' => 'Babe', 'last_name' => 'Ruth'),
    );

    protected function get_number_cards(&$row) {
        $row['number_cards'] = 30;
    }
}

class LFCHankAaron extends LicensorFinishedCards {
    protected $players = array(
        'Hank Aaron'                => array('first_name' => 'Hank', 'last_name' => 'Aaron'),
    );

    protected function get_number_cards(&$row) {
        if(stripos($row['subset_name'], 'relic') !== false)
            $row['number_cards'] = 2;
        else if(stripos($row['subset_name'], 'auto') !== false)
            $row['number_cards'] = 2;
        else if(stripos($row['subset_name'], 'base') !== false)
            $row['number_cards'] = 500;
    }
}

class LFCBaseRelic extends LicensorFinishedCards {
    protected $players = array(
        'Ty Cobb'                   => array('first_name' => 'Ty', 'last_name' => 'Cobb'),
        'Jackie Robinson'           => array('first_name' => 'Jackie', 'last_name' => 'Robinson'),
        'Lou Gehrig'                => array('first_name' => 'Lou', 'last_name' => 'Gehrig')
    );

    protected function get_number_cards(&$row) {
        if(stripos($row['subset_name'], 'relic') !== false)
            $row['number_cards'] = 2;
        else if(stripos($row['subset_name'], 'auto') !== false)
            $row['number_cards'] = 0;
        else if(stripos($row['subset_name'], 'base') !== false)
            $row['number_cards'] = 20;
    }
}

class LFCOlympics extends LicensorFinishedCards {
    protected $players = array(
        'Abby Wambach'              => array('first_name' => 'Abby', 'last_name' => 'Wambach'),
        'Alex Meyer'                => array('first_name' => 'Alex', 'last_name' => 'Meyer'),
        'Alex Morgan'               => array('first_name' => 'Alex', 'last_name' => 'Morgan'),
        'Alicia Sacramone'          => array('first_name' => 'Alicia', 'last_name' => 'Sacramone'),
        'Allyson Felix'             => array('first_name' => 'Allyson', 'last_name' => 'Felix'),
        'Aly Raisman'               => array('first_name' => 'Aly', 'last_name' => 'Raisman'),
        'Arielle Martin Verhaaren'  => array('first_name' => 'Arielle Martin', 'last_name' => 'Verhaaren'),
        'Brady Ellison'             => array('first_name' => 'Brady', 'last_name' => 'Ellison'),
        'Brenda Villa'              => array('first_name' => 'Brenda', 'last_name' => 'Villa'),
        'Brendan Hansen'            => array('first_name' => 'Brendan', 'last_name' => 'Hansen'),
        'Bryan Clay'                => array('first_name' => 'Bryan', 'last_name' => 'Clay'),
        'Carmelita Jeter'           => array('first_name' => 'Carmelita', 'last_name' => 'Jeter'),
        'Conor Dwyer'               => array('first_name' => 'Conor', 'last_name' => 'Dwyer'),
        'Danell Leyva'              => array('first_name' => 'Danell', 'last_name' => 'Leyva'),
        'David Oliver'              => array('first_name' => 'David', 'last_name' => 'Oliver'),
        'Dotsie Bausch'             => array('first_name' => 'Dotsie', 'last_name' => 'Bausch'),
        'Henry Cejudo'              => array('first_name' => 'Henry', 'last_name' => 'Cejudo'),
        'Hope Solo'                 => array('first_name' => 'Hope', 'last_name' => 'Solo'),
        'Jerome Singleton'          => array('first_name' => 'Jerome', 'last_name' => 'Singleton'),
        'Jessica Long'              => array('first_name' => 'Jessica', 'last_name' => 'Long'),
        'Jonathan Horton'           => array('first_name' => 'Jonathan', 'last_name' => 'Horton'),
        'Jordyn Wieber'             => array('first_name' => 'Jordyn', 'last_name' => 'Wieber'),
        'Juan Agudelo'              => array('first_name' => 'Juan', 'last_name' => 'Agudelo'),
        'Kim Rhode'                 => array('first_name' => 'Kim', 'last_name' => 'Rhode'),
        'Lashawn Merritt'           => array('first_name' => 'Lashawn', 'last_name' => 'Merritt'),
        'Lolo Jones'                => array('first_name' => 'Lolo', 'last_name' => 'Jones'),
        'Mariel Zagunis'            => array('first_name' => 'Mariel', 'last_name' => 'Zagunis'),
        'Mary Whipple'              => array('first_name' => 'Mary', 'last_name' => 'Whipple'),
        'Maya Moore'                => array('first_name' => 'Maya', 'last_name' => 'Moore'),
        'Mike Morrison'             => array('first_name' => 'Mike', 'last_name' => 'Morrison'),
        'Missy Franklin'            => array('first_name' => 'Missy', 'last_name' => 'Franklin'),
        'Misty May-Treanor'         => array('first_name' => 'Misty', 'last_name' => 'May-Treanor'),
        'Nastia Liukin'             => array('first_name' => 'Nastia', 'last_name' => 'Liukin'),
        'Natalie Coughlin'          => array('first_name' => 'Natalie', 'last_name' => 'Coughlin'),
        'Nathan Adrian'             => array('first_name' => 'Nathan', 'last_name' => 'Adrian'),
        'Phil Dalhausser'           => array('first_name' => 'Phil', 'last_name' => 'Dalhausser'),
        "Rau'Shee Warren"           => array('first_name' => "Rau'Shee", 'last_name' => 'Warren'),
        'Rebecca Soni'              => array('first_name' => 'Rebecca', 'last_name' => 'Soni'),
        'Ricky Berens'              => array('first_name' => 'Ricky', 'last_name' => 'Berens'),
        'Sanya Richards'            => array('first_name' => 'Sanya', 'last_name' => 'Richards'),
        'Shawn Johnson'             => array('first_name' => 'Shawn', 'last_name' => 'Johnson'),
        'Sue Bird'                  => array('first_name' => 'Sue', 'last_name' => 'Bird'),
        'Tatyana McFadden'          => array('first_name' => 'Tatyana', 'last_name' => 'McFadden'),
        'Todd Rogers'               => array('first_name' => 'Todd', 'last_name' => 'Rogers'),
        'Tony Azavedo'              => array('first_name' => 'Tony', 'last_name' => 'Azavedo'),
        'Troy Dumais'               => array('first_name' => 'Troy', 'last_name' => 'Dumais'),
        'Tyson Gay'                 => array('first_name' => 'Tyson', 'last_name' => 'Gay'),
        'Walter Dix'                => array('first_name' => 'Walter', 'last_name' => 'Dix'),
        'Anna Tunnicliff'           => array('first_name' => 'Anna', 'last_name' => 'Tunnicliff'),
        'Ariel Hsing'               => array('first_name' => 'Ariel', 'last_name' => 'Hsing'),
        'Brandon Roulhac'           => array('first_name' => 'Brandon', 'last_name' => 'Roulhac'),
        'Britney Reese'             => array('first_name' => 'Britney', 'last_name' => 'Reese'),
        'Brittney Viola'            => array('first_name' => 'Brittney', 'last_name' => 'Viola'),
        'Candace Parker'            => array('first_name' => 'Candace', 'last_name' => 'Parker'),
        'Carli Lloyd'               => array('first_name' => 'Carli', 'last_name' => 'Lloyd'),
        'Carrie Johnson'            => array('first_name' => 'Carrie', 'last_name' => 'Johnson'),
        'Chris Colwill'             => array('first_name' => 'Chris', 'last_name' => 'Colwill'),
        'Dana Vollmer'              => array('first_name' => 'Dana', 'last_name' => 'Vollmer'),
        'David Boudia'              => array('first_name' => 'David', 'last_name' => 'Boudia'),
        'Diana Lopez'               => array('first_name' => 'Diana', 'last_name' => 'Lopez'),
        'Erica McLain'              => array('first_name' => 'Erica', 'last_name' => 'McLain'),
        'Evelyn Stevens'            => array('first_name' => 'Evelyn', 'last_name' => 'Stevens'),
        'Funmi Jimoh'               => array('first_name' => 'Funmi', 'last_name' => 'Jimoh'),
        'Garrett Weber-Gale'        => array('first_name' => 'Garrett', 'last_name' => 'Weber-Gale'),
        'Gwen Jorgensen'            => array('first_name' => 'Gwen', 'last_name' => 'Jorgensen'),
        'Hunter Kemper'             => array('first_name' => 'Hunter', 'last_name' => 'Kemper'),
        'Jason Lezak'               => array('first_name' => 'Jason', 'last_name' => 'Lezak'),
        'Jessica Parratto'          => array('first_name' => 'Jessica', 'last_name' => 'Parratto'),
        'Jilliam Camarena-Williams' => array('first_name' => 'Jilliam', 'last_name' => 'Camarena-Williams'),
        'Jordan Borroughs'          => array('first_name' => 'Jordan', 'last_name' => 'Borroughs'),
        'Kari LaRaine Miller'       => array('first_name' => 'Kari LaRaine', 'last_name' => 'Miller'),
        'Katie Hoff'                => array('first_name' => 'Katie', 'last_name' => 'Hoff'),
        "Katie O'Donnell"           => array('first_name' => 'Katie', 'last_name' => "O'Donnell"),
        'Kayla Harrison'            => array('first_name' => 'Kayla', 'last_name' => 'Harrison'),
        "Kelley O'Hara"             => array('first_name' => 'Kelley', 'last_name' => "O'Hara"),
        'Kellie Wells'              => array('first_name' => 'Kellie', 'last_name' => 'Wells'),
        'Kim Glass'                 => array('first_name' => 'Kim', 'last_name' => 'Glass'),
        'Margaux Isaksen'           => array('first_name' => 'Margaux', 'last_name' => 'Isaksen'),
        'Matt Emmons'               => array('first_name' => 'Matt', 'last_name' => 'Emmons'),
        'Merrill Moses'             => array('first_name' => 'Merrill', 'last_name' => 'Moses'),
        'Nick Symmonds'             => array('first_name' => 'Nick', 'last_name' => 'Symmonds'),
        'Paige McPherson'           => array('first_name' => 'Paige', 'last_name' => 'McPherson'),
        'Paige Railly'              => array('first_name' => 'Paige', 'last_name' => 'Railly'),
        'Sarah Groff'               => array('first_name' => 'Sarah', 'last_name' => 'Groff'),
        'Sarah Robles'              => array('first_name' => 'Sarah', 'last_name' => 'Robles'),
        'Seimone Augustus'          => array('first_name' => 'Seimone', 'last_name' => 'Augustus'),
        'Steven Lopez'              => array('first_name' => 'Steven', 'last_name' => 'Lopez'),
        'Susan Francia'             => array('first_name' => 'Susan', 'last_name' => 'Francia'),
        'Taylor Phinney'            => array('first_name' => 'Taylor', 'last_name' => 'Phinney'),
        'Terrence Jennings'         => array('first_name' => 'Terrence', 'last_name' => 'Jennings'),
        'Timothy Wang'              => array('first_name' => 'Timothy', 'last_name' => 'Wang'),
        'Trey Hardee'               => array('first_name' => 'Trey', 'last_name' => 'Hardee'),
        'Tucker Dupree'             => array('first_name' => 'Tucker', 'last_name' => 'Dupree'),
        'Tyler Clary'               => array('first_name' => 'Tyler', 'last_name' => 'Clary'),
        'Wallace Spearmon'          => array('first_name' => 'Wallace', 'last_name' => 'Spearmon'),
        'Yvette Lewis'              => array('first_name' => 'Yvette', 'last_name' => 'Lewis'),
        'Zach Railly'               => array('first_name' => 'Zach', 'last_name' => 'Railly'),
        'Donny Robinson'            => array('first_name' => 'Donny', 'last_name' => 'Robinson')
    );

    protected function get_number_cards(&$row) {
        if(stripos($row['subset_name'], 'relic') !== false)
            $row['number_cards'] = 0;
        else if(stripos($row['subset_name'], 'auto') !== false)
            $row['number_cards'] = 0;
        else if(stripos($row['subset_name'], 'base') !== false)
            $row['number_cards'] = 250;
    }
}

class LFCHallOfFame extends LicensorFinishedCards {
    protected $players = array(
        'Sparky Anderson'           => array('first_name' => 'Sparky', 'last_name' => 'Anderson'),
        'Richie Ashburn'            => array('first_name' => 'Richie', 'last_name' => 'Ashburn'),
        'Al Barlick'                => array('first_name' => 'Al', 'last_name' => 'Barlick'),
        'Yogi Berra'                => array('first_name' => 'Yogi', 'last_name' => 'Berra'),
        'Wade Boggs'                => array('first_name' => 'Wade', 'last_name' => 'Boggs'),
        'Lou Boudreau'              => array('first_name' => 'Lou', 'last_name' => 'Boudreau'),
        'George Brett'              => array('first_name' => 'George', 'last_name' => 'Brett'),
        'Jim Bunning'               => array('first_name' => 'Jim', 'last_name' => 'Bunning'),
        'Rod Carew'                 => array('first_name' => 'Rod', 'last_name' => 'Carew'),
        'Bobby Doerr'               => array('first_name' => 'Bobby', 'last_name' => 'Doerr'),
        'Bob Feller'                => array('first_name' => 'Bob', 'last_name' => 'Feller'),
        'Rick Ferrell'              => array('first_name' => 'Rick', 'last_name' => 'Ferrell'),
        'Whitey Ford'               => array('first_name' => 'Whitey', 'last_name' => 'Ford'),
        'Jim "Catfish" Hunter'      => array('first_name' => 'Jim "Catfish"', 'last_name' => 'Hunter',
                                             'alternates' => array(
                                                array('first_name' => 'Catfish', 'last_name' => 'Hunter')
                                             )),
        'Monte Irvin'               => array('first_name' => 'Monte', 'last_name' => 'Irvin'),
        'Fergie Jenkins'            => array('first_name' => 'Fergie', 'last_name' => 'Jenkins'),
        'George Kell'               => array('first_name' => 'George', 'last_name' => 'Kell'),
        'Harmon Killebrew'          => array('first_name' => 'Harmon', 'last_name' => 'Killebrew'),
        'Ralph Kiner'               => array('first_name' => 'Ralph', 'last_name' => 'Kiner'),
        'Bob Lemon'                 => array('first_name' => 'Bob', 'last_name' => 'Lemon'),
        'Buck Leonard'              => array('first_name' => 'Buck', 'last_name' => 'Leonard'),
        'Al Lopez'                  => array('first_name' => 'Al', 'last_name' => 'Lopez'),
        'Eddie Mathews'             => array('first_name' => 'Eddie', 'last_name' => 'Mathews'),
        'Bill Mazeroski'            => array('first_name' => 'Bill', 'last_name' => 'Mazeroski'),
        'Joe Morgan'                => array('first_name' => 'Joe', 'last_name' => 'Morgan'),
        'Eddie Murray'              => array('first_name' => 'Eddie', 'last_name' => 'Murray'),
        'Hal Newhouser'             => array('first_name' => 'Hal', 'last_name' => 'Newhouser'),
        'Phil Neikro'               => array('first_name' => 'Phil', 'last_name' => 'Neikro'),
        'Jim Palmer'                => array('first_name' => 'Jim', 'last_name' => 'Palmer'),
        'Tony Pérez'                => array('first_name' => 'Tony', 'last_name' => 'Pérez'),
        'Phil Rizzuto'              => array('first_name' => 'Phil', 'last_name' => 'Rizzuto'),
        'Tom Seaver'                => array('first_name' => 'Tom', 'last_name' => 'Seaver'),
        'Enos Slaughter'            => array('first_name' => 'Enos', 'last_name' => 'Slaughter'),
        'Duke Snider'               => array('first_name' => 'Duke', 'last_name' => 'Snider'),
        'Warren Spahn'              => array('first_name' => 'Warren', 'last_name' => 'Spahn'),
        'Willie Stargell'           => array('first_name' => 'Willie', 'last_name' => 'Stargell'),
        'Bruce Sutter'              => array('first_name' => 'Bruce', 'last_name' => 'Sutter'),
        'Earl Weaver'               => array('first_name' => 'Earl', 'last_name' => 'Weaver'),
        'Hoyt Wilhelm'              => array('first_name' => 'Hoyt', 'last_name' => 'Wilhelm'),
        'Dick Williams'             => array('first_name' => 'Dick', 'last_name' => 'Williams'),
        'Early Wynn'                => array('first_name' => 'Early Wynn', 'last_name' => 'Wynn'),
        'Robin Yount'               => array('first_name' => 'Robin', 'last_name' => 'Yount')
    );

    protected function get_number_cards(&$row) {
        if(stripos($row['subset_name'], 'relic') !== false)
            $row['number_cards'] = 0;
        else if(stripos($row['subset_name'], 'auto') !== false)
            $row['number_cards'] = 0;
        else if(stripos($row['subset_name'], 'base') !== false)
            $row['number_cards'] = 10;
    }
}

?>