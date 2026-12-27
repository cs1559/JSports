<?php
/**
 * @package     JSports.Administrator
 * @subpackage  com_jsports
 * @copyright   Copyright (C) 2023-2026 Chris Strieter
 * @license     GNU/GPLv2 or later, see http://www.gnu.org/licenses/gpl-2.0.html
 */

defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Installer\InstallerAdapter;
use Joomla\CMS\Installer\InstallerScriptInterface;
use Joomla\CMS\Language\Text;
use Joomla\Filesystem\Folder;
use Joomla\Filesystem\File;

return new class () implements InstallerScriptInterface
{

    private array $installMessages = [];
    
    public function preflight(string $type, InstallerAdapter $adapter): bool
    {
        
        return true;
    }
    
    public function install(InstallerAdapter $adapter): bool
    {
        
//         // put first-time install logic here
//         // example:
//         // - seed default config
//         // - create starter records
//         // - copy files
//         // - initialize custom data
        
        return true;
    }
    
    public function update(InstallerAdapter $adapter): bool
    {
        $path = JPATH_SITE . '/components/com_jsports';
        
        // Check to see if Site/Objects/Reports folder exists.  If so, then delete as those objects got moved.  Moved in 1.4.1
        $oldReportsFolder = $path . '/src/Objects/Reports';
        if (is_dir($oldReportsFolder)) {
            Folder::delete($oldReportsFolder);
            $this->installMessages[] = "/site/src/Objects/Reports folder deleted.";
        } 
        
        // put update-only logic here
        // example:
        // - migrate old params
        // - backfill new columns
        // - cleanup old records
        

        return true;
    }
    
    public function uninstall(InstallerAdapter $adapter): bool
    {
        
//         // put uninstall cleanup here if needed
        
        return true;
    }
    
    public function postflight(string $type, InstallerAdapter $adapter): bool
    {
//         // runs after install/update/uninstall processing
//         // good place for final messages or cleanup
        
//         Factory::getApplication()->enqueueMessage(
        if (in_array($type, ['install', 'update'], true)) {
            $this->removeObsoleteFiles();
        }

        $this->installMessages[] = "*** Update successfully completed **";
  
        echo "<h1>JSports Installation Messages</h1>";
        echo "<ul>";
        foreach ($this->installMessages as $msg) {
            echo "<li>" . $msg . "</li>";
        }
        echo "</ul>";
        return true;
    }
    
    
    private function removeObsoleteFiles(): void
    {
        $files = [
//             JPATH_ADMINISTRATOR . '/components/com_jsports/helpers/oldhelper.php',
            JPATH_SITE . '/components/com_jsports/src/Campaigns/TextWithAssetCampaign.php',
            JPATH_SITE . '/components/com_jsports/src/Helpers/SponsorsHelper.php',
        ];
        
        $folders = [
//             JPATH_ADMINISTRATOR . '/components/com_jsports/legacy',
        ];
        
        foreach ($files as $file) {
            if (is_file($file)) {
                if (file_exists($file)) {
                    File::delete($file);
                    $this->installMessages[] = "File: " . $file . " removed.";
                }
            }
        }
        
        foreach ($folders as $folder) {
            if (is_dir($folder)) {
                Folder::delete($folder);
                $this->installMessages[] = "Folder: " . $file . " removed.";
            }
        }
    }
};