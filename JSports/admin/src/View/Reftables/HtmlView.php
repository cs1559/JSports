<?php
/**
 * @package     JSports.Administrator
 * @subpackage  com_jsports
 * @copyright   Copyright (C) 2023-2026 Chris Strieter
 * @license     GNU/GPLv2 or later, see http://www.gnu.org/licenses/gpl-2.0.html
 */
namespace FP4P\Component\JSports\Administrator\View\Reftables;

defined('_JEXEC') or die;

use FP4P\Component\JSports\Administrator\Helpers\ReferenceTables;
use Joomla\CMS\Helper\ContentHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\View\GenericDataException;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use Joomla\CMS\Toolbar\ToolbarHelper;

/**
 * Menu of the reference tables, with the records of the selected table.
 */
class HtmlView extends BaseHtmlView
{
    /** @var array All reference tables */
    protected $tables;

    /** @var array Definition of the selected table */
    protected $definition;

    protected $items;
    protected $pagination;
    protected $state;
    protected $canDo;

    public $filterForm;
    public $activeFilters;

    public function display($tpl = null)
    {
        $model = $this->getModel();

        $this->tables        = ReferenceTables::getAll();
        $this->definition    = $model->getDefinition();
        $this->items         = $model->getItems();
        $this->pagination    = $model->getPagination();
        $this->state         = $model->getState();
        $this->filterForm    = $model->getFilterForm();
        $this->activeFilters = $model->getActiveFilters();
        $this->canDo         = ContentHelper::getActions('com_jsports');

        if (\count($errors = $model->getErrors())) {
            throw new GenericDataException(implode("\n", $errors), 500);
        }

        $this->addToolbar();

        parent::display($tpl);
    }

    protected function addToolbar(): void
    {
        $toolbar = $this->getDocument()->getToolbar();

        ToolbarHelper::title(
            Text::sprintf('COM_JSPORTS_REFTABLES_PAGE_TITLE', Text::_($this->definition['title']))
        );

        if ($this->canDo->get('core.create')) {
            $toolbar->addNew('reftable.add');
        }

        if ($this->definition['published'] && $this->canDo->get('core.edit.state')) {
            $toolbar->publish('reftables.publish')->listCheck(true);
            $toolbar->unpublish('reftables.unpublish')->listCheck(true);
        }

        if ($this->canDo->get('core.delete')) {
            $toolbar->delete('reftables.delete')
                ->message('JGLOBAL_CONFIRM_DELETE')
                ->listCheck(true);
        }

        $toolbar->standardButton('dashboard')
            ->icon('fa fa-home')
            ->text('Dashboard')
            ->task('display.dashboard')
            ->listCheck(false);

        ToolbarHelper::help('help.html', true);
    }
}
