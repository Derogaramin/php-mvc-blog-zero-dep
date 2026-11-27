<?php

declare(strict_types=1);

/**
 * Controller RSS Feed و Sitemap — تولید XML
 *
 * @package App\Controllers
 */

namespace App\Controllers;

use App\Core\Config;
use App\Helpers\Helper;
use App\Models\Category;
use App\Models\Post;

final class FeedController extends Controller
{
    /**
     * GET /rss.xml — RSS feed همه پست‌های منتشرشده.
     *
     * @param array<string, mixed> $ctx
     */
    public function rss(array $ctx): void
    {
        $posts = Post::latest(50, 0);
        $appUrl = Config::get('APP_URL', 'http://localhost:8000');
        $appName = Config::get('APP_NAME', 'وبلاگ');
        $lastBuild = date('r');

        $xml = "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n";
        $xml .= "<rss version=\"2.0\" xmlns:atom=\"http://www.w3.org/2005/Atom\">\n";
        $xml .= "  <channel>\n";
        $xml .= "    <title>" . $this->xmlEscape($appName) . "</title>\n";
        $xml .= "    <link>" . $this->xmlEscape($appUrl) . "</link>\n";
        $xml .= "    <description>آخرین پست‌های " . $this->xmlEscape($appName) . "</description>\n";
        $xml .= "    <language>fa-ir</language>\n";
        $xml .= "    <lastBuildDate>" . $lastBuild . "</lastBuildDate>\n";
        $xml .= "    <atom:link href=\"" . $this->xmlEscape($appUrl . '/rss.xml') . "\" rel=\"self\" type=\"application/rss+xml\" />\n";

        foreach ($posts as $post) {
            $postUrl = $appUrl . '/post/' . rawurlencode((string) $post['slug']);
            $pubDate = date('r', strtotime((string) ($post['published_at'] ?? $post['created_at'])));
            $description = $post['excerpt'] !== null && $post['excerpt'] !== ''
                ? (string) $post['excerpt']
                : Helper::summary((string) $post['content'], 300);

            $xml .= "    <item>\n";
            $xml .= "      <title>" . $this->xmlEscape((string) $post['title']) . "</title>\n";
            $xml .= "      <link>" . $this->xmlEscape($postUrl) . "</link>\n";
            $xml .= "      <guid isPermaLink=\"true\">" . $this->xmlEscape($postUrl) . "</guid>\n";
            $xml .= "      <description>" . $this->xmlEscape($description) . "</description>\n";
            $xml .= "      <pubDate>" . $pubDate . "</pubDate>\n";
            if (!empty($post['author_name'])) {
                $xml .= "      <author>" . $this->xmlEscape((string) $post['author_name']) . "</author>\n";
            }
            if (!empty($post['category_name'])) {
                $xml .= "      <category>" . $this->xmlEscape((string) $post['category_name']) . "</category>\n";
            }
            $xml .= "    </item>\n";
        }

        $xml .= "  </channel>\n</rss>";

        header('Content-Type: application/rss+xml; charset=utf-8');
        header('Cache-Control: public, max-age=3600');
        echo $xml;
        exit;
    }

    /**
     * GET /sitemap.xml — sitemap برای موتورهای جستجو.
     *
     * @param array<string, mixed> $ctx
     */
    public function sitemap(array $ctx): void
    {
        $appUrl = Config::get('APP_URL', 'http://localhost:8000');
        $posts = Post::latest(1000, 0);
        $categories = Category::allWithCounts();

        $xml = "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n";
        $xml .= "<urlset xmlns=\"http://www.sitemaps.org/schemas/sitemap/0.9\">\n";

        // صفحه اصلی
        $xml .= "  <url>\n";
        $xml .= "    <loc>" . $this->xmlEscape($appUrl) . "/</loc>\n";
        $xml .= "    <changefreq>daily</changefreq>\n";
        $xml .= "    <priority>1.0</priority>\n";
        $xml .= "  </url>\n";

        // صفحات ایستا
        $staticPages = ['/posts', '/about'];
        foreach ($staticPages as $page) {
            $xml .= "  <url>\n";
            $xml .= "    <loc>" . $this->xmlEscape($appUrl . $page) . "</loc>\n";
            $xml .= "    <changefreq>weekly</changefreq>\n";
            $xml .= "    <priority>0.7</priority>\n";
            $xml .= "  </url>\n";
        }

        // پست‌ها
        foreach ($posts as $post) {
            $xml .= "  <url>\n";
            $xml .= "    <loc>" . $this->xmlEscape($appUrl . '/post/' . rawurlencode((string) $post['slug'])) . "</loc>\n";
            if (!empty($post['published_at'])) {
                $lastmod = date('Y-m-d', strtotime((string) $post['published_at']));
                $xml .= "    <lastmod>" . $lastmod . "</lastmod>\n";
            }
            $xml .= "    <changefreq>monthly</changefreq>\n";
            $xml .= "    <priority>0.8</priority>\n";
            $xml .= "  </url>\n";
        }

        // دسته‌ها
        foreach ($categories as $cat) {
            if ((int) $cat['posts_count'] > 0) {
                $xml .= "  <url>\n";
                $xml .= "    <loc>" . $this->xmlEscape($appUrl . '/category/' . rawurlencode((string) $cat['slug'])) . "</loc>\n";
                $xml .= "    <changefreq>weekly</changefreq>\n";
                $xml .= "    <priority>0.6</priority>\n";
                $xml .= "  </url>\n";
            }
        }

        $xml .= "</urlset>";

        header('Content-Type: application/xml; charset=utf-8');
        header('Cache-Control: public, max-age=3600');
        echo $xml;
        exit;
    }

    /**
     * GET /robots.txt — دسترسی موتورهای جستجو.
     *
     * @param array<string, mixed> $ctx
     */
    public function robots(array $ctx): void
    {
        $appUrl = Config::get('APP_URL', 'http://localhost:8000');
        $text = "User-agent: *\n";
        $text .= "Allow: /\n";
        $text .= "Disallow: /admin\n";
        $text .= "Disallow: /profile\n";
        $text .= "Disallow: /login\n";
        $text .= "Disallow: /register\n";
        $text .= "\nSitemap: " . $appUrl . "/sitemap.xml\n";

        header('Content-Type: text/plain; charset=utf-8');
        echo $text;
        exit;
    }

    private function xmlEscape(string $value): string
    {
        return htmlspecialchars($value, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }
}
