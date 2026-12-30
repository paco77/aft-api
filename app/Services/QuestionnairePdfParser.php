<?php

namespace App\Services;

use App\Models\QuestionnaireQuestion;
use Smalot\PdfParser\Parser;

class QuestionnairePdfParser
{
    /**
     * Símbolos frecuentes de viñetas/checkbox en PDFs (incluyendo glifos PUA de Word/Wingdings/Symbol).
     */
    private const CHECKBOX_TOKENS = '☐|□|■|▢|▣|◯|○|●|◉|◎|▪|▫|◦|•|‣|⁃|✓|✔|✕|✗|➤|➢|►|▸|·|[\x{F000}-\x{F0FF}]|\[\s?\]|\(\s?\)';

    /**
     * Extrae texto de un archivo PDF y lo convierte en preguntas estructuradas (abiertas y checkbox).
     *
     * @return array<int, array{question_text: string, question_type: string, is_required: bool, options: array<int, string>}>
     */
    public function parseFile(string $filePath): array
    {
        $parser = new Parser();
        $pdf = $parser->parseFile($filePath);
        $text = $pdf->getText();

        return $this->parseText($text);
    }

    /**
     * Convierte texto plano extraído de un PDF en una lista de preguntas abiertas y con opciones (check).
     *
     * @return array<int, array{question_text: string, question_type: string, is_required: bool, options: array<int, string>}>
     */
    public function parseText(string $text): array
    {
        $text = str_replace(["\r\n", "\r"], "\n", $text);
        $rawLines = explode("\n", $text);

        $lines = [];
        foreach ($rawLines as $raw) {
            // Reemplazar múltiples espacios o tabs por un espacio
            $clean = trim(preg_replace('/[\t ]+/u', ' ', $raw));
            if ($clean === '') {
                continue;
            }
            // Ignorar líneas que solo son guiones bajos, puntos o líneas de escritura (________, ........)
            if (preg_match('/^[_\.\-—–\s]{3,}$/u', $clean)) {
                continue;
            }
            // Ignorar pies de página tipo "Página 1 de 3" o solo un número suelto
            if (preg_match('/^(p[aá]gina\s+\d+(\s+de\s+\d+)?|\d+\s*\/\s*\d+|\d+)$/iu', $clean)) {
                continue;
            }
            $lines[] = $clean;
        }

        $questions = [];
        $currentSection = null;
        $currentQuestionIdx = null;
        $totalLines = count($lines);

        for ($i = 0; $i < $totalLines; $i++) {
            $line = $lines[$i];
            $nextLine = $lines[$i + 1] ?? '';

            // 1. Opciones múltiples en horizontal con checkboxes/viñetas: "☐ Sí ☐ No", "[ ] Sí [ ] No", "• Baja • Media • Alta"
            if (preg_match_all('/(?:' . self::CHECKBOX_TOKENS . ')\s*([^☐□■▢▣◯○●◉◎▪▫◦•‣⁃✓✔✕✗➤➢►▸·\x{F000}-\x{F0FF}\[\(\n]+)/u', $line, $inlineMatches) && count($inlineMatches[1]) >= 2) {
                $inlineOpts = array_values(array_filter(array_map(fn ($o) => $this->cleanOption($o), $inlineMatches[1])));
                $beforeBox = trim(preg_replace('/(?:' . self::CHECKBOX_TOKENS . ').*$/u', '', $line));
                $beforeBox = $this->stripQuestionNumberPrefix($beforeBox);

                if ($beforeBox !== '' && mb_strlen($beforeBox) >= 4) {
                    $questions[] = [
                        'question_text' => $this->formatQuestionText($this->cleanQuestion($beforeBox), $currentSection),
                        'question_type' => QuestionnaireQuestion::TYPE_CHECKBOX,
                        'is_required' => false,
                        'options' => $inlineOpts,
                    ];
                    $currentQuestionIdx = count($questions) - 1;
                } elseif ($currentQuestionIdx !== null) {
                    $questions[$currentQuestionIdx]['question_type'] = QuestionnaireQuestion::TYPE_CHECKBOX;
                    $questions[$currentQuestionIdx]['options'] = array_values(array_unique(array_merge(
                        $questions[$currentQuestionIdx]['options'],
                        $inlineOpts
                    )));
                }
                continue;
            }

            // 2. Opciones en horizontal separadas por "/" o "|" en su propia línea (ej: "Sí / No", "Bajo / Moderado / Alto")
            if ($currentQuestionIdx !== null && $this->looksLikeSeparatedOptionsLine($line)) {
                $sepOpts = $this->extractSeparatedOptions($line);
                if (count($sepOpts) >= 2) {
                    $questions[$currentQuestionIdx]['question_type'] = QuestionnaireQuestion::TYPE_CHECKBOX;
                    $questions[$currentQuestionIdx]['options'] = array_values(array_unique(array_merge(
                        $questions[$currentQuestionIdx]['options'],
                        $sepOpts
                    )));
                    continue;
                }
            }

            // 3. Opción individual con viñeta, checkbox, glifo PUA de Word, "o " o letra "a)", "A.", "(a)"
            if (preg_match('/^(?:[-*–—]|' . self::CHECKBOX_TOKENS . '|o(?=\s+[A-ZÁÉÍÓÚÑ0-9])|\(?[a-zA-Z][\)\.])\s+(.+)$/u', $line, $optMatch)) {
                $optText = $this->cleanOption($optMatch[1]);
                if ($optText !== '' && $currentQuestionIdx !== null) {
                    $questions[$currentQuestionIdx]['question_type'] = QuestionnaireQuestion::TYPE_CHECKBOX;
                    $questions[$currentQuestionIdx]['options'][] = $optText;
                }
                continue;
            }

            // 4. Encabezado de sección explícito o numerado ("1. Información personal" seguido por "1. Nombre completo")
            $isNumberedHeader = preg_match('/^(\d+)\.\s+([^?¿]+)$/u', $line, $secMatch)
                && preg_match('/^1[\.\)]\s+/u', $nextLine)
                && mb_strlen($secMatch[2]) <= 70;
            $isExplicitSection = preg_match('/^(?:secci[oó]n|bloque|parte|m[oó]dulo)\s+\d*[:\.\-\s]+(.+)$/iu', $line, $expSec);

            if ($isExplicitSection) {
                $currentSection = trim($expSec[1], " .:-");
                $currentQuestionIdx = null;
                continue;
            }

            if ($isNumberedHeader) {
                $currentSection = trim($secMatch[1] . '. ' . trim($secMatch[2], " .:-"));
                $currentQuestionIdx = null;
                continue;
            }

            // 5. Pregunta numerada ("1. ...", "2) ...") — detectar también si trae opciones en la misma línea ("1. ¿Fumas? Sí / No")
            if (preg_match('/^(?:\d+[\.\)]\s+)(.+)$/u', $line, $numQ)) {
                $parsed = $this->splitInlineQuestionAndOptions($numQ[1]);
                $qText = $this->cleanQuestion($parsed['question']);
                if ($qText !== '') {
                    $questions[] = [
                        'question_text' => $this->formatQuestionText($qText, $currentSection),
                        'question_type' => !empty($parsed['options']) ? QuestionnaireQuestion::TYPE_CHECKBOX : QuestionnaireQuestion::TYPE_OPEN,
                        'is_required' => false,
                        'options' => $parsed['options'],
                    ];
                    $currentQuestionIdx = count($questions) - 1;
                }
                continue;
            }

            // 6. Pregunta con signo "¿...?" — detectar también opciones inline ("¿Entrenas fuerza? (Sí / No)")
            if (str_contains($line, '?') || str_starts_with($line, '¿')) {
                $parsed = $this->splitInlineQuestionAndOptions($line);
                $qText = $this->cleanQuestion($parsed['question']);
                if ($qText !== '') {
                    $questions[] = [
                        'question_text' => $this->formatQuestionText($qText, $currentSection),
                        'question_type' => !empty($parsed['options']) ? QuestionnaireQuestion::TYPE_CHECKBOX : QuestionnaireQuestion::TYPE_OPEN,
                        'is_required' => false,
                        'options' => $parsed['options'],
                    ];
                    $currentQuestionIdx = count($questions) - 1;
                }
                continue;
            }

            // 7. Campo tipo formulario con opciones después de ":" ("Sexo: Masculino / Femenino") o abierto ("Nombre completo:")
            if (preg_match('/^([^:]{3,90}):\s*(.*)$/u', $line, $colonMatch)) {
                $label = $this->cleanQuestion($colonMatch[1]);
                $afterColon = trim($colonMatch[2]);
                if ($label !== '' && !preg_match('/^(importante|nota|aviso|otras preguntas|instrucciones)$/iu', $label)) {
                    if ($afterColon === '') {
                        $questions[] = [
                            'question_text' => $this->formatQuestionText($label, $currentSection),
                            'question_type' => QuestionnaireQuestion::TYPE_OPEN,
                            'is_required' => false,
                            'options' => [],
                        ];
                        $currentQuestionIdx = count($questions) - 1;
                        continue;
                    }
                    $inlineOpts = $this->extractSeparatedOptions($afterColon);
                    if (count($inlineOpts) >= 2) {
                        $questions[] = [
                            'question_text' => $this->formatQuestionText($label, $currentSection),
                            'question_type' => QuestionnaireQuestion::TYPE_CHECKBOX,
                            'is_required' => false,
                            'options' => $inlineOpts,
                        ];
                        $currentQuestionIdx = count($questions) - 1;
                        continue;
                    }
                }
            }

            // 8. Notas informativas -> ignorar
            if (preg_match('/^(importante|nota|aviso|esta secci[oó]n|estas preguntas|otras preguntas)/iu', $line)) {
                continue;
            }

            // 9. Líneas cortas sin viñeta justo debajo de una pregunta (cuando el PDF dibuja checkboxes como vectores y no como texto)
            if ($currentQuestionIdx !== null && $this->looksLikePlainOptionLine($line)) {
                $plainBatch = [$this->cleanOption($line)];
                $j = $i + 1;
                while ($j < $totalLines && $this->looksLikePlainOptionLine($lines[$j])) {
                    $plainBatch[] = $this->cleanOption($lines[$j]);
                    $j++;
                }

                // Solo convertir a opciones si hay al menos 2 opciones seguidas, o si la pregunta ya era checkbox
                if (count($plainBatch) >= 2 || $questions[$currentQuestionIdx]['question_type'] === QuestionnaireQuestion::TYPE_CHECKBOX) {
                    $questions[$currentQuestionIdx]['question_type'] = QuestionnaireQuestion::TYPE_CHECKBOX;
                    $questions[$currentQuestionIdx]['options'] = array_values(array_unique(array_merge(
                        $questions[$currentQuestionIdx]['options'],
                        $plainBatch
                    )));
                    $i = $j - 1;
                    continue;
                }
            }
        }

        // Fallback: si no se detectó ninguna pregunta con las reglas estructuradas, tomar líneas significativas
        if (empty($questions)) {
            foreach ($lines as $line) {
                if (mb_strlen($line) >= 5 && mb_strlen($line) <= 250) {
                    $questions[] = [
                        'question_text' => $this->cleanQuestion($line),
                        'question_type' => QuestionnaireQuestion::TYPE_OPEN,
                        'is_required' => false,
                        'options' => [],
                    ];
                }
            }
        }

        // Deduplicar opciones y normalizar
        foreach ($questions as &$q) {
            if ($q['question_type'] === QuestionnaireQuestion::TYPE_CHECKBOX) {
                $q['options'] = array_values(array_unique(array_filter($q['options'], fn ($o) => $o !== '')));
                if (empty($q['options'])) {
                    $q['question_type'] = QuestionnaireQuestion::TYPE_OPEN;
                }
            }
        }
        unset($q);

        return $questions;
    }

    /**
     * Separa una pregunta con opciones en la misma línea, ej:
     * "¿Actualmente entrenas fuerza? Sí / No" o "¿Nivel? (Principiante / Intermedio / Avanzado)"
     */
    private function splitInlineQuestionAndOptions(string $line): array
    {
        if (preg_match('/^(.+?\?)\s*\(?([^?]+?)\)?$/u', $line, $m)) {
            $opts = $this->extractSeparatedOptions($m[2]);
            if (count($opts) >= 2) {
                return ['question' => trim($m[1]), 'options' => $opts];
            }
        }

        if (preg_match('/^([^:]{4,120}):\s*\(?([^:]+?)\)?$/u', $line, $m)) {
            $opts = $this->extractSeparatedOptions($m[2]);
            if (count($opts) >= 2) {
                return ['question' => trim($m[1]), 'options' => $opts];
            }
        }

        return ['question' => $line, 'options' => []];
    }

    private function looksLikeSeparatedOptionsLine(string $line): bool
    {
        if (str_contains($line, '?') || str_starts_with($line, '¿') || preg_match('/^\d+[\.\)]\s+/u', $line)) {
            return false;
        }
        return str_contains($line, '/') || str_contains($line, '|');
    }

    private function extractSeparatedOptions(string $text): array
    {
        $text = trim($text, " ()[]");
        if (!str_contains($text, '/') && !str_contains($text, '|')) {
            return [];
        }

        $parts = preg_split('/\s*[\/|]\s*/u', $text) ?: [];
        $clean = [];
        foreach ($parts as $p) {
            $opt = $this->cleanOption($p);
            if ($opt !== '' && mb_strlen($opt) <= 60) {
                $clean[] = $opt;
            }
        }

        if (count($clean) < 2 || count($clean) > 10) {
            return [];
        }

        // Evitar falsos positivos tipo fechas "10/12/2026"
        $allNumeric = true;
        foreach ($clean as $c) {
            if (!is_numeric($c)) {
                $allNumeric = false;
                break;
            }
        }

        return $allNumeric ? [] : array_values(array_unique($clean));
    }

    /**
     * Detecta si una línea corta sin viñeta es muy probablemente una opción de respuesta
     * (por ejemplo cuando el PDF tiene casillas vectoriales que no se extraen como texto).
     */
    private function looksLikePlainOptionLine(string $line): bool
    {
        if (mb_strlen($line) < 2 || mb_strlen($line) > 75) {
            return false;
        }
        if (str_contains($line, '?') || str_starts_with($line, '¿') || str_contains($line, ':')) {
            return false;
        }
        if (preg_match('/^\d+[\.\)]\s+/u', $line)) {
            return false;
        }
        if (preg_match('/^(secci[oó]n|bloque|parte|m[oó]dulo|importante|nota|aviso|esta secci[oó]n|estas preguntas|otras preguntas)/iu', $line)) {
            return false;
        }
        return true;
    }

    private function stripQuestionNumberPrefix(string $text): string
    {
        return trim((string) preg_replace('/^\d+[\.\)]\s+/u', '', trim($text)));
    }

    private function cleanQuestion(string $text): string
    {
        // Quitar guiones bajos de relleno al final ("Nombre: ________")
        $text = preg_replace('/[_\.]{3,}$/u', '', $text);
        return trim($text, " \t\n\r\0\x0B");
    }

    private function cleanOption(string $text): string
    {
        $text = preg_replace('/[_\.]{3,}$/u', '', $text);
        return trim($text, " \t\n\r\0\x0B.");
    }

    private function formatQuestionText(string $question, ?string $section): string
    {
        $question = rtrim($question, '.');
        if ($section) {
            return "[{$section}] {$question}";
        }
        return $question;
    }
}
