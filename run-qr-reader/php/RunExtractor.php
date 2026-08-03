<?php

declare(strict_types=1);

namespace RunQrReader;

/**
 * Extrae y valida un RUN/RUT chileno desde un texto arbitrario (por ejemplo,
 * el contenido crudo decodificado de un código QR). Puerto directo de la
 * lógica de run.js: mismo algoritmo de dígito verificador (módulo 11) y
 * las mismas dos expresiones regulares candidatas.
 */
final class RunExtractor
{
    /** Resultado inmutable de una extracción. */
    public function __construct(
        public readonly string $raw,
        public readonly ?string $run,
        /** @var list<string> */
        public readonly array $candidates,
    ) {
    }

    /** Calcula el dígito verificador de un RUN a partir de su cuerpo numérico. */
    public static function computeCheckDigit(string $body): string
    {
        $sum = 0;
        $multiplier = 2;
        for ($i = strlen($body) - 1; $i >= 0; $i--) {
            $sum += ((int) $body[$i]) * $multiplier;
            $multiplier = $multiplier === 7 ? 2 : $multiplier + 1;
        }

        $remainder = 11 - ($sum % 11);

        return match ($remainder) {
            11 => '0',
            10 => 'K',
            default => (string) $remainder,
        };
    }

    /** Normaliza un RUN a formato "12345678-9" (sin puntos, DV en mayúscula). */
    public static function normalizeRun(string $body, string $dv): string
    {
        return sprintf('%s-%s', $body, strtoupper($dv));
    }

    /** true si el dígito verificador entregado corresponde al cuerpo del RUN. */
    public static function isValidRun(string $body, string $dv): bool
    {
        if (!preg_match('/^\d{7,8}$/', $body)) {
            return false;
        }

        return self::computeCheckDigit($body) === strtoupper($dv);
    }

    /**
     * Busca en un texto arbitrario todos los candidatos a RUN chileno y
     * devuelve los que tienen DV válido, en el orden en que aparecen.
     *
     * @return list<string>
     */
    public static function findValidRuns(string $text): array
    {
        $found = [];
        $seen = [];

        $addIfValid = static function (string $body, string $dv) use (&$found, &$seen): void {
            if (!self::isValidRun($body, $dv)) {
                return;
            }

            $normalized = self::normalizeRun($body, $dv);
            if (isset($seen[$normalized])) {
                return;
            }

            $seen[$normalized] = true;
            $found[] = $normalized;
        };

        // Formato con guión explícito, con o sin puntos de miles:
        // 12.345.678-9 / 12345678-9 / 1234567-8
        if (preg_match_all('/\b(\d{1,2}\.?\d{3}\.?\d{3}|\d{7})-([0-9kK])\b/', $text, $matches, PREG_SET_ORDER)) {
            foreach ($matches as $match) {
                $addIfValid(str_replace('.', '', $match[1]), $match[2]);
            }
        }

        // Formato sin separador entre cuerpo y DV (8 o 9 caracteres seguidos).
        if (preg_match_all('/\b(\d{7,8})([0-9kK])\b/', $text, $matches, PREG_SET_ORDER)) {
            foreach ($matches as $match) {
                $addIfValid($match[1], $match[2]);
            }
        }

        return $found;
    }

    /**
     * Extrae "el" RUN desde un texto (por ejemplo, el contenido de un QR).
     * `run` es el primer RUN válido encontrado (o null si no hay ninguno);
     * `candidates` lista todos los RUN válidos detectados, por si el texto
     * trae más de uno.
     */
    public static function extract(string $rawText): self
    {
        $text = trim($rawText);
        $candidates = self::findValidRuns($text);

        return new self(
            raw: $text,
            run: $candidates[0] ?? null,
            candidates: $candidates,
        );
    }
}
