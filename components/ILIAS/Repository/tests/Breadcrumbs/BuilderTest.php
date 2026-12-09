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

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use ILIAS\UI\Component\Link\Standard as StandardLink;
use ILIAS\UI\Component\Breadcrumbs\Breadcrumbs;

class BuilderTest extends TestCase
{
    private function getBuilder(
        int $start_ref_id,
        int $end_ref_id,
        TreeWrapperInterface $tree_wrapper,
        UIFactoryWrapperInterface $ui_factory_wrapper,
        ObjectPropertiesWrapperInterface $object_properties_wrapper,
        AccessWrapperInterface $access_wrapper
    ): Builder {
        return new Builder(
            $start_ref_id,
            $end_ref_id,
            $tree_wrapper,
            $ui_factory_wrapper,
            $object_properties_wrapper,
            $access_wrapper
        );
    }

    private function getStandardLinkStub(string $label = '', string $action = ''): StandardLink
    {
        $link = $this->createStub(StandardLink::class);
        $link->method('getLabel')->willReturn($label);
        $link->method('getAction')->willReturn($action);
        $link->method('withDisabled')->willReturn($link);
        return $link;
    }

    public function testImmutability(): void
    {
        // arrange
        $tree_wrapper = $this->createStub(TreeWrapperInterface::class);
        $ui_factory_wrapper = $this->createStub(UIFactoryWrapperInterface::class);
        $object_properties_wrapper = $this->createStub(ObjectPropertiesWrapperInterface::class);
        $access_wrapper = $this->createStub(AccessWrapperInterface::class);
        $link = $this->getStandardLinkStub();

        $builder = $this->getBuilder(1, 10, $tree_wrapper, $ui_factory_wrapper, $object_properties_wrapper, $access_wrapper);

        // act & assert
        $this->assertNotSame($builder, $builder->withAddedLeadingLink($link));
        $this->assertNotSame($builder, $builder->withAddedTrailingLink($link));
        $this->assertNotSame($builder, $builder->withStartIncluded(false));
        $this->assertNotSame($builder, $builder->withEndIncluded(false));
    }

    public function testStartInclusion(): void
    {
        // arrange
        $tree_wrapper = $this->createStub(TreeWrapperInterface::class);
        $ui_factory_wrapper = $this->createStub(UIFactoryWrapperInterface::class);
        $object_properties_wrapper = $this->createStub(ObjectPropertiesWrapperInterface::class);
        $access_wrapper = $this->createStub(AccessWrapperInterface::class);

        $builder = $this->getBuilder(1, 10, $tree_wrapper, $ui_factory_wrapper, $object_properties_wrapper, $access_wrapper);

        // act & assert
        $this->assertTrue($builder->isStartIncluded());
        $this->assertFalse($builder->withStartIncluded(false)->isStartIncluded());
        $this->assertTrue($builder->withStartIncluded(false)->withStartIncluded(true)->isStartIncluded());
    }

    public function testEndInclusion(): void
    {
        // arrange
        $tree_wrapper = $this->createStub(TreeWrapperInterface::class);
        $ui_factory_wrapper = $this->createStub(UIFactoryWrapperInterface::class);
        $object_properties_wrapper = $this->createStub(ObjectPropertiesWrapperInterface::class);
        $access_wrapper = $this->createStub(AccessWrapperInterface::class);

        $builder = $this->getBuilder(1, 10, $tree_wrapper, $ui_factory_wrapper, $object_properties_wrapper, $access_wrapper);

        // act & assert
        $this->assertTrue($builder->isEndIncluded());
        $this->assertFalse($builder->withEndIncluded(false)->isEndIncluded());
        $this->assertTrue($builder->withEndIncluded(false)->withEndIncluded(true)->isEndIncluded());
    }

    private function setupBuilderStub(
        array $path,
        array $visibility,
        array $clickable = [],
        int $start_id = 1,
        bool $is_mock = false
    ): array {
        $tree_wrapper = $this->createStub(TreeWrapperInterface::class);
        $tree_wrapper->method('getPathId')->willReturn($path);

        $access_wrapper = $this->createStub(AccessWrapperInterface::class);
        $access_wrapper->method('isVisible')->willReturnCallback(function ($id) use ($visibility) {
            if (empty($visibility)) {
                return true;
            }
            return $visibility[$id] ?? false;
        });
        $access_wrapper->method('isClickable')->willReturnCallback(fn($id) => $clickable[$id] ?? true);

        $object_properties_wrapper = $this->createStub(ObjectPropertiesWrapperInterface::class);
        $object_properties_wrapper->method('lookupObjId')->willReturnCallback(fn($id) => $id * 10);
        $object_properties_wrapper->method('lookupType')->willReturn('type');
        $object_properties_wrapper->method('buildTitle')->willReturnCallback(fn($id) => "T$id");
        $object_properties_wrapper->method('buildLink')->willReturnCallback(fn($id) => "link_$id");

        $ui_factory_wrapper = $is_mock
            ? $this->createMock(UIFactoryWrapperInterface::class)
            : $this->createStub(UIFactoryWrapperInterface::class);

        $ui_factory_wrapper->method('standardLink')->willReturnCallback(function ($label, $action) {
            return $this->getStandardLinkStub($label, $action);
        });
        $ui_factory_wrapper->method('disabledLink')->willReturnCallback(function ($label) {
            return $this->getStandardLinkStub($label, 'disabled');
        });

        $builder = $this->getBuilder($start_id, 10, $tree_wrapper, $ui_factory_wrapper, $object_properties_wrapper, $access_wrapper);
        return [$builder, $ui_factory_wrapper];
    }

    #[DataProvider('basicPathProvider')]
    public function testGetAsStringBasic(array $path, string $expected): void
    {
        // arrange
        [$builder] = $this->setupBuilderStub($path, []);

        // act
        $result = $builder->getAsString();

        // assert
        $this->assertEquals($expected, $result);
    }

    public static function basicPathProvider(): array
    {
        return [
            'Basic path two elements' => [[1, 2], 'T1 > T2'],
            'Three elements' => [[1, 2, 3], 'T1 > T2 > T3'],
            'Empty path' => [[], ''],
        ];
    }

    #[DataProvider('visibilityPathProvider')]
    public function testGetAsStringVisibility(array $path, array $visibility, string $expected): void
    {
        // arrange
        [$builder] = $this->setupBuilderStub($path, $visibility);

        // act
        $result = $builder->getAsString();

        // assert
        $this->assertEquals($expected, $result);
    }

    public static function visibilityPathProvider(): array
    {
        return [
            'Gap in middle (4 elements)' => [[1, 2, 3, 4], [1 => true, 2 => false, 3 => false, 4 => true], 'T1 > ... > T4'],
            'Gap in middle (3 elements)' => [[1, 2, 3], [1 => true, 2 => false, 3 => true], 'T1 > ... > T3'],
            'Gap at the end' => [[1, 2, 3], [1 => true, 2 => true, 3 => false], 'T1 > T2 > ...'],
            'Leading gap' => [[1, 2, 3], [1 => false, 2 => true, 3 => true], '... > T2 > T3'],
            'Multiple gaps' => [[1, 2, 3, 4, 5], [1 => true, 2 => false, 3 => true, 4 => false, 5 => true], 'T1 > ... > T3 > ... > T5'],
            'Only gap' => [[1], [1 => false], '...'],
            'Streak gap at the end' => [[1, 2, 3, 4], [1 => true, 2 => true, 3 => false, 4 => false], 'T1 > T2 > ...'],
            'Completely invisible path' => [[1, 2, 3], [1 => false, 2 => false, 3 => false], '...'],
        ];
    }

    #[DataProvider('inclusionPathProvider')]
    public function testGetAsStringInclusion(
        array $path,
        string $expected,
        bool $start_included = true,
        bool $end_included = true,
        array $lead_crumbs = [],
        array $trail_crumbs = []
    ): void {
        // arrange
        [$builder] = $this->setupBuilderStub($path, []);
        if (!$start_included) {
            $builder = $builder->withStartIncluded(false);
        }
        if (!$end_included) {
            $builder = $builder->withEndIncluded(false);
        }

        foreach ($lead_crumbs as $crumb_data) {
            $builder = $builder->withAddedLeadingLink($this->getStandardLinkStub($crumb_data['label'], $crumb_data['action'] ?? ''));
        }
        foreach ($trail_crumbs as $crumb_data) {
            $builder = $builder->withAddedTrailingLink($this->getStandardLinkStub($crumb_data['label'], $crumb_data['action'] ?? ''));
        }

        // act
        $result = $builder->getAsString();

        // assert
        $this->assertEquals($expected, $result);
    }

    public static function inclusionPathProvider(): array
    {
        return [
            'Leading gap with start excluded' => [[1, 2, 3], '... > T2 > T3', false],
            'Multiple skipped nodes with gaps' => [[1, 2, 3, 4], '... > T2 > T3 > T4', false],
            'Start excluded, start visible, end excluded, middle visible' => [[1, 2, 3], '... > T2', false, false],
            'With leading and trailing links' => [
                [1], 'Lead > T1 > Trail', true, true,
                [['label' => 'Lead']], [['label' => 'Trail']]
            ],
            'Multiple leading and trailing links' => [
                [1, 2], 'L1 > L2 > T1 > T2 > R1 > R2', true, true,
                [['label' => 'L1'], ['label' => 'L2']],
                [['label' => 'R1'], ['label' => 'R2']]
            ],
            'Leading/Trailing with gap and exclusion' => [
                [1, 2, 3], 'Lead > ... > T2 > T3 > Trail', false, true,
                [['label' => 'Lead']], [['label' => 'Trail']]
            ]
        ];
    }

    private function setupBuilderForComponentTest(
        array $path,
        array $visibility,
        array $clickable,
        array $expected_crumbs_data,
        int $start_id = 1
    ): array {
        [$builder, $ui_factory_wrapper] = $this->setupBuilderStub($path, $visibility, $clickable, $start_id, true);

        $breadcrumbs = $this->createStub(Breadcrumbs::class);
        $ui_factory_wrapper->expects($this->once())
            ->method('breadcrumbs')
            ->with($this->callback(function (array $crumbs) use ($expected_crumbs_data) {
                if (count($crumbs) !== count($expected_crumbs_data)) {
                    return false;
                }
                foreach ($crumbs as $i => $crumb) {
                    $expected = $expected_crumbs_data[$i];
                    if ($crumb->getLabel() !== $expected['label']) {
                        return false;
                    }
                    if (($expected['disabled'] ?? false) && $crumb->getAction() !== 'disabled') {
                        return false;
                    }
                    if (!($expected['disabled'] ?? false) && $crumb->getAction() !== ($expected['action'] ?? '')) {
                        return false;
                    }
                }
                return true;
            }))
            ->willReturn($breadcrumbs);

        return [$builder, $breadcrumbs];
    }

    #[DataProvider('basicComponentPathProvider')]
    public function testGetBasic(
        array $path,
        array $visibility,
        array $clickable,
        array $expected_crumbs_data
    ): void {
        // arrange
        [$builder, $breadcrumbs] = $this->setupBuilderForComponentTest($path, $visibility, $clickable, $expected_crumbs_data);

        // act
        $result = $builder->get();

        // assert
        $this->assertSame($breadcrumbs, $result);
    }

    public static function basicComponentPathProvider(): array
    {
        return [
            'Basic path' => [
                [1, 2],
                [1 => true, 2 => true],
                [1 => true, 2 => true],
                [
                    ['label' => 'T1', 'action' => 'link_1'],
                    ['label' => 'T2', 'action' => 'link_2'],
                ]
            ],
            'With disabled link' => [
                [1, 2],
                [1 => true, 2 => true],
                [1 => true, 2 => false],
                [
                    ['label' => 'T1', 'action' => 'link_1'],
                    ['label' => 'T2', 'disabled' => true],
                ]
            ],
        ];
    }

    #[DataProvider('visibilityComponentPathProvider')]
    public function testGetVisibility(
        array $path,
        array $visibility,
        array $clickable,
        array $expected_crumbs_data
    ): void {
        // arrange
        [$builder, $breadcrumbs] = $this->setupBuilderForComponentTest($path, $visibility, $clickable, $expected_crumbs_data);

        // act
        $result = $builder->get();

        // assert
        $this->assertSame($breadcrumbs, $result);
    }

    public static function visibilityComponentPathProvider(): array
    {
        return [
            'With gap' => [
                [1, 2, 3],
                [1 => true, 2 => false, 3 => true],
                [1 => true, 2 => true, 3 => true],
                [
                    ['label' => 'T1', 'action' => 'link_1'],
                    ['label' => '...', 'disabled' => true],
                    ['label' => 'T3', 'action' => 'link_3'],
                ]
            ],
            'Gap at the end' => [
                [1, 2, 3],
                [1 => true, 2 => true, 3 => false],
                [1 => true, 2 => true, 3 => true],
                [
                    ['label' => 'T1', 'action' => 'link_1'],
                    ['label' => 'T2', 'action' => 'link_2'],
                    ['label' => '...', 'disabled' => true],
                ]
            ],
        ];
    }

    #[DataProvider('inclusionComponentPathProvider')]
    public function testGetInclusion(
        array $path,
        array $visibility,
        array $clickable,
        array $expected_crumbs_data,
        bool $start_included = true,
        bool $end_included = true,
        array $lead_crumbs = [],
        array $trail_crumbs = []
    ): void {
        // arrange
        [$builder, $breadcrumbs] = $this->setupBuilderForComponentTest($path, $visibility, $clickable, $expected_crumbs_data);
        $builder = $builder->withStartIncluded($start_included)
            ->withEndIncluded($end_included);

        foreach ($lead_crumbs as $crumb_data) {
            $builder = $builder->withAddedLeadingLink($this->getStandardLinkStub($crumb_data['label'], $crumb_data['action'] ?? ''));
        }
        foreach ($trail_crumbs as $crumb_data) {
            $builder = $builder->withAddedTrailingLink($this->getStandardLinkStub($crumb_data['label'], $crumb_data['action'] ?? ''));
        }

        // act
        $result = $builder->get();

        // assert
        $this->assertSame($breadcrumbs, $result);
    }

    public static function inclusionComponentPathProvider(): array
    {
        return [
            'With leading and trailing links' => [
                [1],
                [1 => true],
                [1 => true],
                [
                    ['label' => 'Lead', 'action' => 'lead_link'],
                    ['label' => 'T1', 'action' => 'link_1'],
                    ['label' => 'Trail', 'action' => 'trail_link'],
                ],
                true, true,
                [['label' => 'Lead', 'action' => 'lead_link']],
                [['label' => 'Trail', 'action' => 'trail_link']]
            ],
            'Multiple leading and trailing links' => [
                [1, 2],
                [1 => true, 2 => true],
                [1 => true, 2 => true],
                [
                    ['label' => 'L1', 'action' => 'l1'],
                    ['label' => 'L2', 'action' => 'l2'],
                    ['label' => 'T1', 'action' => 'link_1'],
                    ['label' => 'T2', 'action' => 'link_2'],
                    ['label' => 'R1', 'action' => 'r1'],
                    ['label' => 'R2', 'action' => 'r2'],
                ],
                true, true,
                [
                    ['label' => 'L1', 'action' => 'l1'],
                    ['label' => 'L2', 'action' => 'l2']
                ],
                [
                    ['label' => 'R1', 'action' => 'r1'],
                    ['label' => 'R2', 'action' => 'r2']
                ]
            ],
            'Leading and trailing links with gap and exclusion' => [
                [1, 2, 3],
                [1 => true, 2 => false, 3 => true],
                [1 => true, 2 => true, 3 => true],
                [
                    ['label' => 'Lead', 'action' => 'lead'],
                    ['label' => '...', 'disabled' => true],
                    ['label' => 'T3', 'action' => 'link_3'],
                    ['label' => 'Trail', 'action' => 'trail'],
                ],
                false, true,
                [['label' => 'Lead', 'action' => 'lead']],
                [['label' => 'Trail', 'action' => 'trail']]
            ]
        ];
    }
}
