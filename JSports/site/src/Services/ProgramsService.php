<?php
/**
 * @package     JSports.Site
 * @subpackage  com_jsports
 * @copyright   Copyright (C) 2023-2026 Chris Strieter
 * @license     GNU/GPLv2 or later, see http://www.gnu.org/licenses/gpl-2.0.html
 * @todo        needs additional refactoring
 */

namespace FP4P\Component\JSports\Site\Services;

defined('_JEXEC') or die;

use FP4P\Component\JSports\Administrator\Table\ProgramsTable;
use Joomla\Database\DatabaseInterface;
use Joomla\CMS\Factory;
use FP4P\Component\JSports\Site\Services\SecurityService;

class ProgramsService
{
    
    /**
     * This function will return an individual row based on the PROGRAM ID.
     *
     * @param number $id
     * @return \FP4P\Component\JSports\Administrator\Table\ProgramsTable|NULL
     */
    public static function getItem(int $id = 0) : ?ProgramsTable {
        
        $db = Factory::getContainer()->get(DatabaseInterface::class);
        $programs = new ProgramsTable($db);
                
        $row = $programs->load($id);
        
        if ($row) {
            return $programs;
        }
               
        return null;
    }
    
    /**
     * This function will return an array of objects that represent a list of programs that have not
     * been completed.
     *
     * @return array<int, stdClass>
     */
    public static function getPrograms($inclregistrations = false) {
        $db = Factory::getContainer()->get(DatabaseInterface::class);
        $query = $db->getQuery(true);
        
        $query->select('p.*');
        $query->from($db->quoteName('#__jsports_programs') . ' AS p ');
        $conditions = array(
            $db->quoteName('p.registrationonly') . ' = 0',
            $db->quoteName('p.published') . ' in (1) '
        );
        $query->where($conditions);
        $query->order('id desc');
        $db->setQuery($query);
        return $db->loadObjectList();
        
    }
    
    /**
     * This function will return an array of objects that represent a list of programs that have not
     * been completed.
     *
     * @return array<int, stdClass>
     */
    public static function getNonCompletedPrograms(bool $activeonly = false) {
        $db = Factory::getContainer()->get(DatabaseInterface::class);
        $query = $db->getQuery(true);
        
        $query->select('p.*');
        $query->from($db->quoteName('#__jsports_programs') . ' AS p ');
        $conditions = array(
            $db->quoteName('p.status') . ' <> "C"',
            $db->quoteName('p.published') . ' in (1) '
        );
        if ($activeonly) {
            $conditions[] = $db->quoteName('p.status') . ' = "A"';
        }
        $query->where($conditions);
        $query->order('id asc');
        $db->setQuery($query);
        return $db->loadObjectList();
        
    }
    
    /**
     * This function will return a default program.  The default program will be the most recent
     * non-completed program.
     *
     * @return array
     */
    public static function getDefaultProgram() {
        
        $programs = ProgramsService::getNonCompletedPrograms();
        
        return $programs[0];
    }
    
    /**
     * 
     * @return array
     */
    public static function getProgramList() : array {
        
        $db = Factory::getContainer()->get(DatabaseInterface::class);
        $query = $db->getQuery(true);
        
        $query->select('p.*');
        $query->from($db->quoteName('#__jsports_programs') . ' AS p ');
        $conditions = array(
            $db->quoteName('p.published') . ' in (0,1) '
        );
        $query->where($conditions);
        $query->order("name desc");
        $db->setQuery($query);
        return $db->loadAssocList(); 
        
    }
    
    /**
     * This function will return one row (first row) from an associated array.
     * 
     * @return array 
     */
    public static function getMostRecentProgram() : array {
        $db = Factory::getContainer()->get(DatabaseInterface::class);
        $query = $db->getQuery(true);
        
        $query->select('p.*');
        $query->from($db->quoteName('#__jsports_programs') . ' AS p ');
        $conditions = array(
            $db->quoteName('p.published') . ' in (1) ',
            $db->quoteName('p.registrationonly') . ' = 0 '
        );
        $query->where($conditions);
        $query->order("id desc");
        $db->setQuery($query);
        $rows = $db->loadAssocList();
        return $rows[0];
    }
    
    
    /**
     * This function will return a list of groups for a given program.  this is based on the groupings code
     * set at the Program level.
     * 
     * @param number $programid
     * @return array
     */
    public static function getProgramGroups(int $programid) : array {
        
        $pgm = ProgramsService::getItem($programid);
        
        // No program selected yet (e.g. a new registration), so there are no groups to list.
        if ($pgm === null) {
            return [];
        }
        
        $db = Factory::getContainer()->get(DatabaseInterface::class);
        $query = $db->getQuery(true);
        
        $query->select('p.*');
        $query->from($db->quoteName('#__jsports_groups_items') . ' AS p ');
        $conditions = array(
            $db->quoteName('p.groupcode') . ' = ' . $db->quote($pgm->groupingscode),
        );
        $query->where($conditions);
        $db->setQuery($query);
        return $db->loadAssocList();
    }
    
    
    
    /**
     * This function will close a program.  The current standings are archived, the record history is
     * created, the program is marked as closed and the current standings are removed.  All of the changes
     * are made within a single transaction, so either all of them are saved or none of them are.
     *
     * @param int $programid
     * @return bool
     */
    public static function closeProgram($programid) {

        $app = Factory::getApplication();
        $db = Factory::getContainer()->get(DatabaseInterface::class);
        $programid = (int) $programid;
        
        // Check authorization to close out program.
        if (!SecurityService::isAdmin()) {
            $app->enqueueMessage("User is NOT authorized", 'warning');
            return false;
        }

        $db->transactionStart();
        
        try {
            // Lock the program row so that a second request has to wait until this one has finished.
            $db->setQuery("select status from #__jsports_programs where id = " . $programid . " for update");
            $status = $db->loadResult();
            
            if ($status === null) {
                $db->transactionRollback();
                $app->enqueueMessage("Program not found", 'warning');
                return false;
            }
            
            if ($status === "C") {
                $db->transactionRollback();
                $app->enqueueMessage("Program already CLOSED", 'warning');
                return false;
            }
            
            // Do not replace archived standings/history with nothing.  This can happen when a closed program
            // is reopened and then closed again before the standings have been recalculated.
            $db->setQuery("select count(*) from #__jsports_standings where programid = " . $programid);
            $current = (int) $db->loadResult();
            
            if ($current === 0) {
                $db->setQuery("select (select count(*) from #__jsports_past_standings where programid = " . $programid . ")
                    + (select count(*) from #__jsports_recordhistory where programid = " . $programid . ")");
                $archived = (int) $db->loadResult();
                
                if ($archived > 0) {
                    $db->transactionRollback();
                    $app->enqueueMessage("Program has archived standings but no current standings. Recalculate the standings before closing the program.", 'warning');
                    return false;
                }
            }
            
            // Archive the current standings.
            $db->setQuery("delete from #__jsports_past_standings where programid = " . $programid);
            $db->execute();
            
            $db->setQuery("insert into #__jsports_past_standings
                select * from #__jsports_standings where programid = " . $programid);
            $db->execute();
            
            // Create the record history from the current standings.
            $db->setQuery("delete from #__jsports_recordhistory where programid = " . $programid);
            $db->execute();
            
            $db->setQuery("insert into #__jsports_recordhistory
                select teamid, s.programid, p.name as programname, d.id as divisionid, 
                    d.name as divisionname , teamname, runsscored, runsallowed, wins, 
                    losses, ties, points
                from #__jsports_standings s, #__jsports_programs p, #__jsports_divisions d
                where s.programid = p.id
                    and s.divisionid = d.id
                    and s.programid = " . $programid);
            $db->execute();
            
            // Change program status to CLOSED and turn off the active and registration flags.
            $table = new ProgramsTable($db);
            $data = array(
                'status' => 'C',
                'active' => 0,
                'registrationopen' => 0,
            );
            
            if (!$table->load($programid) || !$table->bind($data) || !$table->store()) {
                throw new \RuntimeException("Unable to update the program record");
            }
            
            // Remove the current standings.
            $db->setQuery("delete from #__jsports_standings where programid = " . $programid);
            $db->execute();
            
            $db->transactionCommit();
            
        } catch (\Throwable $e) {
            $db->transactionRollback();
            $app->enqueueMessage("Close program failed. No changes were saved.", 'error');
            return false;
        }

        return true;
        
    }

    
    
    
    /**
     * this function is incomplete.
     * @TODO  Need to finish this function.
     * @param number $programid
     */
    
    public static function rollbackProgram($programid) {
        
        return false;
        
        echo "DELETING STANDINGS FROM PAST STANDINGS TABLE<br/>";
        $db = Factory::getContainer()->get(DatabaseInterface::class);
        $query = $db->getQuery(true);
        
        
        //         // INSERT CURRENT STANDINGS INTO PAST STANDINGS (MIGRATE)
        $sql = "delete from " . $db->quoteName("#__jsports_past_standings")
        . " where programid = " . $db->quote($programid);
        
        $query->setQuery($sql);
        $db->setQuery($query);
        $result = $db->execute();
        
        echo "++ " . $result . "<br/>";
        
        
        echo "DELETE RECORD HISTORY ENTRY <br/>";
        //         // Create new Record History record
        //         /*
        //          * Pull the data from the current standings or from the past standings for the specific programid and
        //          * create the new record history.
        $query = $db->getQuery(true);
        $sql = "delete from #__jsports_recordhistory
                    and programid = " . $db->quote($programid);
        
        //          */
        $query->setQuery($sql);
        $db->setQuery($query);
        $result = $db->execute();
        
        echo "++ " . $result . "<br/>";
        
        
        
        echo "UPDATING THE PROGRAM RECORD <br/>";
        //         // UPDATE THE PROGRAM RECORD
        //         // Change program status to CLOSED
        //         // Set registration flag to OFF
        //         // Set ACTIVE falg to OFF
        //         // Delete records from the current standings table.
        //         // Save the record
        
        $table = new ProgramsTable($db);
        $row = $table->load($programid);
        
        //         // Change the status of the game and identify who actually posted the score.
        $data = array(
            'status' => 'S',
            'active' => 1,
            'registrationopen' => 0,
        );
        
        $table->bind($data);
        $table->store();
        
        
        echo "DELETING CURRENT STANDINGS <br/>";
        
        
    }
    
}

