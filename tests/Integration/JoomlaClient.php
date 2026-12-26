<?php

namespace Dinkycal\Tests\Integration;

/**
 * A small HTTP client for a Joomla instance: keeps the session cookie, follows redirects, logs in to the backend and
 * knows how to fill in and send one of Joomla's forms (read its fields, override some, post it with the CSRF token).
 */
final class JoomlaClient
{
    private string $cookieFile;

    public function __construct(private readonly string $baseUrl)
    {
        $this->cookieFile = tempnam(sys_get_temp_dir(), 'dinkycal-it-') ?: sys_get_temp_dir() . '/dinkycal-it-' . bin2hex(random_bytes(4));
    }

    public function __destruct()
    {
        @unlink($this->cookieFile);
    }

    public function url(string $path): string
    {
        return str_starts_with($path, 'http') ? $path : rtrim($this->baseUrl, '/') . '/' . ltrim($path, '/');
    }

    public function get(string $path): Response
    {
        return $this->request($this->url($path), null);
    }

    /**
     * @param list<array{0: string, 1: string}>|array<string, mixed> $fields name/value pairs (a list of pairs keeps repeated names)
     * @param array<string, array{name: string, type: string, content: string}> $files file fields of a multipart upload
     */
    public function post(string $path, array $fields, array $files = []): Response
    {
        $pairs = array_is_list($fields) && ($fields === [] || is_array($fields[0])) ? $fields : self::pairs($fields);

        if ($files === []) {
            return $this->request($this->url($path), self::encode($pairs));
        }

        $body = [];

        foreach ($pairs as [$name, $value]) {
            $body[$name] = $value;
        }

        foreach ($files as $name => $file) {
            $temp = tempnam(sys_get_temp_dir(), 'dinkycal-upload-') ?: '';
            file_put_contents($temp, $file['content']);
            $body[$name] = new \CURLFile($temp, $file['type'], $file['name']);
        }

        try {
            return $this->request($this->url($path), $body);
        } finally {
            foreach ($body as $value) {
                if ($value instanceof \CURLFile) {
                    @unlink($value->getFilename());
                }
            }
        }
    }

    /** Posts a JSON body, as Joomla's own scripts do for some endpoints. */
    public function postJson(string $path, array $data): Response
    {
        return $this->request($this->url($path), (string) json_encode($data), ['Content-Type: application/json']);
    }

    /** Logs in to the administrator; returns the response of the login. */
    public function loginAsAdmin(string $username, string $password): Response
    {
        $page = $this->get('administrator/');
        $token = $page->token();

        if ($token === null) {
            throw new \RuntimeException('The login page of the backend has no form token: ' . $page->status);
        }

        $response = $this->post('administrator/index.php', [
            'username' => $username,
            'passwd'   => $password,
            'option'   => 'com_login',
            'task'     => 'login',
            $token     => '1',
        ]);

        if (!str_contains($response->body, 'com_cpanel') && !str_contains($response->body, 'Toggle Menu')) {
            throw new \RuntimeException('Login to the backend failed (status ' . $response->status . ')');
        }

        return $response;
    }

    /**
     * Opens a form page, keeps what the form holds, overrides some fields and posts it - what the browser does on "Save".
     *
     * @param array<string, string|list<string>> $overrides field name (as in the HTML, e.g. "jform[title]" or "jform[tag_ids][]") => value(s)
     * @param array<string, string> $extra added as they are (task, ...)
     */
    public function submitForm(string $pageUrl, string $formId, string $postUrl, array $overrides, array $extra): Response
    {
        $page = $this->get($pageUrl);
        $pairs = $page->formFields($formId);
        $token = $page->token();

        foreach (array_keys($overrides) as $name) {
            $pairs = array_values(array_filter($pairs, static fn (array $p): bool => $p[0] !== $name));
        }

        foreach ($overrides as $name => $value) {
            foreach ((array) $value as $one) {
                $pairs[] = [$name, (string) $one];
            }
        }

        foreach ($extra as $name => $value) {
            $pairs = array_values(array_filter($pairs, static fn (array $p): bool => $p[0] !== $name));
            $pairs[] = [$name, $value];
        }

        if ($token !== null) {
            $pairs[] = [$token, '1'];
        }

        return $this->post($postUrl, $pairs);
    }

    /**
     * @param array<string, mixed> $fields
     *
     * @return list<array{0: string, 1: string}>
     */
    public static function pairs(array $fields): array
    {
        $pairs = [];

        foreach ($fields as $name => $value) {
            foreach ((array) $value as $one) {
                $pairs[] = [(string) $name, (string) $one];
            }
        }

        return $pairs;
    }

    /** @param list<array{0: string, 1: string}> $pairs */
    private static function encode(array $pairs): string
    {
        return implode('&', array_map(static fn (array $p): string => rawurlencode($p[0]) . '=' . rawurlencode($p[1]), $pairs));
    }

    private function request(string $url, string|array|null $body, array $headers = []): Response
    {
        $curl = curl_init($url);

        curl_setopt_array($curl, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_MAXREDIRS      => 8,
            CURLOPT_COOKIEFILE     => $this->cookieFile,
            CURLOPT_COOKIEJAR      => $this->cookieFile,
            CURLOPT_TIMEOUT        => 120,
            CURLOPT_USERAGENT      => 'DinkyCal-IntegrationTest',
            CURLOPT_HTTPHEADER     => $headers,
        ]);

        if ($body !== null) {
            curl_setopt($curl, CURLOPT_POST, true);
            curl_setopt($curl, CURLOPT_POSTFIELDS, $body);
        }

        $content = curl_exec($curl);

        if ($content === false) {
            $error = curl_error($curl);

            throw new \RuntimeException('Request to ' . $url . ' failed: ' . $error);
        }

        return new Response((int) curl_getinfo($curl, CURLINFO_RESPONSE_CODE), (string) curl_getinfo($curl, CURLINFO_EFFECTIVE_URL), (string) $content);
    }
}
