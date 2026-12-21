<?php

namespace App\Integrations\Moodle\Dto;

use App\Exceptions\ApiException;

final readonly class MoodleSubmissionDto
{
    private const MAX_TEXT_CHARACTERS = 50000;

    public function __construct(
        public int $submissionId,
        public int $moodleUserId,
        public int $attemptNumber,
        public string $status,
        public ?string $gradingStatus,
        public int $timeModified,
        public ?string $onlineText,
        public bool $hasFiles,
        public bool $contentTruncated,
    ) {}

    /** @param array<string, mixed> $datos */
    public static function desdeRespuesta(array $datos): self
    {
        $id = filter_var($datos['id'] ?? null, FILTER_VALIDATE_INT);
        $userId = filter_var($datos['userid'] ?? null, FILTER_VALIDATE_INT);
        $status = $datos['status'] ?? null;

        if ($id === false || $id < 1 || $userId === false || $userId < 1 || ! is_string($status)) {
            throw new ApiException('Moodle devolvió una entrega incompleta', 502, 'MOODLE_RESPUESTA_INVALIDA');
        }

        [$onlineText, $contentTruncated] = self::extraerTexto($datos['plugins'] ?? []);

        return new self(
            submissionId: $id,
            moodleUserId: $userId,
            attemptNumber: (int) ($datos['attemptnumber'] ?? -1),
            status: $status,
            gradingStatus: isset($datos['gradingstatus']) ? (string) $datos['gradingstatus'] : null,
            timeModified: (int) ($datos['timemodified'] ?? 0),
            onlineText: $onlineText,
            hasFiles: self::tieneArchivos($datos['plugins'] ?? []),
            contentTruncated: $contentTruncated,
        );
    }

    /** @return array{?string, bool} */
    private static function extraerTexto(mixed $plugins): array
    {
        if (! is_array($plugins)) {
            return [null, false];
        }

        foreach ($plugins as $plugin) {
            if (! is_array($plugin) || ($plugin['type'] ?? null) !== 'onlinetext') {
                continue;
            }

            $fields = $plugin['editorfields'] ?? [];

            if (! is_array($fields)) {
                return [null, false];
            }

            foreach ($fields as $field) {
                if (! is_array($field) || ($field['name'] ?? null) !== 'onlinetext') {
                    continue;
                }

                $html = $field['text'] ?? null;

                if (! is_string($html)) {
                    return [null, false];
                }

                $plain = html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8');
                $plain = trim($plain);
                $truncated = mb_strlen($plain, 'UTF-8') > self::MAX_TEXT_CHARACTERS;

                return [
                    $truncated ? mb_substr($plain, 0, self::MAX_TEXT_CHARACTERS, 'UTF-8') : $plain,
                    $truncated,
                ];
            }
        }

        return [null, false];
    }

    private static function tieneArchivos(mixed $plugins): bool
    {
        if (! is_array($plugins)) {
            return false;
        }

        foreach ($plugins as $plugin) {
            if (! is_array($plugin) || ($plugin['type'] ?? null) !== 'file') {
                continue;
            }

            $areas = $plugin['fileareas'] ?? [];

            if (! is_array($areas)) {
                continue;
            }

            foreach ($areas as $area) {
                if (is_array($area) && is_array($area['files'] ?? null) && $area['files'] !== []) {
                    return true;
                }
            }
        }

        return false;
    }
}
