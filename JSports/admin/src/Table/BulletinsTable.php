<?php
/**
 * @package     JSports.Administrator
 * @subpackage  com_jsports
 * @copyright   Copyright (C) 2023-2026 Chris Strieter
 * @license     GNU/GPLv2 or later, see http://www.gnu.org/licenses/gpl-2.0.html
 */
namespace FP4P\Component\JSports\Administrator\Table;

defined('_JEXEC') or die;

use Joomla\CMS\Table\Table;
use Joomla\Database\DatabaseDriver;
use FP4P\Component\JSports\Site\Services\BulletinService;

class BulletinsTable extends Table
{
    function __construct(DatabaseDriver $db)
    {
        parent::__construct('#__jsports_bulletins', 'id', $db);
    }
    
    /**
     * Cleans the bulletin before it is stored.  Both the front end and the back end save
     * through this table, so this covers every bulletin.
     *
     * @return boolean
     */
    public function check()
    {
        $this->title    = BulletinService::cleanText($this->title);
        $this->content  = BulletinService::cleanContent($this->content);
        $this->location = BulletinService::cleanText($this->location);
        
        // Only web addresses (no "javascript:" links).
        $url = trim((string) $this->externalurl);
        $this->externalurl = preg_match('#^https?://#i', $url) ? $url : '';
        
        if ($this->title === '') {
            $this->setError('A bulletin title is required.');
            return false;
        }
        
        return parent::check();
    }
}