<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>We Miss You</title>
</head>

<body style="margin:0;padding:0;background:#f4f6f9;font-family:Arial,Helvetica,sans-serif;">

    <table width="100%" cellpadding="0" cellspacing="0" style="background:#f4f6f9;padding:40px 0;">
        <tr>
            <td align="center">

                <table width="600" cellpadding="0" cellspacing="0" style="background:#ffffff;border-radius:8px;overflow:hidden;">

                    <tr>
                        <td align="center" style="background:#198754;color:#ffffff;padding:25px;font-size:24px;font-weight:bold;">
                            Candidate Management
                        </td>
                    </tr>

                    <tr>
                        <td style="padding:35px;line-height:1.8;color:#333333;">

                            <h2 style="margin-top:0;">Hello {{ $candidate->full_name }},</h2>

                            <p>
                                We have not seen activity from your account for a while.
                            </p>

                            <p>
                                Please log in to review and update your profile so recruiters can still reach you with suitable opportunities.
                            </p>

                            <p>
                                If you are currently available, a refreshed profile improves your visibility.
                            </p>

                            <div style="text-align:center;margin:35px 0;">
                                <a href="{{ url('/') }}" style="background:#198754;color:#ffffff;text-decoration:none;padding:14px 28px;border-radius:6px;display:inline-block;font-weight:bold;">
                                    Review My Profile
                                </a>
                            </div>

                            <p>
                                If you have already been active recently, please ignore this email.
                            </p>

                            <hr style="border:none;border-top:1px solid #eeeeee;margin:30px 0;">

                            <p style="margin-bottom:0;">Best regards,</p>
                            <strong>Candidate Management Team</strong>

                        </td>
                    </tr>

                    <tr>
                        <td align="center" style="background:#f8f9fa;color:#888888;padding:20px;font-size:13px;">
                            This is an automated email. Please do not reply.
                        </td>
                    </tr>

                </table>

            </td>
        </tr>
    </table>

</body>

</html>
