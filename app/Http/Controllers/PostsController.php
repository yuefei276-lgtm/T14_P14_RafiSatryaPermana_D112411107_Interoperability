<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class PostsController extends Controller
{
    /**
     * Resolve JWT token from incoming Authorization header or auto-login to Service API.
     */
    private function resolveAuthToken(Request $request): ?string
    {
        $authHeader = $request->header('Authorization');
        if ($authHeader && stripos($authHeader, 'Bearer ') === 0) {
            return trim(substr($authHeader, 7));
        }

        $baseUrl = rtrim(env('SERVICE_API_URL', 'http://localhost:8000'), '/');
        $loginUrl = $baseUrl . '/auth/login';
        $payload = json_encode([
            'email' => env('SERVICE_API_EMAIL', 'client@mail.com'),
            'password' => env('SERVICE_API_PASSWORD', 'password123'),
        ]);

        $res = $this->sendCurlRequest($loginUrl, 'POST', [
            'Accept: application/json',
            'Content-Type: application/json',
        ], $payload);

        if ($res['body'] === false || $res['httpCode'] !== 200) {
            return null;
        }

        $decoded = json_decode($res['body'], true);
        return $decoded['token'] ?? null;
    }

    /**
     * Execute an HTTP request using PHP cURL and return body, HTTP status, and error.
     */
    private function sendCurlRequest(string $url, string $method, array $headers, ?string $body = null): array
    {
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);

        if (strtoupper($method) === 'POST') {
            curl_setopt($ch, CURLOPT_POST, true);
            if ($body !== null) {
                curl_setopt($ch, CURLOPT_POSTFIELDS, $body);
            }
        }

        $result = curl_exec($ch);
        $curlError = curl_error($ch);
        $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        return [
            'body' => $result,
            'httpCode' => $httpCode,
            'error' => $curlError,
        ];
    }

    /**
     * Build post payload from incoming request (JSON, form, or XML) with module defaults.
     */
    private function extractPostPayload(Request $request): array
    {
        $rawBody = trim((string) $request->getContent());
        if ($rawBody !== '' && str_starts_with($rawBody, '<')) {
            $previous = libxml_use_internal_errors(true);
            $xml = simplexml_load_string($rawBody);
            libxml_clear_errors();
            libxml_use_internal_errors($previous);

            if ($xml !== false) {
                return [
                    'title'   => (string) ($xml->title ?? 'Ini adalah Title'),
                    'content' => (string) ($xml->content ?? 'Ini adalah Content'),
                    'status'  => (string) ($xml->status ?? 'published'),
                    'user_id' => (string) ($xml->user_id ?? '1'),
                ];
            }
        }

        return [
            'title'   => $request->input('title', 'Ini adalah Title'),
            'content' => $request->input('content', 'Ini adalah Content'),
            'status'  => $request->input('status', 'published'),
            'user_id' => $request->input('user_id', '1'),
        ];
    }

    /**
     * Parse XML string into a SimpleXMLElement safely.
     */
    private function parseXmlResponse(string $xmlString): ?\SimpleXMLElement
    {
        $previous = libxml_use_internal_errors(true);
        $parsed = simplexml_load_string($xmlString);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        return $parsed !== false ? $parsed : null;
    }

    /**
     * Convert a SimpleXMLElement post node into an associative array.
     */
    private function xmlNodeToPostArray(\SimpleXMLElement $item): array
    {
        return [
            'id'         => (string) ($item->id ?? ''),
            'user_id'    => (string) ($item->user_id ?? ''),
            'title'      => (string) ($item->title ?? ''),
            'content'    => (string) ($item->content ?? ''),
            'status'     => (string) ($item->status ?? ''),
            'created_at' => (string) ($item->created_at ?? ''),
            'updated_at' => (string) ($item->updated_at ?? ''),
        ];
    }

    /**
     * Display a listing of the resource from Web Service JSON (GET Request).
     */
    public function getRequestJson(Request $request)
    {
        $baseUrl = rtrim(env('SERVICE_API_URL', 'http://localhost:8000'), '/');
        $url = $baseUrl . '/posts?limit=50';

        $headers = ['Accept: application/json'];
        if ($token = $this->resolveAuthToken($request)) {
            $headers[] = 'Authorization: Bearer ' . $token;
        }

        $res = $this->sendCurlRequest($url, 'GET', $headers);
        $error = null;
        $results = [];

        if ($res['body'] === false) {
            $error = 'Gagal menghubungi Web Service (' . $url . '): ' . $res['error'];
        } else {
            $response = json_decode($res['body'], true);
            if ($res['httpCode'] >= 400) {
                $error = 'Web Service mengembalikan status HTTP ' . $res['httpCode'] . ': ' . ($response['message'] ?? $res['body']);
            } elseif (isset($response['data']) && is_array($response['data'])) {
                $results = $response['data'];
            } elseif (is_array($response)) {
                $results = $response;
            }
        }

        return view('posts/getRequestJson', [
            'results' => $results,
            'error' => $error,
        ]);
    }

    /**
     * Make request to the Web Service XML (GET Request).
     *
     * @return \Illuminate\View\View
     */
    public function getRequestXml(Request $request)
    {
        $baseUrl = rtrim(env('SERVICE_API_URL', 'http://localhost:8000'), '/');
        $url = $baseUrl . '/posts?limit=50';

        $headers = ['Accept: application/xml'];
        if ($token = $this->resolveAuthToken($request)) {
            $headers[] = 'Authorization: Bearer ' . $token;
        }

        $res = $this->sendCurlRequest($url, 'GET', $headers);
        $error = null;
        $response = [];

        if ($res['body'] === false) {
            $error = 'Gagal menghubungi Web Service (' . $url . '): ' . $res['error'];
        } elseif ($res['httpCode'] >= 400) {
            $error = 'Web Service mengembalikan status HTTP ' . $res['httpCode'] . ': ' . $res['body'];
        } else {
            $parsedXml = $this->parseXmlResponse($res['body']);
            if ($parsedXml === null) {
                $error = 'Gagal mem-parsing respons XML dari Web Service.';
            } else {
                foreach ($parsedXml->children() as $item) {
                    $response[] = $this->xmlNodeToPostArray($item);
                }
            }
        }

        return view('posts/getRequestXml', [
            'results' => $response,
            'error' => $error,
        ]);
    }

    /**
     * Make request to the Web Service JSON with Post Request.
     */
    public function postRequestJson(Request $request)
    {
        $baseUrl = rtrim(env('SERVICE_API_URL', 'http://localhost:8000'), '/');
        $url = $baseUrl . '/posts';

        $headers = [
            'Accept: application/json',
            'Content-Type: application/json',
        ];
        if ($token = $this->resolveAuthToken($request)) {
            $headers[] = 'Authorization: Bearer ' . $token;
        }

        $dataJSON = json_encode($this->extractPostPayload($request));
        $res = $this->sendCurlRequest($url, 'POST', $headers, $dataJSON);

        $error = null;
        $response = [];

        if ($res['body'] === false) {
            $error = 'Gagal menghubungi Web Service (' . $url . '): ' . $res['error'];
        } else {
            $decoded = json_decode($res['body'], true);
            if ($res['httpCode'] >= 400) {
                $error = 'Web Service mengembalikan status HTTP ' . $res['httpCode'] . ': ' . ($decoded['message'] ?? $res['body']);
            } elseif (is_array($decoded)) {
                $response = $decoded;
            }
        }

        return view('posts/postRequestJson', [
            'result' => $response,
            'error' => $error,
        ]);
    }

    /**
     * Make request to the Web Service XML with Post Request.
     *
     * @return \Illuminate\View\View
     */
    public function postRequestXml(Request $request)
    {
        $baseUrl = rtrim(env('SERVICE_API_URL', 'http://localhost:8000'), '/');
        $url = $baseUrl . '/posts';

        $headers = [
            'Accept: application/xml',
            'Content-Type: application/xml',
        ];
        if ($token = $this->resolveAuthToken($request)) {
            $headers[] = 'Authorization: Bearer ' . $token;
        }

        $data = $this->extractPostPayload($request);
        $xmlPayload = new \SimpleXMLElement('<post/>');
        foreach ($data as $key => $value) {
            $xmlPayload->addChild($key, htmlspecialchars((string) $value));
        }

        $res = $this->sendCurlRequest($url, 'POST', $headers, $xmlPayload->asXML());

        $error = null;
        $response = [];

        if ($res['body'] === false) {
            $error = 'Gagal menghubungi Web Service (' . $url . '): ' . $res['error'];
        } elseif ($res['httpCode'] >= 400) {
            $error = 'Web Service mengembalikan status HTTP ' . $res['httpCode'] . ': ' . $res['body'];
        } else {
            $parsedXml = $this->parseXmlResponse($res['body']);
            if ($parsedXml === null) {
                $error = 'Gagal mem-parsing respons XML dari Web Service.';
            } elseif (isset($parsedXml->id)) {
                $response = $this->xmlNodeToPostArray($parsedXml);
            } else {
                foreach ($parsedXml->children() as $item) {
                    $response = $this->xmlNodeToPostArray($item);
                    break;
                }
            }
        }

        return view('posts/postRequestXml', [
            'result' => $response,
            'error' => $error,
        ]);
    }
}
