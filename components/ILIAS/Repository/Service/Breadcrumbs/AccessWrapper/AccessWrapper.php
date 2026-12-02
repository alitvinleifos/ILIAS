<?php

declare(strict_types=1);

namespace ILIAS\Repository\Breadcrumbs;

use ilAccessHandler;

class AccessWrapper implements AccessWrapperInterface
{
    public function __construct(
        protected ilAccessHandler $access
    ) {
    }

    public function isVisible(int $ref_id): bool
    {
        return $this->access->checkAccess('visible', '', $ref_id);
    }

    public function isClickable(int $ref_id): bool
    {
        return $this->access->checkAccess('read', '', $ref_id);
    }
}
