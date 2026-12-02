<?php

/**
 * This file is part of ILIAS, a powerful learning management system
 * published by ILIAS open source e-Learning e.V.
 *
 * ILIAS is licensed with the GPL-3.0,
 * see https://www.gnu.org/licenses/gpl-3.0.en.html
 * You should have received a copy of said license along with the
 * source code, too.
 *
 * If this is not the case or you just want to try ILIAS, you'll find
 * us at:
 * https://www.ilias.de
 * https://github.com/ILIAS-eLearning
 *
 *********************************************************************/

declare(strict_types=1);

namespace ILIAS\Repository\Breadcrumbs;

use ilTree;

/**
 * Class TreeWrapper
 * @package ILIAS\Repository\Breadcrumbs
 */
class TreeWrapper implements TreeWrapperInterface
{
    public function __construct(protected ilTree $tree)
    {
    }

    /**
     * @inheritDoc
     */
    public function getPathId(int $end_node_id, int $start_node_id = 0): array
    {
        return $this->tree->getPathId($end_node_id, $start_node_id);
    }
}
