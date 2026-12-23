<h2>1. Responsable del tratamiento</h2>
<p>@php($legal = \App\Support\LegalIdentity::values()){!! $legal['company_name'] !!} ({!! $legal['legal_form'] !!}, {!! $legal['address'] !!}, Marruecos — nombre comercial HammamLuxury; contacto: {!! $legal['email'] !!}) es responsable de los tratamientos descritos a continuación, de conformidad con la ley marroquí n.º 09-08 relativa a la protección de las personas físicas en lo que respecta al tratamiento de datos de carácter personal y, para los residentes en la Unión Europea, con el RGPD.</p>

<h2>2. Datos recogidos</h2>
<ul>
    <li><b>Reserva</b>: nombre, apellidos, correo electrónico, número de teléfono (y prefijo), hotel o lugar de estancia (opcional), idioma, observaciones que decida transmitirnos, detalle del servicio reservado.</li>
    <li><b>Mensajería</b>: contenido de los mensajes intercambiados con el Establecimiento a través de la Plataforma.</li>
    <li><b>Contacto</b>: nombre, correo electrónico y contenido de su solicitud.</li>
    <li><b>Datos técnicos</b>: dirección IP, fecha y hora y registros de seguridad necesarios para el buen funcionamiento y la lucha contra el fraude.</li>
    <li><b>Huella de conexión</b>: cuando envía una solicitud de reserva, la Plataforma registra junto a ella una huella cifrada y no reversible de su dirección de conexión (dirección IP). La dirección en sí no figura en ella y no puede recuperarse a partir de ella.</li>
</ul>
<p>La Plataforma no recoge ningún dato bancario: el pago se efectúa en el Establecimiento.</p>

<h2>3. Finalidades y bases legales</h2>
<ul>
    <li>Tramitar y seguir su reserva, transmitirla al Establecimiento, enviarle los correos de seguimiento de su solicitud (recepción, confirmación, rechazo, cancelación, caducidad) (ejecución del contrato).</li>
    <li>Permitir los intercambios con el Establecimiento y la tramitación de las cancelaciones (ejecución del contrato).</li>
    <li>Invitarle a dejar una opinión después de un servicio realizado (interés legítimo; puede ignorarla).</li>
    <li>Prevenir los abusos, proteger la Plataforma y cumplir nuestras obligaciones legales (interés legítimo, obligación legal).</li>
</ul>
<p>No enviamos boletines ni publicidad sin su consentimiento expreso.</p>

<h2>4. Destinatarios</h2>
<ul>
    <li><b>El Establecimiento reservado</b> recibe la información necesaria para la acogida: nombre, apellidos, teléfono, idioma, hotel, observaciones y detalle del servicio. <b>Su dirección de correo electrónico personal no se le comunica</b>: los intercambios pasan por la mensajería de la Plataforma. En el caso de un establecimiento referenciado, el equipo de HammamLuxury le transmite esta información por teléfono o WhatsApp, únicamente para verificar y confirmar su solicitud.</li>
    <li>Nuestros proveedores técnicos (alojamiento del servidor en la Unión Europea, envío de correos electrónicos), que actúan siguiendo nuestras instrucciones.</li>
    <li>Las autoridades, únicamente previo requerimiento legal.</li>
</ul>
<p>Sus datos no se venden ni se alquilan.</p>

<h2>5. Plazo de conservación</h2>
<ul>
    <li>Datos de reserva y de mensajería: el tiempo necesario para el seguimiento, y después archivo limitado a las obligaciones contables y de prueba ({!! $legal['retention'] !!}).</li>
    <li>Solicitudes de contacto: 12 meses después de la última respuesta.</li>
    <li>Registros técnicos: 12 meses como máximo.</li>
    <li>Huella de conexión: se utiliza únicamente para limitar el número de solicitudes pendientes de un mismo cliente y evitar el envío repetido de una solicitud idéntica, sin que un tercero pueda bloquear a un cliente introduciendo su dirección de correo electrónico. No se utiliza con fines de seguimiento ni de publicidad, ni se comunica al establecimiento ni a terceros. Se borra en cuanto la solicitud es rechazada, cancelada o caduca y, en el caso de una reserva confirmada, en cuanto esta finaliza o se cancela.</li>
</ul>

<h2>6. Sus derechos</h2>
<p>Dispone de un derecho de acceso, rectificación, supresión, oposición y limitación, así como del derecho a retirar su consentimiento cuando este sea la base del tratamiento. Para ejercerlo, utilice el <a href="{{ route('contact') }}">formulario de contacto</a> indicando el correo electrónico utilizado en la reserva. También puede dirigirse a la CNDP (Marruecos) o a la autoridad de control de su país de residencia.</p>

<h2>7. Cookies</h2>
<p>La Plataforma solo utiliza cookies estrictamente necesarias: sesión, seguridad (token anti-CSRF) y memorización del idioma. No se deposita ninguna cookie publicitaria ni de seguimiento de terceros. El mapa de los Establecimientos se muestra a partir de teselas de OpenStreetMap; su dirección IP se transmite entonces a ese servicio para cargar las imágenes.</p>

<h2>8. Seguridad</h2>
<p>Los intercambios están cifrados (HTTPS), el acceso al seguimiento de la reserva se realiza mediante un enlace personal no predecible, los espacios Socio y Administración están protegidos con contraseña y las acciones sensibles quedan registradas.</p>

<h2>9. Actualización</h2>
<p>Esta política puede modificarse; la fecha de la última actualización figura en la parte superior de la página.</p>
