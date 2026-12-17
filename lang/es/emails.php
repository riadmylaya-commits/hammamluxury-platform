<?php

// Mensajes destinados a los clientes en español ; los mensajes de los espacios socio y administración (FR/EN únicamente) retoman el inglés.
return array_replace_recursive(require __DIR__.'/../en/emails.php', [
    'colon' => ':',
    'deadline_format' => 'l j \\d\\e F \\d\\e Y \\a \\l\\a\\s H:i',
    'created' => [
        'client_deadline' => 'Recibirá una respuesta a más tardar el :until (hora de Marruecos). Pasado ese plazo, la solicitud caduca automáticamente, sin ningún gasto, y se lo comunicamos por correo electrónico.',
        'client_last_minute_night' => 'Solicitud de última hora enviada fuera del horario de servicio: el establecimiento le responde a partir de las :open h, en los primeros :minutes minutos. Su reserva solo es válida después de su confirmación.',
        'client_last_minute' => 'Solicitud de última hora: el establecimiento debe responderle en :minutes minutos. Su reserva solo es válida después de su confirmación.',
        'last_minute_subject' => 'Última hora — ',
        'client_referenced' => ['subject' => 'Solicitud de reserva :ref — :spa', 'title' => 'Su solicitud :ref está registrada', 'intro' => 'Gracias, :name. HammamLuxury comprueba la disponibilidad con :spa y le responde por correo electrónico. No se debe ningún importe antes de la confirmación.'],
        'client' => ['subject' => 'Solicitud de reserva :ref — :spa', 'title' => 'Su solicitud :ref está registrada', 'intro' => 'Gracias, :name. :spa aceptará o rechazará su solicitud. Recibirá un correo electrónico en cuanto responda; su reserva solo es válida después de su confirmación.'],
    ],
    'confirmed' => [
        'client' => ['subject' => 'Reserva confirmada :ref — :spa', 'title' => 'Su reserva :ref está confirmada', 'intro' => 'Buenas noticias, :name: :spa ha confirmado su reserva. Los datos de contacto del establecimiento están disponibles en su página de seguimiento.'],
    ],
    'declined' => [
        'client_referenced' => ['subject' => 'Solicitud :ref no confirmada — :spa', 'title' => 'Su solicitud :ref no ha podido confirmarse', 'intro' => 'Lo sentimos, :name: :spa no ha podido confirmar esta solicitud. No se debe ningún importe; puede elegir otro horario u otro establecimiento en HammamLuxury.'],
        'client' => ['subject' => 'Solicitud :ref rechazada — :spa', 'title' => 'Su solicitud :ref no ha podido aceptarse', 'intro' => 'Lo sentimos, :name: :spa no puede atender esta solicitud. Puede elegir otro horario u otro establecimiento.'],
    ],
    'fee' => [
        'label' => 'Importe debido',
        'free' => 'Cancelación sin gastos: no hay ningún importe que pagar.',
        'none_due' => 'No se debe ningún gasto por esta solicitud.',
        'contact_on_tracking' => 'Los datos de contacto del establecimiento figuran en su página de seguimiento.',
        'due' => 'Gastos de cancelación debidos directamente al establecimiento: :amount. HammamLuxury no cobra ningún pago.',
        'settled' => 'Gastos de cancelación declarados pagados por el establecimiento: :amount. No queda ningún importe por pagar.',
    ],
    'cancelled' => [
        'client' => ['subject' => 'Reserva :ref cancelada — :spa', 'title' => 'Reserva :ref cancelada', 'intro' => 'Su reserva en :spa está cancelada.'],
    ],
    'cancelled_request' => [
        'client' => ['subject' => 'Solicitud :ref cancelada — :spa', 'title' => 'Solicitud :ref cancelada', 'intro' => 'Su solicitud en :spa está cancelada, sin gastos.'],
    ],
    'expired' => [
        'search_other' => 'Buscar otro spa',
        'client_referenced' => ['subject' => 'Solicitud :ref caducada — :spa', 'title' => 'Su solicitud :ref ha caducado', 'intro' => 'Lo sentimos, :name: no hemos podido confirmar su solicitud para :spa en el plazo previsto. No se debe ningún importe; puede renovar su solicitud o elegir otro establecimiento.'],
        'client' => ['subject' => 'Solicitud :ref caducada — :spa', 'title' => 'Su solicitud :ref ha caducado', 'intro' => 'Lo sentimos, :name: :spa no ha respondido en el plazo previsto. No se debe ningún importe; puede renovar su solicitud o elegir otro establecimiento.'],
    ],
    'cancellation' => [
        'reason' => 'Motivo indicado por el establecimiento',
        'decision_note' => 'Comentario de HammamLuxury',
        'response' => ['accepted' => 'ha aceptado', 'refused' => 'ha rechazado', 'none' => 'todavía no ha respondido'],
        'button' => ['client' => 'Responder desde mi reserva'],
        'requested' => [
            'client' => ['subject' => 'Solicitud de cancelación de :spa — reserva :ref', 'title' => ':spa solicita cancelar su reserva :ref', 'intro' => 'Hola, :name: el establecimiento :spa ha solicitado la cancelación de su reserva. De momento no se cancela nada: su reserva sigue confirmada mientras HammamLuxury no haya tomado una decisión. Indíquenos desde su página de seguimiento si acepta o rechaza esta cancelación.'],
        ],
        'refused' => [
            'client' => ['subject' => 'Su reserva :ref se mantiene — :spa', 'title' => 'Su reserva se mantiene', 'intro' => 'Buenas noticias, :name: HammamLuxury ha rechazado la solicitud de cancelación de :spa. Su reserva sigue confirmada.'],
        ],
        'proposed' => [
            'client' => ['subject' => 'Propuesta de nueva fecha — reserva :ref', 'title' => 'HammamLuxury le propone una nueva fecha', 'intro' => 'Hola, :name: a raíz de la solicitud de :spa, HammamLuxury le propone trasladar su reserva a la fecha indicada más abajo. Su reserva actual sigue confirmada mientras no haya aceptado. Puede aceptar o rechazar desde su página de seguimiento.'],
        ],
        'rescheduled' => [
            'client' => ['subject' => 'Su reserva :ref se ha trasladado — :spa', 'title' => 'Nueva fecha confirmada', 'intro' => 'Hola, :name: su reserva en :spa está confirmada en la nueva fecha indicada más abajo.'],
        ],
        'proposed_date' => 'Nueva fecha propuesta',
        'proposal_note' => 'Precisiones de HammamLuxury',
    ],
    'message' => [
        'button' => 'Abrir la conversación',
        'footer' => 'No responda a este correo: utilice la mensajería de HammamLuxury para que el intercambio quede vinculado a su expediente.',
        'client' => ['subject' => 'Nuevo mensaje de :spa — reserva :ref', 'title' => 'Nuevo mensaje de :spa', 'intro' => 'Hola, :name: el establecimiento le ha escrito sobre su reserva:'],
        'client_request' => ['subject' => 'Nuevo mensaje de :spa — solicitud :ref', 'title' => 'Nuevo mensaje de :spa', 'intro' => 'Hola, :name: el establecimiento le ha escrito sobre su solicitud:'],
    ],
    'review_invite' => [
        'subject' => '¿Cómo fue su experiencia en :spa?',
        'title' => 'Su opinión sobre :spa',
        'intro' => 'Hola, :name: gracias por su visita a :spa el :date. Comparta su experiencia en unos minutos: su opinión ayuda a los próximos clientes y al establecimiento.',
        'button' => 'Dar mi opinión',
        'footer' => 'Este enlace es personal y está vinculado a su reserva. HammamLuxury verifica las opiniones antes de publicarlas.',
    ],
    'recovery' => [
        'subject' => 'Su enlace de seguimiento de HammamLuxury',
        'title' => 'Su enlace de seguimiento',
        'intro' => 'Ha solicitado recuperar su reserva. Este es el enlace de su página de seguimiento: indica el estado de la reserva y le permite escribir al establecimiento.',
        'button' => 'Abrir la reserva :ref',
        'footer' => 'Si usted no ha realizado esta solicitud, ignore este correo: nadie más ha recibido este enlace y su reserva no ha cambiado.',
    ],
]);
