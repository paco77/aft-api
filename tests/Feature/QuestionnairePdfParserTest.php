<?php

namespace Tests\Feature;

use App\Models\QuestionnaireQuestion;
use App\Services\QuestionnairePdfParser;
use Tests\TestCase;

class QuestionnairePdfParserTest extends TestCase
{
    public function test_detects_all_common_pdf_option_formats_as_checkbox(): void
    {
        $parser = new QuestionnairePdfParser();

        $sampleText = <<<TXT
1. Información personal
1. Nombre completo:
2. Sexo: Masculino / Femenino
3. ¿Cuál es tu actividad diaria?
Sedentaria
Ligeramente activa
Moderadamente activa
Muy activa

4. ¿Actualmente entrenas fuerza? Sí / No

5. ¿Qué tipo de entrenamiento prefieres?
a) Hipertrofia
b) Fuerza
c) Funcional

6. ¿Utilizas suplementos?
\u{F0B7} Proteína
\u{F0B7} Creatina
\u{F0B7} Ninguno

7. ¿Cuál es tu nivel de estrés?
Bajo | Moderado | Alto

8. ¿Tienes alguna lesión o comentario adicional?
TXT;

        $questions = $parser->parseText($sampleText);

        $this->assertCount(8, $questions);

        // 1. Nombre completo -> abierta
        $this->assertSame(QuestionnaireQuestion::TYPE_OPEN, $questions[0]['question_type']);

        // 2. Sexo: Masculino / Femenino -> checkbox
        $this->assertSame(QuestionnaireQuestion::TYPE_CHECKBOX, $questions[1]['question_type']);
        $this->assertSame(['Masculino', 'Femenino'], $questions[1]['options']);

        // 3. Opciones en líneas sueltas (casillas vectoriales de PDF sin texto) -> checkbox
        $this->assertSame(QuestionnaireQuestion::TYPE_CHECKBOX, $questions[2]['question_type']);
        $this->assertSame(['Sedentaria', 'Ligeramente activa', 'Moderadamente activa', 'Muy activa'], $questions[2]['options']);

        // 4. Inline "Sí / No" -> checkbox
        $this->assertSame(QuestionnaireQuestion::TYPE_CHECKBOX, $questions[3]['question_type']);
        $this->assertSame(['Sí', 'No'], $questions[3]['options']);

        // 5. Incisos a) b) c) -> checkbox
        $this->assertSame(QuestionnaireQuestion::TYPE_CHECKBOX, $questions[4]['question_type']);
        $this->assertSame(['Hipertrofia', 'Fuerza', 'Funcional'], $questions[4]['options']);

        // 6. Glifo PUA de Word/Wingdings (\u{F0B7}) -> checkbox
        $this->assertSame(QuestionnaireQuestion::TYPE_CHECKBOX, $questions[5]['question_type']);
        $this->assertSame(['Proteína', 'Creatina', 'Ninguno'], $questions[5]['options']);

        // 7. Opciones separadas por "|" en línea siguiente -> checkbox
        $this->assertSame(QuestionnaireQuestion::TYPE_CHECKBOX, $questions[6]['question_type']);
        $this->assertSame(['Bajo', 'Moderado', 'Alto'], $questions[6]['options']);

        // 8. Pregunta abierta al final -> abierta
        $this->assertSame(QuestionnaireQuestion::TYPE_OPEN, $questions[7]['question_type']);
        $this->assertSame([], $questions[7]['options']);
    }
}
