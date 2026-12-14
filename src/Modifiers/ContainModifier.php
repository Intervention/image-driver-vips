<?php

declare(strict_types=1);

namespace Intervention\Image\Drivers\Vips\Modifiers;

use Intervention\Image\Drivers\Vips\ColorProcessor;
use Intervention\Image\Drivers\Vips\Core;
use Intervention\Image\Exceptions\DriverException;
use Intervention\Image\Exceptions\InvalidArgumentException;
use Intervention\Image\Exceptions\ModifierException;
use Intervention\Image\Exceptions\StateException;
use Intervention\Image\Interfaces\ColorspaceInterface;
use Intervention\Image\Interfaces\FrameInterface;
use Intervention\Image\Interfaces\ImageInterface;
use Intervention\Image\Interfaces\SizeInterface;
use Intervention\Image\Interfaces\SpecializedInterface;
use Intervention\Image\Modifiers\ContainModifier as GenericContainModifier;
use Jcupitt\Vips\Exception as VipsException;
use Jcupitt\Vips\Extend;

class ContainModifier extends GenericContainModifier implements SpecializedInterface
{
    /**
     * {@inheritdoc}
     *
     * @see Intervention\Image\Interfaces\ModifierInterface::apply()
     *
     * @throws StateException
     * @throws ModifierException
     * @throws DriverException
     */
    public function apply(ImageInterface $image): ImageInterface
    {
        try {
            $cropSize = $this->cropSize($image);
            $targetSize = $this->resizeSize($image);
        } catch (InvalidArgumentException $e) {
            throw new ModifierException(
                'Failed to apply ' . self::class . ', unable to calculate target size',
                previous: $e,
            );
        }

        $colorspace = $image->colorspace();
        $bgColor = $this->driver()->colorProcessor($image)->export(
            $this->backgroundColor(),
        );

        if (!$image->isAnimated()) {
            $contained = $this->contain(
                $image->core()->first(),
                $cropSize,
                $targetSize,
                $bgColor,
                $colorspace,
            )->native();
        } else {
            $frames = [];
            foreach ($image as $frame) {
                $frames[] = $this->contain(
                    $frame,
                    $cropSize,
                    $targetSize,
                    $bgColor,
                    $colorspace,
                );
            }

            $contained = Core::replaceFrames($image->core()->native(), $frames);
        }

        $image->core()->setNative($contained);

        return $image;
    }

    /**
     * @param array<int> $bgColor
     * @throws ModifierException
     */
    private function contain(
        FrameInterface $frame,
        SizeInterface $crop,
        SizeInterface $resize,
        array $bgColor,
        ColorspaceInterface $colorspace,
    ): FrameInterface {
        // resize to the size computed by the library, like the other drivers,
        // instead of letting libvips round the free axis on its own
        $options = [
            'height' => $crop->height(),
            'size' => 'force',
            'no_rotate' => true,
        ];

        $exportProfile = ColorProcessor::thumbnailExportProfile($colorspace);
        if ($exportProfile !== null) {
            $options['export-profile'] = $exportProfile;
        }

        try {
            $resized = $frame->native()->thumbnail_image($crop->width(), $options);

            // place the content at the position computed by the library too
            $native = $resized->embed(
                $crop->pivot()->x(),
                $crop->pivot()->y(),
                $resize->width(),
                $resize->height(),
                [
                    'extend' => Extend::BACKGROUND,
                    'background' => $bgColor,
                ],
            );
        } catch (VipsException $e) {
            throw new ModifierException(
                'Failed to apply ' . self::class . ', unable to process resizing',
                previous: $e,
            );
        }

        $frame->setNative($native);

        return $frame;
    }
}
