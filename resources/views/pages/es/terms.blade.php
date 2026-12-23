<h2>1. Objeto</h2>
<p>HammamLuxury («la Plataforma») pone en contacto a clientes con hammams, spas y centros de bienestar independientes («los Establecimientos») para reservar tratamientos, rituales y fórmulas en un horario determinado. HammamLuxury no es el prestador de los tratamientos: el servicio se realiza bajo la exclusiva responsabilidad del Establecimiento elegido.</p>
<p>Las presentes condiciones se aplican a todo uso del sitio y a toda reserva efectuada por su mediación. Se completan, para los Establecimientos asociados, con el contrato de colaboración aceptado en el momento de su inscripción. Los Establecimientos referenciados se publican con su acuerdo escrito, sin contrato comercial: su ficha lo menciona y toda solicitud se les transmite sujeta a confirmación de disponibilidad.</p>

<h2>2. Editor</h2>
<p>La Plataforma es @php($legal = \App\Support\LegalIdentity::values())editada por {!! $legal['company_name'] !!}, {!! $legal['legal_form'] !!}, RC {!! $legal['rc_city'] !!} n.º {!! $legal['rc_number'] !!}, ICE {!! $legal['ice'] !!}, domicilio social: {!! $legal['address'] !!}, Marruecos (véase el <a href="{{ route('page', 'mentions-legales') }}">aviso legal</a>). Contacto: <a href="{{ route('contact') }}">formulario de contacto</a>.</p>

<h2>3. Reserva</h2>
<ul>
    <li>La reserva se realiza sin crear una cuenta, a partir de su nombre, correo electrónico y número de teléfono (WhatsApp).</li>
    <li>La disponibilidad mostrada se calcula en tiempo real según las cabinas, las piscinas y los terapeutas declarados por el Establecimiento. Un horario solo queda reservado de forma definitiva con la <b>confirmación del Establecimiento</b>, que recibe por correo electrónico.</li>
    <li>Sin respuesta del Establecimiento en el plazo indicado en el momento de la solicitud, esta caduca automáticamente y se le informa de ello. En ese caso no debe ningún importe.</li>
    <li>Un enlace de seguimiento personal le permite consultar su reserva, comunicarse con el Establecimiento y, en su caso, cancelarla. Este enlace es confidencial: no lo comparta.</li>
</ul>

<h2>4. Precios y pago</h2>
<ul>
    <li>Los precios se muestran en dírhams marroquíes (MAD), impuestos incluidos, por persona o por fórmula según la indicación de la ficha. Las opciones («extras») son facultativas y se detallan antes de validar.</li>
    <li>El precio indicado en el momento de la solicitud es el que figura en su confirmación; el Establecimiento no puede modificarlo después de la confirmación.</li>
    <li>Salvo indicación contraria en la ficha, <b>el pago se efectúa directamente al Establecimiento</b>, el día de la cita. HammamLuxury no cobra ningún pago por cuenta del cliente en esta fase.</li>
</ul>

<h2>5. Cancelación y ausencia</h2>
<ul>
    <li>No se aplica ningún gasto de cancelación mientras el Establecimiento no haya confirmado su solicitud: hasta entonces, puede cancelarla libremente. Las condiciones de cancelación solo se aplican a una reserva confirmada.</li>
    <li>Puede cancelar gratuitamente desde su enlace de seguimiento hasta el plazo indicado en la ficha del Establecimiento (expresado en horas antes de la cita). Pasado ese plazo, la cancelación sigue siendo posible, pero <b>el 100 % del importe de la reserva se sigue debiendo al Establecimiento</b>.@if (config('hl.features.non_refundable')) Con la tarifa «No reembolsable», el 100 % del importe se debe al Establecimiento sea cual sea la fecha de cancelación.@endif</li>
    <li>Los gastos de cancelación se deben <b>directamente al Establecimiento</b>, que se encarga él solo de su cobro y puede renunciar a ellos. HammamLuxury no cobra ningún importe al cliente. Las condiciones mostradas y aceptadas en el momento de su solicitud (plazo, tarifa, importe) permanecen vinculadas a su reserva.</li>
    <li>Cuando la ficha indica «Condiciones de cancelación por confirmar», el Establecimiento aún no ha indicado su plazo en HammamLuxury: sus condiciones se le precisan previa solicitud, HammamLuxury no aplica ningún gasto de cancelación y puede cancelar en cualquier momento desde su enlace de seguimiento.</li>
    <li>Un Establecimiento no puede cancelar por sí solo una reserva confirmada: debe presentar una solicitud motivada, se le informa a usted y puede dar su opinión, y después HammamLuxury decide. En caso de cancelación por iniciativa del Establecimiento, no se le cobra ningún gasto.</li>
    <li>En caso de ausencia sin cancelación («no presentado»), el Establecimiento puede señalarlo; las ausencias repetidas pueden dar lugar a la limitación de sus futuras solicitudes.</li>
</ul>

<h2>6. Opiniones</h2>
<p>Solo los clientes cuyo servicio ha tenido lugar efectivamente pueden ser invitados a dejar una opinión. Las opiniones se revisan antes de publicarse; se rechazan los contenidos injuriosos, ajenos al tema, falsos o que contengan datos personales. Los Establecimientos no pueden modificar ni suprimir una opinión.</p>

<h2>7. Obligaciones del cliente</h2>
<p>Se compromete a facilitar datos de contacto exactos, a respetar el reglamento interno del Establecimiento (horarios, vestimenta, higiene, contraindicaciones médicas) y a avisar al Establecimiento de cualquier situación particular (embarazo, alergia, movilidad reducida) antes del tratamiento. El Establecimiento puede negarse a prestar un servicio por motivos de seguridad o de salud.</p>

<h2>8. Responsabilidad</h2>
<p>HammamLuxury se esfuerza por garantizar la exactitud de la información publicada, que es facilitada por los Establecimientos y verificada en el momento de su validación. HammamLuxury no podrá ser considerada responsable de la ejecución de los tratamientos, de los daños ocurridos en el Establecimiento ni de una indisponibilidad temporal del sitio. La responsabilidad de HammamLuxury, si llegara a ser exigida, se limitaría al importe del servicio en cuestión.</p>

<h2>9. Propiedad intelectual</h2>
<p>La marca HammamLuxury, el sitio, sus textos y su identidad gráfica están protegidos. Las fotografías y descripciones de los Establecimientos siguen siendo propiedad de sus titulares. En el caso de los Establecimientos asociados, su difusión está autorizada por el contrato de colaboración; en el de los Establecimientos referenciados, está autorizada por su acuerdo escrito, tras verificar los derechos de uso de las fotografías, con el único fin de presentar el Establecimiento, que puede solicitar su modificación o retirada en cualquier momento (tramitación en 48 horas hábiles).</p>

<h2>10. Datos personales</h2>
<p>El tratamiento de sus datos se describe en la <a href="{{ route('page', 'confidentialite') }}">política de privacidad</a>.</p>

<h2>11. Modificación y derecho aplicable</h2>
<p>HammamLuxury puede modificar estas condiciones; la versión aplicable es la que esté en línea en el momento de la reserva. Las presentes condiciones se rigen por el derecho marroquí. En caso de litigio, se buscará una solución amistosa antes de cualquier acción ante los tribunales competentes de {!! $legal['court_city'] !!}.</p>
