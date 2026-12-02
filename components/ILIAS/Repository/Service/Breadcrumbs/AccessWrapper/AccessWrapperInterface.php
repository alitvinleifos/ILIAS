<?php

declare(strict_types=1);

namespace ILIAS\Repository\Breadcrumbs;

interface AccessWrapperInterface
{
    public function isVisible(int $ref_id): bool;

    public function isClickable(int $ref_id): bool;
}
