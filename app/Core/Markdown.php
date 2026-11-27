<?php

declare(strict_types=1);

/**
 * Markdown parser سبک — بدون وابستگی خارجی
 *
 * پشتیبانی از:
 * - تیترها (# ## ### #### ##### ######)
 * - بولد (**text**) و ایتالیک (*text*)
 * - لینک‌ها [text](url)
 * - لیست‌های مرتب و نامرتب
 * - کد بلاک ```code```
 * - کد inline `code`
 * - نقل‌قول > quote
 * - خط افقی ---
 * - پاراگراف‌ها
 *
 * امن: خروجی HTML ایمن در برابر XSS.
 *
 * @package App\Core
 */

namespace App\Core;

final class Markdown
{
    /**
     * تبدیل متن Markdown به HTML امن.
     */
    public static function toHtml(string $markdown): string
    {
        if ($markdown === '') {
            return '';
        }

        // نرمال‌سازی خطوط جدید
        $text = str_replace(["\r\n", "\r"], "\n", $markdown);
        // نرمال‌سازی خطوط جدید
        $text = preg_replace('/\t/', '    ', $text) ?? $text;

        // 1) استخراج code blocks و ذخیره در placeholder
        $codeBlocks = [];
        $text = preg_replace_callback(
            '/```([a-zA-Z0-9]*)\n(.*?)```/s',
            static function (array $m) use (&$codeBlocks): string {
                $lang = trim($m[1]);
                $code = rtrim($m[2]);
                $placeholder = "@@CODEBLOCK" . count($codeBlocks) . "@@";
                $codeBlocks[$placeholder] = ['lang' => $lang, 'code' => $code];
                // CODEBLOCK باید در خط خودش باشد تا توسط block splitter درست گروه شود
                return "\n\n" . $placeholder . "\n\n";
            },
            $text
        );

        // 2) استخراج inline code
        $inlineCodes = [];
        $text = preg_replace_callback(
            '/`([^`\n]+)`/',
            static function (array $m) use (&$inlineCodes): string {
                $placeholder = "@@INLINE" . count($inlineCodes) . "@@";
                $inlineCodes[$placeholder] = $m[1];
                return $placeholder;
            },
            $text
        );

        // 3) تقسیم به بلوک‌ها (با خط خالی جدا می‌شوند)
        $blocks = preg_split('/\n\s*\n/', $text) ?: [];
        $html = [];

        // ادغام بلوک‌های لیست متوالی از همان نوع
        $mergedBlocks = [];
        $prevListType = null; // 'ul' or 'ol'
        foreach ($blocks as $block) {
            $block = trim($block);
            if ($block === '') {
                $prevListType = null;
                continue;
            }
            $lines = preg_split('/\n/', $block) ?: [];
            $isUl = self::isUnorderedList($lines);
            $isOl = self::isOrderedList($lines);
            $currentType = $isUl ? 'ul' : ($isOl ? 'ol' : null);
            if ($currentType !== null && $currentType === $prevListType) {
                // ادغام با بلوک قبلی
                $lastIdx = count($mergedBlocks) - 1;
                $mergedBlocks[$lastIdx] .= "\n" . $block;
            } else {
                $mergedBlocks[] = $block;
            }
            $prevListType = $currentType;
        }

        foreach ($mergedBlocks as $block) {
            $block = trim($block);
            if ($block === '') {
                continue;
            }

            $lines = preg_split('/\n/', $block) ?: [];

            // Code block placeholder
            if (count($lines) === 1 && preg_match('/^@@CODEBLOCK\d+@@$/', $lines[0])) {
                $codeBlock = $codeBlocks[$lines[0]] ?? null;
                if ($codeBlock !== null) {
                    $langClass = $codeBlock['lang'] !== ''
                        ? ' class="language-' . htmlspecialchars($codeBlock['lang']) . '"'
                        : '';
                    $html[] = '<pre><code' . $langClass . '>'
                        . htmlspecialchars($codeBlock['code'])
                        . '</code></pre>';
                }
                continue;
            }

            // اگر اولین خط تیتر است، آن را پردازش کن
            // و بقیه خطوط را به‌عنوان پاراگراف جدا بفرست
            $firstLine = $lines[0];
            if (preg_match('/^(#{1,6})\s+(.+)$/', $firstLine, $m)) {
                $level = strlen($m[1]);
                $content = self::renderInline($m[2], $inlineCodes);
                $id = self::slugifyHeading($m[2]);
                $html[] = "<h{$level} id=\"{$id}\">{$content}</h{$level}>";
                // اگر خطوط دیگری هست، به‌عنوان پاراگراف بعدی
                if (count($lines) > 1) {
                    $rest = implode("\n", array_slice($lines, 1));
                    $html[] = '<p>' . nl2br(self::renderInline($rest, $inlineCodes)) . '</p>';
                }
                continue;
            }

            // خط افقی
            if (count($lines) === 1 && preg_match('/^(-{3,}|\*{3,}|_{3,})$/', $firstLine)) {
                $html[] = '<hr>';
                continue;
            }

            // نقل‌قول (هر خط با > شروع می‌شود)
            if (self::isQuoteBlock($lines)) {
                $quoteLines = [];
                foreach ($lines as $line) {
                    $quoteLines[] = preg_replace('/^>\s?/', '', $line);
                }
                $quoteContent = self::renderInline(implode(' ', $quoteLines), $inlineCodes);
                $html[] = '<blockquote>' . $quoteContent . '</blockquote>';
                continue;
            }

            // لیست نامرتب
            if (self::isUnorderedList($lines)) {
                $html[] = '<ul>';
                foreach ($lines as $line) {
                    if (preg_match('/^[\-*]\s+(.+)$/', $line, $m)) {
                        $html[] = '<li>' . self::renderInline($m[1], $inlineCodes) . '</li>';
                    }
                }
                $html[] = '</ul>';
                continue;
            }

            // لیست مرتب
            if (self::isOrderedList($lines)) {
                $html[] = '<ol>';
                foreach ($lines as $line) {
                    if (preg_match('/^\d+\.\s+(.+)$/', $line, $m)) {
                        $html[] = '<li>' . self::renderInline($m[1], $inlineCodes) . '</li>';
                    }
                }
                $html[] = '</ol>';
                continue;
            }

            // پاراگراف پیش‌فرض — همه خطوط به‌عنوان یک پاراگراف
            $content = self::renderInline(implode(' ', $lines), $inlineCodes);
            // اگر خطوط متعدد است، <br> اضافه کن
            if (count($lines) > 1) {
                $content = self::renderInline(implode("\n", $lines), $inlineCodes);
                $content = nl2br($content);
            }
            $html[] = '<p>' . $content . '</p>';
        }

        // 4) بازگرداندن inline code placeholders
        $output = implode("\n", $html);
        foreach ($inlineCodes as $placeholder => $code) {
            $output = str_replace(
                $placeholder,
                '<code>' . htmlspecialchars($code) . '</code>',
                $output
            );
        }

        return $output;
    }

    /**
     * رندر inline: بولد، ایتالیک، لینک.
     * ابتدا escape می‌شود سپس markdown اعمال می‌شود.
     */
    private static function renderInline(string $text, array $inlineCodes): string
    {
        // escape ابتدا
        $text = htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

        // لینک‌ها [text](url) — فقط http/https مجاز است
        $text = preg_replace_callback(
            '/\[([^\]]+)\]\((https?:\/\/[^\s)]+)\)/',
            static function (array $m): string {
                $label = $m[1]; // قبلاً escape شده
                $url = $m[2]; // قبلاً escape شده
                return "<a href=\"{$url}\" rel=\"noopener noreferrer\" target=\"_blank\">{$label}</a>";
            },
            $text
        );

        // بولد **text**
        $text = preg_replace('/\*\*([^\*]+)\*\*/', '<strong>$1</strong>', $text) ?? $text;

        // ایتالیک *text* (اما نه بولد)
        $text = preg_replace('/(?<!\*)\*([^\*]+)\*(?!\*)/', '<em>$1</em>', $text) ?? $text;

        return $text;
    }

    /**
     * @param array<int, string> $lines
     */
    private static function isQuoteBlock(array $lines): bool
    {
        if ($lines === []) {
            return false;
        }
        foreach ($lines as $line) {
            if (!str_starts_with($line, '>')) {
                return false;
            }
        }
        return true;
    }

    /**
     * @param array<int, string> $lines
     */
    private static function isUnorderedList(array $lines): bool
    {
        if ($lines === []) {
            return false;
        }
        foreach ($lines as $line) {
            if (!preg_match('/^[\-*]\s+.+/', $line)) {
                return false;
            }
        }
        return true;
    }

    /**
     * @param array<int, string> $lines
     */
    private static function isOrderedList(array $lines): bool
    {
        if ($lines === []) {
            return false;
        }
        foreach ($lines as $line) {
            if (!preg_match('/^\d+\.\s+.+/', $line)) {
                return false;
            }
        }
        return true;
    }

    /**
     * ساخت slug برای heading (برای anchor links در TOC).
     */
    private static function slugifyHeading(string $heading): string
    {
        $slug = strtolower(trim($heading));
        $slug = preg_replace('/[^\w\s\-]/u', '', $slug) ?? $slug;
        $slug = preg_replace('/\s+/', '-', $slug) ?? $slug;
        $slug = preg_replace('/-+/', '-', $slug) ?? $slug;
        $slug = trim($slug, '-');
        return $slug === '' ? 'heading' : $slug;
    }

    /**
     * استخراج همه تیترهای سطح ۲ و ۳ برای ساخت Table of Contents.
     *
     * @return array<int, array{level: int, text: string, id: string}>
     */
    public static function extractHeadings(string $markdown): array
    {
        $headings = [];
        $lines = preg_split('/\n/', $markdown) ?: [];
        foreach ($lines as $line) {
            if (preg_match('/^(#{2,3})\s+(.+)$/', $line, $m)) {
                $level = strlen($m[1]);
                $text = trim($m[2]);
                // حذف markdown formatting از متن
                $text = preg_replace('/\*\*([^\*]+)\*\*/', '$1', $text) ?? $text;
                $text = preg_replace('/\*([^\*]+)\*/', '$1', $text) ?? $text;
                $id = self::slugifyHeading($m[2]);
                $headings[] = ['level' => $level, 'text' => $text, 'id' => $id];
            }
        }
        return $headings;
    }
}
