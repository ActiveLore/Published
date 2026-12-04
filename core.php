<?php

// ---------------------------------------------------------------------------
// JRNL parser
//
// Block tags, one per line:
//   #h1 .. #h6 text      headings
//   #p text              paragraph. Untagged lines right below it continue the
//                        same paragraph; a blank line ends it. An untagged line
//                        on its own becomes a paragraph too.
//   #l text              list item (consecutive items form one list)
//   #a url | label       link on its own line
//   #i src | alt         image
//   #b / #e / #s text    bold / emphasis / strike-through paragraph
//   #d 2026/12/1         date
//   #c code              line of code; consecutive #c lines form one code block,
//                        and indentation after "#c " is kept
//   ```  ...  ```        multi-line code block
//
// Inline tags, inside any text:
//   #b word  #e word  #s word  #d 2026/12/1  #a url|label  #i src|alt   (one word)
//   #b[several words]  #e[...]  #s[...]  #d[2026/12/1]
//   #a[label with spaces](url)  #a[url]  #i[alt text](src)
//
// The first line of a file must be the "#jrnl" header, e.g. "#jrnl v1 2026/12/1".
// ---------------------------------------------------------------------------

function safe_url($u) {
    // Browsers ignore tabs/newlines in URLs and read "\" as "/", so "/\evil.com"
    // or "/<tab>/evil.com" would become "//evil.com": refuse whitespace, control
    // characters and backslashes outright, then protocol-relative "//" links.
    if (preg_match('/[\s\x00-\x1F\x7F\\\\]/u', $u)) return '#';
    if (str_starts_with($u, '//')) return '#';
    return preg_match('~^(https?://|mailto:|/|#)|^[\w./-]+$~i', $u) ? $u : '#';
}

// $href and $label must already be HTML-escaped.
function jrnl_link($href, $label) {
    $href = safe_url($href);
    // external links open in a new tab, links within the site do not
    $target = preg_match('~^https?://~i', $href) ? ' target="_blank" rel="noopener"' : '';
    return '<a href="' . $href . '"' . $target . '>' . $label . '</a>';
}

// $src and $alt must already be HTML-escaped.
function jrnl_image($src, $alt) {
    $src  = safe_url($src);
    $size = '';
    // local images get their width/height, so the page does not jump while loading
    if (str_starts_with($src, '/') && !str_starts_with($src, '//')) {
        $root = realpath(__DIR__);
        $file = realpath(__DIR__ . html_entity_decode($src));
        if ($file && str_starts_with($file, $root . DIRECTORY_SEPARATOR) && ($dim = @getimagesize($file))) {
            $size = ' width="' . (int)$dim[0] . '" height="' . (int)$dim[1] . '"';
        }
    }
    return '<img src="' . $src . '" alt="' . $alt . '"' . $size . ' loading="lazy">';
}

// "2026/12/1" -> <time datetime="2026-12-01">2026/12/1</time>
// Text that is not a real date is shown as plain text.
function jrnl_time($text) {
    if (preg_match('~^(\d{4})[/-](\d{1,2})[/-](\d{1,2})$~', trim($text), $m) && checkdate((int)$m[2], (int)$m[3], (int)$m[1])) {
        return '<time datetime="' . sprintf('%04d-%02d-%02d', $m[1], $m[2], $m[3]) . '">' . $text . '</time>';
    }
    return $text;
}

// Inline tags. $text must already be HTML-escaped.
// Everything is matched in ONE pass, so HTML produced for one tag is never
// scanned again: a tag inside another tag's text or alt stays plain text.
function inline($text) {
    return preg_replace_callback(
        '/(?<!\S)#([abesid])(?:\[([^\]]*)\](?:\(([^)\s]+)\))?|\s+(\S+))/i',
        function ($m) {
            $tag = strtolower($m[1]);
            if (isset($m[4]) && $m[4] !== '') {
                // one-word form: #b word, #a url|label, #i src|alt
                $word = $m[4];
                [$a, $b] = array_pad(explode('|', $word, 2), 2, '');
                $inner = $word;
                $href  = $a;
                $label = $b !== '' ? $b : $a;
                $src   = $a;
                $alt   = $b;
            } else {
                // bracket form: #b[several words], #a[label](url), #i[alt](src)
                $inner = $m[2];
                $url   = $m[3] ?? '';
                $href  = $url !== '' ? $url : $inner;
                $label = $inner;
                $src   = $url !== '' ? $url : $inner;
                $alt   = $url !== '' ? $inner : '';
            }
            switch ($tag) {
                case 'a': return jrnl_link($href, $label);
                case 'i': return jrnl_image($src, $alt);
                case 'b': return "<strong>$inner</strong>";
                case 'e': return "<em>$inner</em>";
                case 's': return "<del>$inner</del>";
                case 'd': return jrnl_time($inner);
            }
            return $m[0];
        },
        $text
    );
}

// HTML-escape jrnl text (quotes too, on every PHP version).
function jrnl_escape($s) {
    return htmlspecialchars($s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

// Read and validate a .jrnl file. Returns its lines without the header, or false.
function jrnl_lines($file, $path) {
    if (!$file || !is_string($file) || !$path || !is_string($path)) return false;
    if (strlen($file) >= 100) return false;
    if (!preg_match('/^[:a-zA-Z0-9\-]+$/D', $file)) return false;
    if (!preg_match('/^[:a-zA-Z0-9\-]+$/D', $path)) return false;

    $filename = __DIR__ . '/' . $path . '/' . $file . '.jrnl';
    if (!is_file($filename)) return false;

    $contents = file_get_contents($filename);
    if ($contents === false) return false;

    $lines = preg_split('/\R/', $contents);
    // skip leading blank lines; the first real line must be the #jrnl header
    while ($lines && trim($lines[0]) === '') array_shift($lines);
    if (!$lines || !str_starts_with(ltrim($lines[0]), '#jrnl')) return false;
    array_shift($lines);
    return $lines;
}

function data($file, $path) {
    $lines = jrnl_lines($file, $path);
    if ($lines === false) return false;

    $headings = ['h1' => 1, 'h2' => 1, 'h3' => 1, 'h4' => 1, 'h5' => 1, 'h6' => 1];
    $blocks   = ['p' => 1, 'a' => 1, 'i' => 1, 'l' => 1, 'b' => 1, 'e' => 1, 's' => 1, 'd' => 1];

    $markup = '';
    $inList = false;
    $para   = null;   // lines of the paragraph being built
    $code   = null;   // lines of an open ``` block
    $cLines = null;   // consecutive #c lines

    $flushPara = function () use (&$para, &$markup) {
        if ($para !== null) {
            $markup .= '<p>' . inline(jrnl_escape(implode(' ', $para))) . "</p>\n";
            $para = null;
        }
    };
    $flushCode = function () use (&$cLines, &$markup) {
        if ($cLines !== null) {
            $markup .= '<pre><code>' . jrnl_escape(implode("\n", $cLines)) . "</code></pre>\n";
            $cLines = null;
        }
    };
    $closeList = function () use (&$inList, &$markup) {
        if ($inList) {
            $markup .= "</ul>\n";
            $inList = false;
        }
    };

    foreach ($lines as $line) {
        // inside a ``` code block: keep lines exactly as written
        if ($code !== null) {
            if (str_starts_with(trim($line), '```')) {
                $markup .= '<pre><code>' . jrnl_escape(implode("\n", $code)) . "</code></pre>\n";
                $code = null;
            } else {
                $code[] = $line;
            }
            continue;
        }
        // "#c code": one space after #c is the separator, the rest (indentation) is kept
        if (preg_match('/^#c(?:\s(.*))?$/i', $line, $cm)) {
            $flushPara();
            $closeList();
            $cLines[] = rtrim($cm[1] ?? '');
            continue;
        }
        $flushCode();   // any other line ends a run of #c lines

        if (str_starts_with(trim($line), '```')) {
            $flushPara();
            $closeList();
            $code = [];
            continue;
        }

        // a blank line ends a paragraph (but not a list)
        if (trim($line) === '') {
            $flushPara();
            continue;
        }

        $tag = null;
        if (preg_match('/^#(\w+)(?:\s+(.*))?$/', $line, $m)) {
            $t = strtolower($m[1]);
            if (isset($headings[$t]) || isset($blocks[$t])) {
                $tag = $t;
                $raw = trim($m[2] ?? '');
                if ($raw === '') continue;   // a tag without text: nothing to show
            }
        }

        // untagged text (or an unknown tag, shown as written): paragraph text
        if ($tag === null) {
            $closeList();
            $para[] = trim($line);
            continue;
        }

        $flushPara();
        if ($tag !== 'l') $closeList();

        $text = jrnl_escape($raw);

        if (isset($headings[$tag])) {
            $markup .= "<$tag>" . inline($text) . "</$tag>\n";
            continue;
        }

        // for #a and #i: "first | second" (spaces around | are fine here)
        [$a, $b] = array_pad(array_map('trim', explode('|', $text, 2)), 2, '');

        switch ($tag) {
            case 'p':
                $para = [$raw];   // following untagged lines continue this paragraph
                break;
            case 'a':
                $markup .= '<p>' . jrnl_link($a, $b !== '' ? $b : $a) . "</p>\n";
                break;
            case 'i':
                $markup .= jrnl_image($a, $b) . "\n";
                break;
            case 'l':
                if (!$inList) {
                    $markup .= "<ul>\n";
                    $inList = true;
                }
                $markup .= '<li>' . inline($text) . "</li>\n";
                break;
            case 'b': $markup .= '<p><strong>' . inline($text) . "</strong></p>\n"; break;
            case 'e': $markup .= '<p><em>' . inline($text) . "</em></p>\n"; break;
            case 's': $markup .= '<p><del>' . inline($text) . "</del></p>\n"; break;
            case 'd': $markup .= '<p class="date">' . jrnl_time($text) . "</p>\n"; break;
        }
    }

    $flushPara();
    $flushCode();
    $closeList();
    if ($code !== null) {   // unclosed ``` block: show it anyway
        $markup .= '<pre><code>' . jrnl_escape(implode("\n", $code)) . "</code></pre>\n";
    }
    return $markup;
}

// The date written in a .jrnl file: from the header ("#jrnl v1 2026/12/1"),
// else from the first "#d" line. Returns "YYYY-MM-DD", or '' if there is none.
function jrnl_date(string $filename): string {
    $fh = @fopen($filename, 'r');
    if (!$fh) return '';
    $date = '';
    $n = 0;
    while (($line = fgets($fh)) !== false && $n++ < 50) {
        $isHeader = str_starts_with(ltrim($line), '#jrnl');
        $isDate   = preg_match('/^#d\s/i', $line);
        if (($isHeader || $isDate) && preg_match('~(\d{4})[/-](\d{1,2})[/-](\d{1,2})~', $line, $m)) {
            $date = sprintf('%04d-%02d-%02d', $m[1], $m[2], $m[3]);
            break;
        }
    }
    fclose($fh);
    return $date;
}

// Published journals, newest first. Sorted on the date written in each file,
// so fixing a typo in an old entry does not move it to the top. Entries from
// the same day are ordered by modification time, then by name.
function getpublished(): array {
    $files = [];
    foreach (glob(__DIR__ . '/published/*.jrnl') as $path) {
        if (is_file($path)) {
            $mtime = filemtime($path);
            $date  = jrnl_date($path);
            $files[basename($path)] = [$date !== '' ? $date : date('Y-m-d', $mtime), $mtime];
        }
    }

    uksort($files, function ($a, $b) use ($files) {
        return [$files[$b][0], $files[$b][1], $b] <=> [$files[$a][0], $files[$a][1], $a];
    });

    return array_keys($files);
}

// Title and description for a .jrnl file: the first heading and the first
// paragraph, as plain text. Returns null when the file is not a valid jrnl file.
function jrnl_meta($file, $path): ?array {
    $html = data($file, $path);
    if ($html === false) return null;

    $plain = fn($s) => trim(preg_replace('/\s+/', ' ', html_entity_decode(strip_tags($s), ENT_QUOTES, 'UTF-8')));
    $title = preg_match('~<h[1-6]>(.*?)</h[1-6]>~s', $html, $m) ? $plain($m[1]) : '';
    $description = preg_match('~<p>(.*?)</p>~s', $html, $m) ? $plain($m[1]) : '';

    if (mb_strlen($description) > 160) {
        $description = rtrim(mb_substr($description, 0, 157)) . '...';
    }
    return ['title' => $title, 'description' => $description];
}
