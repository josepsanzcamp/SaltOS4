<?php

declare(strict_types=1);

// phpcs:disable PSR1.Files.SideEffects

function ob_passthru($cmd)
{
    ob_start();
    passthru("$cmd 2>&1");
    return ob_get_clean();
}

/**
 * Svg to latex
 *
 * This function converts a svg diagram into latex code, the shapes of the svg are converted to
 * a vectorial pdf file using rsvg-convert and the texts are written by latex over the shapes,
 * using the font of the document, this keeps the pdf files small because the font is embedded
 * only once, the texts use the attributes x, y, font-size, fill, text-anchor, font-weight and
 * stroke (used as background color), the picture uses all the width of the page without
 * exceeding its height
 *
 * @file => the svg file
 */
function svg2latex($file)
{
    $cache = __DIR__ . '/../code/data/cache/' . md5(realpath($file));
    $doc = new DOMDocument();
    $doc->load($file);
    $width = intval($doc->documentElement->getAttribute('width'));
    $height = intval($doc->documentElement->getAttribute('height'));
    $texts = [];
    foreach (iterator_to_array($doc->getElementsByTagName('text')) as $node) {
        $texts[] = [
            'x' => floatval($node->getAttribute('x')),
            'y' => floatval($node->getAttribute('y')),
            'size' => floatval($node->getAttribute('font-size') ?: 14),
            'fill' => $node->getAttribute('fill'),
            'anchor' => $node->getAttribute('text-anchor'),
            'bold' => $node->getAttribute('font-weight') === 'bold',
            'back' => $node->getAttribute('stroke'),
            'text' => $node->textContent,
        ];
        $node->parentNode->removeChild($node);
    }
    if (!file_exists("$cache.pdf") || filemtime("$cache.pdf") < filemtime($file)) {
        $doc->save("$cache.svg");
        ob_passthru("rsvg-convert -f pdf -o $cache.pdf $cache.svg");
        unlink("$cache.svg");
    }
    $color = function ($color) {
        $color = ltrim($color ?: '#000000', '#');
        if (strlen($color) === 3) {
            $color = $color[0] . $color[0] . $color[1] . $color[1] . $color[2] . $color[2];
        }
        return strtoupper($color);
    };
    $escape = function ($text) {
        return strtr($text, [
            '\\' => '\\textbackslash{}', '{' => '\\{', '}' => '\\}', '$' => '\\$', '&' => '\\&',
            '#' => '\\#', '^' => '\\^{}', '_' => '\\_', '~' => '\\~{}', '%' => '\\%',
        ]);
    };
    $latex = [
        '\\begin{center}\\begin{adjustbox}{max width=\\textwidth,max height=0.85\\textheight}',
        '\\setlength{\\unitlength}{1bp}\\begin{picture}(' . $width . ',' . $height . ')',
        '\\put(0,0){\\includegraphics[width=' . $width . 'bp,height=' . $height . 'bp]' .
            '{' . $cache . '.pdf}}',
    ];
    $aligns = ['start' => 'lb', 'middle' => 'b', 'end' => 'rb'];
    foreach ($texts as $text) {
        $size = $text['size'];
        $body = '\\fontsize{' . $size . 'bp}{' . $size . 'bp}\\selectfont';
        if ($text['bold']) {
            $body .= '\\bfseries';
        }
        $body .= '\\textcolor[HTML]{' . $color($text['fill']) . '}{' . $escape($text['text']) . '}';
        $x = $text['x'];
        if ($text['back'] !== '') {
            // The background keeps the texts readable over the lines, as the labels of the fields
            $back = $color($text['back']);
            $body = '\\setlength{\\fboxsep}{1bp}\\colorbox[HTML]{' . $back . '}{' . $body . '}';
            $x -= 1;
        }
        // The smash removes the height and the depth of the text to align its baseline
        $body = '\\smash{' . $body . '}';
        $align = $aligns[$text['anchor'] ?: 'start'];
        $y = $height - $text['y'];
        $latex[] = "\\put($x,$y){\\makebox(0,0)[$align]{" . $body . '}}';
    }
    $latex[] = '\\end{picture}\\end{adjustbox}\\end{center}';
    return implode("\n", $latex);
}

// Prepare the files to use and output variables
if (!isset($argv)) {
    die();
}
array_shift($argv);
$temp = array_shift($argv);
$outdir = dirname($temp);
$outfile = basename($temp);

// Prepare the directory to work
if (!file_exists($outdir)) {
    mkdir($outdir);
}
chdir($outdir);

// Locale part
$is_locale = strpos($outdir, '/locale/') !== false;

// Lang part
$lang = 'english';
if (strpos($outfile, '_ca_es') !== false) {
    $lang = 'catalan';
}
if (strpos($outfile, '_es_es') !== false) {
    $lang = 'spanish';
}

// PDF Section
$file = str_replace('.t2t', '', $outfile);
$toc = '--toc';
if ($is_locale) {
    $toc = '';
}
ob_passthru("txt2tags $toc -t tex -i ${file}.t2t -o ${file}.tex");
$buffer = file_get_contents("${file}.tex");
$buffer = explode("\n", $buffer);
if ($buffer[7] !== '') {
    echo "Internal error!!!\n";
    die();
}
$buffer0 = array_slice($buffer, 0, 8);
$buffer0 = str_replace('\\documentclass{article}', '\\documentclass[a4paper]{article}', $buffer0);
$buffer0 = str_replace(
    "\\usepackage[urlcolor=blue,colorlinks=true]{hyperref}",
    "\\usepackage[urlcolor=myblue,colorlinks=true,linkcolor=myblue]{hyperref}",
    $buffer0
);
$buffer0 = str_replace(
    '\\usepackage[utf8]{inputenc}',
    '\\usepackage[utf8x,utf8]{inputenc}',
    $buffer0
);
$buffer1 = [
    "\\usepackage[sfdefault]{atkinson}",
    "\\usepackage[T1]{fontenc}",
    "\\usepackage[$lang]{babel}",
    '\\usepackage{ucs}',
    '\\usepackage{eurosym}',
    '\\usepackage{sans}',
    //~ '\\usepackage{fullpage}',
    //~ '\\usepackage[a4paper,margin=1cm]{geometry}',
    '\\usepackage[a4paper,margin=1cm,includefoot,footskip=1cm]{geometry}',
    '\\usepackage{listings}',
    '\\usepackage{xcolor}',
    '\\usepackage{adjustbox}',
    '\\usepackage{tabulary}',
    '\\setlength{\\tymin}{30mm}',
    '\\sloppy',
    '\\setlength{\\emergencystretch}{3em}',
    '\\usepackage{sectsty}',
    '\\allsectionsfont{\\color{myblue}}',
    '\\definecolor{myblue}{RGB}{39,128,227}',
    '\\setlength{\\parindent}{0mm}',
    '\\setlength{\\parskip}{3mm}',
    '\\setlength{\\plparsep}{2.5mm}',
    '\\def\\htmladdnormallink#1#2{\\href{#2}{#1}}',
    '\\definecolor{mygrey}{rgb}{0.9,0.9,0.9}',
    '\\usepackage{courier}',
    '\\lstset{basicstyle=\\ttfamily,backgroundcolor=\\color{mygrey},breaklines=true}',
    '\\usepackage{tocloft}',
    '\\setlength{\\cftsubsubsecnumwidth}{13mm}',
    '\\setlength\\cftparskip{3mm}',
    '',
];
$buffer2 = array_slice($buffer, 8);
$buffer2 = str_replace("\\begin{verbatim}", "\\begin{lstlisting}", $buffer2);
$buffer2 = str_replace("\\end{verbatim}", "\\end{lstlisting}", $buffer2);
$buffer2 = str_replace("\t", str_repeat(' ', 4), $buffer2);
// The tables use the natural width when they fit and wrap the text of the cells when not
$buffer2 = preg_replace_callback(
    '~^\\\\begin\{tabular\}\{(.*)\}$~',
    fn($match) => '\\begin{tabulary}{\\textwidth}{' . strtoupper($match[1]) . '}',
    $buffer2
);
$buffer2 = str_replace('\\end{tabular}', '\\end{tabulary}', $buffer2);
$buffer2 = str_replace('\\item', "\\item[\\color{myblue}\$\\bullet\$]", $buffer2);
if ($is_locale) {
    $buffer2 = str_replace('\\maketitle', '', $buffer2);
    $buffer2 = str_replace('\\clearpage', '', $buffer2);
}
$buffer = array_merge($buffer0, $buffer1, $buffer2);
$buffer = implode("\n", $buffer);

// FIX FOR THE IMAGE POSITION
$pos = strpos($buffer, '\\includegraphics{');
while ($pos !== false) {
    $pos2 = strpos($buffer, '}', $pos);
    $data = substr($buffer, $pos + 17, $pos2 - $pos - 17);
    if (substr($data, -4) === '.svg') {
        $latex = svg2latex($data);
    } else {
        $size = getimagesize($data);
        if ($size[0] >= 800) {
            $latex = "\\begin{center}\\includegraphics[width=1\\textwidth]{" . $data . "}\\end{center}";
        } else {
            $latex = "\\begin{center}\\includegraphics[width=0.5\\textwidth]{" . $data . "}\\end{center}";
        }
    }
    $buffer = substr_replace($buffer, $latex, $pos, $pos2 - $pos + 1);
    $pos = strpos($buffer, '\\includegraphics{', $pos);
}

// FIX FOR NOTFOUND
if ($file === 'notfound') {
    $buffer = str_replace('a4paper', 'a5paper,landscape', $buffer);
}

// CONTINUE
file_put_contents("${file}.tex", $buffer);
for ($i = 0; $i < 3; $i++) {
    ob_passthru("pdflatex -interaction batchmode ${file}.tex");
}
$exts = ['aux', 'log', 'out', 'toc', 'tex'];
foreach ($exts as $ext) {
    if (file_exists("${file}.${ext}")) {
        unlink("${file}.${ext}");
    }
}

// GHOSTSCRIPT PART
ob_passthru('gs -sDEVICE=pdfwrite -dPDFSETTINGS=/ebook -dNOPAUSE -dBATCH -dSAFER' .
    " -sOutputFile=$file.min.pdf $file.pdf");
if (file_exists("$file.min.pdf")) {
    if (filesize("$file.min.pdf") < filesize("$file.pdf")) {
        rename("$file.min.pdf", "$file.pdf");
    } else {
        unlink("$file.min.pdf");
    }
}
