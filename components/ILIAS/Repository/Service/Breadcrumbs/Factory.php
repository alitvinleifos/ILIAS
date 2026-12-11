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

class Factory implements FactoryInterface
{
    public function __construct(
        protected TreeWrapperInterface $tree_wrapper,
        protected UIFactoryWrapperInterface $ui_factory_wrapper,
        protected ObjectPropertiesWrapperInterface $presentation,
        protected AccessWrapperInterface $access_wrapper
    ) {
    }

    public function buildBreadcrumbs(int $start_ref_id, int $end_ref_id): BuilderInterface
    {
        return new Builder(
            $start_ref_id,
            $end_ref_id,
            $this->tree_wrapper,
            $this->ui_factory_wrapper,
            $this->presentation,
            $this->access_wrapper
        );
    }
}
