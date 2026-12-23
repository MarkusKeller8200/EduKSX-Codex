<?php

namespace App\Nachfuehrung;

use Dom\Element;
use Dom\HTMLDocument;
use Dom\Node;
use Dom\Text;

/**
 * Amtliche HTML-Fassung von Fedlex → Markdown im Format der vorhandenen Textfassungen: «## Abschnitt», «### Art. n Titel»,
 * Absätze mit hochgestellter Nummer, Aufzählungen «- a. …», Fussnoten «[^n]». Gleiche Regeln wie tools/fedlex.py im
 * Prototyp, damit der Vergleich mit älteren Fassungen nur echte Änderungen zeigt.
 */
final class FedlexText
{
    private const RAISED = ['0' => '⁰', '1' => '¹', '2' => '²', '3' => '³', '4' => '⁴', '5' => '⁵', '6' => '⁶', '7' => '⁷', '8' => '⁸', '9' => '⁹'];

    /** @var list<string> */
    private array $lines = [];

    private function __construct(private readonly HTMLDocument $document) {}

    /** @return array{markdown: string, absaetze: int, fussnoten: int, artikel: int}|null null = keine Artikel gefunden, also nicht das erwartete Format */
    public static function markdown(string $html): ?array
    {
        return new self(HTMLDocument::createFromString($html, LIBXML_NOERROR, 'UTF-8'))->convert();
    }

    /** @return array{markdown: string, absaetze: int, fussnoten: int, artikel: int}|null */
    private function convert(): ?array
    {
        $title = $this->document->querySelector('h1');
        $this->add('# '.($title === null ? '' : self::clean(self::joined($title))));
        $preamble = $this->document->getElementById('preamble');
        if ($preamble !== null) {
            $this->add(self::clean($this->inline($preamble)));
        }
        $previous = null;
        foreach ($this->document->querySelectorAll('h1, h2, h3, h4, h5, article') as $element) {
            $before = $previous;
            $previous = in_array($element->localName, ['h1', 'h2', 'article'], true) ? $element : $previous;
            if ($element === $title || $element->parentElement?->closest('article, #preamble') !== null) {
                continue;
            }
            if ($element->localName === 'article') {
                $this->article($element);
            } elseif ($element->closest('div.footnotes') === null && ($text = self::clean($this->inline($element))) !== '') {
                // Der Kurztitel steht als h2 direkt unter dem Titel
                $this->add($element->localName === 'h2' && $before === $title ? $text : "## {$text}");
            }
        }
        $notes = $this->notes();
        $articles = count(array_filter($this->lines, fn (string $l): bool => str_starts_with($l, '### ')));
        if ($articles === 0) {
            return null;
        }

        return [
            'markdown' => rtrim(implode("\n", $this->lines))."\n".($notes === [] ? '' : "\n---\n\n".implode("\n", $notes)."\n"),
            'absaetze' => count(array_filter($this->lines, fn (string $l): bool => preg_match('/^[¹²³⁴⁵⁶⁷⁸⁹]/u', $l) === 1)), 'fussnoten' => count($notes), 'artikel' => $articles,
        ];
    }

    private function article(Element $article): void
    {
        $head = $article->querySelector('h4, h5, h6');
        $this->add('### '.($head === null ? $article->id : self::clean($this->inline($head))));
        foreach (($article->querySelector('div.collapseable') ?? $article)->children as $child) {
            if ($child === $head || $child->matches('div.footnotes')) {
                continue;
            }
            if ($child->localName === 'dl') {
                $this->list($child);
            } elseif ($child->localName === 'table') {
                foreach ($child->querySelectorAll('tr') as $row) {
                    $this->lines[] = '| '.implode(' | ', array_map(fn (Element $cell): string => self::clean($this->inline($cell)), iterator_to_array($row->querySelectorAll('td, th')))).' |';
                }
                $this->lines[] = '';
            } elseif (in_array($child->localName, ['p', 'div', 'blockquote'], true)) {
                $this->paragraph($child);
            }
        }
    }

    private function paragraph(Element $element): void
    {
        if ($element->querySelector('dl') === null) {
            $this->text(self::clean($this->inline($element)));

            return;
        }
        foreach ($element->childNodes as $child) {
            if ($child instanceof Element && $child->localName === 'dl') {
                $this->list($child);
            } elseif ($child instanceof Element || $child instanceof Text) {
                $this->text(self::clean($child instanceof Element ? $this->inline($child) : (string) $child->textContent));
            }
        }
    }

    private function list(Element $list): void
    {
        foreach ($list->children as $term) {
            if ($term->localName !== 'dt') {
                continue;
            }
            $next = $term->nextElementSibling;
            while ($next !== null && $next->localName !== 'dd') {
                $next = $next->nextElementSibling;
            }
            $this->add(rtrim('- '.self::clean($this->inline($term)).' '.($next === null ? '' : self::clean($this->inline($next)))));
        }
    }

    /** @return list<string> */
    private function notes(): array
    {
        $out = [];
        foreach ($this->document->querySelectorAll('div.footnotes p[id^=fn-]') as $note) {
            $link = $note->querySelector('a');
            $number = $link === null ? $note->id : trim((string) $link->textContent);
            $link?->closest('sup')?->remove();
            $out[] = "[^{$number}]: ".self::clean($this->inline($note));
        }

        return $out;
    }

    /** Text eines Elements; Verweise auf Fussnoten als [^n], hochgestellte Zahlen als ¹²³ */
    private function inline(Element $element): string
    {
        $out = '';
        foreach ($element->childNodes as $child) {
            if ($child instanceof Text) {
                $out .= $child->textContent;
            }
            if (! $child instanceof Element || $child->matches('div.footnotes')) {
                continue;
            }
            $out .= match (true) {
                $child->localName === 'sup' => self::raised($child),
                // auch ohne <sup>: so liest der Parser einen Verweis innerhalb eines Links
                $child->matches('a[href^="#fn-"]') => '[^'.trim((string) $child->textContent).']',
                $child->localName === 'br' => ' ',
                in_array($child->localName, ['p', 'div'], true) => " {$this->inline($child)} ",
                default => $this->inline($child),
            };
        }

        return $out;
    }

    private static function raised(Element $element): string
    {
        $note = $element->querySelector('a[href^="#fn-"]');
        if ($note !== null) {
            return '[^'.trim((string) $note->textContent).']';
        }
        $text = mb_trim((string) $element->textContent);   // auch geschütztes Leerzeichen

        return ctype_digit($text) ? strtr($text, self::RAISED) : $text;
    }

    private static function joined(Node $node): string
    {
        return implode(' ', array_map(fn (Node $n): string => $n instanceof Text ? (string) $n->textContent : self::joined($n), iterator_to_array($node->childNodes)));
    }

    private static function clean(string $text): string
    {
        $text = (string) preg_replace(['/\s+/u', '/\s+([,.;:)])/u'], [' ', '$1'], $text);
        $text = trim($text);

        return preg_match('/^[¹²³⁴⁵⁶⁷⁸⁹⁰]/u', $text) === 1 ? (string) preg_replace('/(?<=[¹²³⁴⁵⁶⁷⁸⁹⁰])\s*(?=\S)/u', ' ', $text, 1) : $text;
    }

    private function text(string $text): void
    {
        if ($text !== '') {
            $this->add($text);
        }
    }

    private function add(string $line): void
    {
        array_push($this->lines, $line, '');
    }
}
