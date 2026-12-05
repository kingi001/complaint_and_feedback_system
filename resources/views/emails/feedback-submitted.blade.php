<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Feedback Confirmation</title>
</head>

<body
    style="margin:0; padding:24px; font-family:Arial, Helvetica, sans-serif; background-color:#f8fafc; color:#0f172a;">
    <div
        style="max-width:600px; margin:0 auto; background:#ffffff; border:1px solid #e2e8f0; border-radius:12px; overflow:hidden;">
        <div style="background:#073B65; padding:20px 24px; color:#ffffff;">
            <div
                style="font-size:12px; letter-spacing:1.5px; text-transform:uppercase; color:#F4C542; font-weight:bold;">
                Bandari Maritime Academy
            </div>
            <h1 style="margin:6px 0 0; font-size:20px;">Thank You for Your Feedback</h1>
        </div>

        <div style="padding:24px; font-size:14px; line-height:1.6;">
            <p style="margin-top:0;">
                Dear {{ $feedback->submitter_name ?: 'Valued Member' }},
            </p>

            <p>
                Thank you for sharing your feedback with Bandari Maritime Academy. We have logged your submission and
                routed it to the relevant team for review.
            </p>

            <table
                style="width:100%; border-collapse:collapse; margin:20px 0; background:#f8fafc; border-radius:8px; overflow:hidden;">
                <tr>
                    <td
                        style="padding:10px 14px; font-weight:bold; color:#073B65; width:38%; border-bottom:1px solid #e2e8f0;">
                        Reference Number
                    </td>
                    <td
                        style="padding:10px 14px; font-family:monospace; font-weight:bold; border-bottom:1px solid #e2e8f0;">
                        {{ $feedback->reference_number ?? ('FB-' . $feedback->id) }}
                    </td>
                </tr>
                <tr>
                    <td style="padding:10px 14px; font-weight:bold; color:#073B65; border-bottom:1px solid #e2e8f0;">
                        Feedback Type
                    </td>
                    <td style="padding:10px 14px; border-bottom:1px solid #e2e8f0;">
                        {{ str_replace('_', ' ', ucfirst($feedback->feedback_type)) }}
                    </td>
                </tr>
                <tr>
                    <td style="padding:10px 14px; font-weight:bold; color:#073B65; border-bottom:1px solid #e2e8f0;">
                        Department / Area
                    </td>
                    <td style="padding:10px 14px; border-bottom:1px solid #e2e8f0;">
                        {{ $department }}
                    </td>
                </tr>
                @if (! is_null($feedback->rating))
                <tr>
                    <td style="padding:10px 14px; font-weight:bold; color:#073B65; border-bottom:1px solid #e2e8f0;">
                        Experience Rating
                    </td>
                    <td style="padding:10px 14px; border-bottom:1px solid #e2e8f0;">
                        {{ $feedback->rating }} / 5 Stars
                    </td>
                </tr>
                @endif
                @if (filled($feedback->subject))
                <tr>
                    <td style="padding:10px 14px; font-weight:bold; color:#073B65; border-bottom:1px solid #e2e8f0;">
                        Topic / Subject
                    </td>
                    <td style="padding:10px 14px; border-bottom:1px solid #e2e8f0;">
                        {{ $feedback->subject }}
                    </td>
                </tr>
                @endif
                <tr>
                    <td style="padding:10px 14px; font-weight:bold; color:#073B65; vertical-align:top;">
                        Message
                    </td>
                    <td style="padding:10px 14px; white-space:pre-line;">
                        {{ $feedback->message }}
                    </td>
                </tr>
            </table>

            <p style="margin-bottom:0; color:#475569; font-size:13px;">
                Please keep your reference number handy if you need to follow up with the academy.
            </p>
        </div>
    </div>
</body>

</html>