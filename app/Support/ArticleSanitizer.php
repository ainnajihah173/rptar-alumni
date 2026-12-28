<?php

namespace App\Support;

use Symfony\Component\HtmlSanitizer\HtmlSanitizer;
use Symfony\Component\HtmlSanitizer\HtmlSanitizerAction;
use Symfony\Component\HtmlSanitizer\HtmlSanitizerConfig;
use Symfony\Component\HtmlSanitizer\Visitor\AttributeSanitizer\AttributeSanitizerInterface;

/**
 * Keeps only the formatting the news text editor can produce.
 * A new editor button (links, lists, images) needs its tags allowed here too.
 */
class ArticleSanitizer implements AttributeSanitizerInterface
{
    public static function clean(string $html): string
    {
        $config = (new HtmlSanitizerConfig)
            ->defaultAction(HtmlSanitizerAction::Block) // remove other tags but keep their text
            ->dropElement('script')
            ->dropElement('style')
            ->allowElement('p')
            ->allowElement('br')
            ->allowElement('strong')
            ->allowElement('i')
            ->allowElement('span', ['class', 'style'])
            ->withAttributeSanitizer(new self)
            ->withMaxInputLength(-1); // the default cuts long articles short

        return (new HtmlSanitizer($config))->sanitize($html);
    }

    public function getSupportedElements(): ?array
    {
        return ['span'];
    }

    public function getSupportedAttributes(): ?array
    {
        return ['class', 'style'];
    }

    public function sanitizeAttribute(string $element, string $attribute, string $value, HtmlSanitizerConfig $config): ?string
    {
        if ($attribute === 'class') {
            return preg_match('/^text-(tiny|small|big|huge)$/D', $value) ? $value : null;
        }

        // Colours and font names only: no url(), position or size.
        $safe = preg_grep(
            '/^\s*(color|background-color|font-family)\s*:\s*((rgb|hsl)a?\([\d\s.,%]+\)|[\w\s#,\'"-]+)$/iD',
            explode(';', $value)
        );

        return $safe ? implode(';', $safe) : null;
    }
}
