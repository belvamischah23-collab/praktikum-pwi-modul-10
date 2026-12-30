<?php

namespace App\Services;

use App\Models\GameAdmin;
use Illuminate\Contracts\Http\Kernel as HttpKernel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;

class AdminApiClient
{
    public function get(string $endpoint, array $query = []): array
    {
        return $this->request('GET', $endpoint, $query);
    }

    public function post(string $endpoint, array $payload = []): array
    {
        return $this->request('POST', $endpoint, $payload);
    }

    public function patch(string $endpoint, array $payload = []): array
    {
        return $this->request('PATCH', $endpoint, $payload);
    }

    public function delete(string $endpoint, array $payload = []): array
    {
        return $this->request('DELETE', $endpoint, $payload);
    }

    private function request(string $method, string $endpoint, array $data = []): array
    {
        $admin = Auth::guard('game_admin')->user();
        abort_unless($admin instanceof GameAdmin, 401);

        $token = $this->issuePortalToken($admin);
        $baseUrl = config('services.mediclash_api.url');

        try {
            if (is_string($baseUrl) && $baseUrl !== '') {
                return $this->sendViaHttp($baseUrl, $method, $endpoint, $data, $token);
            }

            return $this->sendInternally($admin, $method, $endpoint, $data, $token);
        } finally {
            $admin->tokens()->where('name', 'web-portal')->delete();
        }
    }

    private function sendViaHttp(string $baseUrl, string $method, string $endpoint, array $data, string $token): array
    {
        $url = rtrim($baseUrl, '/').'/'.ltrim($endpoint, '/');
        $client = Http::withToken($token)->acceptJson()->timeout(10);

        $response = match ($method) {
            'GET' => $client->get($url, $data),
            'POST' => $client->post($url, $data),
            'PATCH' => $client->patch($url, $data),
            'DELETE' => $client->delete($url, $data),
            default => $client->send($method, $url, ['json' => $data]),
        };

        return $this->unwrap($response->status(), $response->json() ?? []);
    }

    private function sendInternally(GameAdmin $admin, string $method, string $endpoint, array $data, string $token): array
    {
        $uri = '/'.ltrim($endpoint, '/');
        $query = $method === 'GET' ? $data : [];
        $content = $method === 'GET' ? null : json_encode($data);

        $server = [
            'HTTP_ACCEPT' => 'application/json',
            'CONTENT_TYPE' => 'application/json',
            'HTTP_AUTHORIZATION' => 'Bearer '.$token,
            'REMOTE_ADDR' => request()?->ip() ?? '127.0.0.1',
        ];

        $apiRequest = Request::create($uri, $method, $query, [], [], $server, $content);

        /** @var HttpKernel $kernel */
        $kernel = app(HttpKernel::class);
        $response = $kernel->handle($apiRequest);
        $kernel->terminate($apiRequest, $response);

        // Restore the web admin guard so internal API dispatch never alters the active web session.
        Auth::forgetGuards();
        Auth::guard('game_admin')->setUser($admin);

        $decoded = json_decode((string) $response->getContent(), true);

        return $this->unwrap($response->getStatusCode(), is_array($decoded) ? $decoded : []);
    }

    private function issuePortalToken(GameAdmin $admin): string
    {
        $admin->tokens()->where('name', 'web-portal')->delete();

        return $admin->createToken('web-portal', ['admin'], now()->addHour())->plainTextToken;
    }

    private function unwrap(int $status, array $payload): array
    {
        if ($status >= 200 && $status < 300) {
            return $payload;
        }

        if ($status === 422) {
            throw ValidationException::withMessages(
                $payload['errors'] ?? ['api' => [$payload['message'] ?? 'Validasi gagal.']]
            );
        }

        if ($status === 404) {
            abort(404);
        }

        if ($status === 401 || $status === 403) {
            abort($status, $payload['message'] ?? 'Akses API admin ditolak.');
        }

        abort(500, $payload['message'] ?? 'Terjadi kesalahan pada API admin.');
    }
}
