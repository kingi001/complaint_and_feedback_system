<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bandari Maritime Academy — New Department Complaint</title>
</head>

<body
    style="margin: 0; padding: 0; background-color: #f1f5f9; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; color: #1e293b; -webkit-font-smoothing: antialiased;">
    <!-- Outer Wrapper Table -->
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0"
        style="background-color: #f1f5f9; padding: 20px 12px;">
        <tr>
            <td align="center">
                <!-- Main Container Card -->
                <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0"
                    style="max-width: 600px; background-color: #ffffff; border: 1px solid #e2e8f0; border-radius: 14px; overflow: hidden; box-shadow: 0 2px 8px rgba(15, 23, 42, 0.04);">

                    <!-- Compact Brand Header -->
                    <tr>
                        <td style="background-color: #073B65; padding: 18px 24px 16px 24px;">
                            <p
                                style="margin: 0; font-size: 11px; font-weight: 800; letter-spacing: 1.4px; text-transform: uppercase; color: #ffffff;">
                                Bandari Maritime Academy
                                <span style="color: #F4C542; font-weight: 700; letter-spacing: 0.6px;"> &bull;
                                    Complaints &amp; Feedback Portal</span>
                            </p>
                            <h1
                                style="margin: 8px 0 0 0; font-size: 18px; line-height: 1.3; font-weight: 800; color: #ffffff;">
                                New Complaint Assigned to {{ $department->name }}
                            </h1>
                        </td>
                    </tr>

                    <!-- Tricolor Accent Divider -->
                    <tr>
                        <td
                            style="height: 3px; background: linear-gradient(90deg, #073B65 0%, #019ed5 65%, #F4C542 100%); background-color: #019ed5; font-size: 0; line-height: 0;">
                            &nbsp;</td>
                    </tr>

                    <!-- Compact Body Content -->
                    <tr>
                        <td style="padding: 20px 24px;">
                            <p style="margin: 0 0 8px 0; font-size: 14px; font-weight: 700; color: #0f172a;">
                                Hello,
                                {{ $department->name }} Department,
                            </p>
                            <p style="margin: 0 0 14px 0; font-size: 13px; line-height: 1.5; color: #475569;">
                                A new complaint has been submitted on the <strong style="color: #073B65;">Bandari
                                    Maritime Academy</strong> portal and routed to your department for review and
                                action.
                            </p>
                            <!-- Compact Reference & Summary Ticket Box -->
                            <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0"
                                style="background-color: #f0f9ff; border: 1px solid #bae6fd; border-radius: 10px; margin-bottom: 14px;">
                                <tr>
                                    <td style="padding: 14px 16px;">
                                        <table role="presentation" width="100%" cellspacing="0" cellpadding="0"
                                            border="0">
                                            <tr>
                                                <td style="vertical-align: middle;">
                                                    <p
                                                        style="margin: 0 0 6px 0; font-size: 10px; font-weight: 800; text-transform: uppercase; letter-spacing: 1px; color: #0369a1;">
                                                        Complaint Reference Number
                                                    </p>
                                                    <span
                                                        style="display: inline-block; background-color: #ffffff; border: 1px solid #bae6fd; border-radius: 7px; padding: 5px 11px; font-family: 'Courier New', Courier, monospace; font-size: 16px; font-weight: 800; letter-spacing: 1.2px; color: #073B65;">
                                                        {{ $complaint->reference_number }}
                                                    </span>
                                                </td>
                                                <td align="right" style="vertical-align: middle;">
                                                    <span
                                                        style="display: inline-block; background-color: #fef3c7; border: 1px solid #fcd34d; color: #92400e; font-size: 11px; font-weight: 700; padding: 3px 9px; border-radius: 999px;">
                                                        Action Required
                                                    </span>
                                                </td>
                                            </tr>
                                        </table>

                                        <!-- Compact Summary Key-Value Table -->
                                        <table role="presentation" width="100%" cellspacing="0" cellpadding="0"
                                            border="0"
                                            style="border-top: 1px dashed #bae6fd; margin-top: 12px; padding-top: 8px;">
                                            <tr>
                                                <td
                                                    style="padding: 6px 8px 0 0; font-size: 11px; font-weight: 700; color: #64748b; width: 96px; vertical-align: top;">
                                                    Department:
                                                </td>
                                                <td
                                                    style="padding: 6px 0 0 0; font-size: 12px; font-weight: 700; color: #0f172a; vertical-align: top;">
                                                    {{ $department->name }}
                                                </td>
                                            </tr>
                                            <tr>
                                                <td
                                                    style="padding: 6px 8px 0 0; font-size: 11px; font-weight: 700; color: #64748b; width: 96px; vertical-align: top;">
                                                    Submitted By:
                                                </td>
                                                <td
                                                    style="padding: 6px 0 0 0; font-size: 12px; font-weight: 600; color: #0f172a; vertical-align: top;">
                                                    {{ $complaint->is_anonymous ? 'Anonymous' :
                                                    ($complaint->submitter_name ?? $complaint->submitter_email) }}
                                                </td>
                                            </tr>
                                            @if ($complaint->created_at)
                                            <tr>
                                                <td
                                                    style="padding: 6px 8px 0 0; font-size: 11px; font-weight: 700; color: #64748b; width: 96px; vertical-align: top;">
                                                    Submitted At:
                                                </td>
                                                <td
                                                    style="padding: 6px 0 0 0; font-size: 12px; font-weight: 500; color: #334155; vertical-align: top;">
                                                    {{ $complaint->created_at->format('M d, Y H:i') }}
                                                </td>
                                            </tr>
                                            @endif
                                            @if (filled($complaint->subject))
                                            <tr>
                                                <td
                                                    style="padding: 6px 8px 0 0; font-size: 11px; font-weight: 700; color: #64748b; width: 96px; vertical-align: top;">
                                                    Subject:
                                                </td>
                                                <td
                                                    style="padding: 6px 0 0 0; font-size: 12px; font-weight: 700; color: #0f172a; vertical-align: top;">
                                                    {{ $complaint->subject }}
                                                </td>
                                            </tr>
                                            @endif
                                        </table>
                                    </td>
                                </tr>
                            </table>

                            <!-- Complaint Summary Excerpt (Conditional) -->
                            @if (filled($complaint->description))
                            <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0"
                                style="background-color: #f8fafc; border: 1px solid #e2e8f0; border-left: 4px solid #019ed5; border-radius: 8px; margin-bottom: 14px;">
                                <tr>
                                    <td style="padding: 12px 15px;">
                                        <p
                                            style="margin: 0 0 5px 0; font-size: 11px; font-weight: 800; text-transform: uppercase; letter-spacing: 0.9px; color: #073B65;">
                                            Complaint Summary
                                        </p>
                                        <p
                                            style="margin: 0; font-size: 12.5px; line-height: 1.55; font-weight: 500; color: #334155; white-space: pre-line;">
                                            {{ \Illuminate\Support\Str::limit($complaint->description, 300) }}
                                        </p>
                                    </td>
                                </tr>
                            </table>
                            @endif

                            <!-- Compact Primary Call to Action -->
                            <table role="presentation" cellspacing="0" cellpadding="0" border="0"
                                style="margin: 0 0 14px 0;">
                                <tr>
                                    <td align="center" style="border-radius: 8px; background-color: #073B65;">
                                        <a href="{{ $reviewUrl }}" target="_blank"
                                            style="display: inline-block; padding: 10px 18px; font-size: 13px; font-weight: 700; color: #ffffff; text-decoration: none; border-radius: 8px;">
                                            Review Complaint &rarr;
                                        </a>
                                    </td>
                                </tr>
                            </table>

                            <!-- Fallback URL & Notice -->
                            <p style="margin: 0 0 8px 0; font-size: 11px; line-height: 1.5; color: #64748b;">
                                Direct link: <a href="{{ $reviewUrl }}"
                                    style="color: #019ed5; word-break: break-all; text-decoration: underline;">{{
                                    $reviewUrl }}</a>
                            </p>

                            <p style="margin: 0; font-size: 11px; line-height: 1.5; color: #64748b;">
                                Please log in to the portal to acknowledge and respond to this complaint. If you believe
                                this complaint was routed to your department in error, reassign it or contact Bandari
                                Maritime Academy ICT / Administration support.
                            </p>
                        </td>
                    </tr>

                    <!-- Compact Footer -->
                    <tr>
                        <td
                            style="background-color: #f8fafc; border-top: 1px solid #e2e8f0; padding: 12px 24px; text-align: center;">
                            <p style="margin: 0; font-size: 11px; font-weight: 700; color: #073B65;">
                                Bandari Maritime Academy &bull; <span
                                    style="font-weight: 400; color: #94a3b8;">Automated notification from the BMA
                                    Complaints &amp; Feedback System.</span>
                            </p>
                        </td>
                    </tr>

                </table>
            </td>
        </tr>
    </table>
</body>

</html>