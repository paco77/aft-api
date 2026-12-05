<?php

namespace App\Services;

use App\Models\QuestionnaireQuestion;
use Smalot\PdfParser\Parser;

class QuestionnairePdfParser
{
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
            $clean = trim(preg_replace('/[\t ]+/', ' ', $raw));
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

        foreach ($lines as $i => $line) {
            // 1. Detectar si la línea contiene opciones múltiples en horizontal tipo "☐ Sí ☐ No" o "[ ] Sí [ ] No"
            if (preg_match_all('/(?:☐|□|◯|○|\[\s?\]|\(\s?\))\s*([^☐□◯○\[\(\n]+)/u', $line, $inlineMatches) && count($inlineMatches[1]) >= 2) {
                $inlineOpts = array_values(array_filter(array_map(fn ($o) => $this->cleanOption($o), $inlineMatches[1])));
                // Verificar si antes del primer checkbox había texto de pregunta
                $beforeBox = trim(preg_replace('/(?:☐|□|◯|○|\[\s?\]|\(\s?\)).*$/u', '', $line));
                if ($beforeBox !== '' && mb_strlen($beforeBox) >= 4) {
                    $questions[] = [
                        'question_text' => $this->formatQuestionText($beforeBox, $currentSection),
                        'question_type' => QuestionnaireQuestion::TYPE_CHECKBOX,
                        'is_required' => true,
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

            // 2. Detectar si es una opción con viñeta o checkbox individual: "- Opción", "• Opción", "☐ Opción", "[ ] Opción"
            if (preg_match('/^(?:[-•●▪◦*–—]|☐|□|◯|○|\[\s?\]|\(\s?\))\s+(.+)$/u', $line, $optMatch)) {
                $optText = $this->cleanOption($optMatch[1]);
                if ($optText !== '' && $currentQuestionIdx !== null) {
                    $questions[$currentQuestionIdx]['question_type'] = QuestionnaireQuestion::TYPE_CHECKBOX;
                    $questions[$currentQuestionIdx]['options'][] = $optText;
                }
                continue;
            }

            // 3. Detectar encabezado de sección (ej. "1. Información personal" seguido por "1. Nombre completo" o "SECCIÓN 1: ...")
            $nextLine = $lines[$i + 1] ?? '';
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

            // 4. Detectar pregunta numerada ("1. ...", "2) ...") o pregunta con signo "¿...?" o campo con ":"
            if (preg_match('/^(?:\d+[\.\)]\s+)(.+)$/u', $line, $numQ)) {
                $qText = $this->cleanQuestion($numQ[1]);
                if ($qText !== '') {
                    $questions[] = [
                        'question_text' => $this->formatQuestionText($qText, $currentSection),
                        'question_type' => QuestionnaireQuestion::TYPE_OPEN,
                        'is_required' => true,
                        'options' => [],
                    ];
                    $currentQuestionIdx = count($questions) - 1;
                }
                continue;
            }

            if (str_contains($line, '?') || str_starts_with($line, '¿')) {
                $qText = $this->cleanQuestion($line);
                if ($qText !== '') {
                    $questions[] = [
                        'question_text' => $this->formatQuestionText($qText, $currentSection),
                        'question_type' => QuestionnaireQuestion::TYPE_OPEN,
                        'is_required' => true,
                        'options' => [],
                    ];
                    $currentQuestionIdx = count($questions) - 1;
                }
                continue;
            }

            // Campo tipo formulario "Nombre completo:" o "Estatura (cm):"
            if (preg_match('/^.{3,90}:\s*$/u', $line)) {
                $qText = $this->cleanQuestion(rtrim($line, ': '));
                if ($qText !== '' && !preg_match('/^(importante|nota|otras preguntas)$/iu', $qText)) {
                    $questions[] = [
                        'question_text' => $this->formatQuestionText($qText, $currentSection),
                        'question_type' => QuestionnaireQuestion::TYPE_OPEN,
                        'is_required' => true,
                        'options' => [],
                    ];
                    $currentQuestionIdx = count($questions) - 1;
                }
                continue;
            }

            // Si es una nota informativa larga tipo "Importante: ..." no la agregamos como pregunta
            if (preg_match('/^(importante|nota|aviso|esta secci[oó]n|estas preguntas|otras preguntas)/iu', $line)) {
                continue;
            }
        }

        // Fallback: si no se detectó ninguna pregunta con las reglas estructuradas, tomar líneas significativas
        if (empty($questions)) {
            foreach ($lines as $line) {
                if (mb_strlen($line) >= 5 && mb_strlen($line) <= 250) {
                    $questions[] = [
                        'question_text' => $this->cleanQuestion($line),
                        'question_type' => QuestionnaireQuestion::TYPE_OPEN,
                        'is_required' => true,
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
