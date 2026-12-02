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

    private function getStandardLinkStub(string $label = ''): StandardLink
    {
        $link = $this->createStub(StandardLink::class);
        $link->method('getLabel')->willReturn($label);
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

    #[DataProvider('basicPathProvider')]
    public function testGetAsStringBasic(array $path, array $visibility, string $expected): void
    {
        // arrange
        $builder = $this->setupBuilderForStringTest($path, $visibility);

        // act
        $result = $builder->getAsString();

        // assert
        $this->assertEquals($expected, $result);
    }

    public static function basicPathProvider(): array
    {
        return [
            'Basic path two elements' => [[1, 2], [1 => true, 2 => true], 'T1 > T2'],
            'Three elements' => [[1, 2, 3], [1 => true, 2 => true, 3 => true], 'T1 > T2 > T3'],
            'Empty path' => [[], [], ''],
        ];
    }

    #[DataProvider('visibilityPathProvider')]
    public function testGetAsStringVisibility(array $path, array $visibility, string $expected): void
    {
        // arrange
        $builder = $this->setupBuilderForStringTest($path, $visibility);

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
        array $visibility,
        string $expected,
        bool $start_included = true,
        int $start_id = 1,
        bool $end_included = true
    ): void {
        // arrange
        $builder = $this->setupBuilderForStringTest($path, $visibility, $start_id);
        if (!$start_included) {
            $builder = $builder->withStartIncluded(false);
        }
        if (!$end_included) {
            $builder = $builder->withEndIncluded(false);
        }

        // act
        $result = $builder->getAsString();

        // assert
        $this->assertEquals($expected, $result);
    }

    public static function inclusionPathProvider(): array
    {
        return [
            'Leading gap with start excluded' => [[1, 2, 3], [1 => true, 2 => true, 3 => true], '... > T2 > T3', false],
            'Multiple skipped nodes with gaps' => [[1, 2, 3, 4], [1 => true, 2 => true, 3 => true, 4 => true], '... > T2 > T3 > T4', false],
            'Start excluded, start visible, end excluded, middle visible' => [[1, 2, 3], [1 => true, 2 => true, 3 => true], '... > T2', false, 1, false],
        ];
    }

    private function setupBuilderForStringTest(array $path, array $visibility, int $start_id = 1): Builder
    {
        $tree_wrapper = $this->createStub(TreeWrapperInterface::class);
        $tree_wrapper->method('getPathId')->willReturn($path);

        $access_wrapper = $this->createStub(AccessWrapperInterface::class);
        $access_wrapper->method('isVisible')->willReturnCallback(function ($id) use ($visibility) {
            return $visibility[$id] ?? false;
        });
        $access_wrapper->method('isClickable')->willReturn(true);

        $object_properties_wrapper = $this->createStub(ObjectPropertiesWrapperInterface::class);
        $object_properties_wrapper->method('lookupObjId')->willReturn(100);
        $object_properties_wrapper->method('lookupType')->willReturn('type');
        $object_properties_wrapper->method('buildTitle')->willReturnCallback(fn($id) => "T$id");
        $object_properties_wrapper->method('buildLink')->willReturn('link');

        $ui_factory_wrapper = $this->createStub(UIFactoryWrapperInterface::class);
        $ui_factory_wrapper->method('standardLink')->willReturnCallback(function ($label) {
            return $this->getStandardLinkStub($label);
        });

        return $this->getBuilder($start_id, 10, $tree_wrapper, $ui_factory_wrapper, $object_properties_wrapper, $access_wrapper);
    }

    public function testGet(): void
    {
        // arrange
        $tree_wrapper = $this->createStub(TreeWrapperInterface::class);
        $tree_wrapper->method('getPathId')->willReturn([1, 2]);

        $access_wrapper = $this->createStub(AccessWrapperInterface::class);
        $access_wrapper->method('isVisible')->willReturn(true);
        $access_wrapper->method('isClickable')->willReturnCallback(fn($id) => $id === 1);

        $object_properties_wrapper = $this->createStub(ObjectPropertiesWrapperInterface::class);
        $object_properties_wrapper->method('lookupObjId')->willReturnCallback(fn($id) => $id * 10);
        $object_properties_wrapper->method('lookupType')->willReturn('type');
        $object_properties_wrapper->method('buildTitle')->willReturnCallback(fn($id) => "T$id");
        $object_properties_wrapper->method('buildLink')->willReturnCallback(fn($id) => "link_$id");

        $lead_link = $this->getStandardLinkStub('Lead');
        $trail_link = $this->getStandardLinkStub('Trail');

        $crumb1 = $this->createMock(StandardLink::class);
        $crumb1->method('getLabel')->willReturn('T1');

        $crumb2 = $this->createMock(StandardLink::class);
        $crumb2->method('getLabel')->willReturn('T2');
        $crumb2->expects($this->once())->method('withDisabled')->with(true)->willReturn($crumb2);

        $ui_factory_wrapper = $this->createMock(UIFactoryWrapperInterface::class);
        $ui_factory_wrapper->method('standardLink')->willReturnCallback(function ($label, $action) use ($crumb1, $crumb2) {
            if ($label === 'T1') {
                $this->assertEquals('link_1', $action);
                return $crumb1;
            }
            if ($label === 'T2') {
                $this->assertEquals('', $action);
                return $crumb2;
            }
            return $this->getStandardLinkStub($label);
        });

        $breadcrumbs = $this->createStub(Breadcrumbs::class);
        $ui_factory_wrapper->expects($this->once())
            ->method('breadcrumbs')
            ->with([$lead_link, $crumb1, $crumb2, $trail_link])
            ->willReturn($breadcrumbs);

        $builder = $this->getBuilder(1, 2, $tree_wrapper, $ui_factory_wrapper, $object_properties_wrapper, $access_wrapper)
            ->withAddedLeadingLink($lead_link)
            ->withAddedTrailingLink($trail_link);

        // act
        $result = $builder->get();

        // assert
        $this->assertSame($breadcrumbs, $result);
    }
}
