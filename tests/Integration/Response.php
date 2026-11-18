<?php

namespace Dinkycal\Tests\Integration;

/** An HTTP response with the helpers the tests need to read a Joomla page. */
final class Response
{
    public function __construct(
        public readonly int $status,
        public readonly string $url,
        public readonly string $body
    ) {
    }

    /** The CSRF token of the page (the name of the hidden field that has the value 1), or null. */
    public function token(): ?string
    {
        return preg_match('/name="([0-9a-f]{32})" value="1"/', $this->body, $m) ? $m[1] : null;
    }

    /** PHP warnings, deprecations and fatal errors printed into the page (display_errors is on in the test instance). */
    public function phpErrors(): array
    {
        preg_match_all('/(?:<b>)?(?:Warning|Deprecated|Notice|Fatal error|Parse error)(?:<\/b>)?:\s[^<]{0,200}/', $this->body, $m);

        return $m[0];
    }

    /**
     * The messages Joomla shows after a request ("Item saved.", "Save failed ..."), by type (success, danger, warning, info, notice).
     *
     * @return array<string, list<string>>
     */
    public function messages(): array
    {
        if (!preg_match('/"joomla\.messages":(\[.*?\]),"system\./s', $this->body, $m)) {
            return [];
        }

        $found = [];

        foreach (json_decode($m[1], true) ?: [] as $group) {
            foreach ($group as $type => $texts) {
                foreach ($texts as $text) {
                    $found[$type][] = html_entity_decode((string) $text);
                }
            }
        }

        return $found;
    }

    public function hasMessage(string $type, string $needle): bool
    {
        foreach ($this->messages()[$type] ?? [] as $text) {
            if (str_contains($text, $needle)) {
                return true;
            }
        }

        return false;
    }

    /** The visible text of the page: tags, scripts and styles removed, whitespace collapsed. */
    public function text(): string
    {
        $text = (string) preg_replace('#<(script|style)\b.*?</\1>#is', ' ', $this->body);

        return trim((string) preg_replace('/\s+/', ' ', html_entity_decode(strip_tags($text))));
    }

    /**
     * The fields of a form as the browser would send them: text inputs, hidden inputs, checked boxes and radios,
     * selected options of selects and the text of textareas.
     *
     * @return list<array{0: string, 1: string}>
     */
    public function formFields(string $formId): array
    {
        $document = new \DOMDocument();

        libxml_use_internal_errors(true);
        $document->loadHTML('<?xml encoding="UTF-8">' . $this->body);
        libxml_clear_errors();

        $xpath = new \DOMXPath($document);
        $form = $xpath->query('//form[@id="' . $formId . '"]')->item(0);

        if ($form === null) {
            throw new \RuntimeException('No form with the id ' . $formId . ' on ' . $this->url . ' (status ' . $this->status . ')');
        }

        $pairs = [];

        /** @var \DOMElement $field */
        foreach ($xpath->query('.//input|.//select|.//textarea', $form) as $field) {
            $name = $field->getAttribute('name');

            if ($name === '' || $field->hasAttribute('disabled')) {
                continue;
            }

            switch ($field->nodeName) {
                case 'input':
                    $type = strtolower($field->getAttribute('type'));

                    if (\in_array($type, ['submit', 'button', 'image', 'file', 'reset'], true)) {
                        break;
                    }

                    if (\in_array($type, ['checkbox', 'radio'], true) && !$field->hasAttribute('checked')) {
                        break;
                    }

                    $pairs[] = [$name, $field->getAttribute('value')];

                    break;

                case 'textarea':
                    $pairs[] = [$name, $field->textContent];

                    break;

                case 'select':
                    $selected = false;

                    /** @var \DOMElement $option */
                    foreach ($xpath->query('.//option', $field) as $option) {
                        if ($option->hasAttribute('selected')) {
                            $pairs[] = [$name, $option->hasAttribute('value') ? $option->getAttribute('value') : $option->textContent];
                            $selected = true;
                        }
                    }

                    if (!$selected && !$field->hasAttribute('multiple')) {
                        $first = $xpath->query('.//option', $field)->item(0);

                        if ($first instanceof \DOMElement) {
                            $pairs[] = [$name, $first->hasAttribute('value') ? $first->getAttribute('value') : $first->textContent];
                        }
                    }

                    break;
            }
        }

        return $pairs;
    }
}
