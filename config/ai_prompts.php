<?php

/*
|--------------------------------------------------------------------------
| Textos de IA que el admin puede editar — registro ÚNICO
|--------------------------------------------------------------------------
| Cada módulo con prompt editable se declara AQUÍ y lo gestiona el mismo motor
| (App\Services\AiPrompts\EditablePrompt) y la misma pantalla (<x-admin.prompt-editor>).
|
|  group       grupo de la tabla `settings` donde se guardan los textos del módulo.
|  defaults    ruta de config donde están los textos ORIGINALES (clave => texto). Si un texto queda vacío
|              en el admin, la IA usa el original; así los cambios futuros del original sí llegan.
|  cap_key     ajuste con el largo máximo de cada texto (500 a 6000).
|  cap_label   nombre de ese ajuste en los mensajes de validación.
|  texts       textos editables, en el orden en que se muestran:
|                clave => ['label' => título, 'hint' => ayuda, 'color' => sky|indigo|emerald]
|  also_stored claves del mismo módulo que se limpian y guardan igual (vacío = original) pero se pintan aparte.
|
| Para un módulo nuevo: agrega su entrada aquí y usa EditablePrompt::text('<módulo>', '<clave>') al armar su prompt.
| Las reglas de seguridad de cada módulo NO se declaran aquí: siguen fijas en su clase de texto.
*/

return [

    'modules' => [

        'ai_chat' => [
            'group' => 'ai_chat',
            'defaults' => 'ai_chat.defaults',
            'cap_key' => 'ai_chat_prompt_max_chars',
            'cap_label' => 'Largo máximo de cada texto',
            'texts' => [
                'ai_chat_prompt_style' => ['label' => 'Estilo y tono', 'hint' => 'Cómo habla el chat: calidez, largo de los párrafos, cómo saluda.', 'color' => 'sky'],
                'ai_chat_prompt_method' => ['label' => 'Método de la conversación', 'hint' => 'Qué pregunta, cuántas preguntas por turno y cuándo pasa a orientar.', 'color' => 'indigo'],
                'ai_chat_prompt_extra' => ['label' => 'Instrucciones adicionales (opcional)', 'hint' => 'Algo que quieras reforzar, por ejemplo invitar a agendar con un especialista de OpenDoctor. Nunca anula las reglas de seguridad.', 'color' => 'emerald'],
            ],
            'also_stored' => ['ai_chat_emergency_lines'],
        ],

        'doctor_ai' => [
            'group' => 'doctor_ai',
            'defaults' => 'doctor_ai.defaults',
            'cap_key' => 'doctor_ai_prompt_max_chars',
            'cap_label' => 'Largo máximo de cada texto',
            'texts' => [
                'doctor_ai_prompt_what' => ['label' => 'Qué haces', 'hint' => 'Qué le puede consultar el médico al asistente: medicamentos, diagnóstico diferencial, contraste de hipótesis, guías.', 'color' => 'sky'],
                'doctor_ai_prompt_how' => ['label' => 'Cómo respondes', 'hint' => 'Tono, formato y largo de las respuestas. Escribe __PALABRAS__ donde quieras que vaya el máximo de palabras configurado en «Límites».', 'color' => 'indigo'],
                'doctor_ai_prompt_extra' => ['label' => 'Instrucciones adicionales (opcional)', 'hint' => 'Algo que quieras reforzar para los médicos. Nunca anula las reglas de seguridad ni los límites.', 'color' => 'emerald'],
            ],
        ],

        'ai_brief' => [
            'group' => 'ai_brief',
            'defaults' => 'ai_prompts.defaults.ai_brief',
            'cap_key' => 'ai_brief_prompt_max_chars',
            'cap_label' => 'Largo máximo de cada texto',
            'texts' => [
                'ai_brief_prompt_style' => ['label' => 'Estilo de la orientación', 'hint' => 'Cómo escribe la IA para el médico: idioma, tono y largo de las frases (es la regla 5 del prompt).', 'color' => 'sky'],
                'ai_brief_prompt_extra' => ['label' => 'Instrucciones adicionales (opcional)', 'hint' => 'Algo que quieras reforzar en la orientación. Nunca anula las reglas de seguridad.', 'color' => 'emerald'],
            ],
        ],

        'patient_report' => [
            'group' => 'patient_report',
            'defaults' => 'ai_prompts.defaults.patient_report',
            'cap_key' => 'patient_report_prompt_max_chars',
            'cap_label' => 'Largo máximo de cada texto',
            'texts' => [
                'patient_report_prompt_style' => ['label' => 'Estilo del resumen', 'hint' => 'Cómo redacta la IA el resumen del informe: tono y largo de las frases (es la regla 9 del prompt y empieza con «resumen:»).', 'color' => 'sky'],
                'patient_report_prompt_extra' => ['label' => 'Instrucciones adicionales (opcional)', 'hint' => 'Algo que quieras reforzar en el informe. Nunca anula las reglas de seguridad.', 'color' => 'emerald'],
            ],
        ],

        'questions' => [
            'group' => 'questions',
            'defaults' => 'questions.defaults',
            'cap_key' => 'questions_prompt_max_chars',
            'cap_label' => 'Largo máximo de cada texto',
            'texts' => [
                'questions_prompt_extra' => ['label' => 'Instrucciones adicionales (opcional)', 'hint' => 'Algo que quieras que la IA tenga en cuenta al clasificar, por ejemplo qué consideras publicidad. Solo clasifica: nunca anula las reglas de seguridad ni decide por sí sola qué pasa con la pregunta.', 'color' => 'emerald'],
            ],
        ],
    ],

    // Textos ORIGINALES de los módulos que no tienen su propio archivo de configuración (clave => texto).
    'defaults' => [
        'ai_brief' => [
            'ai_brief_prompt_max_chars' => 1000,
            'ai_brief_prompt_style' => 'Escribe en español claro, profesional y breve (frases cortas).',
            'ai_brief_prompt_extra' => '',
        ],
        'patient_report' => [
            'patient_report_prompt_max_chars' => 1000,
            'patient_report_prompt_style' => 'resumen: de dos a cuatro frases claras, en español sencillo, que cualquier persona entienda.',
            'patient_report_prompt_extra' => '',
        ],
    ],

];
