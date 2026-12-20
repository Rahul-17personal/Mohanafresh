<?php
declare(strict_types=1);

require_once __DIR__ . '/storefront.php';
require_once __DIR__ . '/storefront_view.php';

function mohanafresh_legal_documents(): array
{
    return [
        'privacy' => [
            'title' => 'Privacy Policy',
            'eyebrow' => 'YOUR INFORMATION, RESPECTED',
            'intro' => 'This Privacy Policy explains how MohanaFresh collects, uses, stores and shares information when you browse our website, create an account, use the shopping cart, contact us or subscribe to updates.',
            'sections' => [
                ['title' => '1. Who we are and when this policy applies', 'body' => '<p>“MohanaFresh”, “we”, “us” and “our” refer to the operator of the MohanaFresh website and online storefront. This Policy applies to visitors, customers, account holders and people who contact us through the website or our customer-support channels.</p><p>This Policy covers information collected through this website and related customer interactions. A third-party website or payment service linked from our website may have its own privacy policy.</p>'],
                ['title' => '2. Information we may collect', 'body' => '<ul><li><strong>Account and contact details:</strong> name, email address, mobile number and sign-in information when you register or contact us.</li><li><strong>Delivery and order information:</strong> delivery address, order contents, selected product variants, quantities, order history and delivery instructions when an order is placed.</li><li><strong>Cart and preferences:</strong> products and variants added to a guest or customer cart, saved favourites and choices you make on the website.</li><li><strong>Payment references:</strong> payment status, transaction reference and limited information supplied by the payment provider. Full card numbers, CVV or UPI PINs should never be sent to us.</li><li><strong>Messages and feedback:</strong> enquiries, complaints, newsletter registration and other communications you choose to send.</li><li><strong>Technical information:</strong> IP address, browser/device information, session identifiers, pages requested and basic security or diagnostic logs.</li></ul><p>We ask you not to send sensitive personal information unless it is genuinely necessary to resolve your request.</p>'],
                ['title' => '3. How we use information', 'body' => '<p>We use information to operate the storefront; create and manage customer accounts; maintain shopping carts; process and fulfil orders when ordering is available; coordinate delivery; respond to support requests; administer newsletter subscriptions; protect the website against fraud, abuse and unauthorised access; maintain business and tax records; and comply with applicable law.</p><p>We use information for marketing messages only where you have chosen to receive them or where another lawful basis permits the communication. Service messages about an account, order or important website change are separate from promotional messages.</p>'],
                ['title' => '4. Consent and marketing choices', 'body' => '<p>Where consent is required, we will ask for it through a clear affirmative choice. Marketing preferences are optional and are not a condition of buying a product. You can ask us to stop promotional email, SMS or WhatsApp communications by using the available unsubscribe option or contacting us. We may still send essential service communications relating to an existing account or order.</p>'],
                ['title' => '5. Cookies, sessions and similar technologies', 'body' => '<p>Our website may use cookies or similar technologies that are necessary for sessions, account sign-in, guest-cart continuity, security and basic site functionality. If optional analytics or advertising technologies are introduced, they should be disclosed and managed in accordance with applicable consent requirements. You can also control cookies through your browser settings, although disabling essential cookies may affect the shopping experience.</p>'],
                ['title' => '6. When information is shared', 'body' => '<p>We may share the minimum information needed with service providers that help operate the website and serve customers, such as hosting and infrastructure providers, payment processors (where enabled), delivery partners, customer-support tools and professional advisers. Information may also be disclosed where required by law, a lawful authority or to protect the rights, safety and security of customers or the business.</p><p>We do not sell personal information as a standalone business activity. Service providers receiving information for us are expected to use it only for the agreed service and to protect it appropriately.</p>'],
                ['title' => '7. Retention and security', 'body' => '<p>We retain information only for as long as it is reasonably required for the purpose for which it was collected, to maintain business records, resolve disputes, prevent fraud or meet legal obligations. Retention periods may differ for account, order, payment, support and security records.</p><p>We use reasonable technical and organisational safeguards designed to protect information from unauthorised access, alteration, disclosure or loss. No website or transmission method can be guaranteed to be completely secure. Please keep your password confidential and contact us promptly if you believe your account has been accessed without permission.</p>'],
                ['title' => '8. Your choices and requests', 'body' => '<p>Subject to applicable law and legitimate record-keeping requirements, you may contact us to request access to, correction of or deletion of personal information, withdraw a consent you previously gave, or raise a concern about how your information is handled. We may need to verify your identity before acting on a request. We may retain information that we must keep for legal, tax, security or dispute-resolution purposes.</p>'],
                ['title' => '9. Children', 'body' => '<p>The online storefront is intended for adults who can make purchases under applicable law. We do not knowingly seek to collect personal information directly from children. A parent or lawful guardian should contact us if they believe a child has provided personal information to the website.</p>'],
                ['title' => '10. Changes to this Policy', 'body' => '<p>We may update this Policy when our website, services or legal obligations change. The revised version will be published on this page with an updated date. Material changes may also be communicated through the website or the contact details associated with an account or order.</p>'],
                ['title' => '11. Raising a privacy or customer grievance', 'body' => '<p>If you have a concern about this Policy, your personal information or a customer order, please contact MohanaFresh using the grievance or customer-support details displayed below. We will acknowledge consumer grievances within 48 hours and work to redress them within one month of receipt, in accordance with applicable e-commerce requirements. Privacy requests will be handled under the data-protection requirements applicable to the request.</p>'],
            ],
        ],
        'cancellation' => [
            'title' => 'Cancellation Policy',
            'eyebrow' => 'ORDER CANCELLATIONS',
            'intro' => 'We want you to be confident when placing an order. This policy explains when a MohanaFresh order can be cancelled and how an approved cancellation is handled.',
            'sections' => [
                ['title' => '1. Cancelling before dispatch', 'body' => '<p>You may request cancellation at any time before your order is dispatched. Please contact us as soon as possible with your order number and the mobile number or email used at checkout. If the order has not entered dispatch processing, we will cancel it and confirm the cancellation.</p><p>For prepaid orders, an approved cancellation refund will be initiated to the original payment method. Banks and payment providers may require additional processing time; as a general estimate, refunds are usually reflected within 5–7 business days after the refund is initiated.</p>'],
                ['title' => '2. Orders that have been dispatched', 'body' => '<p>Once an order has been handed over to the delivery partner and marked as dispatched, it can no longer be cancelled through the normal cancellation process. If the delivered product is damaged, leaking, incorrect, missing, expired or otherwise eligible for a remedy, please refer to our <a href="' . e(site_url('refund-policy.php')) . '">Refund and Returns Policy</a>.</p><p>Any delivery refusal, return-to-origin or reverse-logistics handling will be reviewed based on the circumstances and applicable law. Any charge, where legally permitted, must be reasonable and disclosed before it is applied.</p>'],
                ['title' => '3. Cancellation by MohanaFresh', 'body' => '<p>We may be unable to accept or fulfil an order because of stock unavailability, a genuine pricing or listing error, a payment or verification issue, delivery-service limitations or another operational reason. If we cancel an order after receiving payment, we will notify you and initiate a refund of the amount collected for the cancelled order.</p>'],
                ['title' => '4. No undisclosed cancellation charges', 'body' => '<p>We will not apply an undisclosed cancellation charge. Any fee or deduction must be lawful, disclosed in advance where required and consistent with applicable consumer-protection requirements. Your statutory consumer rights are not affected by this Policy.</p>'],
            ],
        ],
        'shipping' => [
            'title' => 'Shipping Policy',
            'eyebrow' => 'DELIVERY INFORMATION',
            'intro' => 'This policy explains how MohanaFresh orders are prepared, handed to delivery partners and followed up when a delivery does not go as expected.',
            'sections' => [
                ['title' => '1. Serviceability, shipping charges and delivery estimates', 'body' => '<p>Delivery availability depends on the destination PIN code and the serviceability of our delivery partners. Where online checkout is available, applicable shipping charges and the estimated dispatch or delivery information will be shown before you confirm the order. Any estimate is indicative and may be affected by location, weather, public holidays, carrier capacity or other events beyond our reasonable control.</p><p>Please review the delivery details shown for your order before completing the purchase. If a destination is not serviceable, we may be unable to accept the order for that address.</p>'],
                ['title' => '2. Correct delivery details', 'body' => '<p>Please provide a complete and accurate delivery address, PIN code, recipient name and reachable mobile number. Let us know promptly if you notice an error. We cannot guarantee that an address can be changed after an order has been packed or dispatched.</p>'],
                ['title' => '3. Tracking and delivery attempts', 'body' => '<p>Where tracking is available, we will share the tracking information or delivery updates supplied by the logistics partner. The recipient may need to be available at the address and complete any delivery verification requested by the carrier.</p><p>If delivery fails because the recipient is unavailable, the address is incomplete or incorrect, or a delivery verification step is not completed, the shipment may be re-attempted or returned to our warehouse under the carrier\'s process. We will review the available options with you. Any re-delivery or reverse-logistics charge will be considered only where permitted by law and disclosed before it is applied.</p>'],
                ['title' => '4. Marked delivered but not received', 'body' => '<p>If tracking shows “delivered” but you have not received the parcel, please contact us as soon as possible, preferably within 24 hours of the delivery notification. Share your order number and the delivery message or tracking details. We will check the available delivery proof with the logistics partner and work with you towards a resolution.</p>'],
                ['title' => '5. Damaged parcels or missing items', 'body' => '<p>If the parcel appears damaged, leaking, tampered with or incomplete, please take photographs before disposing of the packaging and contact us promptly. Product-related claims are handled under our <a href="' . e(site_url('refund-policy.php')) . '">Refund and Returns Policy</a>. Please retain the product and packaging until the concern has been reviewed.</p>'],
            ],
        ],
        'refund' => [
            'title' => 'Refund and Returns Policy',
            'eyebrow' => 'RETURNS, REPLACEMENTS AND REFUNDS',
            'intro' => 'Food and consumable products require careful handling. This Policy explains how to report a product or delivery concern and how an eligible replacement or refund is reviewed.',
            'sections' => [
                ['title' => '1. When to contact us', 'body' => '<p>Please contact us as soon as you notice a concern. To help us investigate quickly, we request that product or delivery issues be reported within 48 hours of delivery wherever reasonably possible. This requested reporting window does not limit any consumer right or remedy that cannot lawfully be restricted.</p><p>Eligible concerns may include a product that is damaged, leaking, missing, incorrect, expired, materially different from its description or affected by a genuine manufacturing or packaging defect.</p>'],
                ['title' => '2. Information that helps us review a claim', 'body' => '<ul><li>Your order number and the name/mobile number used for the order.</li><li>The affected product name and pack size or variant.</li><li>A short description of the issue and when it was noticed.</li><li>Clear photographs of the product, outer packaging and shipping label, where available.</li><li>An unboxing video, if available, can help us assess claims involving damage, leakage, missing items or an incorrect product. It is supporting evidence and is not a substitute for any remedy required by applicable law.</li></ul><p>Please keep the affected item and packaging until we advise you on the next step.</p>'],
                ['title' => '3. Food-safety and change-of-mind returns', 'body' => '<p>For hygiene and food-safety reasons, we generally do not accept returns of food or consumable products simply because a customer has changed their mind, dislikes the taste or aroma, or no longer needs the item. This does not exclude remedies available under applicable law where a product is defective, deficient, spurious, expired, incorrectly supplied or materially not as described.</p><p>Natural ingredients can show reasonable batch-to-batch variation in colour, aroma, texture or consistency. A natural variation alone is not necessarily a defect, provided the product remains safe and conforms to its description and applicable standards. Spoilage, contamination, damage or a quality failure should still be reported.</p>'],
                ['title' => '4. Review and resolution', 'body' => '<p>After reviewing the information and, where necessary, checking with the fulfilment or delivery partner, we may offer an appropriate remedy such as replacement of the affected product, refund to the original payment method or another remedy agreed with you and permitted by law. For a multi-item order, the review will ordinarily focus on the affected item or items.</p><p>Replacement timelines depend on stock availability and delivery serviceability. We will communicate the expected timeline after a replacement is approved.</p>'],
                ['title' => '5. Refund processing', 'body' => '<p>For an approved prepaid-order refund, we will initiate the refund to the original payment source. As a general estimate, the amount is usually reflected within 5–7 business days after initiation, subject to the bank or payment provider. The actual posting time is controlled by the relevant payment provider.</p><p>For a Cash on Delivery order, where that payment option is offered, our support team will confirm the available refund method and any details needed to process it. We will not ask you to share a UPI PIN, card PIN or password to issue a refund.</p>'],
                ['title' => '6. Orders cancelled before dispatch', 'body' => '<p>Approved cancellations made before dispatch are refunded in accordance with our <a href="' . e(site_url('cancellation-policy.php')) . '">Cancellation Policy</a>. Please refer to that page for the cancellation process and indicative refund timeline.</p>'],
            ],
        ],
        'terms' => [
            'title' => 'Terms of Service',
            'eyebrow' => 'USING THE MOHANAFRESH WEBSITE',
            'intro' => 'These Terms of Service apply when you browse, register on or use the MohanaFresh website and online storefront. Please read them together with our Privacy, Cancellation, Shipping and Refund policies.',
            'sections' => [
                ['title' => '1. About the service and acceptance', 'body' => '<p>This website is operated under the MohanaFresh name. The website provides product information, catalogue browsing, customer-account features, shopping-cart functionality and, where enabled, online ordering and related services. By accessing or using the website, you agree to these Terms and the policies linked from it. If you do not agree, please do not use the website.</p>'],
                ['title' => '2. Eligibility and lawful use', 'body' => '<p>You must be legally capable of entering into a binding contract under applicable law to place an order. The website is not intended for unsupervised use by children. You agree to use the website only for lawful purposes and not to interfere with its security, availability or operation.</p>'],
                ['title' => '3. Accounts and account information', 'body' => '<p>You are responsible for providing accurate and current account, contact and delivery information and for keeping your sign-in credentials confidential. Please notify us if you believe your account has been accessed without permission. We may restrict access where reasonably necessary to protect customers, the website or the business.</p>'],
                ['title' => '4. Products, descriptions and availability', 'body' => '<p>We take reasonable care to describe products, pack sizes, ingredients, prices and availability accurately. Product photographs and screen colours may appear differently on different devices. Product availability can change and inactive, unavailable or out-of-stock products may not be purchasable.</p><p>Food and ingredient information on the website is provided for product understanding and general culinary information. It is not medical advice and should not be treated as a diagnosis, treatment recommendation or guarantee of a health outcome. Always read the product label and follow applicable storage and use instructions.</p>'],
                ['title' => '5. Prices, taxes and order acceptance', 'body' => '<p>Prices are displayed in Indian Rupees unless stated otherwise. Applicable taxes, shipping charges and other mandatory charges will be shown as part of the order summary where checkout is available. Prices and product information may be corrected if a genuine error is identified.</p><p>Adding a product to a cart does not reserve stock or guarantee that an order has been accepted. An order is subject to product availability, payment or order verification and confirmation by MohanaFresh. If we cannot fulfil an order after payment, we will notify you and initiate the applicable refund.</p>'],
                ['title' => '6. Payment', 'body' => '<p>Where online payment is enabled, payment may be processed by a third-party payment provider. The payment provider\'s terms and privacy policy may also apply. We do not ask customers to disclose card PINs, CVVs, UPI PINs, passwords or one-time passwords to our support team. An order should not be considered paid solely because a browser displays a success message; payment status is subject to provider confirmation.</p>'],
                ['title' => '7. Shipping and delivery', 'body' => '<p>Delivery depends on destination serviceability and the available logistics network. Shipping charges and estimated delivery information will be shown before order confirmation where checkout is enabled. Please review our <a href="' . e(site_url('shipping-policy.php')) . '">Shipping Policy</a> for delivery issues, tracking and address requirements.</p>'],
                ['title' => '8. Cancellations, returns and refunds', 'body' => '<p>Order cancellation, return eligibility, replacements and refunds are governed by our <a href="' . e(site_url('cancellation-policy.php')) . '">Cancellation Policy</a> and <a href="' . e(site_url('refund-policy.php')) . '">Refund and Returns Policy</a>, together with applicable consumer-protection law. Nothing in these Terms removes a right or remedy that cannot lawfully be excluded.</p>'],
                ['title' => '9. Promotions and offers', 'body' => '<p>Promotions, discounts or offers may have additional conditions, validity periods, product restrictions and usage limits. The applicable offer terms will be shown with the promotion. We may correct an obvious listing or calculation error and will communicate any resulting order change.</p>'],
                ['title' => '10. Website content and intellectual property', 'body' => '<p>Unless stated otherwise, the website design, text, logos, product photography and other content are owned by or licensed to MohanaFresh and are protected by applicable intellectual-property laws. You may use the website for personal shopping and information, but may not copy, reproduce, republish or commercially exploit website content without prior written permission, except where permitted by law.</p>'],
                ['title' => '11. Reviews, messages and submissions', 'body' => '<p>If you send feedback, suggestions, enquiries or other content, you confirm that it is accurate to the best of your knowledge and does not violate another person\'s rights or applicable law. Do not submit unlawful, abusive, misleading or harmful content or include another person\'s personal information without authority. We may moderate or remove content where reasonably necessary.</p>'],
                ['title' => '12. Third-party services and links', 'body' => '<p>The website may link to or use third-party services such as payment, hosting, analytics or delivery tools. Those services may be subject to separate terms and privacy notices. We are not responsible for content or services operated independently by third parties, but this does not affect any responsibility imposed on us by applicable law.</p>'],
                ['title' => '13. Prohibited activities', 'body' => '<p>You must not attempt to gain unauthorised access to the website or another customer\'s account; interfere with the website; upload malicious code; scrape or harvest personal information without permission; submit false orders or payment claims; infringe intellectual-property rights; or use the service for unlawful, fraudulent or harmful activity.</p>'],
                ['title' => '14. Service availability and liability', 'body' => '<p>We work to keep the website available and information accurate, but do not promise uninterrupted or error-free operation. To the extent permitted by law, we are not responsible for indirect losses arising from temporary unavailability or events outside our reasonable control. Nothing in these Terms excludes liability or consumer rights that cannot legally be excluded or limited.</p>'],
                ['title' => '15. Changes, governing law and contact', 'body' => '<p>We may update these Terms by publishing a revised version on this page. The updated version will show its revised date. These Terms are governed by the laws of India, subject to mandatory consumer-protection rights and the jurisdiction of competent courts or forums. For questions, please use the contact details or enquiry form on our <a href="' . e(site_url('contact-us')) . '">Contact Us</a> page.</p>'],
            ],
        ],
    ];
}

function render_mohanafresh_legal_page(string $key): void
{
    $documents = mohanafresh_legal_documents();
    if (!isset($documents[$key])) {
        http_response_code(404);
        $key = 'terms';
    }
    $document = $documents[$key];
    $email = trim(site_setting('contact_email', ''));
    $phone = trim(site_setting('contact_phone_primary', ''));
    $phone2 = trim(site_setting('contact_phone_secondary', ''));
    $whatsapp = trim(site_setting('whatsapp_number', ''));
    $legalEntity = trim(site_setting('legal_entity_name', ''));
    $businessAddress = trim(site_setting('registered_business_address', ''));
    $grievanceName = trim(site_setting('grievance_officer_name', ''));
    $grievanceEmail = trim(site_setting('grievance_officer_email', ''));
    $grievancePhone = trim(site_setting('grievance_officer_phone', ''));
    $lastUpdated = '20 December 2026';

    public_header($document['title'], $document['intro'], site_url(basename((string) ($_SERVER['SCRIPT_NAME'] ?? ''))));
    ?>
    <div class="mf-legal-page">
      <section class="mf-legal-hero">
        <div class="container">
          <span class="mf-legal-eyebrow"><?= e($document['eyebrow']) ?></span>
          <h1><?= e($document['title']) ?></h1>
          <p><?= e($document['intro']) ?></p>
          <small>Last updated: <?= e($lastUpdated) ?></small>
        </div>
      </section>
      <div class="container mf-legal-layout">
        <nav class="mf-legal-toc" aria-label="Policy pages">
          <strong>POLICY CENTRE</strong>
          <a href="<?= e(site_url('privacy-policy.php')) ?>">Privacy Policy</a>
          <a href="<?= e(site_url('cancellation-policy.php')) ?>">Cancellation Policy</a>
          <a href="<?= e(site_url('shipping-policy.php')) ?>">Shipping Policy</a>
          <a href="<?= e(site_url('refund-policy.php')) ?>">Refunds & Returns</a>
          <a href="<?= e(site_url('terms-of-service.php')) ?>">Terms of Service</a>
        </nav>
        <article class="mf-legal-content">
          <?php foreach ($document['sections'] as $section): ?>
            <section>
              <h2><?= e($section['title']) ?></h2>
              <?= $section['body'] ?>
            </section>
          <?php endforeach; ?>
          <section class="mf-legal-contact">
            <h2>Contact MohanaFresh</h2>
            <p>For questions about this policy, an order or a privacy request, contact our team using the details below or submit an enquiry through our website.</p>
            <div class="mf-legal-contact-links">
              <?php if ($email !== ''): ?><a href="mailto:<?= e($email) ?>"><?= e($email) ?></a><?php endif; ?>
              <?php if ($phone !== ''): ?><a href="tel:<?= e(preg_replace('/[^0-9+]/', '', $phone) ?? '') ?>"><?= e($phone) ?></a><?php endif; ?>
              <?php if ($phone2 !== ''): ?><a href="tel:<?= e(preg_replace('/[^0-9+]/', '', $phone2) ?? '') ?>"><?= e($phone2) ?></a><?php endif; ?>
              <?php if ($whatsapp !== ''): ?><a href="https://wa.me/<?= e(preg_replace('/[^0-9]/', '', $whatsapp) ?? '') ?>" target="_blank" rel="noopener noreferrer">Chat on WhatsApp</a><?php endif; ?>
              <a href="<?= e(site_url('contact-us')) ?>">Contact form <span aria-hidden="true">↗</span></a>
            </div>
            <?php if ($legalEntity !== '' || $businessAddress !== ''): ?>
              <div class="mf-legal-business-details">
                <?php if ($legalEntity !== ''): ?><p><strong>Legal entity:</strong> <?= e($legalEntity) ?></p><?php endif; ?>
                <?php if ($businessAddress !== ''): ?><p><strong>Registered business address:</strong> <?= nl2br(e($businessAddress)) ?></p><?php endif; ?>
              </div>
            <?php endif; ?>
            <?php if ($grievanceName !== '' || $grievanceEmail !== '' || $grievancePhone !== ''): ?>
              <div class="mf-legal-grievance-details">
                <h3>Grievance Officer</h3>
                <?php if ($grievanceName !== ''): ?><p><strong>Name:</strong> <?= e($grievanceName) ?></p><?php endif; ?>
                <?php if ($grievanceEmail !== ''): ?><p><strong>Email:</strong> <a href="mailto:<?= e($grievanceEmail) ?>"><?= e($grievanceEmail) ?></a></p><?php endif; ?>
                <?php if ($grievancePhone !== ''): ?><p><strong>Phone:</strong> <a href="tel:<?= e(preg_replace('/[^0-9+]/', '', $grievancePhone) ?? '') ?>"><?= e($grievancePhone) ?></a></p><?php endif; ?>
              </div>
            <?php endif; ?>
          </section>
        </article>
      </div>
    </div>
    <?php
    public_footer();
}
