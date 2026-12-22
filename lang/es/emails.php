<?php

// Mensajes destinados a los clientes en español ; los mensajes de los espacios socio y administración (FR/EN únicamente) retoman el inglés.
return array_replace_recursive(require __DIR__.'/../en/emails.php', [
    'colon' => ':',
    'deadline_format' => 'l j \\d\\e F \\d\\e Y \\a \\l\\a\\s H:i',
    'rows' => ['initial' => 'Importe inicial', 'due' => 'Importe debido', 'payment' => 'Pago', 'pay_direct' => 'Directamente en el establecimiento, in situ. HammamLuxury no cobra ningún pago.', 'pay_direct_partner' => 'El cliente paga directamente en su establecimiento. HammamLuxury no cobra ningún pago.', 'time' => 'Horario', 'services' => 'Servicios', 'total' => 'Importe total', 'cancellation_terms' => 'Condiciones de cancelación'],
    'created' => [
        'client_deadline' => 'Recibirá una respuesta a más tardar el :until (hora de Marruecos). Pasado ese plazo, la solicitud caduca automáticamente, sin ningún gasto, y se lo comunicamos por correo electrónico.',
        'client_last_minute_night' => 'Solicitud de última hora enviada fuera del horario de respuesta: el plazo de respuesta de :minutes minutos empieza el :start. El establecimiento puede responder antes. Su reserva solo es válida después de su confirmación.',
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
], [
    // Espaces partenaire et administrateur
    'created' => [
        'partner_last_minute_night' => 'ÚLTIMA HORA: solicitud recibida fuera del horario de respuesta. Responda a partir del :start, en los primeros :minutes minutos. Sin respuesta, la solicitud caduca y el horario queda libre; nada se confirma automáticamente.',
        'partner_last_minute' => 'ÚLTIMA HORA: el tratamiento empieza pronto. Responda en un plazo de :minutes minutos. Sin respuesta, la solicitud caduca y el horario queda libre; nada se confirma automáticamente.',
        'partner_last_minute_deadline' => 'Sin respuesta antes del :until (plazo de :minutes minutos, contado cuando HammamLuxury, de :open h a :close h, y el establecimiento están abiertos a la vez, hora de Marruecos), la solicitud caducará automáticamente y el horario quedará libre.',
        'admin' => [
            'subject' => 'Nueva solicitud :ref por verificar',
            'title' => 'Nueva solicitud :ref por verificar con :spa',
            'intro' => 'Acaba de llegar una nueva solicitud para :spa (ficha gestionada por HammamLuxury). Llame al establecimiento (:phone · WhatsApp :whatsapp) para verificar la disponibilidad, el tratamiento y la tarifa, y después acepte o rechace la solicitud en la administración.',
            'deadline' => 'Sin decisión antes del :until (plazo de :hours h, contado cuando HammamLuxury y el establecimiento están abiertos a la vez), la solicitud caducará automáticamente y se informará al cliente.',
        ],
        'partner' => [
            'subject' => 'Nueva solicitud :ref',
            'title' => 'Nueva solicitud de reserva :ref',
            'intro' => 'Acaba de llegar una nueva solicitud para :spa. Acceda a su espacio de socio para aceptarla o rechazarla.',
            'deadline' => 'Sin respuesta antes del :until (plazo de :hours h, contado cuando HammamLuxury, de :open h a :close h, y el establecimiento están abiertos a la vez, hora de Marruecos), la solicitud caducará automáticamente y el horario quedará libre.',
        ],
    ],
    'confirmed' => [
        'admin' => [
            'subject' => 'Reserva :ref confirmada',
            'title' => 'Reserva :ref confirmada',
            'intro' => 'Ha confirmado esta reserva para :spa tras verificarla con el establecimiento.',
        ],
        'partner' => [
            'subject' => 'Reserva :ref confirmada',
            'title' => 'Reserva :ref confirmada',
            'intro' => 'Ha confirmado esta reserva para :spa.',
        ],
    ],
    'declined' => [
        'admin' => [
            'subject' => 'Solicitud :ref no confirmada',
            'title' => 'Solicitud :ref no confirmada',
            'intro' => 'Ha rechazado esta solicitud para :spa. Se ha informado al cliente.',
        ],
        'partner' => [
            'subject' => 'Solicitud :ref rechazada',
            'title' => 'Solicitud :ref rechazada',
            'intro' => 'Ha rechazado esta solicitud para :spa. El horario queda libre.',
        ],
    ],
    'partner_button' => 'Abrir en mi espacio',
    'cancelled' => [
        'admin' => [
            'subject' => 'Reserva :ref cancelada',
            'title' => 'Reserva :ref cancelada',
            'intro' => 'La reserva :ref para :spa ha sido cancelada. Recuerde avisar al establecimiento si la había confirmado por teléfono.',
        ],
        'partner' => [
            'subject' => 'Reserva :ref cancelada',
            'title' => 'Reserva :ref cancelada',
            'intro' => 'La reserva de :name en :spa ha sido cancelada. El horario queda libre.',
        ],
    ],
    'cancelled_request' => [
        'admin' => [
            'subject' => 'Solicitud :ref cancelada',
            'title' => 'Solicitud :ref cancelada',
            'intro' => 'La solicitud :ref para :spa ha sido cancelada antes de su confirmación.',
        ],
        'partner' => [
            'subject' => 'Solicitud :ref cancelada',
            'title' => 'Solicitud :ref cancelada',
            'intro' => 'La solicitud de :name en :spa ha sido cancelada antes de su confirmación. El horario queda libre.',
        ],
    ],
    'expired' => [
        'admin' => [
            'subject' => 'Solicitud :ref caducada',
            'title' => 'Solicitud :ref caducada sin decisión',
            'intro' => 'La solicitud de :name para :spa ha caducado sin decisión en la administración. Se ha informado al cliente.',
        ],
        'partner' => [
            'subject' => 'Solicitud :ref caducada',
            'title' => 'Solicitud :ref caducada sin respuesta',
            'intro' => 'La solicitud de :name para :spa ha caducado por falta de respuesta. El horario queda libre. Procure atender sus solicitudes con mayor rapidez para no perder clientes.',
        ],
    ],
    'partner_invite' => [
        'subject' => 'Su acceso al espacio de socio de HammamLuxury: :spa',
        'title' => 'Le damos la bienvenida a HammamLuxury',
        'intro' => 'Hola, :name: se le ha asignado la ficha «:spa». Defina su contraseña para acceder a su espacio de socio: reservas, calendario, tratamientos y disponibilidad.',
        'button' => 'Definir mi contraseña',
        'expires' => 'Este enlace es válido durante :hours horas. Transcurrido ese plazo, solicite un nuevo enlace desde la página «¿Ha olvidado su contraseña?»: :url',
        'scope' => 'Su identificador es la dirección de correo electrónico a la que se ha enviado este mensaje. Solo tiene acceso a los establecimientos de su cuenta.',
    ],
    'spa' => [
        'reason' => 'Motivo',
        'submitted' => [
            'subject' => 'Nueva ficha por validar: :spa',
            'title' => 'Nueva ficha por validar',
            'intro' => 'El socio :partner ha enviado la ficha «:spa» (:city) para su validación.',
            'button' => 'Abrir en la administración',
        ],
        'published' => [
            'subject' => 'Su establecimiento :spa ya está en línea',
            'title' => '¡Enhorabuena, :spa está publicado!',
            'intro' => 'Nuestro equipo ha validado su ficha, que ya es visible para los clientes. Recibirá las solicitudes de reserva por correo electrónico.',
            'button' => 'Acceder a mi espacio de socio',
        ],
        'refused' => [
            'subject' => 'Su ficha :spa requiere modificaciones',
            'title' => 'Se necesitan modificaciones',
            'intro' => 'Nuestro equipo ha examinado la ficha «:spa» y no puede publicarla tal como está. Corrija los puntos siguientes y vuelva a enviarla para su validación.',
            'button' => 'Completar mi ficha',
        ],
    ],
    'cancellation' => [
        'button' => [
            'partner' => 'Ver la reserva',
            'admin' => 'Tramitar la solicitud',
        ],
        'requested' => [
            'admin' => [
                'subject' => 'Solicitud de cancelación :ref: :spa',
                'title' => 'Nueva solicitud de cancelación',
                'intro' => 'El establecimiento :spa solicita la cancelación de la reserva de :name. Se ha informado al cliente; la decisión final le corresponde a usted.',
            ],
        ],
        'client_response' => [
            'admin' => [
                'subject' => 'Respuesta del cliente: solicitud de cancelación :ref',
                'title' => 'El cliente ha respondido',
                'intro' => 'El cliente :name :response la solicitud de cancelación de :spa. Ya puede tomar la decisión final.',
            ],
            'partner' => [
                'subject' => 'Respuesta del cliente: solicitud de cancelación :ref',
                'title' => 'El cliente ha respondido a su solicitud',
                'intro' => 'El cliente :name :response su solicitud de cancelación. HammamLuxury tomará la decisión final; hasta entonces, la reserva sigue confirmada.',
            ],
        ],
        'refused' => [
            'partner' => [
                'subject' => 'Solicitud de cancelación :ref rechazada',
                'title' => 'Su solicitud de cancelación ha sido rechazada',
                'intro' => 'HammamLuxury ha rechazado su solicitud de cancelación de la reserva de :name. La reserva sigue confirmada: le rogamos que reciba al cliente como estaba previsto.',
            ],
        ],
        'rescheduled' => [
            'partner' => [
                'subject' => 'Reserva :ref trasladada a una nueva fecha',
                'title' => 'El cliente ha aceptado la nueva fecha',
                'intro' => 'El cliente :name ha aceptado la nueva fecha propuesta por HammamLuxury. La reserva queda confirmada en el horario indicado a continuación y la solicitud de cancelación queda cerrada.',
            ],
            'admin' => [
                'subject' => 'Nueva fecha aceptada: reserva :ref',
                'title' => 'El cliente ha aceptado la nueva fecha',
                'intro' => 'El cliente :name ha aceptado la nueva fecha para la reserva en :spa. La solicitud de cancelación queda cerrada.',
            ],
        ],
        'proposal_refused' => [
            'admin' => [
                'subject' => 'Nueva fecha rechazada: solicitud de cancelación :ref',
                'title' => 'El cliente ha rechazado la nueva fecha',
                'intro' => 'El cliente :name ha rechazado la nueva fecha propuesta para la reserva en :spa. La reserva original sigue confirmada; la decisión final le corresponde a usted.',
            ],
        ],
        'reminder' => [
            'admin' => [
                'subject' => 'Recordatorio: solicitud de cancelación :ref sin decisión (cita mañana)',
                'title' => 'Solicitud de cancelación que debe tramitarse antes de la cita',
                'intro' => 'La solicitud de cancelación del establecimiento :spa para la reserva :ref aún no ha recibido una decisión y la cita tendrá lugar en menos de 24 horas. Le rogamos que decida antes del servicio.',
            ],
        ],
        'arbitration' => [
            'admin' => [
                'subject' => 'Por arbitrar: reserva :ref pasada con una solicitud de cancelación abierta',
                'title' => 'Decisión necesaria: ¿servicio realizado o cancelado?',
                'intro' => 'La cita de la reserva :ref (:spa) ya ha pasado y una solicitud de cancelación del establecimiento seguía sin respuesta. El cierre automático y la comisión quedan en suspenso hasta su decisión.',
            ],
        ],
    ],
    'guest_report' => [
        'subject' => 'Incidencia con un cliente: reserva :ref (:spa)',
        'title' => 'Nueva incidencia sobre el comportamiento de un cliente',
        'intro' => 'El establecimiento :spa ha comunicado un incidente relativo al cliente de la reserva :ref. No se toma ninguna medida automática: le rogamos que examine la incidencia.',
        'category' => 'Motivo',
        'button' => 'Ver la incidencia',
    ],
    'message' => [
        'partner' => [
            'subject' => 'Nuevo mensaje del cliente: reserva :ref',
            'title' => 'Nuevo mensaje de :name',
            'intro' => 'El cliente de la reserva :ref en :spa le ha escrito:',
        ],
        'partner_request' => [
            'subject' => 'Nuevo mensaje del cliente: solicitud :ref',
            'title' => 'Nuevo mensaje de :name',
            'intro' => 'El cliente de la solicitud :ref en :spa le ha escrito:',
        ],
    ],
    'billing' => [
        'credit_note_issued' => [
            'subject' => '[Facturación] Nota de crédito :number sobre la factura :invoice',
            'title' => 'Nota de crédito emitida',
            'intro' => 'HammamLuxury ha emitido la nota de crédito :number por un importe de :total sobre su factura :invoice. El PDF está disponible en su espacio de socio (Finanzas › Facturas). El saldo pendiente de la factura es de :balance.',
        ],
        'credit_note_pdf_failed' => [
            'subject' => '[Facturación] Error al generar el PDF de la nota de crédito :number',
            'title' => 'PDF de la nota de crédito con error',
            'intro' => 'No se ha podido generar el PDF de la nota de crédito :number (factura :invoice); la nota de crédito sigue emitida. Hay programado un reintento automático (hl:billing-credit-note-retry). Error: :error',
        ],
        'credit_applied' => [
            'subject' => '[Facturación] Crédito de :amount aplicado a la factura :number',
            'title' => 'Crédito aplicado',
            'intro' => 'Se ha aplicado un crédito de :amount (origen: :source) a su factura :number. Saldo pendiente: :balance. Resto disponible de este crédito: :remaining.',
        ],
        'credit_refunded' => [
            'subject' => '[Facturación] Reembolso de :amount registrado',
            'title' => 'Reembolso registrado',
            'intro' => 'HammamLuxury ha registrado un reembolso de :amount (origen: :source) efectuado el :refund_on mediante :method, referencia :reference. Resto disponible de este crédito: :remaining.',
        ],
        'corrections_overdue' => [
            'subject' => '[Facturación] Corrección posterior a la emisión pendiente desde hace :age días (factura :number)',
            'title' => 'Corrección posterior a la emisión por tramitar',
            'intro' => 'Una corrección negativa de :amount sobre la reserva :reference (factura :number, :partner) espera una nota de crédito desde hace :age días, por encima del plazo objetivo de :due_days días. No se ha realizado ninguna acción automática: cree la nota de crédito desde Finanzas › Correcciones posteriores a la emisión.',
        ],
        'receipt_line' => 'Su recibo :receipt puede descargarse en su espacio de socio.',
        'statement_available' => [
            'subject' => 'Extracto provisional de comisiones: :period',
            'title' => 'Su extracto provisional de :period está disponible',
            'intro' => 'El extracto provisional de las comisiones de HammamLuxury de :partner correspondiente a :period puede consultarse en su espacio de socio, apartado Finanzas. Este documento no es una factura.',
            'window' => 'Puede revisar cada línea y reclamar una comisión hasta el día :day del mes, incluido. Una reclamación abierta retira del extracto únicamente la reserva afectada.',
        ],
        'dispute_opened' => [
            'subject' => '[Facturación] Reclamación recibida: :booking',
            'title' => 'Nueva reclamación de comisión',
            'intro' => 'El socio :partner reclama la comisión de la reserva :booking. La línea se retira del extracto facturable hasta su decisión en la administración (Finanzas › Reclamaciones).',
        ],
        'dispute_decided' => [
            'subject' => 'Decisión sobre su reclamación: :booking',
            'title' => 'Su reclamación ha sido examinada',
            'intro' => 'HammamLuxury ha tomado una decisión sobre la reclamación de la reserva :booking: :decision. El detalle puede consultarse en su espacio de socio, apartado Finanzas.',
        ],
        'invoice_issued' => [
            'subject' => 'Factura :number: comisiones de HammamLuxury :period',
            'title' => 'Su factura :number está disponible',
            'intro' => 'Se ha emitido la factura :number de las comisiones de HammamLuxury de :partner correspondiente al periodo :period. El PDF puede descargarse en su espacio de socio, apartado Finanzas › Facturas. Importe con IVA: :total, que debe pagarse antes del :due por transferencia bancaria o en efectivo contra recibo.',
        ],
        'invoice_pdf_failed' => [
            'subject' => '[Facturación] Error al generar el PDF: :number',
            'title' => 'PDF de la factura no generado',
            'intro' => 'La factura :number (:partner, :period) está emitida, pero no se ha podido generar su PDF. No se ha creado una segunda factura; la generación se reintenta automáticamente (hl:billing-pdf-retry). Solo se avisará al socio cuando el PDF esté listo.',
        ],
        'payment_partial' => [
            'subject' => 'Pago registrado en la factura :number: saldo pendiente :balance',
            'title' => 'Pago de :amount registrado',
            'intro' => 'Se ha registrado un pago de :amount (:method, :paid_on) en su factura :number (:period). El saldo pendiente es de :balance. El detalle de los pagos puede consultarse en su espacio de socio, apartado Finanzas › Facturas.',
        ],
        'payment_received' => [
            'subject' => 'Factura :number saldada: gracias',
            'title' => 'Su factura :number está saldada',
            'intro' => 'Hemos recibido su pago de :amount (:method, :paid_on). La factura :number (:period) queda íntegramente pagada. :receipt_line',
        ],
        'overpayment_detected' => [
            'subject' => '[Facturación] Pago en exceso de :total en la factura :number',
            'title' => 'Pago en exceso constatado',
            'intro' => 'El pago de :amount registrado en la factura :number (:partner) supera el importe adeudado en :total. La factura está saldada; el excedente figura en Finanzas › Pagos en exceso y debe regularizarse manualmente (ninguna aplicación automática).',
        ],
        'receipt_pdf_failed' => [
            'subject' => '[Facturación] Error al generar el recibo :receipt',
            'title' => 'Recibo de efectivo no generado',
            'intro' => 'No se ha podido generar el recibo :receipt (factura :number): :error. El pago y el número de recibo se conservan; la generación se reintenta automáticamente (hl:billing-receipt-retry) y solo se avisará al socio cuando el recibo esté listo.',
        ],
        'reminder_before_due' => [
            'subject' => 'Recordatorio: factura :number por pagar antes del :due',
            'title' => 'Vencimiento dentro de 5 días',
            'intro' => 'La factura :number (:period) vence el :due. Saldo pendiente: :balance. Pago por transferencia bancaria o en efectivo contra recibo, dentro del límite legal.',
        ],
        'reminder_due' => [
            'subject' => 'Recordatorio: la factura :number vence hoy',
            'title' => 'Vencimiento hoy',
            'intro' => 'La factura :number (:period) vence hoy (:due). Saldo pendiente: :balance. Si su pago ya está en curso, no tenga en cuenta este recordatorio.',
        ],
        'reminder_late_1' => [
            'subject' => 'Recordatorio: factura :number con retraso en el pago',
            'title' => 'Factura con retraso (7 días)',
            'intro' => 'La factura :number (:period), vencida el :due, sigue impagada. Saldo pendiente: :balance. Le rogamos que efectúe el pago o que nos contacte si ha surgido alguna dificultad.',
        ],
        'reminder_late_2' => [
            'subject' => 'Último recordatorio: factura :number (15 días de retraso)',
            'title' => 'Factura con retraso (15 días)',
            'intro' => 'A pesar de nuestros recordatorios, la factura :number (:period), vencida el :due, sigue impagada. Saldo pendiente: :balance. A falta de pago, HammamLuxury podrá suspender la visibilidad de sus establecimientos conforme a las condiciones para socios.',
        ],
        'invoice_late' => [
            'subject' => '[Facturación] Factura :number impagada desde hace 15 días: :partner',
            'title' => 'Impago a 15 días',
            'intro' => 'La factura :number (:partner, :period), vencida el :due, sigue impagada tras el último recordatorio. Saldo pendiente: :balance.',
        ],
        'footer' => 'Mensaje automático de la plataforma HammamLuxury; la facturación real no está activa mientras no se haya validado su activación.',
    ],
    'refund_request' => [
        'amount' => 'Importe declarado',
        'reason' => 'Motivo',
        'decision_note' => 'Comentario de HammamLuxury',
        'no_payment' => 'El reembolso lo efectúa el establecimiento directamente al cliente: HammamLuxury no cobra ni reembolsa ningún importe.',
        'requested' => [
            'subject' => 'Solicitud de reembolso por validar: :ref (:spa)',
            'title' => 'Solicitud de reembolso por validar: :ref',
            'intro' => ':spa declara un reembolso al cliente. La comisión no cambia mientras la solicitud no sea aceptada.',
            'button' => 'Ver las solicitudes',
        ],
        'accepted' => [
            'subject' => 'Solicitud de reembolso aceptada: :ref',
            'title' => 'Solicitud de reembolso aceptada: :ref',
            'intro' => 'HammamLuxury ha aceptado su solicitud. La comisión se recalcula sobre el importe restante; si la reserva ya está facturada, la diferencia se regularizará mediante una nota de crédito.',
            'button' => 'Ver la reserva',
        ],
        'refused' => [
            'subject' => 'Solicitud de reembolso rechazada: :ref',
            'title' => 'Solicitud de reembolso rechazada: :ref',
            'intro' => 'HammamLuxury no ha aceptado su solicitud. La comisión de esta reserva no cambia.',
            'button' => 'Ver la reserva',
        ],
    ],
]);
