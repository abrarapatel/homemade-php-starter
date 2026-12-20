<?php
// app/Controllers/HabitController.php

namespace App\Controllers;

use App\Core\AuthMiddleware;
use App\Core\Controller;
use App\Models\Habit;
use DateTimeImmutable;

class HabitController extends Controller
{
    private ?Habit $habitModel;
    private ?string $apiToken;
    private ?string $rawInput;

    public function __construct(?Habit $habitModel = null, ?string $apiToken = null, ?string $rawInput = null)
    {
        $this->habitModel = $habitModel;
        $this->apiToken = $apiToken;
        $this->rawInput = $rawInput;
    }

    /**
     * GET /api/habits - Return all habit tracker entries.
     */
    public function index(): void
    {
        AuthMiddleware::requireApiToken($this->apiToken);

        $entries = $this->getHabitModel()->getAll();
        $this->json([
            'success' => true,
            'data'    => $entries,
        ], 200);
    }

    /**
     * POST /api/habits - Insert a new habit tracker entry.
     */
    public function insert(): void
    {
        AuthMiddleware::requireApiToken($this->apiToken);

        $payload = $this->parseRequestBody();
        if ($payload === null) {
            $this->json([
                'success' => false,
                'message' => 'Invalid JSON payload',
            ], 400);
        }

        [$validated, $errors] = $this->validatePayload($payload);
        if (!empty($errors)) {
            $this->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors'  => $errors,
            ], 422);
        }

        $entry = $this->getHabitModel()->create(
            $validated['date'],
            $validated['hour'],
            $validated['value']
        );

        $this->json([
            'success' => true,
            'message' => 'Habit entry created',
            'data'    => $entry,
        ], 201);
    }

    private function getHabitModel(): Habit
    {
        if ($this->habitModel === null) {
            $this->habitModel = new Habit();
        }
        return $this->habitModel;
    }

    private function parseRequestBody(): ?array
    {
        $contentType = $_SERVER['CONTENT_TYPE'] ?? ($_SERVER['HTTP_CONTENT_TYPE'] ?? '');
        $isJsonRequest = stripos((string) $contentType, 'application/json') !== false;

        if ($this->rawInput === null && !$isJsonRequest && !empty($_POST)) {
            return $_POST;
        }

        $raw = $this->rawInput ?? file_get_contents('php://input');
        $raw = is_string($raw) ? trim($raw) : '';

        if ($raw === '') {
            return [];
        }

        $decoded = json_decode($raw, true);
        if (json_last_error() !== JSON_ERROR_NONE || !is_array($decoded)) {
            return null;
        }

        if ($decoded !== [] && array_keys($decoded) === range(0, count($decoded) - 1)) {
            return null;
        }

        return $decoded;
    }

    /**
     * @return array{0: array{date?: string, hour?: int, value?: string}, 1: array<string, string>}
     */
    private function validatePayload(array $payload): array
    {
        $validated = [];
        $errors = [];

        $rawDate = $payload['date'] ?? null;
        if (!is_string($rawDate) || trim($rawDate) === '') {
            $errors['date'] = 'date is required (YYYY-MM-DD)';
        } else {
            $dateStr = trim($rawDate);
            $dt = preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateStr)
                ? DateTimeImmutable::createFromFormat('!Y-m-d', $dateStr)
                : false;

            if ($dt === false || $dt->format('Y-m-d') !== $dateStr) {
                $errors['date'] = 'date must be a valid calendar date in YYYY-MM-DD format';
            } else {
                $validated['date'] = $dateStr;
            }
        }

        if (!array_key_exists('hour', $payload) || $payload['hour'] === null || $payload['hour'] === '') {
            $errors['hour'] = 'hour is required (integer between 0 and 23)';
        } else {
            $rawHour = $payload['hour'];
            $parsedHour = null;
            if (is_int($rawHour)) {
                $parsedHour = $rawHour;
            } elseif (is_string($rawHour) && preg_match('/^\d{1,2}$/', trim($rawHour))) {
                $parsedHour = (int) trim($rawHour);
            }

            if ($parsedHour === null || $parsedHour < 0 || $parsedHour > 23) {
                $errors['hour'] = 'hour must be an integer between 0 and 23';
            } else {
                $validated['hour'] = $parsedHour;
            }
        }

        if (!array_key_exists('value', $payload) || $payload['value'] === null) {
            $errors['value'] = 'value is required';
        } else {
            $rawValue = $payload['value'];
            $normalizedValue = null;

            if (is_bool($rawValue)) {
                $normalizedValue = $rawValue ? '1' : '0';
            } elseif (is_int($rawValue)) {
                $normalizedValue = (string) $rawValue;
            } elseif (is_float($rawValue)) {
                if (is_nan($rawValue) || is_infinite($rawValue)) {
                    $errors['value'] = 'value must be a finite number or non-empty string';
                } else {
                    $normalizedValue = (string) $rawValue;
                }
            } elseif (is_string($rawValue)) {
                $trimmed = trim($rawValue);
                if ($trimmed === '') {
                    $errors['value'] = 'value cannot be empty';
                } else {
                    $normalizedValue = $trimmed;
                }
            } else {
                $errors['value'] = 'value must be a scalar string, number, or boolean';
            }

            if ($normalizedValue !== null) {
                $len = function_exists('mb_strlen') ? mb_strlen($normalizedValue, 'UTF-8') : strlen($normalizedValue);
                if ($len > 255) {
                    $errors['value'] = 'value must not exceed 255 characters';
                } else {
                    $validated['value'] = $normalizedValue;
                }
            }
        }

        return [$validated, $errors];
    }
}
