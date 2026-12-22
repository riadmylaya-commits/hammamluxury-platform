<?php

return [
    'colon' => ':',
    'deadline_format' => 'l, F j, Y \\a\\t H:i',
    'rows' => ['initial' => 'Original amount', 'due' => 'Amount due', 'payment' => 'Payment', 'pay_direct' => 'Directly to the venue, on site. HammamLuxury does not collect any payment.', 'pay_direct_partner' => 'The client pays your venue directly. HammamLuxury does not collect any payment.', 'time' => 'Time', 'services' => 'Treatments', 'total' => 'Total amount', 'cancellation_terms' => 'Cancellation terms'],
    'created' => [
        'client_deadline' => 'You will receive a reply by :until (Morocco local time) at the latest. After that, the request expires automatically, at no cost, and we will let you know by e-mail.',
        'client_last_minute_night' => 'Last-minute request sent outside reply hours: the :minutes-minute reply period starts on :start. The venue may reply earlier. Your booking is only valid once confirmed.',
        'partner_last_minute_night' => 'LAST MINUTE — request received outside reply hours: please reply from :start, within the first :minutes minutes. Without a reply, the request expires and the slot is released; nothing is confirmed automatically.',
        'client_last_minute' => 'Last-minute request: the venue must reply within :minutes minutes. Your booking is only valid once confirmed.',
        'partner_last_minute' => 'LAST MINUTE — the treatment starts soon: please reply within :minutes minutes. Without a reply, the request expires and the slot is released; nothing is confirmed automatically.',
        'partner_last_minute_deadline' => 'Without a reply before :until (:minutes minutes, counted while HammamLuxury, :open:00 to :close:00, and the venue are both open, Morocco local time), the request will expire automatically and the slot will be released.',
        'last_minute_subject' => 'Last minute — ',
        'admin' => ['subject' => 'New request :ref to check', 'title' => 'New request :ref to check with :spa', 'intro' => 'A new request has arrived for :spa (listing managed by HammamLuxury). Call the venue (:phone · WhatsApp :whatsapp) to check availability, treatment and price, then accept or decline the request in the admin panel.', 'deadline' => 'Without a decision before :until (:hours h, counted while HammamLuxury and the venue are both open), the request will expire automatically and the customer will be notified.'],
        'client_referenced' => ['subject' => 'Booking request :ref — :spa', 'title' => 'Your request :ref has been received', 'intro' => 'Thank you :name. HammamLuxury is checking availability with :spa and will reply by e-mail. Nothing is due before confirmation.'],
        'client' => ['subject' => 'Booking request :ref — :spa', 'title' => 'Your request :ref is recorded', 'intro' => 'Thank you :name. :spa will accept or decline your request. You will receive an e-mail as soon as they reply; your booking is only valid once confirmed.'],
        'partner' => ['subject' => 'New request :ref', 'title' => 'New booking request :ref', 'intro' => 'A new request has arrived for :spa. Log in to your partner area to accept or decline it.', 'deadline' => 'Without a reply before :until (:hours h, counted while HammamLuxury, :open:00 to :close:00, and the venue are both open, Morocco local time), the request will expire automatically and the slot will be released.'],
    ],
    'confirmed' => [
        'admin' => ['subject' => 'Booking :ref confirmed', 'title' => 'Booking :ref confirmed', 'intro' => 'You confirmed this booking for :spa after checking with the venue.'],
        'client' => ['subject' => 'Booking confirmed :ref — :spa', 'title' => 'Your booking :ref is confirmed', 'intro' => 'Good news :name, :spa has confirmed your booking. The venue contact details are available on your tracking page.'],
        'partner' => ['subject' => 'Booking :ref confirmed', 'title' => 'Booking :ref confirmed', 'intro' => 'You confirmed this booking for :spa.'],
    ],
    'declined' => [
        'admin' => ['subject' => 'Request :ref not confirmed', 'title' => 'Request :ref not confirmed', 'intro' => 'You declined this request for :spa. The customer has been notified.'],
        'client_referenced' => ['subject' => 'Request :ref not confirmed — :spa', 'title' => 'Your request :ref could not be confirmed', 'intro' => 'We are sorry :name, :spa could not confirm this request. Nothing is due; you can choose another time or another venue on HammamLuxury.'],
        'client' => ['subject' => 'Request :ref declined — :spa', 'title' => 'Your request :ref could not be accepted', 'intro' => 'We are sorry :name, :spa cannot honour this request. You can pick another time or another venue.'],
        'partner' => ['subject' => 'Request :ref declined', 'title' => 'Request :ref declined', 'intro' => 'You declined this request for :spa. The slot has been released.'],
    ],
    'partner_button' => 'Open in my dashboard',
    'fee' => [
        'label' => 'Amount due',
        'free' => 'Cancelled free of charge: nothing to pay.',
        'none_due' => 'No fee is due for this request.',
        'contact_on_tracking' => 'The venue\'s contact details are available on your tracking page.',
        'due' => 'Cancellation fee due directly to the venue: :amount. HammamLuxury does not collect any payment.',
        'settled' => 'Cancellation fee reported as paid by the venue: :amount. Nothing remaining to pay.',
    ],
    'cancelled' => [
        'admin' => ['subject' => 'Booking :ref cancelled', 'title' => 'Booking :ref cancelled', 'intro' => 'Booking :ref for :spa has been cancelled. Remember to inform the venue if you had confirmed it by phone.'],
        'client' => ['subject' => 'Booking :ref cancelled — :spa', 'title' => 'Booking :ref cancelled', 'intro' => 'Your booking at :spa is cancelled.'],
        'partner' => ['subject' => 'Booking :ref cancelled', 'title' => 'Booking :ref cancelled', 'intro' => ':name’s booking at :spa is cancelled. The slot has been released.'],
    ],
    'cancelled_request' => [
        'admin' => ['subject' => 'Request :ref cancelled', 'title' => 'Request :ref cancelled', 'intro' => 'Request :ref for :spa was cancelled before confirmation.'],
        'client' => ['subject' => 'Request :ref cancelled — :spa', 'title' => 'Request :ref cancelled', 'intro' => 'Your request at :spa is cancelled, free of charge.'],
        'partner' => ['subject' => 'Request :ref cancelled', 'title' => 'Request :ref cancelled', 'intro' => ':name’s request at :spa was cancelled before confirmation. The slot has been released.'],
    ],
    'expired' => [
        'search_other' => 'Find another spa',
        'admin' => ['subject' => 'Request :ref expired', 'title' => 'Request :ref expired without a decision', 'intro' => 'The request from :name for :spa expired without a decision in the admin panel. The customer has been notified.'],
        'client_referenced' => ['subject' => 'Request :ref expired — :spa', 'title' => 'Your request :ref has expired', 'intro' => 'Sorry :name, we could not confirm your request for :spa within the expected time. Nothing is due; you can submit a new request or choose another venue.'],
        'client' => ['subject' => 'Request :ref expired — :spa', 'title' => 'Your request :ref has expired', 'intro' => 'Sorry :name, :spa did not reply in time. Nothing is due; you can renew your request or choose another venue.'],
        'partner' => ['subject' => 'Request :ref expired', 'title' => 'Request :ref expired without reply', 'intro' => ':name’s request for :spa expired without a reply. The slot has been released. Please handle requests faster to avoid losing customers.'],
    ],

    'partner_invite' => [
        'subject' => 'Your HammamLuxury partner access — :spa',
        'title' => 'Welcome to HammamLuxury',
        'intro' => 'Hello :name, the listing “:spa” has been assigned to you. Set your password to access your partner area: bookings, calendar, treatments and availability.',
        'button' => 'Set my password',
        'expires' => 'This link is valid for :hours hours. After that, request a new one from the “Forgot password” page: :url',
        'scope' => 'Your login is the e-mail address this message was sent to. You only have access to the venues of your own account.',
    ],

    'spa' => [
        'reason' => 'Reason',
        'submitted' => ['subject' => 'New listing to review: :spa', 'title' => 'New listing to review', 'intro' => 'Partner :partner submitted the listing ":spa" (:city) for review.', 'button' => 'Open in admin'],
        'published' => ['subject' => 'Your venue :spa is live', 'title' => 'Congratulations, :spa is published!', 'intro' => 'Your listing has been approved by our team and is now visible to guests. You will receive booking requests by e-mail.', 'button' => 'Go to my partner area'],
        'refused' => ['subject' => 'Your listing :spa needs changes', 'title' => 'Changes are needed', 'intro' => 'Our team reviewed the listing ":spa" and cannot publish it as is. Fix the points below and submit it again.', 'button' => 'Complete my listing'],
    ],

    'cancellation' => [
        'reason' => 'Reason given by the venue',
        'decision_note' => 'HammamLuxury comment',
        'response' => ['accepted' => 'accepted', 'refused' => 'refused', 'none' => 'has not answered yet'],
        'button' => ['client' => 'Answer from my booking page', 'partner' => 'View booking', 'admin' => 'Process the request'],
        'requested' => [
            'client' => ['subject' => 'Cancellation request from :spa — booking :ref', 'title' => ':spa asks to cancel your booking :ref', 'intro' => 'Hello :name, :spa has requested the cancellation of your booking. Nothing is cancelled yet: your booking stays confirmed until HammamLuxury makes a decision. Please tell us from your booking page whether you accept or refuse this cancellation.'],
            'admin' => ['subject' => 'Cancellation request :ref — :spa', 'title' => 'New cancellation request', 'intro' => ':spa requests the cancellation of :name’s booking. The customer has been informed; the final decision is yours.'],
        ],
        'client_response' => [
            'admin' => ['subject' => 'Customer answer — cancellation request :ref', 'title' => 'The customer has answered', 'intro' => 'Customer :name :response the cancellation request from :spa. You can now make the final decision.'],
            'partner' => ['subject' => 'Customer answer — cancellation request :ref', 'title' => 'The customer answered your request', 'intro' => 'Customer :name :response your cancellation request. HammamLuxury will make the final decision; the booking stays confirmed until then.'],
        ],
        'refused' => [
            'partner' => ['subject' => 'Cancellation request :ref refused', 'title' => 'Your cancellation request is refused', 'intro' => 'HammamLuxury refused your request to cancel :name’s booking. The booking stays confirmed: please welcome the customer as planned.'],
            'client' => ['subject' => 'Your booking :ref is maintained — :spa', 'title' => 'Your booking is maintained', 'intro' => 'Good news :name: HammamLuxury refused the cancellation request from :spa. Your booking stays confirmed.'],
        ],
        'proposed' => [
            'client' => ['subject' => 'New date proposal — booking :ref', 'title' => 'HammamLuxury proposes a new date', 'intro' => 'Hello :name, following :spa’s request, HammamLuxury proposes to move your booking to the date below. Your current booking stays confirmed until you accept. You can accept or refuse from your booking page.'],
        ],
        'rescheduled' => [
            'client' => ['subject' => 'Your booking :ref has been moved — :spa', 'title' => 'New date confirmed', 'intro' => 'Hello :name, your booking at :spa is confirmed for the new date below.'],
            'partner' => ['subject' => 'Booking :ref moved to a new date', 'title' => 'The customer accepted the new date', 'intro' => 'Customer :name accepted the new date proposed by HammamLuxury. The booking is confirmed for the slot below and the cancellation request is closed.'],
            'admin' => ['subject' => 'New date accepted — booking :ref', 'title' => 'The customer accepted the new date', 'intro' => 'Customer :name accepted the new date for the booking at :spa. The cancellation request is closed.'],
        ],
        'proposal_refused' => [
            'admin' => ['subject' => 'New date refused — cancellation request :ref', 'title' => 'The customer refused the new date', 'intro' => 'Customer :name refused the new date proposed for the booking at :spa. The original booking stays confirmed; the final decision is yours.'],
        ],
        'proposed_date' => 'Proposed new date',
        'reminder' => [
            'admin' => ['subject' => 'Reminder — cancellation request :ref still undecided (appointment tomorrow)', 'title' => 'Cancellation request to handle before the appointment', 'intro' => 'The cancellation request from :spa for booking :ref has not been decided yet and the appointment takes place in less than 24 hours. Please decide before the service.'],
        ],
        'arbitration' => [
            'admin' => ['subject' => 'Decision needed — booking :ref is past with an open cancellation request', 'title' => 'Decision required: service delivered or cancelled?', 'intro' => 'The appointment of booking :ref (:spa) is past while a cancellation request from the venue was still unanswered. Automatic completion and commission are on hold until your decision.'],
        ],
        'proposal_note' => 'HammamLuxury details',
    ],
    'guest_report' => [
        'subject' => 'Guest report — booking :ref (:spa)',
        'title' => 'New guest misconduct report',
        'intro' => ':spa reported an incident concerning the guest of booking :ref. No automatic action is taken: please review the report.',
        'category' => 'Reason',
        'button' => 'View the report',
    ],
    'message' => [
        'button' => 'Open the conversation',
        'footer' => 'Please do not reply to this e-mail: use HammamLuxury messaging so the exchange stays attached to your file.',
        'partner' => ['subject' => 'New customer message — booking :ref', 'title' => 'New message from :name', 'intro' => 'The customer of booking :ref at :spa wrote to you:'],
        'client' => ['subject' => 'New message from :spa — booking :ref', 'title' => 'New message from :spa', 'intro' => 'Hello :name, the venue wrote to you about your booking:'],
        'partner_request' => ['subject' => 'New customer message — request :ref', 'title' => 'New message from :name', 'intro' => 'The customer of request :ref at :spa wrote to you:'],
        'client_request' => ['subject' => 'New message from :spa — request :ref', 'title' => 'New message from :spa', 'intro' => 'Hello :name, the venue wrote to you about your request:'],
    ],

    'review_invite' => [
        'subject' => 'How was your experience at :spa?',
        'title' => 'Your review of :spa',
        'intro' => 'Hello :name, thank you for visiting :spa on :date. Share your experience in a few minutes: your review helps future guests and the venue.',
        'button' => 'Write my review',
        'footer' => 'This link is personal and tied to your booking. Reviews are checked by HammamLuxury before publication.',
    ],

    'billing' => [
        'credit_note_issued' => [
            'subject' => '[Billing] Credit note :number on invoice :invoice',
            'title' => 'Credit note issued',
            'intro' => 'HammamLuxury issued credit note :number for :total on your invoice :invoice. The PDF is available in your partner area (Finance › Invoices). Remaining balance on the invoice: :balance.',
        ],
        'credit_note_pdf_failed' => [
            'subject' => '[Billing] Credit note :number PDF generation failed',
            'title' => 'Credit note PDF failed',
            'intro' => 'The PDF of credit note :number (invoice :invoice) could not be generated; the credit note remains issued. An automatic retry is scheduled (hl:billing-credit-note-retry). Error: :error',
        ],
        'credit_applied' => [
            'subject' => '[Billing] Credit of :amount applied to invoice :number',
            'title' => 'Credit applied',
            'intro' => 'A credit of :amount (source: :source) was applied to your invoice :number. Remaining balance: :balance. Remaining on this credit: :remaining.',
        ],
        'credit_refunded' => [
            'subject' => '[Billing] Refund of :amount recorded',
            'title' => 'Refund recorded',
            'intro' => 'HammamLuxury recorded a refund of :amount (source: :source) made on :refund_on by :method, reference :reference. Remaining on this credit: :remaining.',
        ],
        'corrections_overdue' => [
            'subject' => '[Billing] Post-issue correction pending for :age days (invoice :number)',
            'title' => 'Post-issue correction to handle',
            'intro' => 'A negative correction of :amount on booking :reference (invoice :number, :partner) has been waiting for a credit note for :age days, beyond the :due_days-day target. No automatic action was taken: create the credit note from Finance › Post-issue corrections.',
        ],
        'receipt_line' => 'Your receipt :receipt can be downloaded from your partner area.',
        'statement_available' => [
            'subject' => 'Provisional commission statement — :period',
            'title' => 'Your provisional statement :period is available',
            'intro' => 'The provisional HammamLuxury commission statement of :partner for :period is available in your partner area, Finance section. This document is not an invoice.',
            'window' => 'You can review each line and dispute a commission until the :day of the month inclusive. An open dispute removes only the booking concerned from the statement.',
        ],
        'dispute_opened' => [
            'subject' => '[Billing] Dispute received — :booking',
            'title' => 'New commission dispute',
            'intro' => 'Partner :partner disputes the commission of booking :booking. The line is removed from the billable statement until your decision in the Admin (Finance › Disputes).',
        ],
        'dispute_decided' => [
            'subject' => 'Decision on your dispute — :booking',
            'title' => 'Your dispute has been reviewed',
            'intro' => 'HammamLuxury has decided on the dispute for booking :booking: :decision. Details are available in your partner area, Finance section.',
        ],
        'invoice_issued' => [
            'subject' => 'Invoice :number — HammamLuxury commissions :period',
            'title' => 'Your invoice :number is available',
            'intro' => 'Invoice :number for HammamLuxury commissions of :partner for :period has been issued. The PDF can be downloaded from your partner area, Finance › Invoices. Amount due: :total, payable before :due by bank transfer or in cash against a receipt.',
        ],
        'invoice_pdf_failed' => [
            'subject' => '[Billing] Invoice PDF generation failed — :number',
            'title' => 'Invoice PDF not generated',
            'intro' => 'Invoice :number (:partner, :period) is issued but its PDF could not be generated. No second invoice was created; generation is retried automatically (hl:billing-pdf-retry). The partner will only be notified once the PDF is ready.',
        ],
        'payment_partial' => [
            'subject' => 'Payment recorded on invoice :number — remaining balance :balance',
            'title' => 'Payment of :amount recorded',
            'intro' => 'A payment of :amount (:method, :paid_on) has been recorded on your invoice :number (:period). The remaining balance is :balance. Payment details are available in your partner area, under Finances › Invoices.',
        ],
        'payment_received' => [
            'subject' => 'Invoice :number settled — thank you',
            'title' => 'Your invoice :number is settled',
            'intro' => 'We have received your payment of :amount (:method, :paid_on). Invoice :number (:period) is now fully paid. :receipt_line',
        ],
        'overpayment_detected' => [
            'subject' => '[Billing] Overpayment of :total on invoice :number',
            'title' => 'Overpayment detected',
            'intro' => 'The payment of :amount recorded on invoice :number (:partner) exceeds the amount due by :total. The invoice is settled; the excess is listed under Finances › Overpayments and must be settled manually (no automatic allocation).',
        ],
        'receipt_pdf_failed' => [
            'subject' => '[Billing] Receipt :receipt could not be generated',
            'title' => 'Cash receipt not generated',
            'intro' => 'Receipt :receipt (invoice :number) could not be generated: :error. The payment and receipt number are kept; generation is retried automatically (hl:billing-receipt-retry) and the partner is notified only once the receipt is ready.',
        ],
        'reminder_before_due' => [
            'subject' => 'Reminder — invoice :number due on :due',
            'title' => 'Due in 5 days',
            'intro' => 'Invoice :number (:period) is due on :due. Remaining balance: :balance. Payment by bank transfer or in cash against a receipt, within the legal limit.',
        ],
        'reminder_due' => [
            'subject' => 'Reminder — invoice :number due today',
            'title' => 'Due today',
            'intro' => 'Invoice :number (:period) is due today (:due). Remaining balance: :balance. If your payment is already on its way, please disregard this reminder.',
        ],
        'reminder_late_1' => [
            'subject' => 'Follow-up — invoice :number is overdue',
            'title' => 'Overdue invoice (7 days)',
            'intro' => 'Invoice :number (:period), due on :due, remains unpaid. Remaining balance: :balance. Please proceed with payment or contact us if you are experiencing any difficulty.',
        ],
        'reminder_late_2' => [
            'subject' => 'Final notice — invoice :number (15 days overdue)',
            'title' => 'Overdue invoice (15 days)',
            'intro' => 'Despite our reminders, invoice :number (:period), due on :due, remains unpaid. Remaining balance: :balance. Failing payment, HammamLuxury may suspend the visibility of your venues in accordance with the partner terms.',
        ],
        'invoice_late' => [
            'subject' => '[Billing] Invoice :number unpaid for 15 days — :partner',
            'title' => 'Unpaid at 15 days',
            'intro' => 'Invoice :number (:partner, :period), due on :due, remains unpaid after the final notice. Balance due: :balance.',
        ],
        'footer' => 'Automatic message from the HammamLuxury platform; real invoicing is not active until its activation has been validated.',
    ],
    'refund_request' => [
        'amount' => 'Declared amount', 'reason' => 'Reason', 'decision_note' => 'HammamLuxury comment',
        'no_payment' => 'The refund is made by the venue directly to the client: HammamLuxury neither collects nor refunds any amount.',
        'requested' => ['subject' => 'Refund request to validate — :ref (:spa)', 'title' => 'Refund request to validate — :ref', 'intro' => ':spa declares a refund to the client. The commission stays unchanged until the request is accepted.', 'button' => 'View requests'],
        'accepted' => ['subject' => 'Refund request accepted — :ref', 'title' => 'Refund request accepted — :ref', 'intro' => 'HammamLuxury has accepted your request. The commission is recalculated on the remaining amount; if the booking is already invoiced, the difference will be settled by a credit note.', 'button' => 'View booking'],
        'refused' => ['subject' => 'Refund request refused — :ref', 'title' => 'Refund request refused — :ref', 'intro' => 'HammamLuxury did not accept your request. The commission for this booking stays unchanged.', 'button' => 'View booking'],
    ],
    'recovery' => [
        'subject' => 'Your HammamLuxury tracking link',
        'title' => 'Your tracking link',
        'intro' => 'You asked to find your booking. Here is the link to your tracking page: it shows the status of the booking and lets you write to the venue.',
        'button' => 'Open booking :ref',
        'footer' => 'If you did not make this request, simply ignore this email: nobody else received this link and your booking is unchanged.',
    ],
];
