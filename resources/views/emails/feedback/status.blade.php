{{-- <!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bandari Maritime Academy — Feedback Notification</title>
</head>
<body style="margin: 0; padding: 32px 16px; background-color: #f1f5f9; font-family: 'Segoe UI', Arial, Helvetica, sans-serif; color: #1e293b;">
    <div style="max-width: 600px; margin: 0 auto; background-color: #ffffff; border: 1px solid #e2e8f0; border-radius: 14px; overflow: hidden; box-shadow: 0 4px 16px rgba(7, 59, 101, 0.07);">

        <!-- Gold & Sky Top Accent Strip -->
        <div style="height: 5px; background: linear-gradient(90deg, #073B65 0%, #019ed5 55%, #F4C542 100%); background-color: #F4C542;"></div>

        <!-- Header with BMA Logo -->
        <div style="background-color: #073B65; padding: 24px 28px; color: #ffffff;">
            <div style="display: flex; align-items: center; gap: 14px;">
                @php
                    $logoSrc = (isset($message) && file_exists($logoPath))
                        ? $message->embed($logoPath)
                        : $logoUrl;
                @endphp

                <div style="background-color: #ffffff; border-radius: 10px; padding: 5px; width: 54px; height: 54px; flex-shrink: 0; text-align: center;">
                    <img src="{{ $logoSrc }}" alt="Bandari Maritime Academy Logo"
                        style="width: 54px; height: 54px; object-fit: contain; display: block;">
                </div>

                <div>
                    <p style="margin: 0; font-size: 11px; font-weight: bold; letter-spacing: 1.5px; text-transform: uppercase; color: #F4C542;">
                        Bandari Maritime Academy
                    </p>
                    <h1 style="margin: 4px 0 0; font-size: 20px; font-weight: bold; color: #ffffff; line-height: 1.25;">
                        @if ($eventType === 'submitted')
                            Feedback Receipt &amp; Reference
                        @else
                            Feedback Review Update
                        @endif
                    </h1>
                    <p style="margin: 3px 0 0; font-size: 12px; color: #bae6fd;">
                        Customer Service &amp; Quality Assurance Portal
                    </p>
                </div>
            </div>
        </div>

        <!-- Main Body -->
        <div style="padding: 28px;">
            <p style="margin: 0 0 12px; font-size: 15px; font-weight: 600; color: #0f172a;">
                Hello {{ $feedback->submitter_name ?: 'Valued Stakeholder' }},
            </p>

            @if ($eventType === 'submitted')
                <p style="margin: 0 0 20px; font-size: 14px; line-height: 1.65; color: #475569;">
                    Thank you for sharing your feedback with <strong>Bandari Maritime Academy</strong>. Your submission has been recorded under the reference number below.
                </p>
            @else
                <p style="margin: 0 0 20px; font-size: 14px; line-height: 1.65; color: #475569;">
                    Our team has reviewed your feedback with <strong>Bandari Maritime Academy</strong> and updated its status to <strong>{{ $statusLabel }}</strong>.
                </p>
            @endif

            <!-- Reference & Type Card -->
            <div style="background-color: #f0f9ff; border: 1px solid #bae6fd; border-radius: 12px; padding: 18px 20px; margin-bottom: 20px;">
                <div style="display: flex; align-items: center; justify-content: space-between; gap: 12px; flex-wrap: wrap;">
                    <div>
                        <p style="margin: 0; font-size: 10px; font-weight: bold; text-transform: uppercase; letter-spacing: 1.2px; color: #0369a1;">
                            Reference Number
                        </p>
                        <p style="margin: 4px 0 0; font-size: 22px; font-weight: bold; font-family: 'Courier New', Courier, monospace; letter-spacing: 1px; color: #073B65;">
                            {{ $feedback->reference_number }}
                        </p>
                    </div>

                    <span style="display: inline-block; background-color: #073B65; color: #F4C542; font-size: 11px; font-weight: bold; text-transform: uppercase; letter-spacing: 0.8px; padding: 6px 12px; border-radius: 999px;">
                        {{ $statusLabel }}
                    </span>
                </div>

                <div style="margin-top: 14px; padding-top: 14px; border-top: 1px solid #bae6fd; font-size: 13px; color: #334155;">
                    <p style="margin: 0;">
                        <strong style="color: #073B65;">Feedback Type:</strong> {{ $typeLabel }}
                    </p>
                    @if ($feedback->rating)
                        <p style="margin: 6px 0 0;">
                            <strong style="color: #073B65;">Rating:</strong> {{ $feedback->rating }} / 5 ({{ str_repeat('★', (int) $feedback->rating) }})
                        </p>
                    @endif
                    @if ($feedback->department)
                        <p style="margin: 6px 0 0;">
                            <strong style="color: #073B65;">Department / Area:</strong> {{ $feedback->department }}
                        </p>
                    @endif
                    <p style="margin: 6px 0 0;">
                        <strong style="color: #073B65;">Date Logged:</strong> {{ optional($feedback->created_at)->format('M d, Y \a\t H:i') }}
                    </p>
                </div>
            </div>

            <!-- Submitted Message Preview -->
            <div style="background-color: #f8fafc; border: 1px solid #e2e8f0; border-left: 4px solid #019ed5; padding: 16px 18px; margin-bottom: 22px; border-radius: 0 10px 10px 0;">
                <p style="margin: 0 0 6px; font-size: 11px; font-weight: bold; text-transform: uppercase; letter-spacing: 0.9px; color: #073B65;">
                    {{ $feedback->subject ?: 'Your Submitted Feedback' }}
                </p>
                <p style="margin: 0; font-size: 13px; line-height: 1.65; color: #334155; white-space: pre-line;">{{ $feedback->message }}</p>
            </div>

            <!-- Follow-up CTA -->
            <div style="text-align: center; margin: 22px 0 8px;">
                <a href="{{ $portalUrl }}"
                    style="display: inline-block; background-color: #073B65; color: #ffffff; text-decoration: none; font-size: 13px; font-weight: bold; padding: 12px 24px; border-radius: 10px;">
                    Submit More Feedback &rarr;
                </a>
            </div>
        </div>

        <!-- Institutional Footer -->
        <div style="background-color: #f8fafc; border-top: 1px solid #e2e8f0; padding: 18px 28px; text-align: center;">
            <p style="margin: 0; font-size: 12px; font-weight: bold; color: #073B65;">
                Bandari Maritime Academy
            </p>
            <p style="margin: 4px 0 0; font-size: 11px; color: #64748b; line-height: 1.5;">
                Bishop Makarios Close, Off Moi Avenue • P.O. Box 99469 – 80107, Mombasa, Kenya<br>
                If you did not submit this feedback, please contact BMA ICT Division for support.
            </p>
        </div>

    </div>
</body>
</html> --}}