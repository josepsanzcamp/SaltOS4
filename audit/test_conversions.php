<?php

/**
 *  ____        _ _    ___  ____  _  _
 * / ___|  __ _| | |_ / _ \/ ___|| || |
 * \___ \ / _` | | __| | | \___ \| || |_
 *  ___) | (_| | | |_| |_| |___) |__   _|
 * |____/ \__,_|_|\__|\___/|____/   |_|
 *
 * SaltOS: Framework to develop Rich Internet Applications
 * Copyright (c) 2007-2026 Josep Sanz Campderrós
 * SPDX-License-Identifier: MIT
 * Licensed under the MIT License.
 * See the LICENSE file in the project root for full license information.
 */

declare(strict_types=1);

// phpcs:disable PSR1.Classes.ClassDeclaration
// phpcs:disable Squiz.Classes.ValidClassName
// phpcs:disable PSR1.Methods.CamelCapsMethodName
// phpcs:disable PSR1.Files.SideEffects

/**
 * Audit conversions
 *
 * This test checks the conversion to text of the images used by the search of the files and
 * the attachments of the emails.
 */
require_once __DIR__ . '/lib/instance.php';

use PHPUnit\Framework\TestCase;

/**
 * Main class of this audit test
 *
 * The class uses the audit instance without the reference dataset.
 */
final class test_conversions extends TestCase
{
    /**
     * Image decoders
     *
     * Converts a real image and PostScript and SVG files with the extension of an image,
     * only the real image must be decoded and read, the test is skipped without convert and
     * tesseract.
     */
    public function test_image_decoders(): void
    {
        foreach (['convert', 'tesseract'] as $command) {
            if (!trim(strval(shell_exec('command -v ' . escapeshellarg($command))))) {
                $this->markTestSkipped("$command not found");
            }
        }
        $instance = audit_instance::get();
        $dir = $instance->configuration()['dirs']['tempdir'] . '/conversions-' . bin2hex(random_bytes(4));
        mkdir($dir);
        // A real image must be read, the other contents with the extension of an image must not
        $text = fn ($label) => "<text x=\"20\" y=\"90\" font-size=\"60\">$label</text>";
        $svg = fn ($label) => '<svg xmlns="http://www.w3.org/2000/svg" width="900" height="140">' .
            '<rect width="900" height="140" fill="white"/>' . $text($label) . '</svg>';
        exec('convert -size 900x140 xc:white -pointsize 60 -fill black -annotate +20+90 ' .
            escapeshellarg('AUDIT IMAGE') . ' ' . escapeshellarg("png:$dir/image.png"));
        file_put_contents("$dir/postscript.png", "%!PS\n/Helvetica findfont 60 scalefont setfont\n" .
            "20 400 moveto (POSTSCRIPT RAN) show showpage\n");
        file_put_contents("$dir/vector.png", $svg('VECTOR RAN'));
        file_put_contents("$dir/vector.svg", $svg('VECTOR RAN'));
        $names = ['image.png', 'postscript.png', 'vector.png', 'vector.svg'];
        $files = array_map(fn ($name) => "$dir/$name", $names);
        $result = $instance->conversion($files);
        $decoded = array_map(fn ($item) => $item['decoded'], $result);
        $this->assertSame([
            'image.png' => true,
            'postscript.png' => false,
            'vector.png' => false,
            'vector.svg' => false,
        ], $decoded);
        // The OCR keeps the layout of the page, the words are compared without it
        $text = fn ($file) => strtoupper(preg_replace('/\s+/', ' ', $result[$file]['text']));
        $this->assertStringContainsString('AUDIT IMAGE', $text('image.png'));
        $words = ['postscript.png' => 'POSTSCRIPT', 'vector.png' => 'VECTOR', 'vector.svg' => 'VECTOR'];
        foreach ($words as $file => $word) {
            $this->assertStringNotContainsString($word, $text($file), $file);
        }
    }
}
