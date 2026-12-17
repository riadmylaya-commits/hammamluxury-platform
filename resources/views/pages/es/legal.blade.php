@php($legal = \App\Support\LegalIdentity::values())
@if($legal['incomplete'])<p class="muted small">Las menciones entre corchetes deben completarse con la información jurídica de la sociedad antes de la puesta en línea.</p>@endif

<h2>1. Editor del sitio</h2>
<p>El sitio hammamluxury.com («la Plataforma») es editado por <b>{!! $legal['company_name'] !!}</b>, {!! $legal['legal_form'] !!}{!! $legal['capital'] ? ' con un capital de '.$legal['capital'].' MAD' : '' !!}, inscrita en el Registro Mercantil de {!! $legal['rc_city'] !!} con el n.º {!! $legal['rc_number'] !!}, ICE {!! $legal['ice'] !!}, identificador fiscal {!! $legal['tax_id'] !!}@if($legal['patente']), impuesto profesional n.º {!! $legal['patente'] !!}@endif, con domicilio social en {!! $legal['address'] !!}, Marruecos. Nombre comercial: HammamLuxury.</p>
<p>Responsable de la publicación: {!! $legal['publication_director'] !!}.</p>
<p>Contacto: <a href="{{ route('contact') }}">formulario de contacto</a> · correo electrónico {!! $legal['email'] !!}@if($legal['phone']) · teléfono {!! $legal['phone'] !!}@endif.</p>

<h2>2. Alojamiento</h2>
<p>La Plataforma está alojada por Hetzner Online GmbH, Industriestr. 25, 91710 Gunzenhausen, Alemania. Las copias de seguridad se conservan en la Unión Europea.</p>

<h2>3. Actividad</h2>
<p>HammamLuxury pone en contacto a clientes con hammams, spas y centros de bienestar independientes («los Establecimientos»). Los servicios son prestados y facturados por los Establecimientos, bajo su exclusiva responsabilidad; HammamLuxury no cobra ningún pago a los clientes. Las condiciones aplicables figuran en las <a href="{{ route('page', 'cgu') }}">condiciones generales de uso</a>.</p>

<h2>4. Propiedad intelectual</h2>
<p>La estructura del sitio, sus textos, logotipos y elementos gráficos son propiedad de HammamLuxury. Las fotografías, descripciones y marcas de los Establecimientos siguen siendo propiedad de sus respectivos titulares. En el caso de los Establecimientos referenciados, estos elementos proceden de sus soportes de comunicación públicos (sitio oficial, ficha de Google) y se reproducen con el único fin de presentar el Establecimiento; HammamLuxury no reivindica ningún derecho sobre ellos. Todo titular de derechos puede solicitar su modificación o retirada a {!! $legal['email'] !!}; la solicitud se tramita en un plazo de 48 horas hábiles. Queda prohibida toda reproducción no autorizada del sitio.</p>

<h2>5. Datos personales y cookies</h2>
<p>El tratamiento de los datos personales y el uso de cookies se describen en la <a href="{{ route('page', 'confidentialite') }}">política de privacidad</a>. HammamLuxury es responsable del tratamiento en el sentido de la ley marroquí n.º 09-08{!! $legal['cndp'] ? ' (CNDP: '.$legal['cndp'].')' : '' !!}.</p>

<h2>6. Responsabilidad</h2>
<p>HammamLuxury se esfuerza por mantener una información exacta y actualizada (tratamientos, tarifas, horarios, ubicación), facilitada por los Establecimientos; no podrá ser considerada responsable de los errores u omisiones imputables a estos, ni de la ejecución de los servicios. Los enlaces externos (Google Maps, sitios de los Establecimientos) son responsabilidad de sus editores.</p>

<h2>7. Derecho aplicable</h2>
<p>El presente aviso se rige por el derecho marroquí. Todo litigio corresponde a los tribunales competentes de {!! $legal['court_city'] !!}, sin perjuicio de las disposiciones imperativas aplicables a los consumidores.</p>
