<h2>1. Purpose</h2>
<p>HammamLuxury (“the Platform”) connects clients with independent hammams, spas and wellness centres (“the Venues”) to book treatments, rituals and packages at a given time slot. HammamLuxury does not provide the treatments: the service is performed under the sole responsibility of the chosen Venue.</p>
<p>These terms apply to any use of the website and any booking made through it. For partner Venues, they are supplemented by the partnership agreement accepted upon registration. Listed Venues are published with their written agreement, without a commercial contract: their listing says so and any request is forwarded to them subject to availability.</p>

<h2>2. Publisher</h2>
<p>The Platform is @php($legal = \App\Support\LegalIdentity::values())published by {!! $legal['company_name'] !!}, {!! $legal['legal_form'] !!}, Trade Register of {!! $legal['rc_city'] !!} no. {!! $legal['rc_number'] !!}, ICE {!! $legal['ice'] !!}, registered office: {!! $legal['address'] !!}, Morocco (see the <a href="{{ route('page', 'mentions-legales') }}">legal notice</a>). Contact: <a href="{{ route('contact') }}">contact form</a>.</p>

<h2>3. Booking</h2>
<ul>
    <li>Booking requires no account: only your name, e-mail and phone number (WhatsApp).</li>
    <li>Displayed availability is computed in real time from the cabins, pools and therapists declared by the Venue. A slot is only definitively booked once <b>confirmed by the Venue</b>, which you receive by e-mail.</li>
    <li>If the Venue does not answer within the time indicated when you send the request, the request expires automatically and you are informed. Nothing is owed in that case.</li>
    <li>A personal tracking link lets you view your booking, message the Venue and cancel if needed. This link is confidential: do not share it.</li>
</ul>

<h2>4. Prices and payment</h2>
<ul>
    <li>Prices are shown in Moroccan dirhams (MAD), taxes included, per person or per package as indicated on the listing. Options (“extras”) are optional and detailed before confirmation.</li>
    <li>The price shown when you send the request is the one on your confirmation; the Venue cannot change it after confirming.</li>
    <li>Unless stated otherwise on the listing, <b>payment is made directly to the Venue</b> on the day of your appointment. HammamLuxury does not collect any payment from clients at this stage.</li>
</ul>

<h2>5. Cancellation and no-show</h2>
<ul>
    <li>No fee is due as long as the Venue has not confirmed your request: until then, you can cancel it freely. Cancellation terms only apply to a confirmed booking.</li>
    <li>You may cancel free of charge from your tracking link up to the deadline shown on the Venue’s listing (in hours before the appointment). After that deadline, cancellation remains possible but <b>100% of the booking amount remains due to the Venue</b>.@if (config('hl.features.non_refundable')) With the “Non-refundable” rate, 100% of the amount remains due to the Venue whenever you cancel.@endif</li>
    <li>Cancellation fees are due <b>directly to the Venue</b>, which alone collects them and may waive them. HammamLuxury collects no amount from the customer. The conditions displayed and accepted when you submitted your request (deadline, rate, amount) remain attached to your booking.</li>
    <li>When the listing shows “Cancellation terms to be confirmed”, the Venue has not yet listed its deadline on HammamLuxury: its terms are available on request, HammamLuxury applies no cancellation fee and you can cancel at any time from your tracking link.</li>
    <li>A Venue cannot cancel a confirmed booking on its own: it must submit a justified request, you are informed and may respond, then HammamLuxury decides. If a booking is cancelled at the Venue’s initiative, no fee is charged to you.</li>
    <li>If you do not show up without cancelling (“no-show”), the Venue may report it; repeated no-shows may limit your future requests.</li>
</ul>

<h2>6. Reviews</h2>
<p>Only clients whose treatment actually took place may be invited to leave a review. Reviews are checked before publication; abusive, off-topic, false content or content containing personal data is rejected. Venues cannot edit or delete reviews.</p>

<h2>7. Client obligations</h2>
<p>You agree to provide accurate contact details, to respect the Venue’s house rules (opening hours, attire, hygiene, medical contraindications) and to inform the Venue of any particular situation (pregnancy, allergy, reduced mobility) before the treatment. The Venue may refuse a treatment for safety or health reasons.</p>

<h2>8. Liability</h2>
<p>HammamLuxury strives to ensure the accuracy of published information, which is provided by the Venues and checked upon their approval. HammamLuxury cannot be held liable for the performance of treatments, damage occurring at the Venue, or temporary unavailability of the website. Should HammamLuxury’s liability be established, it would be limited to the amount of the treatment concerned.</p>

<h2>9. Intellectual property</h2>
<p>The HammamLuxury brand, website, texts and visual identity are protected. Venue photos and descriptions remain the property of their rights holders. For partner Venues, their publication is authorised by the partnership agreement; for listed Venues, it is authorised by their written agreement, after the usage rights of the photographs have been checked, solely to present the Venue, which may request their modification or removal at any time (handled within 48 business hours).</p>

<h2>10. Personal data</h2>
<p>The processing of your data is described in the <a href="{{ route('page', 'confidentialite') }}">privacy policy</a>.</p>

<h2>11. Changes and governing law</h2>
<p>HammamLuxury may update these terms; the applicable version is the one online at the time of booking. These terms are governed by Moroccan law. In case of dispute, an amicable solution will be sought before any action before the competent courts of {!! $legal['court_city'] !!}.</p>
