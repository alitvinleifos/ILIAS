<?php

declare(strict_types=1);

namespace ILIAS\Session\Materials\Table;

use ILIAS\UI\Factory as UIFactory;
use ILIAS\UI\Component\Table\Data as DataTable;
use ilLanguage;
use ILIAS\HTTP\Services as HTTP;
use ILIAS\UI\URLBuilder;
use ILIAS\UI\URLBuilderToken;
use ilCtrl;
use ILIAS\Data\URI;
use ilUIService;
use ILIAS\UI\Component\Input\Container\Filter\Standard as FilterComponent;

class TableBuilder
{
    public const string COL_TYPE = 'type';
    public const string COL_TITLE = 'title';
    public const string COL_PATH = 'path';
    public const string COL_ACTIVE = 'active';

    public const string ACTION_ASSIGN = 'saveMaterials';
    public const string ACTION_UNASSIGN = 'removeMaterials';

    public function __construct(
        protected DataRetrieval $data_retrieval,
        protected ilLanguage $lng,
        protected UIFactory $ui_factory,
        protected HTTP $http,
        protected ilCtrl $ctrl,
        protected int $container_ref_id,
        protected string $title,
        protected string $description,
        protected ilUIService $ui_service
    ) {
    }

    public function get(): DataTable
    {
        [$url_builder, $id_token, $cmd_token] = $this->getTableActionURLBuilder();

        $columns = [];

        $columns[self::COL_TYPE] = $this->ui_factory->table()->column()->statusIcon(
            $this->lng->txt('type')
        );

        $columns[self::COL_TITLE] = $this->ui_factory->table()->column()->text(
            $this->lng->txt('title')
        )->withIsSortable(true);

        $columns[self::COL_PATH] = $this->ui_factory->table()->column()->breadcrumb(
            $this->lng->txt('path')
        );

        $icon_ok = $this->ui_factory->symbol()->icon()->custom('assets/images/standard/icon_ok.svg', 'ok');
        $icon_not_ok = $this->ui_factory->symbol()->icon()->custom('assets/images/standard/icon_not_ok.svg', 'not ok');

        $columns[self::COL_ACTIVE] = $this->ui_factory->table()->column()->boolean(
            $this->lng->txt('sess_is_assigned'),
            $icon_ok,
            $icon_not_ok
        )->withIsSortable(true);

        $actions = [];

        $actions[self::ACTION_ASSIGN] = $this->ui_factory->table()->action()->standard(
            $this->lng->txt('sess_assign'),
            $url_builder->withParameter($cmd_token, self::ACTION_ASSIGN),
            $id_token
        );

        $actions[self::ACTION_UNASSIGN] = $this->ui_factory->table()->action()->standard(
            $this->lng->txt('sess_unassign'),
            $url_builder->withParameter($cmd_token, self::ACTION_UNASSIGN),
            $id_token
        );

        $filter = $this->getFilterComponent();

        return $this->ui_factory->table()->data(
            $this->data_retrieval,
            $this->title,
            $columns
        )
            ->withActions($actions)
            ->withRequest($this->http->request())
            ->withFilter($this->ui_service->filter()->getData($filter))
            ->withId('sess_materials_table');
    }

    public function getFilterComponent(): FilterComponent
    {
        $filter_inputs = [
            'title' => $this->ui_factory->input()->field()->text($this->lng->txt('title')),
            'type' => $this->ui_factory->input()->field()->select(
                $this->lng->txt('type'),
                $this->data_retrieval->getAvailableTypes()
            )->withRequired(true),
            'status' => $this->ui_factory->input()->field()->select(
                $this->lng->txt('assigned'),
                [
                    'all' => $this->lng->txt('all'),
                    'notassigned' => $this->lng->txt("sess_filter_not_assigned"),
                    'assigned' => $this->lng->txt("assigned")
                ]
            )->withRequired(true)
        ];

        return $this->ui_service->filter()->standard(
            'sess_materials_filter',
            $this->ctrl->getLinkTargetByClass(\ilObjSessionGUI::class, 'materials'),
            $filter_inputs,
            [false, false, false],
            true,
            true
        );
    }

    private function getTableActionURLBuilder(): array
    {
        $link = ILIAS_HTTP_PATH . '/' . $this->ctrl->getLinkTargetByClass(
            \ilObjSessionGUI::class,
            'handleTableAction'
        );
        $url_builder = new URLBuilder(new URI($link));

        return $url_builder->acquireParameters(['sess_mats'], 'ref_ids', 'cmd');
    }
}
