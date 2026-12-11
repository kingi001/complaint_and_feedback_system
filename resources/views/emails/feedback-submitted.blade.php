<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Feedback Confirmation — Bandari Maritime Academy</title>
</head>

<body
    style="margin:0; padding:0; background-color:#f1f5f9; font-family:Arial, Helvetica, sans-serif; color:#0f172a; -webkit-text-size-adjust:100%;">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0"
        style="background-color:#f1f5f9; padding:28px 14px;">
        <tr>
            <td align="center">
                <!-- Main Email Container -->
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0"
                    style="max-width:600px; background-color:#ffffff; border:1px solid #e2e8f0; border-radius:14px; overflow:hidden; box-shadow:0 4px 16px rgba(7, 59, 101, 0.06);">

                    <!-- Gold Top Accent Bar -->
                    <tr>
                        <td style="height:4px; background-color:#F4C542; font-size:0; line-height:0;">&nbsp;</td>
                    </tr>

                    <!-- Header Banner -->
                    <tr>
                        <td style="background-color:#073B65; padding:24px 28px; color:#ffffff;">
                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
                                <tr>
                                    <td>
                                        <div
                                            style="font-size:11px; font-weight:bold; letter-spacing:1.6px; text-transform:uppercase; color:#F4C542;">
                                            Bandari Maritime Academy
                                        </div>
                                        <h1
                                            style="margin:8px 0 4px; font-size:21px; line-height:1.3; font-weight:bold; color:#ffffff;">
                                            Thank You for Your Feedback
                                        </h1>
                                        <p style="margin:0; font-size:12px; color:#bae6fd;">
                                            Feedback &amp; Suggestions Confirmation Receipt
                                        </p>
                                    </td>
                                    <td align="right" valign="top" style="padding-left:12px;">
                                        <span
                                            style="display:inline-block; background-color:rgba(255,255,255,0.12); border:1px solid rgba(255,255,255,0.22); color:#e0f2fe; font-size:11px; font-weight:bold; padding:5px 10px; border-radius:999px; white-space:nowrap;">
                                            Logged
                                        </span>
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>

                    <!-- Body Content -->
                    <tr>
                        <td style="padding:26px 28px; font-size:14px; line-height:1.65; color:#334155;">
                            <p style="margin:0 0 12px; font-size:15px; font-weight:bold; color:#073B65;">
                                Dear {{ $feedback->submitter_name ?: 'Valued Member' }},
                            </p>

                            <p style="margin:0 0 20px; color:#475569;">
                                Thank you for sharing your feedback with Bandari Maritime Academy. We have logged your
                                submission and routed it to the relevant team for review.
                            </p>

                            <!-- Highlighted Reference Card -->
                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0"
                                style="margin:0 0 22px; background-color:#f0f9ff; border:1px solid #bae6fd; border-left:4px solid #019ed5; border-radius:10px;">
                                <tr>
                                    <td style="padding:14px 16px;">
                                        <div
                                            style="font-size:10px; font-weight:bold; letter-spacing:1.4px; text-transform:uppercase; color:#075985;">
                                            Reference Number
                                        </div>
                                        <div
                                            style="margin-top:4px; font-family:'Courier New', Courier, monospace; font-size:17px; font-weight:bold; letter-spacing:0.8px; color:#073B65;">
                                            {{ $feedback->reference_number ?? ('FB-' . $feedback->id) }}
                                        </div>
                                    </td>
                                </tr>
                            </table>

                            <!-- Submission Summary Table -->
                            <div
                                style="font-size:11px; font-weight:bold; letter-spacing:1.2px; text-transform:uppercase; color:#64748b; margin-bottom:8px;">
                                Submission Summary
                            </div>

                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0"
                                style="border-collapse:collapse; border:1px solid #e2e8f0; border-radius:10px; overflow:hidden; background-color:#ffffff;">
                                <tr>
                                    <td
                                        style="padding:11px 14px; width:36%; font-size:12px; font-weight:bold; color:#073B65; background-color:#f8fafc; border-bottom:1px solid #e2e8f0; vertical-align:top;">
                                        Feedback Type
                                    </td>
                                    <td
                                        style="padding:11px 14px; font-size:13px; color:#1e293b; border-bottom:1px solid #e2e8f0; vertical-align:top;">
                                        <span
                                            style="display:inline-block; background-color:#e0f2fe; color:#075985; font-size:12px; font-weight:bold; padding:2px 9px; border-radius:6px;">
                                            {{ str_replace('_', ' ', ucfirst($feedback->feedback_type)) }}
                                        </span>
                                    </td>
                                </tr>
                                <tr>
                                    <td
                                        style="padding:11px 14px; font-size:12px; font-weight:bold; color:#073B65; background-color:#f8fafc; border-bottom:1px solid #e2e8f0; vertical-align:top;">
                                        Department / Area
                                    </td>
                                    <td
                                        style="padding:11px 14px; font-size:13px; color:#1e293b; border-bottom:1px solid #e2e8f0; vertical-align:top;">
                                        {{ $department }}
                                    </td>
                                </tr>
                                @if (! is_null($feedback->rating))
                                <tr>
                                    <td
                                        style="padding:11px 14px; font-size:12px; font-weight:bold; color:#073B65; background-color:#f8fafc; border-bottom:1px solid #e2e8f0; vertical-align:top;">
                                        Experience Rating
                                    </td>
                                    <td
                                        style="padding:11px 14px; font-size:13px; font-weight:bold; color:#b45309; border-bottom:1px solid #e2e8f0; vertical-align:top;">
                                        {{ $feedback->rating }} / 5 Stars
                                    </td>
                                </tr>
                                @endif
                                @if (filled($feedback->subject))
                                <tr>
                                    <td
                                        style="padding:11px 14px; font-size:12px; font-weight:bold; color:#073B65; background-color:#f8fafc; border-bottom:1px solid #e2e8f0; vertical-align:top;">
                                        Topic / Subject
                                    </td>
                                    <td
                                        style="padding:11px 14px; font-size:13px; font-weight:bold; color:#0f172a; border-bottom:1px solid #e2e8f0; vertical-align:top;">
                                        {{ $feedback->subject }}
                                    </td>
                                </tr>
                                @endif
                                <tr>
                                    <td
                                        style="padding:12px 14px; font-size:12px; font-weight:bold; color:#073B65; background-color:#f8fafc; vertical-align:top;">
                                        Message
                                    </td>
                                    <td
                                        style="padding:12px 14px; font-size:13px; line-height:1.6; color:#334155; white-space:pre-line; vertical-align:top;">
                                        {{ $feedback->message }}
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>

                    <!-- Institutional Footer -->
                    <tr>
                        <td
                            style="background-color:#f8fafc; border-top:1px solid #e2e8f0; padding:18px 24px; text-align:center;">
                            <p style="margin:0; font-size:12px; font-weight:bold; color:#073B65;">
                                Bandari Maritime Academy
                            </p>
                            <p style="margin:5px 0 0; font-size:11px; color:#64748b; line-height:1.55;">
                                Bishop Makarios Close, Off Moi Avenue &bull; P.O. Box 99469 &ndash; 80107, Mombasa,
                                Kenya<br>
                                This is an automated no-reply email. Please do not reply directly to this message.<br>
                                If you did not submit this feedback, please contact BMA ICT Division (ict@bma.ac.ke).
                            </p>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>

</html>