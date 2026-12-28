<?php
/**
 * @package     JSports.Site
 * @subpackage  com_jsports
 * @copyright   Copyright (C) 2023-2026 Chris Strieter
 * @license     GNU/GPLv2 or later, see http://www.gnu.org/licenses/gpl-2.0.html
 */
namespace FP4P\Component\JSports\Site\Services;

defined('_JEXEC') or die;

/**
 * GameService - This is a service class that exposes certain functions that
 * various components within the applicaiton related to GAMES.
 *
 * REVISION HISTORY:
 * 2025-01-16  Cleaned up code and added inline comments.
 *             Added code to trigger certain events.  
 */

use FP4P\Component\JSports\Administrator\Table\GamesTable;
use FP4P\Component\JSports\Site\Objects\Application;
use FP4P\Component\JSports\Site\Services\LogService;
use FP4P\Component\JSports\Site\Objects\Scoring\ScoringEngine;
use Joomla\CMS\Factory;
use Joomla\CMS\Component\ComponentHelper;
use Joomla\Database\DatabaseInterface;
use Joomla\Database\ParameterType;



class GameService
{
    
    /**
     * This function returns an instance of the GameTable class.
     * 
     * @return \FP4P\Component\JSports\Administrator\Table\GamesTable
     */
    public static function getGamesTable() : GamesTable {
        $db = Factory::getContainer()->get(DatabaseInterface::class);
        return new GamesTable($db);
    }
    
    
    /**
     * This function will return an individual row based on the GAME ITEM ID
     *
     * @param number $id
     * @return \FP4P\Component\JSports\Administrator\Table\GamesTable
     */
    public static function getItem(int $id = 0) : ?GamesTable {
        
        $db = Factory::getContainer()->get(DatabaseInterface::class);
        $table = new GamesTable($db);
        
        $row = $table->load($id);
         
        if ($row) {
            return $table;
        }
               
        return null;
    }
    
    /**
     * This function will DELETE a specific row within the GAMES table.
     *
     * @param number $id  Item ID
     * @return bool
     */
    public static function delete(int $id = 0) : bool {
               
        if ($id === 0) {
            LogService::error('Game Record ID ' . $id . ' is required - delete attempted');
            return false;
        }
        
        // @TODO - add rule for when a DELETE operation CANNOT be executed.
        $app = Application::getInstance();
        
        $db = Factory::getContainer()->get(DatabaseInterface::class);
        $table = new GamesTable($db);
        if (!$table->load($id)) {
            LogService::error("Game {$id} not found - delete attempted");
            return false;
        }
        
        try {
            $rc = $table->delete($id);
            
            if ($rc) {
               LogService::info("Game " . $id . " - game [ " . $table->name . "] deleted ");
                $app->triggerEvent('onAfterGameDelete', ['data' => $table, 'returnCode'=> $rc]);
                return true;
            } else {
               LogService::error("Error deleting game " . $id . " - game [ " . $table->name . "] ");
               return false;
            }
        } catch (\Throwable $e) {
            LogService::error("Exception deleting game (" . $id . ") - " . $e->getMessage());
            return false;
        }
    }

    
    /**
     * This function will RESET the game status
     *
     * @param number $id  Item ID
     * @return bool
     */
    public static function reset(int $id = 0) : bool {
        
        $params = ComponentHelper::getParams('com_jsports');
        $resetgamescore = $params->get('resetgamescore');
        
        $user = UserService::getUser();
        $app = Application::getInstance();
        
        $db = Factory::getContainer()->get(DatabaseInterface::class);
        $table = new GamesTable($db);
        if (!$table->load($id)) {
            LogService::error("GameService::reset - Game {$id} not found");
            return false;
        }
        $status = 'S';
        
        // Change the status of the game and identify who actually posted the score.
        if ($resetgamescore) {
            $data = array(
                'gamestatus' => 'S',
                'hometeamscore' => 0,
                'awayteamscore' => 0,
                'hometeampoints' => 0,
                'awayteampoints' => 0,
            );
        } else {
            $data = array(
                'gamestatus' => 'S',
                'hometeampoints' => 0,
                'awayteampoints' => 0,
            );
        }
        
        $table->bind($data);
        
        if (!$table->store()) {
            LogService::error("GameService::reset - Game {$id} could not be saved");
            return false;
        }

        $app->triggerEvent('onAfterGameReset', ['data' => $table]);
        
        return true;
    }
    
    
    
    /**
     * The postScore function will update the necessary fields required when a score is posted.
     *
     * @param int $id                   // Game ID
     * @param int $hometeamscore        // Home Team Score
     * @param int $awayteamscore        // Away Team Score
     * @return boolean
     */
    public static function postScore(int $id, int $hometeamscore, int $awayteamscore) : bool {
        
        $user = UserService::getUser();
        $app = Application::getInstance();
        
        $db = Factory::getContainer()->get(DatabaseInterface::class);
        $table = new GamesTable($db);
        if (!$table->load($id)) {
            LogService::error("GameService::postScore - Game " . $id . " not found");
            return false;
        }
               
        $datetime = date_create()->format('Y-m-d H:i:s');

        // Change the status of the game and identify who actually posted the score.
    	$data = array(
    		'hometeamscore' => $hometeamscore,
    		'awayteamscore' => $awayteamscore,
    		'gamestatus' => 'C',
    	    'updatedby' => $user->username,
    	    'dateupdated' => $datetime,
    	);

    	$table->bind($data);

    	try {
    	    ScoringEngine::scoreGame($table);
    	    
    	} catch (\Throwable $e) {
    	    LogService::error("GameService::postScore Error - " . $e->getMessage());
    	    return false;
    	}
    	
    	$table->store();

    	$app->triggerEvent('onAfterPostScore', ['data' => $table]);
    	
    	return true;
        
    }
    
    /**
     * This function simply returns a "W" or "L" or "T" for a team based on their context (home/away).
     *
     * @param int $teamid
     * @param object $item
     * @return string
     */
    public static function getWinLoss($teamid, $item) : string {
        $result = "-";
                
        if ($item->gamestatus === 'C') {
            if ($teamid == $item->hometeamid) {
                if ($item->hometeamscore > $item->awayteamscore) {
                    $result = "W";
                } else if ($item->hometeamscore < $item->awayteamscore) {
                    $result = "L";
                } else {
                    $result = "T";
                }
            }
            if ($teamid == $item->awayteamid) {
                if ($item->hometeamscore < $item->awayteamscore) {
                    $result = "W";
                } else if ($item->hometeamscore > $item->awayteamscore) {
                    $result = "L";
                } else {
                    $result = "T";
                }
            }
        }
        return $result;
    }
    
    /**
     * This function will retrieve a list of upcoming games that are still "scheduled";
     *
     * @param int $programid
     * @param int $limit
     * @return array<int, object>
     */
    public static function getUpcomingGames(int $programid, int $limit = 25) : array {

        $db = Factory::getContainer()->get(DatabaseInterface::class);
        $query = $db->getQuery(true);
        
        $query->select('g.*, d.name as divisionname');
        $query->from($db->quoteName('#__jsports_games') . ' AS g, ' .
            $db->quoteName('#__jsports_divisions') . ' AS d');
        
        $conditions = array(
            $db->quoteName('g.divisionid') . ' = ' . $db->quoteName('d.id'),
            $db->quoteName('g.gamestatus') . ' = "S"',
            $db->quoteName('g.programid') . ' = :programid',
            $db->quoteName('g.gamedate') . ' >= CURRENT_DATE',
        );
        $query->where($conditions);
        $query->setLimit($limit);
        $query->order('g.gamedate asc');
        $query->bind(':programid', $programid, ParameterType::INTEGER);
        $db->setQuery($query);
        return $db->loadObjectList();
    }
    
    /**
     * This function will retrieve a list of upcoming games that are still "scheduled" for a given division;
     *
     * @param int $programid
     * @param int $limit
     * @return array<int, object>
     */
    public static function getUpcomingGamesByDivision(int $programid, int $divisionid, int $limit=300, ?int $teamid = null) : array {
        
        $db = Factory::getContainer()->get(DatabaseInterface::class);
        $query = $db->getQuery(true);
        
        $query->select('g.*, d.name as divisionname');
        $query->from($db->quoteName('#__jsports_games') . ' AS g, ' .
            $db->quoteName('#__jsports_divisions') . ' AS d');
        
        if ($divisionid > 0) {
            $conditions = array(
                $db->quoteName('g.divisionid') . ' = ' . $db->quoteName('d.id'),
                $db->quoteName('g.gamestatus') . ' = "S"',
                $db->quoteName('g.programid') . ' = :programid',
                $db->quoteName('g.divisionid') . ' = :divisionid',
                $db->quoteName('g.gamedate') . ' >= CURRENT_DATE',
                 );
                if ($teamid > 0) {
                    $conditions[] = "(" . $db->quoteName('g.hometeamid') . ' = :homeid or '
                        . $db->quoteName('g.awayteamid') . ' = :awayid) ';
                }
        } else {
            $conditions = array(
                $db->quoteName('g.divisionid') . ' = ' . $db->quoteName('d.id'),
                $db->quoteName('g.gamestatus') . ' = "S"',
                $db->quoteName('g.programid') . ' = :programid',
                $db->quoteName('g.gamedate') . ' >= CURRENT_DATE',
            );
        }
        $query->where($conditions);
        $query->setLimit($limit);
        $query->order('g.gamedate asc');
        $query->bind(':programid', $programid, ParameterType::INTEGER);
        if ($divisionid > 0) {
            $query->bind(':divisionid', $divisionid, ParameterType::INTEGER);
        }
        if ($teamid > 0) {
            $query->bind(':homeid', $teamid, ParameterType::INTEGER);
            $query->bind(':awayid', $teamid, ParameterType::INTEGER);
        }
        $db->setQuery($query);
        return $db->loadObjectList();
        
    }

    /**
     * This function will retrieve a list of upcoming games that are still "completed" for a given division;
     *
     * @param int $programid
     * @param int $divisionid
     * @param ?int $teamid
     * @return array<int, object>
     */
    public static function getCompletedGamesByDivision(int $programid, int $divisionid, int $limit = 300, ?int $teamid = null) : array {
        
        $db = Factory::getContainer()->get(DatabaseInterface::class);
        $query = $db->getQuery(true);
        
        $query->select('g.*, d.name as divisionname');
        $query->from($db->quoteName('#__jsports_games') . ' AS g, ' .
            $db->quoteName('#__jsports_divisions') . ' AS d');
        
        if ($divisionid > 0) {
            $conditions = array(
                $db->quoteName('g.divisionid') . ' = ' . $db->quoteName('d.id'),
                $db->quoteName('g.gamestatus') . ' = "C"',
                $db->quoteName('g.programid') . ' = :programid',
                $db->quoteName('g.divisionid') . ' = :divisionid',
            );
            
            if ($teamid > 0) {
                 $conditions[] = "(" . $db->quoteName('g.hometeamid') . ' = :homeid or '
                     . $db->quoteName('g.awayteamid') . ' = :awayid) ';
            }
        } else {
            $conditions = array(
                $db->quoteName('g.divisionid') . ' = ' . $db->quoteName('d.id'),
                $db->quoteName('g.gamestatus') . ' = "C"',
                $db->quoteName('g.programid') . ' = :programid',
            );
        }
        $query->where($conditions);
        $query->setLimit($limit);
        $query->order('g.gamedate desc');
        $query->bind(':programid', $programid, ParameterType::INTEGER);
        if ($divisionid > 0) {
            $query->bind(':divisionid', $divisionid, ParameterType::INTEGER);
        }
        if ($teamid > 0) {
            $query->bind(':homeid', $teamid, ParameterType::INTEGER);
            $query->bind(':awayid', $teamid, ParameterType::INTEGER);
        }
        $db->setQuery($query);



        return $db->loadObjectList();
        
    }
    
    /**
     * This function will return a list of most recent games.
     * 
     * @param int $programid
     * @return array<int, object>
     */
    public static function getRecentGames(int $programid, int $limit = 15) : array  {
                
        $db = Factory::getContainer()->get(DatabaseInterface::class);
        $query = $db->getQuery(true);
        
        $query->select('g.*, d.name as divisionname');
        $query->from($db->quoteName('#__jsports_games') . ' AS g, ' .
            $db->quoteName('#__jsports_divisions') . ' AS d');
        
        $conditions = array(
            $db->quoteName('g.divisionid') . ' = ' . $db->quoteName('d.id'),
            $db->quoteName('g.gamestatus') . ' = "C"',
            $db->quoteName('g.gamedate') . ' <= now()',
            $db->quoteName('g.programid') . ' = :programid',
        );
        $query->where($conditions);
        $query->setLimit($limit);
        $query->order('g.gamedate desc');
        $query->bind(':programid', $programid, ParameterType::INTEGER);
        $db->setQuery($query);
        return $db->loadObjectList();
       
    }
    
    /**
     * This function will retrieve a team's games for a given program.
     *
     * @param int $teamid
     * @param int $programid
     * @return array<int, object>
     */
    public static function getTeamSchedule(int $teamid, int $programid) : array {
        // Create a new query object.
        $db = Factory::getContainer()->get(DatabaseInterface::class);
        $query = $db->getQuery(true);
        
        $query->select("a.*");
        $query->from($db->quoteName('#__jsports_games') . ' AS a');
        $query->where($db->quoteName('a.programid') . ' = :programid '); 
        $query->where(' (' . $db->quoteName('a.teamid') . ' = :teamid or ' . $db->quoteName('a.opponentid') . ' = :opponentid ) ' );
        $query->order("gamedate asc, gametime asc");
        $query->bind(':programid',$programid, ParameterType::INTEGER);
        $query->bind(':teamid',$teamid, ParameterType::INTEGER);
        $query->bind(':opponentid',$teamid, ParameterType::INTEGER);
        $db->setQuery($query);
        return $db->loadObjectList();
            
    }
    

    /**
     * Head-to-head record vs every team currently in the team's division,
     * broken down by program. Opponents never played return one row with
     * program = 'Never played'.
     *
     * @param   int  $teamId            Team to report on
     * @param   int  $currentProgramId  Program that defines the current division
     * @param   bool $currentOnly       true = only count games from $currentProgramId;
     *                                  false = count games from every program
     *
     * @return  array  List of row objects
     */
    public static function getHeadToHead(int $teamId, int $currentProgramId, bool $currentOnly = false): array
    {
        $db = Factory::getContainer()->get(DatabaseInterface::class);
        
        // Current division-mates
        $cur = $db->getQuery(true)
        ->select('DISTINCT ' . $db->quoteName('m2.teamid'))
        ->from($db->quoteName('#__jsports_map', 'm1'))
        ->innerJoin(
            $db->quoteName('#__jsports_map', 'm2'),
            $db->quoteName('m2.programid') . ' = ' . $db->quoteName('m1.programid')
            . ' AND ' . $db->quoteName('m2.divisionid') . ' = ' . $db->quoteName('m1.divisionid')
            . ' AND ' . $db->quoteName('m2.published') . ' = 1'
            . ' AND ' . $db->quoteName('m2.teamid') . ' <> ' . $db->quoteName('m1.teamid')
            )
            ->where($db->quoteName('m1.teamid') . ' = :teamid1')
            ->where($db->quoteName('m1.programid') . ' = :programid')
            ->where($db->quoteName('m1.published') . ' = 1');
            
            // Games where the team was home
            $home = $db->getQuery(true)
            ->select([
                $db->quoteName('g.programid'),
                $db->quoteName('g.awayteamid', 'oppid'),
                $db->quoteName('g.hometeamscore', 'rf'),
                $db->quoteName('g.awayteamscore', 'ra'),
            ])
            ->from($db->quoteName('#__jsports_games', 'g'))
            ->where($db->quoteName('g.hometeamid') . ' = :teamid2')
            ->where($db->quoteName('g.gamestatus') . ' = ' . $db->quote('C'))
            ->where($db->quoteName('g.leaguegame') . ' = 1');
            
            // Games where the team was away
            $away = $db->getQuery(true)
            ->select([
                $db->quoteName('g.programid'),
                $db->quoteName('g.hometeamid', 'oppid'),
                $db->quoteName('g.awayteamscore', 'rf'),
                $db->quoteName('g.hometeamscore', 'ra'),
            ])
            ->from($db->quoteName('#__jsports_games', 'g'))
            ->where($db->quoteName('g.awayteamid') . ' = :teamid3')
            ->where($db->quoteName('g.gamestatus') . ' = ' . $db->quote('C'))
            ->where($db->quoteName('g.leaguegame') . ' = 1');
            
            // Results vs each opponent, per program
            $results = $db->getQuery(true)
            ->select([
                $db->quoteName('t.oppid'),
                $db->quoteName('t.programid'),
                'COUNT(*) AS ' . $db->quoteName('gp'),
                'SUM(t.rf > t.ra) AS ' . $db->quoteName('wins'),
                'SUM(t.rf < t.ra) AS ' . $db->quoteName('losses'),
                'SUM(t.rf = t.ra) AS ' . $db->quoteName('ties'),
                'SUM(t.rf) AS ' . $db->quoteName('runs_scored'),
                'SUM(t.ra) AS ' . $db->quoteName('runs_allowed'),
            ])
            ->from('(' . $home . ' UNION ALL ' . $away . ') AS ' . $db->quoteName('t'))
            ->group([$db->quoteName('t.oppid'), $db->quoteName('t.programid')]);
            
            if ($currentOnly) {
                $results->where($db->quoteName('t.programid') . ' = :programid2');
            }
            
            $noGames = $currentOnly ? 'No games in this program' : 'Never played';
            
            // Outer query
            $query = $db->getQuery(true)
            ->select([
                $db->quoteName('tm.id', 'teamid'),
                $db->quoteName('tm.name', 'team'),
                $db->quoteName('o.id', 'opponentid'),
                $db->quoteName('o.name', 'opponent'),
                $db->quoteName('p.id', 'programid'),
                'COALESCE(' . $db->quoteName('p.name') . ', ' . $db->quote($noGames) . ') AS ' . $db->quoteName('program'),
                'COALESCE(r.gp, 0) AS ' . $db->quoteName('gp'),
                'COALESCE(r.wins, 0) AS ' . $db->quoteName('wins'),
                'COALESCE(r.losses, 0) AS ' . $db->quoteName('losses'),
                'COALESCE(r.ties, 0) AS ' . $db->quoteName('ties'),
                "CONCAT(COALESCE(r.wins, 0), '-', COALESCE(r.losses, 0), '-', COALESCE(r.ties, 0)) AS " . $db->quoteName('record'),
                'COALESCE(r.runs_scored, 0) AS ' . $db->quoteName('runs_scored'),
                'COALESCE(r.runs_allowed, 0) AS ' . $db->quoteName('runs_allowed'),
                'COALESCE(r.runs_scored - r.runs_allowed, 0) AS ' . $db->quoteName('run_diff'),
                'ROUND((r.runs_scored - r.runs_allowed) / r.gp, 2) AS ' . $db->quoteName('avg_run_diff_per_game'),
            ])
            ->from('(' . $cur . ') AS ' . $db->quoteName('cur'))
            ->innerJoin(
                $db->quoteName('#__jsports_teams', 'o'),
                $db->quoteName('o.id') . ' = ' . $db->quoteName('cur.teamid')
                )
                ->innerJoin(
                    $db->quoteName('#__jsports_teams', 'tm'),
                    $db->quoteName('tm.id') . ' = :teamid4'
                    )
                    ->leftJoin(
                        '(' . $results . ') AS ' . $db->quoteName('r'),
                        $db->quoteName('r.oppid') . ' = ' . $db->quoteName('cur.teamid')
                        )
                        ->leftJoin(
                            $db->quoteName('#__jsports_programs', 'p'),
                            $db->quoteName('p.id') . ' = ' . $db->quoteName('r.programid')
                            )
                            ->order([
                                $db->quoteName('o.name'),
                                $db->quoteName('p.programstart') . ' IS NULL',
                                $db->quoteName('p.programstart') . ' DESC',
                            ]);
                            
                            // Bind on the OUTER query only -- bindings on subqueries are not
                            // carried over when they are cast to strings.
                            $query->bind(':teamid1', $teamId, ParameterType::INTEGER)
                            ->bind(':teamid2', $teamId, ParameterType::INTEGER)
                            ->bind(':teamid3', $teamId, ParameterType::INTEGER)
                            ->bind(':teamid4', $teamId, ParameterType::INTEGER)
                            ->bind(':programid', $currentProgramId, ParameterType::INTEGER);
                            
                            if ($currentOnly) {
                                $query->bind(':programid2', $currentProgramId, ParameterType::INTEGER);
                            }
                            
                            $db->setQuery($query);
                            
                            return $db->loadObjectList();
    }
    
}
