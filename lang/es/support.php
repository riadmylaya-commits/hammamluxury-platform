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
], [
    // Espaces partenaire et administrateur
    'nav' => 'Asistencia',
    'title' => 'Asistencia',
    'admin_nav' => 'Solicitudes de asistencia',
    'admin_single' => 'solicitud de asistencia',
    'intro' => '¿Tiene algún problema con su espacio de socio? Descríbalo a continuación: cada solicitud queda registrada, recibirá un acuse de recibo por correo electrónico y le responderemos por escrito. La asistencia se presta únicamente por escrito.',
    'actions' => 'Acciones',
    'reference' => 'Referencia',
    'subject' => 'Asunto',
    'description' => 'Describa la dificultad encontrada',
    'description_help' => 'Indique, si es posible, la página afectada, la referencia de la reserva y lo que ha intentado.',
    'from' => 'Solicitante',
    'spa' => 'Establecimiento',
    'status' => 'Estado',
    'received_at' => 'Recibida el',
    'send' => 'Enviar mi solicitud',
    'sent' => 'Solicitud :ref registrada. Se le ha enviado un acuse de recibo por correo electrónico.',
    'my_requests' => 'Mis solicitudes',
    'show_more' => 'Mostrar las solicitudes más antiguas',
    'none' => 'Ninguna solicitud por el momento.',
    'history' => 'Historial de mensajes',
    'no_reply' => 'Aún sin respuesta.',
    'follow_up' => 'Añadir una precisión',
    'follow_up_sent' => 'Precisión enviada.',
    'reply' => 'Responder',
    'reply_body' => 'Su respuesta (enviada por correo electrónico al solicitante)',
    'reply_sent' => 'Respuesta enviada y añadida al historial.',
    'set_status' => 'Cambiar el estado',
    'status_updated' => 'Estado actualizado.',
    'message' => 'Mensaje',
    'senders' => [
        'requester' => 'Solicitante',
    ],
    'sources' => [
        'client' => 'Cliente (formulario de contacto)',
        'partner' => 'Socio',
    ],
    'statuses' => [
        'new' => 'Nueva',
        'in_progress' => 'En curso',
        'resolved' => 'Resuelta',
    ],
    'subjects' => [
        'bookings' => 'Reservas',
        'availability' => 'Disponibilidad y horarios',
        'cancellations' => 'Cancelaciones',
        'account' => 'Acceso a la cuenta',
        'listing' => 'Mi ficha (fotos, tratamientos, tarifas)',
        'billing' => 'Facturación',
        'other' => 'Otro',
    ],
    'faq_title' => 'Preguntas frecuentes',
    'faq' => [
        0 => [
            'q' => '¿Cómo acepto o rechazo una solicitud de reserva?',
            'a' => 'Abra «Solicitudes y reservas», después la solicitud «Pendiente», y elija Aceptar o Rechazar. Se avisa automáticamente al cliente por correo electrónico.',
        ],
        1 => [
            'q' => '¿De cuánto tiempo dispongo para responder?',
            'a' => 'La hora límite se indica en el correo de cada solicitud. El plazo solo corre cuando HammamLuxury (8 h – 21 h) y su establecimiento están abiertos a la vez; nada caduca por la noche ni en un día de cierre. Sin respuesta, la solicitud caduca automáticamente y el horario queda libre.',
        ],
        2 => [
            'q' => '¿Cómo modifico mi horario o bloqueo una franja?',
            'a' => 'El horario se modifica en «Ficha del establecimiento». Para un cierre puntual o una franja ya ocupada por otra vía, utilice «Cierres e indisponibilidades».',
        ],
        3 => [
            'q' => 'Un cliente quiere cancelar o modificar su reserva, ¿qué hago?',
            'a' => 'El cliente puede cancelar desde su página de seguimiento, según sus condiciones de cancelación. También puede escribirle mediante la mensajería de la reserva. Cada establecimiento sigue siendo responsable de sus servicios y de sus citas.',
        ],
        4 => [
            'q' => 'No consigo iniciar sesión.',
            'a' => 'Utilice «¿Ha olvidado su contraseña?» en la página de inicio de sesión: se le enviará un enlace por correo electrónico. Si la dirección de su cuenta ha cambiado, escríbanos desde el formulario de contacto del sitio.',
        ],
        5 => [
            'q' => '¿Cómo funciona la facturación?',
            'a' => 'El cliente paga directamente a su establecimiento. Cualquier comisión es objeto de un acuerdo escrito aparte; sus extractos y facturas, cuando existen, se encuentran en el apartado «Finanzas».',
        ],
    ],
    'mail' => [
        'ack' => [
            'partner_hint' => 'Puede seguir esta solicitud y añadir una precisión en el apartado «Asistencia» de su espacio de socio.',
        ],
        'admin' => [
            'subject' => '[Asistencia :ref] :subject',
            'title' => 'Solicitud de asistencia :ref',
            'intro' => 'Hay una solicitud de asistencia pendiente en la administración (apartado «Solicitudes de asistencia»). Puede responderla cuando lo desee.',
        ],
    ],
]);
