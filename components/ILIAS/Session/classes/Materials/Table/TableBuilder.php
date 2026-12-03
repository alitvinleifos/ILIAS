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
use ILIAS\UI\Component\Input\Field\Select;
use ILIAS\Refinery\Factory as RefineryFactory;

class TableBuilder
{
    public const string COL_TYPE = 'type';
    public const string COL_TITLE = 'title';
    public const string COL_PATH = 'path';
    public const string COL_ACTIVE = 'active';

    public const string TABLE_ID = 'sess_materials_table';
    public const string PARAM_NAMESPACE = 'sess_mat';
    public const string PARAM_IDS = 'ref_ids';
    public const string PARAM_CMD = 'cmd';

    public const string ACTION_ASSIGN = 'saveMaterials';
    public const string ACTION_UNASSIGN = 'removeMaterials';

    public function __construct(
        protected DataRetrieval $data_retrieval,
        protected UIFactory $ui_factory,
        protected ilLanguage $lng,
        protected HTTP $http,
        protected ilCtrl $ctrl,
        protected string $title,
        protected ilUIService $ui_service,
        protected RefineryFactory $refinery
    ) {
    }


    public function get(): DataTable
    {
        [$url_builder, $id_token, $cmd_token] = $this->getTableActionURLBuilder();

        $columns = $this->initColumns();
        $actions = $this->initActions($url_builder, $id_token, $cmd_token);
        $filter_data = $this->getEffectiveFilterData();

        return $this->ui_factory->table()->data(
            $this->data_retrieval,
            $this->title,
            $columns
        )
            ->withActions($actions)
            ->withRequest($this->http->request())
            ->withFilter($filter_data)
            ->withId(self::TABLE_ID);
    }

    public static function getNamespacedParameter(string $param): string
    {
        return self::PARAM_NAMESPACE . '_' . $param;
    }

    protected function initColumns(): array
    {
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

        return $columns;
    }

    protected function initActions(URLBuilder $url_builder, URLBuilderToken $id_token, URLBuilderToken $cmd_token): array
    {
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

        return $actions;
    }

    protected function getEffectiveFilterData(): array
    {
        $filter = $this->getFilterComponent();
        $filter_data = $this->ui_service->filter()->getData($filter);

        if ($filter_data === null) {
            $filter_data = [];
            foreach ($filter->getInputs() as $k => $i) {
                $val = $i->getValue();
                if (($val === null || $val === '') && $i instanceof Select) {
                    $options = $i->getOptions();
                    $val = key($options);
                }
                $filter_data[$k] = $val;
            }
        }

        return $filter_data;
    }

    public function getFilterComponent(): FilterComponent
    {
        $types = $this->data_retrieval->getAvailableTypes();

        $pass_through = $this->refinery->custom()->constraint(static fn($v) => true, '');

        $filter_inputs = [
            'title' => $this->ui_factory->input()->field()->text($this->lng->txt('title')),
            'type' => $this->ui_factory->input()->field()->select(
                $this->lng->txt('type'),
                $types
            )->withValue('all')->withRequired(true, $pass_through),
            'status' => $this->ui_factory->input()->field()->select(
                $this->lng->txt('assigned'),
                [
                    'all' => $this->lng->txt('all'),
                    'notassigned' => $this->lng->txt("sess_filter_not_assigned"),
                    'assigned' => $this->lng->txt("assigned")
                ]
            )->withValue('all')->withRequired(true, $pass_through)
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

        return $url_builder->acquireParameters([self::PARAM_NAMESPACE], self::PARAM_IDS, self::PARAM_CMD);
    }
}
