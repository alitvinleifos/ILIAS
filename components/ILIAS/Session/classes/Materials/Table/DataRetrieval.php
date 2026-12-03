<?php

declare(strict_types=1);

namespace ILIAS\Session\Materials\Table;

use ILIAS\UI\Component\Table\DataRowBuilder;
use ILIAS\Data\Range;
use ILIAS\Data\Order;
use Generator;
use ILIAS\UI\Component\Table\DataRetrieval as BaseDataRetrieval;
use ILIAS\UI\Factory as UIFactory;
use ilLanguage;
use ilTree;
use ilObjectDefinition;
use ilArrayUtil;
use ilEventItems;
use ilUtil;
use ilLink;

class DataRetrieval implements BaseDataRetrieval
{
    protected array $cached_data;

    public function __construct(
        protected UIFactory $ui_factory,
        protected ilLanguage $lng,
        protected ilTree $tree,
        protected ilObjectDefinition $obj_definition,
        protected int $session_obj_id,
        protected int $parent_ref_id,
        protected int $container_ref_id
    ) {
    }

    public function getRows(
        DataRowBuilder $row_builder,
        array $visible_column_ids,
        Range $range,
        Order $order,
        mixed $additional_viewcontrol_data,
        mixed $filter_data,
        mixed $additional_parameters
    ): Generator {
        $data = $this->fetchData($filter_data);

        $order_field = array_keys($order->get())[0] ?? TableBuilder::COL_ACTIVE;
        $order_direction = $order->get()[$order_field] ?? Order::DESC;

        if ($order_field === TableBuilder::COL_ACTIVE) {
            $data = ilArrayUtil::stableSortArray($data, 'title', 'asc');
            $data = ilArrayUtil::stableSortArray($data, $order_field, $order_direction === Order::DESC ? 'desc' : 'asc');
        } else {
            $data = ilArrayUtil::stableSortArray($data, $order_field, $order_direction === Order::DESC ? 'desc' : 'asc');
        }

        $data = array_slice($data, $range->getStart(), $range->getLength(), true);

        foreach ($data as $datum) {
            $ref_id = (int) $datum['ref_id'];
            $type = (string) $datum['type'];
            $is_active = (bool) $datum['active'];

            $row_data = [];
            $row_data[TableBuilder::COL_TYPE] = $this->ui_factory->symbol()->icon()->standard(
                $type,
                $this->lng->txt('obj_' . $type),
                'small'
            );

            $row_data[TableBuilder::COL_TITLE] = (string) $datum['title'];

            $crumbs = [];
            $path = $this->tree->getPathFull($ref_id, $this->container_ref_id);
            foreach ($path as $p) {
                $crumbs[] = $this->ui_factory->link()->standard(
                    (string) $p['title'],
                    ilLink::_getLink((int) $p['ref_id'], (string) $p['type'])
                );
            }
            $row_data[TableBuilder::COL_PATH] = $this->ui_factory->breadcrumbs($crumbs);

            $row_data[TableBuilder::COL_ACTIVE] = $is_active;

            $data_row = $row_builder->buildDataRow((string) $ref_id, $row_data);

            $data_row = $data_row->withDisabledAction(
                TableBuilder::ACTION_ASSIGN,
                $is_active
            );
            $data_row = $data_row->withDisabledAction(
                TableBuilder::ACTION_UNASSIGN,
                !$is_active
            );

            yield $data_row;
        }
    }

    public function getAllIDs(mixed $filter_data = null): array
    {
        $data = $this->fetchData($filter_data);
        $ids = [];
        foreach ($data as $row) {
            $ids[] = (string) $row['ref_id'];
        }
        return $ids;
    }

    public function getTotalRowCount(
        mixed $additional_viewcontrol_data,
        mixed $filter_data,
        mixed $additional_parameters
    ): int {
        return count($this->fetchData($filter_data));
    }

    public function getAvailableTypes(): array
    {
        $materials = $this->fetchData(null);
        $types = [];
        $types['all'] = $this->lng->txt('all');
        foreach ($materials as $material) {
            $type = (string) $material['type'];
            $types[$type] = $this->lng->txt('obj_' . $type);
        }
        return $types;
    }

    protected function fetchData(?array $filter_data): array
    {
        if (!isset($this->cached_data)) {
            $materials = [];
            $event_items = new ilEventItems($this->session_obj_id);
            $assigned_ref_ids = $event_items->getItems();

            $already_assigned_ref_ids = [];
            foreach ($assigned_ref_ids as $ref_id) {
                $node = $this->tree->getNodeData((int) $ref_id);
                if ($node) {
                    $node['active'] = true;
                    $materials[] = $node;
                    $already_assigned_ref_ids[] = $ref_id;
                }
            }

            $parent_node = $this->tree->getNodeData($this->parent_ref_id);
            if ($parent_node) {
                foreach ($this->tree->getSubTree($parent_node) as $node) {
                    if (in_array($node['ref_id'], $already_assigned_ref_ids)) {
                        continue;
                    }

                    if ($node['child'] == $this->parent_ref_id ||
                        $this->obj_definition->isSideBlock($node['type']) ||
                        in_array($node['type'], ['sess', 'obgr', 'rolf'])) {
                        continue;
                    }

                    $node['active'] = false;
                    $materials[] = $node;
                }
            }
            $this->cached_data = $materials;
        }

        $data = $this->cached_data;
        if (is_array($filter_data)) {
            $data = $this->filterData($data, $filter_data);
        }

        return $data;
    }

    protected function filterData(array $data, array $filter): array
    {
        foreach ($data as $key => $material) {
            if (isset($filter['title']) && (string) $filter['title'] !== '') {
                if (stripos((string) $material['title'], (string) $filter['title']) === false) {
                    unset($data[$key]);
                    continue;
                }
            }

            if (isset($filter['type']) && (string) $filter['type'] !== '' && (string) $filter['type'] !== 'all') {
                if ($material['type'] != $filter['type']) {
                    unset($data[$key]);
                    continue;
                }
            }

            if (isset($filter['status']) && (string) $filter['status'] !== '' && (string) $filter['status'] !== 'all') {
                if ($filter['status'] === 'assigned' && !$material['active']) {
                    unset($data[$key]);
                    continue;
                }
                if ($filter['status'] === 'notassigned' && $material['active']) {
                    unset($data[$key]);
                    continue;
                }
            }
        }
        return $data;
    }
}
