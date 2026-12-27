<?php
/**
 * @package     JSports.Administrator
 * @subpackage  com_jsports
 * @copyright   Copyright (C) 2023-2026 Chris Strieter
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace FP4P\Component\JSports\Administrator\Helpers;

defined('_JEXEC') or die;

use Joomla\CMS\Router\Route;
use Joomla\CMS\Uri\Uri;

/**
 * Redirects a controller to the address passed in the "return" request value.
 */
trait ReturnUrlTrait
{
    /**
     * Redirect to the return address, if there is one and it is on this site.
     *
     * @return  void
     */
    protected function redirectToReturnUrl(): void
    {
        $url = base64_decode($this->app->getInput()->getBase64('return', ''));

        if ($url !== '' && Uri::isInternal($url)) {
            $this->setRedirect(Route::_($url, false));
        }
    }
}
