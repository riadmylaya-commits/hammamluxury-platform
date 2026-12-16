<?php

// Textos vistos por los clientes en español (acuse de recibo del formulario de contacto) ; el resto retoma el inglés.
return array_replace_recursive(require __DIR__.'/../en/support.php', [
    'too_many' => 'Demasiadas solicitudes enviadas en poco tiempo. Vuelva a intentarlo dentro de una hora.',
    'mail' => [
        'ack' => [
            'subject' => 'Hemos recibido su mensaje (:ref)',
            'title' => 'Su mensaje :ref se ha recibido',
            'intro' => 'Hola, :name: hemos recibido su mensaje y le responderemos por correo electrónico. Aquí tiene una copia de su solicitud.',
            'client_hint' => 'Para cualquier pregunta sobre un tratamiento, un horario o una cita, diríjase primero al establecimiento correspondiente: es quien le responderá más rápido, en particular por la mensajería de su página de seguimiento de la reserva.',
        ],
        'reply' => [
            'subject' => 'Respuesta a su solicitud :ref',
            'title' => 'Respuesta a su solicitud :ref',
            'intro' => 'Hola, :name: esta es nuestra respuesta a su solicitud.',
            'outro' => 'Puede responder directamente a este correo si necesita alguna precisión.',
        ],
    ],
]);
