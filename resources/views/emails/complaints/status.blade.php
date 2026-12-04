<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bandari Maritime Academy — Complaint Notification</title>
</head>
<body
    style="margin: 0; padding: 0; background-color: #f1f5f9; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; color: #1e293b; -webkit-font-smoothing: antialiased;">
    <!-- Outer Wrapper Table -->
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0"
        style="background-color: #f1f5f9; padding: 32px 16px;">
        <tr>
            <td align="center">
                <!-- Main Container Card -->
                <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0"
                    style="max-width: 600px; background-color: #ffffff; border: 1px solid #e2e8f0; border-radius: 16px; overflow: hidden; box-shadow: 0 4px 12px rgba(15, 23, 42, 0.05);">

                    <!-- Brand Header -->
                    <tr>
                        <td style="background-color: #073B65; padding: 28px 32px 24px 32px;">
                            <p
                                style="margin: 0; font-size: 13px; font-weight: 800; letter-spacing: 1.6px; text-transform: uppercase; color: #ffffff;">
                                Bandari Maritime Academy
                            </p>
                            <p
                                style="margin: 4px 0 0 0; font-size: 11px; font-weight: 600; letter-spacing: 0.8px; text-transform: uppercase; color: #F4C542;">
                                Complaints &amp; Feedback Portal
                            </p>
                            <h1
                                style="margin: 14px 0 0 0; font-size: 22px; line-height: 1.3; font-weight: 800; color: #ffffff;">
                                @if ($eventType === 'submitted')
                                Complaint Confirmation &amp; Reference
                                @else
                                Complaint Status Update
                                @endif
                            </h1>
                        </td>
                    </tr>
                    <!-- Tricolor Accent Divider -->
                    <tr>
                        <td
                            style="height: 4px; background: linear-gradient(90deg, #073B65 0%, #019ed5 65%, #F4C542 100%); background-color: #019ed5; font-size: 0; line-height: 0;">
                            &nbsp;</td>
                    </tr>
                    <!-- Body Content -->
                    <tr>
                        <td style="padding: 32px;">
                            <p style="margin: 0 0 16px 0; font-size: 15px; font-weight: 700; color: #0f172a;">
                                Hello {{ $complaint->submitter_name ?: 'Valued Submitter' }},
                            </p>
                            @if ($eventType === 'submitted')
                            <p style="margin: 0 0 24px 0; font-size: 14px; line-height: 1.65; color: #475569;">
                                Thank you for reaching out. Your submission has been officially logged with <strong
                                    style="color: #073B65;">Bandari Maritime Academy</strong> and routed to the relevant
                                office for review. Please retain your reference number below to track progress online.
                            </p>
                            @else
                            <p style="margin: 0 0 24px 0; font-size: 14px; line-height: 1.65; color: #475569;">
                                There has been an official update regarding your complaint submitted to <strong
                                    style="color: #073B65;">Bandari Maritime Academy</strong>. You can review the latest
                                details below.
                            </p>
                            @endif
                            <!-- Reference & Summary Ticket Box -->
                            <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0"
                                style="background-color: #f0f9ff; border: 1px solid #bae6fd; border-radius: 12px; margin-bottom: 24px;">
                                <tr>
                                    <td style="padding: 20px 22px;">
                                        <p
                                            style="margin: 0; font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: 1.2px; color: #0369a1;">
                                            Tracking Reference Number
                                        </p>
                                        <!-- Monospace Reference Pill -->
                                        <div style="margin: 8px 0 18px 0;">
                                            <span
                                                style="display: inline-block; background-color: #ffffff; border: 1px solid #bae6fd; border-radius: 8px; padding: 8px 14px; font-family: 'Courier New', Courier, monospace; font-size: 20px; font-weight: 800; letter-spacing: 1.5px; color: #073B65;">
                                                {{ $complaint->reference_number }}
                                            </span>
                                        </div>
                                        <!-- Summary Key-Value Table -->
                                        <table role="presentation" width="100%" cellspacing="0" cellpadding="0"
                                            border="0" style="border-top: 1px dashed #bae6fd; padding-top: 14px;">
                                            <tr>
                                                <td
                                                    style="padding: 12px 0 6px 0; font-size: 12px; font-weight: 700; color: #64748b; width: 120px; vertical-align: top;">
                                                    Subject:
                                                </td>
                                                <td
                                                    style="padding: 12px 0 6px 0; font-size: 13px; font-weight: 700; color: #0f172a; vertical-align: top;">
                                                    {{ $complaint->subject }}
                                                </td>
                                            </tr>
                                            <tr>
                                                <td
                                                    style="padding: 6px 0 0 0; font-size: 12px; font-weight: 700; color: #64748b; width: 120px; vertical-align: middle;">
                                                    Current Status:
                                                </td>
                                                <td style="padding: 6px 0 0 0; vertical-align: middle;">
                                                    <span
                                                        style="display: inline-block; background-color: #e0f2fe; border: 1px solid #7dd3fc; color: #073B65; font-size: 12px; font-weight: 700; padding: 3px 10px; border-radius: 999px;">
                                                        {{ $statusLabel }}
                                                    </span>
                                                </td>
                                            </tr>
                                        </table>
                                    </td>
                                </tr>
                            </table>

                            <!-- Resolution Notes (Conditional) -->
                            @if (filled($complaint->resolution_notes))
                            <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0"
                                style="background-color: #f8fafc; border: 1px solid #e2e8f0; border-left: 4px solid #019ed5; border-radius: 8px; margin-bottom: 24px;">
                                <tr>
                                    <td style="padding: 16px 18px;">
                                        <p
                                            style="margin: 0 0 8px 0; font-size: 11px; font-weight: 800; text-transform: uppercase; letter-spacing: 1px; color: #073B65;">
                                            Official Response / Resolution Notes
                                        </p>
                                        <p
                                            style="margin: 0; font-size: 13px; line-height: 1.65; color: #334155; white-space: pre-line;">
                                            {{ $complaint->resolution_notes }}</p>
                                    </td>
                                </tr>
                            </table>
                            @endif

                            <!-- Primary Call to Action -->
                            <table role="presentation" cellspacing="0" cellpadding="0" border="0"
                                style="margin: 0 0 24px 0;">
                                <tr>
                                    <td align="center" style="border-radius: 10px; background-color: #073B65;">
                                        <a href="{{ $trackUrl }}" target="_blank"
                                            style="display: inline-block; padding: 13px 24px; font-size: 14px; font-weight: 700; color: #ffffff; text-decoration: none; border-radius: 10px;">
                                            Track Your Complaint &rarr;
                                        </a>
                                    </td>
                                </tr>
                            </table>

                            <!-- Fallback URL & Security Notice -->
                            <p style="margin: 0 0 12px 0; font-size: 12px; line-height: 1.6; color: #64748b;">
                                If the button above does not work, copy and paste this link into your browser:<br>
                                <a href="{{ $trackUrl }}"
                                    style="color: #019ed5; word-break: break-all; text-decoration: underline;">{{
                                    $trackUrl }}</a>
                            </p>

                            <p style="margin: 0; font-size: 12px; line-height: 1.6; color: #64748b;">
                                If you did not initiate this submission, please disregard this message or contact
                                Bandari Maritime Academy ICT / Administration support.
                            </p>
                        </td>
                    </tr>

                    <!-- Footer -->
                    <tr>
                        <td
                            style="background-color: #f8fafc; border-top: 1px solid #e2e8f0; padding: 18px 32px; text-align: center;">
                            <p style="margin: 0; font-size: 12px; font-weight: 700; color: #073B65;">
                                Bandari Maritime Academy
                            </p>
                            <p style="margin: 4px 0 0 0; font-size: 11px; color: #94a3b8;">
                                This is an automated notification from the BMA Complaints &amp; Feedback Management
                                System.
                            </p>
                        </td>
                    </tr>

                </table>
            </td>
        </tr>
    </table>
</body>

</html>