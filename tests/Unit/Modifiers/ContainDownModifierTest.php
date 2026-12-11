<?php

declare(strict_types=1);

namespace Intervention\Image\Drivers\Vips\Tests\Unit\Modifiers;

use Intervention\Image\Drivers\Vips\Modifiers\ContainDownModifier;
use Intervention\Image\Drivers\Vips\Modifiers\RemoveAnimationModifier;
use Intervention\Image\Drivers\Vips\Modifiers\SliceAnimationModifier;
use Intervention\Image\Drivers\Vips\Tests\BaseTestCase;
use PHPUnit\Framework\Attributes\CoversClass;

#[CoversClass(ContainDownModifier::class)]
final class ContainDownModifierTest extends BaseTestCase
{
    public function testModify(): void
    {
        $image = $this->readTestImage('blue.gif');
        $this->assertEquals(16, $image->width());
        $this->assertEquals(16, $image->height());
        $image->modify(new ContainDownModifier(30, 20, 'f00'));
        $this->assertEquals(30, $image->width());
        $this->assertEquals(20, $image->height());
        $this->assertColor(255, 0, 0, 255, $image->colorAt(0, 0));
        $this->assertColor(255, 0, 0, 255, $image->colorAt(0, 19));
        $this->assertColor(255, 0, 0, 255, $image->colorAt(29, 0));
        $this->assertColor(255, 0, 0, 255, $image->colorAt(29, 19));
        $this->assertColor(255, 0, 0, 255, $image->colorAt(6, 2));
        $this->assertColor(255, 0, 0, 255, $image->colorAt(7, 1));
        $this->assertColor(255, 0, 0, 255, $image->colorAt(6, 17));
        $this->assertColor(255, 0, 0, 255, $image->colorAt(7, 18));
        $this->assertColor(255, 0, 0, 255, $image->colorAt(23, 1));
        $this->assertColor(255, 0, 0, 255, $image->colorAt(23, 2));
        $this->assertColor(255, 0, 0, 255, $image->colorAt(23, 17));
        $this->assertColor(255, 0, 0, 255, $image->colorAt(23, 18));
        $this->assertColor(100, 100, 255, 255, $image->colorAt(7, 2));
        $this->assertColor(100, 100, 255, 255, $image->colorAt(22, 2));
        $this->assertColor(100, 100, 255, 255, $image->colorAt(7, 17));
        $this->assertColor(100, 100, 255, 255, $image->colorAt(22, 17));
    }

    public function testModifyOnHalfPixel(): void
    {
        // the content height is 502.5 pixels, the other drivers round it to 503
        $image = $this->createTestImage(4000, 3000)->fill('f00');
        $image->modify(new ContainDownModifier(670, 670, '00f'));
        $this->assertEquals(670, $image->width());
        $this->assertEquals(670, $image->height());
        $this->assertColor(0, 0, 255, 255, $image->colorAt(335, 82));
        $this->assertColor(255, 0, 0, 255, $image->colorAt(335, 83));
        $this->assertColor(255, 0, 0, 255, $image->colorAt(335, 585));
        $this->assertColor(0, 0, 255, 255, $image->colorAt(335, 586));
    }

    public function testModifyGrayscale(): void
    {
        $image = $this->readTestImage('grayscale.png');
        $this->assertEquals(150, $image->width());
        $this->assertEquals(200, $image->height());
        $image->modify(new ContainDownModifier(200, 200, 'f00'));
        $this->assertEquals(200, $image->width());
        $this->assertEquals(200, $image->height());
        $this->assertColor(255, 0, 0, 255, $image->colorAt(0, 0));
        $this->assertColor(255, 0, 0, 255, $image->colorAt(0, 199));
        $this->assertColor(255, 0, 0, 255, $image->colorAt(199, 0));
        $this->assertColor(255, 0, 0, 255, $image->colorAt(199, 199));
    }

    public function testModifyGrayscaleAlpha(): void
    {
        $image = $this->readTestImage('grayscale-alpha.png');
        $this->assertEquals(256, $image->width());
        $this->assertEquals(256, $image->height());
        $image->modify(new ContainDownModifier(258, 258, 'f00'));
        $this->assertEquals(258, $image->width());
        $this->assertEquals(258, $image->height());
        $this->assertColor(255, 0, 0, 255, $image->colorAt(0, 0));
        $this->assertColor(255, 0, 0, 255, $image->colorAt(0, 257));
        $this->assertColor(255, 0, 0, 255, $image->colorAt(257, 0));
        $this->assertColor(255, 0, 0, 255, $image->colorAt(257, 257));
    }

    public function testModifyContainDownRemovedAnimation(): void
    {
        $image = $this->readTestImage('animation.gif');
        $this->assertEquals(20, $image->width());
        $this->assertEquals(15, $image->height());
        $image->modify(new RemoveAnimationModifier());
        $image->modify(new ContainDownModifier(200, 100, 'ffffff00'));
        $this->assertEquals(200, $image->width());
        $this->assertEquals(100, $image->height());
    }

    public function testModifyContainDownSlicedAnimation(): void
    {
        $image = $this->readTestImage('animation.gif');
        $this->assertEquals(20, $image->width());
        $this->assertEquals(15, $image->height());
        $image->modify(new SliceAnimationModifier(0, 1));
        $image->modify(new ContainDownModifier(200, 100, 'ffffff00'));
        $this->assertEquals(200, $image->width());
        $this->assertEquals(100, $image->height());
    }
}
