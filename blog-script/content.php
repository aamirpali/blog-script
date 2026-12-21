<?php
declare(strict_types=1);

/**
 * Safe post-content renderer for a small markdown subset.
 * No database or session dependency, so it can be unit tested on its own.
 *
 * Supported: headings, bold, italic, inline code, fenced code blocks, links
 * (http/https only), images (http/https, media/, uploads/), lists, quotes,
 * horizontal rules and line breaks. Raw HTML is always escaped.
 */

function content_escape(string $text): string
{
    return htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Inline formatting. Input is escaped first, then a safe subset is applied. */
function render_inline(string $text): string
{
    $s = content_escape($text);

    // Inline code first: its content must not be formatted further.
    $codeSpans = [];
    $s = preg_replace_callback('/`([^`\n]+)`/', static function (array $m) use (&$codeSpans): string {
        $key = "\x01CODE" . count($codeSpans) . "\x01";
        $codeSpans[$key] = '<code>' . $m[1] . '</code>';
        return $key;
    }, $s);

    // Images: only http(s), media/ or uploads/ URLs.
    $s = preg_replace_callback(
        '/!\[([^\]]*)\]\((https?:\/\/[^)\s]+|media\/[^)\s]+|uploads\/[^)\s]+)\)/',
        static function (array $m): string {
            $url = $m[2];
            $src = preg_match('~^https?://~', $url) ? $url : '../' . ltrim($url, '/');
            return '<img class="inline-image" src="' . $src . '" alt="' . $m[1] . '" loading="lazy">';
        },
        $s
    );

    // Links: http(s) only, never javascript:.
    $s = preg_replace_callback(
        '/\[([^\]]+)\]\((https?:\/\/[^)\s]+)\)/',
        static fn(array $m): string => '<a href="' . $m[2] . '" rel="noopener noreferrer" target="_blank">' . $m[1] . '</a>',
        $s
    );

    $s = preg_replace('/\*\*([^*]+)\*\*/', '<strong>$1</strong>', $s);
    $s = preg_replace('/(?<!\*)\*([^*\n]+)\*(?!\*)/', '<em>$1</em>', $s);
    $s = preg_replace('/(?<![A-Za-z0-9])_([^_\n]+)_(?![A-Za-z0-9])/', '<em>$1</em>', $s);

    return strtr($s, $codeSpans);
}

function render_content(string $content): string
{
    $lines = preg_split('/\r\n|\r|\n/', $content) ?: [];
    $html = [];
    $paragraph = [];
    $list = null;
    $inCode = false;
    $codeLang = '';
    $codeLines = [];

    $flushParagraph = static function () use (&$paragraph, &$html): void {
        if ($paragraph) {
            $html[] = '<p>' . implode('<br>', array_map('render_inline', $paragraph)) . '</p>';
            $paragraph = [];
        }
    };

    $closeList = static function () use (&$list, &$html): void {
        if ($list !== null) {
            $html[] = "</$list>";
            $list = null;
        }
    };

    $openList = static function (string $type) use (&$list, &$html, $closeList): void {
        if ($list !== $type) {
            $closeList();
            $html[] = "<$type>";
            $list = $type;
        }
    };

    foreach ($lines as $line) {
        if ($inCode) {
            if (preg_match('/^```/', $line)) {
                $html[] = '<pre><code'
                    . ($codeLang !== '' ? ' class="language-' . content_escape($codeLang) . '"' : '')
                    . '>' . content_escape(implode("\n", $codeLines)) . '</code></pre>';
                $inCode = false;
                $codeLang = '';
                $codeLines = [];
            } else {
                $codeLines[] = $line;
            }
            continue;
        }

        if (preg_match('/^```(\w*)/', $line, $m)) {
            $flushParagraph();
            $closeList();
            $inCode = true;
            $codeLang = $m[1];
            $codeLines = [];
            continue;
        }

        if (trim($line) === '') {
            $flushParagraph();
            $closeList();
            continue;
        }

        if (preg_match('/^(#{1,6})\s+(.*)$/', $line, $m)) {
            $flushParagraph();
            $closeList();
            $level = strlen($m[1]);
            $html[] = "<h$level>" . render_inline($m[2]) . "</h$level>";
            continue;
        }

        if (preg_match('/^\s*(---+|\*\*\*+)\s*$/', $line)) {
            $flushParagraph();
            $closeList();
            $html[] = '<hr>';
            continue;
        }

        if (preg_match('/^>\s?(.*)$/', $line, $m)) {
            $flushParagraph();
            $closeList();
            $html[] = '<blockquote>' . render_inline($m[1]) . '</blockquote>';
            continue;
        }

        if (preg_match('/^\s*[-*+]\s+(.*)$/', $line, $m)) {
            $flushParagraph();
            $openList('ul');
            $html[] = '<li>' . render_inline($m[1]) . '</li>';
            continue;
        }

        if (preg_match('/^\s*\d+\.\s+(.*)$/', $line, $m)) {
            $flushParagraph();
            $openList('ol');
            $html[] = '<li>' . render_inline($m[1]) . '</li>';
            continue;
        }

        $paragraph[] = $line;
    }

    if ($inCode) {
        $html[] = '<pre><code>' . content_escape(implode("\n", $codeLines)) . '</code></pre>';
    }
    $flushParagraph();
    $closeList();

    return implode("\n", $html);
}
