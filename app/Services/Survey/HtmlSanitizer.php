<?php

namespace App\Services\Survey;

/**
 * Descrição do formulário: só negrito, itálico, parágrafo, quebra e link http(s).
 */
class HtmlSanitizer
{
    public function clean(?string $html): ?string
    {
        if ($html === null) {
            return null;
        }

        $html = trim($html);
        if ($html === '') {
            return null;
        }

        $clean = strip_tags($html, '<p><br><strong><em><a>');
        $clean = preg_replace('/<(p|br|strong|em)\b[^>]*>/i', '<$1>', $clean);
        $clean = preg_replace_callback('/<a\b([^>]*)>/i', function (array $match) {
            if (preg_match('/href\s*=\s*([\'"])(https?:\/\/[^\'"]+)\1/i', $match[1], $href)) {
                $url = htmlspecialchars($href[2], ENT_QUOTES, 'UTF-8');

                return '<a href="' . $url . '" rel="noopener noreferrer">';
            }

            return '<a>';
        }, $clean);

        $clean = trim($clean);

        return $clean === '' ? null : $clean;
    }

    public function toHtml(?string $stored): string
    {
        if ($stored === null || $stored === '') {
            return '';
        }

        if ($stored === strip_tags($stored)) {
            return nl2br(e($stored));
        }

        return $this->clean($stored) ?? '';
    }
}
