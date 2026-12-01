<?php

declare(strict_types=1);

namespace ILIAS\Session\Materials\Table;

use ILIAS\UI\Factory as UIFactory;
use ILIAS\UI\Component\Table\Data as DataTable;
use ilLanguage;
use ILIAS\HTTP\Services as HTTP;
use ILIAS\UI\URLBuilder;
use ilCtrl;
use ILIAS\Data\URI;
use ilUIService;
use ILIAS\UI\Component\Input\Container\Filter\Standard as FilterComponent;

class TableBuilder
{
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
        $columns = [];

        $columns['type'] = $this->ui_factory->table()->column()->statusIcon(
            $this->lng->txt('type')
        );

        $columns['title'] = $this->ui_factory->table()->column()->text(
            $this->lng->txt('title')
        )->withIsSortable(true);

        $columns['description'] = $this->ui_factory->table()->column()->text(
            $this->lng->txt('description')
        );

        $columns['path'] = $this->ui_factory->table()->column()->breadcrumb(
            $this->lng->txt('path')
        );

        $icon_ok = $this->ui_factory->symbol()->icon()->custom('assets/images/standard/icon_ok.svg', 'ok');
        $icon_not_ok = $this->ui_factory->symbol()->icon()->custom('assets/images/standard/icon_not_ok.svg', 'not ok');

        $columns['active'] = $this->ui_factory->table()->column()->boolean(
            $this->lng->txt('sess_is_assigned'),
            $icon_ok,
            $icon_not_ok
        )->withIsSortable(true);

        $actions = [];
        list($url_builder, $id_token) = $this->getTableActionURLBuilder();
        list($url_builder, $cmd_token) = $url_builder->acquireParameter(['sess'], 'cmd');

        $actions['assign'] = $this->ui_factory->table()->action()->single(
            $this->lng->txt('sess_assign'),
            $url_builder->withParameter($cmd_token, 'saveMaterials'),
            $id_token
        );

        $actions['unassign'] = $this->ui_factory->table()->action()->single(
            $this->lng->txt('sess_unassign'),
            $url_builder->withParameter($cmd_token, 'removeMaterials'),
            $id_token
        );

        $actions['remove'] = $this->ui_factory->table()->action()->single(
            $this->lng->txt('remove'),
            $url_builder->withParameter($cmd_token, 'removeMaterials'),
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
            $this->ctrl->getLinkTargetByClass('ilobjsessiongui', 'materials'),
            $filter_inputs,
            [false, false, false],
            true,
            true
        );
    }

    public function getTableActionURLBuilder(): array
    {
        $link = ILIAS_HTTP_PATH . '/' . $this->ctrl->getLinkTargetByClass(
            'ilobjsessiongui',
            ''
        );
        $url_builder = new URLBuilder(new URI($link));

        return $url_builder->acquireParameters(['items'], 'items');
    }
}
