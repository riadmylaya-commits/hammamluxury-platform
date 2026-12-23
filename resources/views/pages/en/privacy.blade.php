<h2>1. Data controller</h2>
<p>@php($legal = \App\Support\LegalIdentity::values()){!! $legal['company_name'] !!} ({!! $legal['legal_form'] !!}, {!! $legal['address'] !!}, Morocco — trade name HammamLuxury; contact: {!! $legal['email'] !!}) is the controller of the processing described below, in accordance with Moroccan Law No. 09-08 on the protection of individuals with regard to the processing of personal data and, for residents of the European Union, the GDPR.</p>

<h2>2. Data we collect</h2>
<ul>
    <li><b>Booking</b>: first and last name, e-mail, phone number (with country code), optional hotel or place of stay, language, remarks you choose to send us, details of the booked treatment.</li>
    <li><b>Messaging</b>: content of messages exchanged with the Venue through the Platform.</li>
    <li><b>Contact</b>: name, e-mail and content of your request.</li>
    <li><b>Technical data</b>: IP address, timestamps and security logs required for proper operation and fraud prevention.</li>
    <li><b>Connection fingerprint</b>: when you send a booking request, the Platform stores with it an encrypted, non-reversible fingerprint of your connection address (IP address). The address itself is not included and cannot be recovered from it.</li>
</ul>
<p>No payment card data is collected by the Platform: payment is made to the Venue.</p>

<h2>3. Purposes and legal bases</h2>
<ul>
    <li>Processing and tracking your booking, forwarding it to the Venue, sending the e-mails that follow your request (receipt, confirmation, decline, cancellation, expiry) (performance of the contract).</li>
    <li>Enabling exchanges with the Venue and handling cancellations (performance of the contract).</li>
    <li>Inviting you to leave a review after a completed treatment (legitimate interest; you may ignore it).</li>
    <li>Preventing abuse, securing the Platform and meeting our legal obligations (legitimate interest, legal obligation).</li>
</ul>
<p>We do not send newsletters or advertising without your explicit consent.</p>

<h2>4. Recipients</h2>
<ul>
    <li><b>The booked Venue</b> receives the information needed to welcome you: name, phone, language, hotel, remarks and treatment details. <b>Your personal e-mail address is not shared with the Venue</b>: exchanges go through the Platform’s messaging. For a listed venue, this information is passed on by phone or WhatsApp by the HammamLuxury team, solely to check and confirm your request.</li>
    <li>Our technical providers (server hosting in the European Union, e-mail delivery), acting on our instructions.</li>
    <li>Authorities, only upon legal request.</li>
</ul>
<p>Your data is never sold or rented.</p>

<h2>5. Retention</h2>
<ul>
    <li>Booking and messaging data: as long as needed for follow-up, then limited archiving for accounting and evidence obligations ({!! $legal['retention'] !!}).</li>
    <li>Contact requests: 12 months after the last reply.</li>
    <li>Technical logs: 12 months maximum.</li>
    <li>Connection fingerprint: it is used only to limit the number of pending requests from the same customer and to prevent the same request from being sent repeatedly, without allowing a third party to block a customer by entering their email address. It is not used for tracking or advertising and is not shared with the venue or any third party. It is erased as soon as the request is declined, cancelled or expired and, for a confirmed booking, as soon as the booking is completed or cancelled.</li>
</ul>

<h2>6. Your rights</h2>
<p>You have the right to access, rectify, erase, object to and restrict processing, and to withdraw consent where consent is the legal basis. To exercise these rights, use the <a href="{{ route('contact') }}">contact form</a>, stating the e-mail used for your booking. You may also lodge a complaint with the CNDP (Morocco) or the supervisory authority of your country of residence.</p>

<h2>7. Cookies</h2>
<p>The Platform only uses strictly necessary cookies: session, security (anti-CSRF token) and language preference. No advertising or third-party tracking cookies are set. Venue maps are displayed from OpenStreetMap tiles; your IP address is then transmitted to that service to load the images.</p>

<h2>8. Security</h2>
<p>Connections are encrypted (HTTPS), booking tracking uses a personal unpredictable link, the Partner and Administration areas are password-protected, and sensitive actions are logged.</p>

<h2>9. Updates</h2>
<p>This policy may be updated; the last update date is shown at the top of the page.</p>
