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

use ILIAS\UI\Component\Breadcrumbs\Breadcrumbs;
use ILIAS\UI\Component\Link\Standard as StandardLink;

class Builder implements BuilderInterface
{
    protected bool $start_included = true;
    protected bool $end_included = true;

    protected array $lead_crumbs = [];
    protected array $trail_crumbs = [];

    public function __construct(
        protected int $start_ref_id,
        protected int $end_ref_id,
        protected TreeWrapperInterface $tree,
        protected UIFactoryWrapperInterface $ui_factory,
        protected ObjectPropertiesWrapperInterface $object_properties_wrapper,
        protected AccessWrapperInterface $access_wrapper
    ) {
    }
    public function withAddedLeadingLink(StandardLink $link): BuilderInterface
    {
        $clone = clone $this;
        $clone->lead_crumbs[] = $link;
        return $clone;
    }

    public function withAddedTrailingLink(StandardLink $link): BuilderInterface
    {
        $clone = clone $this;
        $clone->trail_crumbs[] = $link;
        return $clone;
    }

    public function withStartIncluded(bool $included): BuilderInterface
    {
        $clone = clone $this;
        $clone->start_included = $included;
        return $clone;
    }

    public function isStartIncluded(): bool
    {
        return $this->start_included;
    }

    public function withEndIncluded(bool $included): BuilderInterface
    {
        $clone = clone $this;
        $clone->end_included = $included;
        return $clone;
    }

    public function isEndIncluded(): bool
    {
        return $this->end_included;
    }

    public function get(): Breadcrumbs
    {
        $crumbs = $this->lead_crumbs;
        foreach ($this->yieldPathElements() as $link) {
            $crumbs[] = $link;
        }

        return $this->ui_factory->breadcrumbs(
            array_merge($crumbs, $this->trail_crumbs)
        );
    }

    public function getAsString(): string
    {
        $titles = [];
        foreach ($this->lead_crumbs as $link) {
            $titles[] = $link->getLabel();
        }
        foreach ($this->yieldPathElements() as $link) {
            $titles[] = $link->getLabel();
        }
        foreach ($this->trail_crumbs as $link) {
            $titles[] = $link->getLabel();
        }

        return implode(' > ', $titles);
    }

    protected function yieldPathElements(): \Generator
    {
        $path = $this->getPathIds();
        $has_gap = !$this->isStartIncluded() && count($path) > 0;

        foreach ($path as $ref_id) {
            if (!$this->access_wrapper->isVisible($ref_id)) {
                $has_gap = true;
                continue;
            }

            if ($has_gap) {
                yield $this->ui_factory->disabledLink("...");
                $has_gap = false;
            }

            $obj_id = $this->object_properties_wrapper->lookupObjId($ref_id);
            $type = $this->object_properties_wrapper->lookupType($obj_id);
            $title = $this->object_properties_wrapper->buildTitle($ref_id, $obj_id, $type);
            $clickable = $this->access_wrapper->isClickable($ref_id);

            if ($clickable) {
                yield $this->ui_factory->standardLink(
                    $title,
                    $this->object_properties_wrapper->buildLink($ref_id, $type)
                );
            } else {
                yield $this->ui_factory->disabledLink($title);
            }
        }

        if ($has_gap) {
            yield $this->ui_factory->disabledLink("...");
        }
    }

    /**
     * @return int[]
     */
    protected function getPathIds(): array
    {
        if ($this->end_ref_id <= 0) {
            return [];
        }

        $path = $this->tree->getPathId($this->end_ref_id, $this->start_ref_id);

        if (!$this->isStartIncluded() && count($path) > 0) {
            array_shift($path);
        }

        if (!$this->isEndIncluded() && count($path) > 0) {
            array_pop($path);
        }

        return array_values($path);
    }
}
