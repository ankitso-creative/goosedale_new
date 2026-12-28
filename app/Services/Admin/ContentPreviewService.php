<?php

namespace App\Services\Admin;

class ContentPreviewService
{
    public function document(string $content): string
    {
        $previous = libxml_use_internal_errors(true);
        try {
            $document = new \DOMDocument;
            $document->loadHTML('<!doctype html><html><head><meta charset="utf-8"></head><body>'.$content.'</body></html>', LIBXML_NONET);
            $body = $document->getElementsByTagName('body')->item(0);
            $html = '';
            foreach ($body?->childNodes ?? [] as $node) {
                $html .= $this->renderNode($node);
            }
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previous);
        }

        return '<!doctype html><html lang="en"><head><meta charset="utf-8"><meta http-equiv="Content-Security-Policy" content="default-src &#39;none&#39;; style-src &#39;unsafe-inline&#39;; base-uri &#39;none&#39;; form-action &#39;none&#39;"><style>body{font-family:sans-serif;color:#1a1a1f;padding:16px;overflow-wrap:anywhere}table{border-collapse:collapse;max-width:100%}td,th{border:1px solid #aaa;padding:6px}h1,h2,h3{color:#702652}</style></head><body>'.$html.'</body></html>';
    }

    private function renderNode(\DOMNode $node): string
    {
        if ($node instanceof \DOMText) {
            return htmlspecialchars($node->textContent, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        }
        if (! $node instanceof \DOMElement) {
            return '';
        }
        $tag = strtolower($node->tagName);
        if (in_array($tag, ['script', 'style', 'template', 'iframe', 'object', 'embed', 'form', 'input', 'button', 'textarea', 'select', 'meta', 'link', 'base', 'svg', 'math'], true)) {
            return '';
        }
        $children = '';
        foreach ($node->childNodes as $child) {
            $children .= $this->renderNode($child);
        }
        if (! in_array($tag, ['p', 'div', 'span', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'strong', 'b', 'em', 'i', 'u', 's', 'br', 'hr', 'ul', 'ol', 'li', 'blockquote', 'pre', 'code', 'table', 'thead', 'tbody', 'tfoot', 'tr', 'th', 'td', 'caption'], true)) {
            return $children;
        }
        $attributes = '';
        if (in_array($tag, ['th', 'td'], true)) {
            foreach (['colspan', 'rowspan'] as $attribute) {
                $value = $node->getAttribute($attribute);
                if (ctype_digit($value) && (int) $value >= 1 && (int) $value <= 100) {
                    $attributes .= ' '.$attribute.'="'.(int) $value.'"';
                }
            }
        }

        return '<'.$tag.$attributes.'>'.(in_array($tag, ['br', 'hr'], true) ? '' : $children.'</'.$tag.'>');
    }
}
