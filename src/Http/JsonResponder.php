<?php
namespace App\Http;

use Symfony\Component\HttpFoundation\JsonResponse;

trait JsonResponder
{
private function ok(array $data = [], int $status = 200): JsonResponse
{
return new JsonResponse($data + ['success' => true], $status);
}

private function fail(string $message, array $errors = [], int $status = 400): JsonResponse
{
return new JsonResponse(['success' => false, 'message' => $message, 'errors' => $errors], $status);
}

private function decodeJson(string $content): array
{
$data = json_decode($content, true);
return is_array($data) ? $data : [];
}
}