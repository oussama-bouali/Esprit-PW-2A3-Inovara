<?php
declare(strict_types=1);

/**
 * Moteur de langue et de traduction FR ↔ EN d'AgriGreen.
 * - Persiste la langue en session ($_SESSION['lang']), cookie (agrigreen_lang) et base de données (users.preferred_lang).
 * - Traduit uniquement les nœuds texte HTML visibles et les attributs d'affichage (placeholder, title, aria-label, data-confirm-message, alt).
 * - Ne modifie jamais les valeurs techniques (<option value>, <input value>, CSRF, URLs, <script>, <style>, <code>, icônes Material Symbols).
 */

function currentLang(): string
{
    $lang = $_SESSION['lang'] ?? $_COOKIE['agrigreen_lang'] ?? 'fr';
    return $lang === 'en' ? 'en' : 'fr';
}

function setAppLanguage(string $lang): void
{
    $normalized = $lang === 'en' ? 'en' : 'fr';
    $_SESSION['lang'] = $normalized;
    $_COOKIE['agrigreen_lang'] = $normalized;
    if (!headers_sent()) {
        setcookie('agrigreen_lang', $normalized, [
            'expires' => time() + 31536000,
            'path' => '/',
            'samesite' => 'Lax',
            'secure' => isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
            'httponly' => false,
        ]);
    }
}

function langSwitchUrl(string $lang): string
{
    $target = $lang === 'en' ? 'en' : 'fr';
    $qs = $_SERVER['QUERY_STRING'] ?? '';
    $back = 'index.php' . ($qs !== '' ? '?' . $qs : '?page=accueil');
    return 'index.php?page=langue&lang=' . $target . '&back=' . rawurlencode($back);
}

function renderThemeToggle(string $extraClass = ''): string
{
    $isEn = currentLang() === 'en';
    $cls = trim('ag-theme-toggle ' . $extraClass);
    $label = $isEn ? 'Switch to dark mode' : 'Passer en mode sombre';
    return '<button type="button" class="' . e($cls) . '" data-theme-toggle aria-pressed="false" aria-label="' . e($label) . '" title="' . e($label) . '">'
        . '<svg class="ag-theme-moon" viewBox="0 0 24 24" aria-hidden="true"><path d="M21 12.8A9 9 0 1 1 11.2 3a7 7 0 0 0 9.8 9.8Z"/></svg>'
        . '<svg class="ag-theme-sun" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.93 4.93l1.41 1.41M17.66 17.66l1.41 1.41M2 12h2M20 12h2M6.34 17.66l-1.41 1.41M19.07 4.93l-1.41 1.41"/></svg>'
        . '</button>';
}

function renderLangPill(string $extraClass = ''): string
{
    $cur = currentLang();
    $cls = trim('lang-pill ' . $extraClass);
    return '<div class="ag-nav-tools">'
        . '<div class="' . e($cls) . '" role="group" aria-label="Language">'
        . '<a href="' . e(langSwitchUrl('fr')) . '" class="' . ($cur === 'fr' ? 'is-active' : '') . '" hreflang="fr" title="Français">FR</a>'
        . '<a href="' . e(langSwitchUrl('en')) . '" class="' . ($cur === 'en' ? 'is-active' : '') . '" hreflang="en" title="English">EN</a>'
        . '</div>'
        . renderThemeToggle()
        . '</div>';
}

function ag_en_bundle(): array
{
    static $bundle = null;
    if ($bundle === null) {
        $raw = require __DIR__ . '/Translations/en.php';
        $exact = [];
        foreach (($raw['exact'] ?? []) as $fr => $en) {
            $exact[ag_normalize_key((string) $fr)] = (string) $en;
        }
        $bundle = [
            'exact' => $exact,
            'patterns' => $raw['patterns'] ?? [],
        ];
    }
    return $bundle;
}

function ag_normalize_key(string $text): string
{
    $text = str_replace(["\u{2019}", "\u{2018}", "\u{00A0}"], ["'", "'", ' '], $text);
    return trim((string) preg_replace('/\s+/u', ' ', $text));
}

function ag_translate_text(string $text): string
{
    if (trim($text) === '') {
        return $text;
    }
    preg_match('/^(\s*)(.*?)(\s*)$/su', $text, $ws);
    $lead = $ws[1] ?? '';
    $core = $ws[2] ?? $text;
    $trail = $ws[3] ?? '';

    $translated = ag_translate_core($core);
    return $lead . $translated . $trail;
}

function ag_translate_core(string $core): string
{
    $bundle = ag_en_bundle();
    $exact = $bundle['exact'];
    $key = ag_normalize_key($core);

    if ($key === '') {
        return $core;
    }
    if (isset($exact[$key])) {
        return $exact[$key];
    }

    // Trailing punctuation preservation (e.g. "Localisation :" or "Articles publiés :")
    if (preg_match('/^(.+?)(\s*[:：?!…])$/u', $key, $pm)) {
        $base = trim($pm[1]);
        if (isset($exact[$base])) {
            $punct = trim($pm[2]);
            return $exact[$base] . ($punct === ':' ? ':' : $punct);
        }
    }

    // Trailing count pattern: "Mes enregistrements (4)" / "Cultures (2)"
    if (preg_match('/^(.+?)\s*\((\d+)\)$/u', $key, $cm)) {
        $base = trim($cm[1]);
        if (isset($exact[$base])) {
            return $exact[$base] . ' (' . $cm[2] . ')';
        }
    }

    // Composite separators (breadcrumbs, titles, metadata pills)
    foreach ([' › ', ' · ', ' | ', ' — ', ' • '] as $sep) {
        if (str_contains($key, $sep)) {
            $parts = explode($sep, $key);
            $changed = false;
            $out = [];
            foreach ($parts as $part) {
                $tPart = ag_translate_core($part);
                if ($tPart !== ag_normalize_key($part)) {
                    $changed = true;
                }
                $out[] = $tPart;
            }
            if ($changed) {
                return implode($sep, $out);
            }
        }
    }

    // Dynamic regex templates (counts, dates, alerts, error messages)
    $result = $key;
    foreach ($bundle['patterns'] as $pattern => $replacement) {
        $next = preg_replace($pattern, $replacement, $result);
        if (is_string($next) && $next !== $result) {
            $result = $next;
        }
    }
    if ($result !== $key) {
        return $result;
    }

    // Check if stripping trailing open parenthesis (e.g. "Utilisateurs enregistrés (" before a <span>)
    if (str_ends_with($key, ' (')) {
        $base = substr($key, 0, -2);
        if (isset($exact[$base])) {
            return $exact[$base] . ' (';
        }
    }

    return $core;
}

function ag_translate_tag_attributes(string $tag): string
{
    return (string) preg_replace_callback(
        '/\b(placeholder|title|aria-label|data-confirm-message|alt)=(["\'])([^"\']*)\2/iu',
        static function (array $m): string {
            $attr = $m[1];
            $quote = $m[2];
            $val = html_entity_decode($m[3], ENT_QUOTES, 'UTF-8');
            if ($val === '' || !preg_match('/[A-Za-zÀ-ÿ]{2,}/u', $val)) {
                return $m[0];
            }
            $translated = ag_translate_text($val);
            $encoded = htmlspecialchars($translated, ENT_QUOTES, 'UTF-8');
            return $attr . '=' . $quote . $encoded . $quote;
        },
        $tag
    );
}

function ag_translate_html(string $html): string
{
    $html = (string) preg_replace('/<html\b([^>]*)\blang=["\']fr["\']/i', '<html$1lang="en"', $html, 1);

    $tokens = preg_split(
        '/(<script\b[^>]*>.*?<\/script>|<style\b[^>]*>.*?<\/style>|<code\b[^>]*>.*?<\/code>|<[^>]+>)/is',
        $html,
        -1,
        PREG_SPLIT_DELIM_CAPTURE
    );
    if (!is_array($tokens)) {
        return $html;
    }

    $skipIconDepth = 0;
    $out = [];
    foreach ($tokens as $tok) {
        if ($tok === '') {
            continue;
        }
        if ($tok[0] === '<') {
            $lower = strtolower(substr($tok, 0, 12));
            if (str_starts_with($lower, '<script') || str_starts_with($lower, '<style') || str_starts_with($lower, '<code')) {
                $out[] = $tok;
                continue;
            }
            // Protect Material Symbols icon ligatures (e.g. water_drop, grid_view, eco)
            if (preg_match('/^<span\b[^>]*material-symbols-outlined/i', $tok)) {
                $skipIconDepth++;
                $out[] = $tok;
                continue;
            }
            if ($skipIconDepth > 0 && preg_match('/^<\/span\s*>/i', $tok)) {
                $skipIconDepth--;
                $out[] = $tok;
                continue;
            }
            $out[] = ag_translate_tag_attributes($tok);
            continue;
        }

        if ($skipIconDepth > 0) {
            $out[] = $tok;
            continue;
        }

        if (!preg_match('/[A-Za-zÀ-ÿ]/u', $tok)) {
            $out[] = $tok;
            continue;
        }

        $decoded = html_entity_decode($tok, ENT_QUOTES, 'UTF-8');
        $translated = ag_translate_text($decoded);
        $out[] = $translated === $decoded
            ? $tok
            : htmlspecialchars($translated, ENT_NOQUOTES, 'UTF-8');
    }

    return implode('', $out);
}

function ag_translate_output_buffer(string $buffer): string
{
    if ($buffer === '' || currentLang() !== 'en') {
        return $buffer;
    }
    // Only translate HTML documents; leave binary/JSON/CSV/XML untouched
    $sample = ltrim(substr($buffer, 0, 256));
    if (!preg_match('/^(?:<!doctype\s+html|<html\b)/i', $sample)) {
        return $buffer;
    }
    return ag_translate_html($buffer);
}

/**
 * Loads the English ecological guide translation catalog (articles #1–#17 + categories).
 */
function ag_articles_en_catalog(): array
{
    static $catalog = null;
    if ($catalog === null) {
        $raw = require __DIR__ . '/Translations/articles_en.php';
        $articles = [];
        foreach (($raw['articles'] ?? []) as $frTitle => $tr) {
            $articles[ag_normalize_key((string) $frTitle)] = $tr;
        }
        $categories = [];
        foreach (($raw['categories'] ?? []) as $frCat => $enCat) {
            $categories[ag_normalize_key((string) $frCat)] = (string) $enCat;
        }
        $catalog = [
            'articles' => $articles,
            'categories' => $categories,
        ];
    }
    return $catalog;
}

function ag_localize_article_category(string $name): string
{
    if (currentLang() !== 'en' || trim($name) === '') {
        return $name;
    }
    $cats = ag_articles_en_catalog()['categories'];
    $key = ag_normalize_key($name);
    return $cats[$key] ?? $name;
}

function ag_localize_article(array $article): array
{
    if (currentLang() !== 'en') {
        return $article;
    }
    $catalog = ag_articles_en_catalog();
    $titleKey = ag_normalize_key((string) ($article['titre'] ?? ''));
    if ($titleKey !== '' && isset($catalog['articles'][$titleKey])) {
        $tr = $catalog['articles'][$titleKey];
        if (!empty($tr['titre'])) {
            $article['titre'] = $tr['titre'];
        }
        if (!empty($tr['contenu'])) {
            $article['contenu'] = $tr['contenu'];
        }
    }
    if (!empty($article['categorie'])) {
        $article['categorie'] = ag_localize_article_category((string) $article['categorie']);
    }
    if (!empty($article['categorie_nom'])) {
        $article['categorie_nom'] = ag_localize_article_category((string) $article['categorie_nom']);
    }
    return $article;
}

function ag_localize_articles(array $articles): array
{
    if (currentLang() !== 'en') {
        return $articles;
    }
    return array_map('ag_localize_article', $articles);
}
