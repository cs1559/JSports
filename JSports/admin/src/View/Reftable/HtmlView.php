<?php
/**
 * @package     JSports.Administrator
 * @subpackage  com_jsports
 * @copyright   Copyright (C) 2023-2026 Chris Strieter
 * @license     GNU/GPLv2 or later, see http://www.gnu.org/licenses/gpl-2.0.html
 */
namespace FP4P\Component\JSports\Administrator\View\Reftable;

defined('_JEXEC') or die;

use Joomla\CMS\Access\Exception\NotAllowed;
use Joomla\CMS\Factory;
use Joomla\CMS\Helper\ContentHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use Joomla\CMS\Toolbar\ToolbarHelper;

/**
 * Add or edit one record of a reference table.
 */
class HtmlView extends BaseHtmlView
{
    protected $form;

    /** @var object|null The record, or null when adding */
    protected $item;

    /** @var string Primary key, or an empty string when adding */
    protected $key;

    /** @var array Definition of the table */
    protected $definition;

    /** @var string[] What uses this record */
    protected $usage;

    public function display($tpl = null)
    {
        $model = $this->getModel();
        $canDo = ContentHelper::getActions('com_jsports');

        $this->key        = Factory::getApplication()->getInput()->getString('key', '');
        $this->definition = $model->getDefinition();
        $this->item       = $model->getItem();

        if ($this->key !== '' && !$this->item) {
            throw new \RuntimeException(Text::_('COM_JSPORTS_REFTABLE_ERR_NOTFOUND'), 404);
        }

        if (!$canDo->get($this->item ? 'core.edit' : 'core.create')) {
            throw new NotAllowed(Text::_('JERROR_ALERTNOAUTHOR'), 403);
        }

        $this->form  = $model->getForm();
        $this->usage = $this->item ? $model->getUsage($this->item) : [];

        $this->addToolbar($canDo->get('core.create'));

        parent::display($tpl);
    }

    protected function addToolbar(bool $canCreate): void
    {
        Factory::getApplication()->getInput()->set('hidemainmenu', true);

        $toolbar = $this->getDocument()->getToolbar();

        ToolbarHelper::title(
            Text::sprintf(
                $this->item ? 'COM_JSPORTS_REFTABLE_PAGE_TITLE_EDIT' : 'COM_JSPORTS_REFTABLE_PAGE_TITLE_ADD',
                Text::_($this->definition['title'])
            )
        );

        $toolbar->apply('reftable.apply');
        $toolbar->save('reftable.save');

        if ($canCreate) {
            $toolbar->save2new('reftable.save2new');
        }

        $toolbar->cancel('reftable.cancel', $this->item ? 'JTOOLBAR_CLOSE' : 'JTOOLBAR_CANCEL');

        ToolbarHelper::help('help.html', true);
    }
}
