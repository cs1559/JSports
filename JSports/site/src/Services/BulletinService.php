<?php
/**
 * @package     JSports.Site
 * @subpackage  com_jsports
 * @copyright   Copyright (C) 2023-2026 Chris Strieter
 * @license     GNU/GPLv2 or later, see http://www.gnu.org/licenses/gpl-2.0.html
 */

namespace FP4P\Component\JSports\Site\Services;

defined('_JEXEC') or die;


use FP4P\Component\JSports\Administrator\Table\BulletinsTable;
use Joomla\Database\DatabaseInterface;
use Joomla\Database\ParameterType;
use Joomla\CMS\Factory;
use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Uri\Uri;
use Joomla\CMS\Filter\InputFilter;
use Joomla\Filesystem\File;
use Joomla\Filesystem\Folder;
use FP4P\Component\JSports\Site\Services\LogService;

/**
 * The BulletinService class provides a series of functions used within the component to perform functions related to
 * the management of the Bulletin features.
 * 
 * @author Chris Strieter
 *
 */
class BulletinService
{
    /** Attachment types that can be uploaded, with the content type each file must really have. */
    private const ATTACHMENT_TYPES = [
        'jpg'  => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'png'  => 'image/png',
        'gif'  => 'image/gif',
        'webp' => 'image/webp',
        'pdf'  => 'application/pdf',
    ];

    /**
     * Cleans bulletin HTML.  Normal formatting, links and images are kept.  Scripts, event
     * handlers (onclick, onerror, ...), embedded pages and form fields are removed.
     *
     * Used when a bulletin is saved and again when it is displayed, so bulletins that were
     * saved before this check existed are also safe to show.
     *
     * @param string|null $html
     * @return string
     */
    public static function cleanContent(?string $html) : string {
        
        // Blocked in addition to Joomla's own list (script, iframe, object, embed, style, ...).
        $blocked = ['form', 'input', 'button', 'textarea', 'select', 'option', 'svg', 'math', 'template', 'noscript'];
        
        return trim((string) InputFilter::getInstance($blocked, [], 1, 1)->clean((string) $html, 'html'));
    }
    
    /**
     * Cleans a plain text value (title, location).  All HTML is removed.
     *
     * @param string|null $text
     * @return string
     */
    public static function cleanText(?string $text) : string {
        
        // Only real tags are removed, so a title such as "Ages < 12" is kept as typed.
        do {
            $before = (string) $text;
            $text   = preg_replace('~<[/!?a-z][^>]*>?~i', '', $before);
        } while ($text !== null && $text !== $before);
        
        return trim((string) $text);
    }
    
    /**
     * Checks that an uploaded attachment is an image or a PDF, by its extension AND its content.
     *
     * @param array $file   One entry of the uploaded files array
     * @return string|null  The file name to save it under, or NULL if the file isn't allowed
     */
    public static function getSafeAttachmentName(array $file) : ?string {
        
        $name = File::makeSafe((string) ($file['name'] ?? ''));
        $ext  = strtolower(pathinfo($name, PATHINFO_EXTENSION));
        $src  = (string) ($file['tmp_name'] ?? '');
        
        if (!isset(self::ATTACHMENT_TYPES[$ext]) || !is_file($src)) {
            return null;
        }
        
        if ($ext === 'pdf') {
            $type = file_get_contents($src, false, null, 0, 5) === '%PDF-' ? 'application/pdf' : '';
        } else {
            $info = @getimagesize($src);
            $type = $info['mime'] ?? '';
        }
        
        if ($type !== self::ATTACHMENT_TYPES[$ext]) {
            return null;
        }
        
        // Only one extension, so "flyer.php.pdf" becomes "flyer_php.pdf".
        $base = str_replace('.', '_', pathinfo($name, PATHINFO_FILENAME));
        
        return ($base === '' ? 'attachment' : $base) . '.' . $ext;
    }

    /**
     * This function returns a BulletinsTable instance bound to the current database connection.
     *
     * @return BulletinsTable
     */
    public static function getBulletinsTable() : BulletinsTable
    {
        $db = Factory::getContainer()->get(DatabaseInterface::class);
        return new BulletinsTable($db);
    }
    
    /**
     * This function will return an individual row based on the Bulletin ID.
     *
     * @param int $id
     * @return \FP4P\Component\JSports\Administrator\Table\BulletinsTable|NULL
     */
    public static function getItem(int $id = 0) : ?BulletinsTable {
        
        $db = Factory::getContainer()->get(DatabaseInterface::class);
        $bulletins = new BulletinsTable($db);
                
        $row = $bulletins->load($id);
        
        if ($row) {
            return $bulletins;
        }               
        return null;
    }

    
    /**
     * The bump function updates the UPDATEDATE column in the bulletins table to enable the user
     * to easily bump their post to the top of the list.
     * 
     * @param int $id
     * @return bool
     */
    public static function bump(int $id = 0) : bool {
        
        if ($id === 0) {
            LogService::error('Bulletin Record ID ' . $id . ' is required ');
            return false;
        }
        
        $db    = Factory::getContainer()->get(DatabaseInterface::class);
        $query = $db->getQuery(true)
        ->update($db->quoteName('#__jsports_bulletins'))
        ->set($db->quoteName('updatedate') . ' = CURRENT_TIMESTAMP')
        ->where($db->quoteName('id') . ' = :id')
        ->bind(':id', $id, ParameterType::INTEGER);
        
        $result = $db->setQuery($query)->execute();
    
        //@todo - maybe change this from checking $result to $db->getAffectedRows()
        if ($result) {
            LogService::info('Bulletin Record ID ' . $id . ' has been bumped ');
        } else {
            LogService::error('Bulletin Record ID ' . $id . ' bump failed ');
        }
        
        return $result;
    }
    
        
    
    /**
     * This function will delete an individual bulletin record in the database.
     * NOTE:  deleting any underlying attachment is handled elsewhere.
     * 
     * @param int $id
     * @return bool
     */
    public static function delete(int $id = 0) : bool {
        
        if ($id === 0) {
            LogService::error('Bulletin Record ID ' . $id . ' is required ');
            return false;
        }
        
        $item = BulletinService::getItem($id);
        if ($item === null) {
            LogService::error("Bulletin record not found (id=$id)");
            return false;
        }
        
        $db = Factory::getContainer()->get(DatabaseInterface::class);
        $query = $db->getQuery(true);
        
        $conditions = array(
            $db->quoteName('id') . ' = :id');
        
        $query->delete($db->quoteName('#__jsports_bulletins'));
        $query->where($conditions);
        $query->bind(':id', $id, ParameterType::INTEGER);
        $db->setQuery($query);
        
        try {
            $db->execute();
            LogService::info('Deleting bulletin item - ' . $item->title . ' ID: ' . $id);
            return true;
        } catch (\Throwable $e) {
            LogService::error('Bulletin delete failed - Record ID ' . $id . ' - ' . $e->getMessage());
            return false;
        }
    }
    
    /**
     * This function returns the path (incl. folder) defined at the component level where the bulletin attachments are stored.
     * The full path is defined as the value from the component options PLUS "Bulletin-" appended with the bulletin ID.
     * However, the argument (key) can be really any value passed by the calling client.
     * 
     * @param int $key
     * @return string
     */
    public static function getBulletinFilePath(int $key) : string {
        
        $params = ComponentHelper::getParams('com_jsports');
        $attachmentdir = trim((string) $params->get('attachmentdir', ''));
        
        $path = rtrim(JPATH_ROOT . '/' . $attachmentdir, '/\\');
        
        return Folder::makeSafe($path . '/Bulletin-' . $key . '/');
        
    }
    
    /**
     * This function will return the URL string that can be used to retrieve the bulletins
     * attachment via a browser.
     * 
     * @param int $key Same as the bulletinid
     * @param string $filename
     * @return string
     */
    public static function getBulletinAttachmentURL(int $key, string $filename) : string {
        $params = ComponentHelper::getParams('com_jsports');
        $attachmentdir = trim((string) $params->get('attachmentdir',''));
        
        return Uri::root() . $attachmentdir . '/Bulletin-' . $key . '/' . rawurlencode($filename);
                
    }
    
    
    /**
     * This function will remove the attachments underlying folder and all files within it.
     * @param int $key
     * @return bool
     */
    public static function deleteAttachmentFolder(int $key) {
        
        $filepath = BulletinService::getBulletinFilePath($key);
        
        if (Folder::exists($filepath)) {
            if (Folder::delete($filepath)) {
                if (BulletinService::clearAttachmentFilename($key)) {
                    LogService::info("Attachment folder deleted and database record updated for bulletin id " . $key);
                    return true;
                } else {
                    LogService::warning("Attachment folder deleted - database record update failed for bulletin id " . $key);
                    return false;
                }
            } else {
                return false;
            }
        } else {
            return BulletinService::clearAttachmentFilename($key);
        }
        
    }

    /**
     * This function will blank out the attachment filename for a specific bulletin.
     * @param int $id
     * @return bool
     */
    public static function clearAttachmentFilename(int $id) : bool {
        if ($id === 0) {
            return false;
        }
        return BulletinService::updateAttachmentFilename($id, "");    
    }
    
    /**
     * This function will update the bulletin's attachment filename.
     * 
     * @param int $id
     * @param string $name
     * @return bool
     */
    public static function updateAttachmentFilename(int $id, string $name) : bool {

        $db = Factory::getContainer()->get(DatabaseInterface::class);
        $query = $db->getQuery(true);
        
        $fields = array(
            $db->quoteName('attachment') . '= :filename_value'
        );
        
        // Conditions for which records should be updated.
        $conditions = array(
            $db->quoteName('id') . ' = :bulletinid'
        );
        
        try {
            $query->update($db->quoteName('#__jsports_bulletins'))
            ->set($fields)
            ->where($conditions);
            
            $query->bind(':bulletinid', $id, ParameterType::INTEGER)
                ->bind(':filename_value', $name, ParameterType::STRING);
            
            $db->setQuery($query);
            $db->execute();
            return true;
            
        } catch (\Throwable $e) {
            LogService::error($e->getMessage());
            return false;
        }

    }

}