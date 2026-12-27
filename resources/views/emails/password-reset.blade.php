<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset your password - Patinvo</title>
</head>
<body style="margin: 0; padding: 0; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif;">
    <table cellpadding="0" cellspacing="0" border="0" width="100%" style="border-collapse: collapse; padding-bottom: 40px;">
        <tr>
            <td align="center" style="background-color: #fafafa;">
                <table cellpadding="0" cellspacing="0" border="0" width="600" style="border-collapse: collapse; max-width: 600px;">
                    <!-- Logo -->
                    <tr>
                        <td style="padding: 40px 0 30px 0; text-align: center;">
                            <h2 style="margin: 0; font-size: 24px; font-weight: 700; color: #000000;">
                                Patinvo
                            </h2>
                        </td>
                    </tr>
                    <!-- Message -->
                    <tr>
                        <td style="padding: 0 40px 30px 40px;">
                            <p style="margin: 0 0 20px 0; font-size: 16px; line-height: 1.5; color: #333333;">
                                Hello,<br><br>
                                We received a request to reset your password. Click the link below to continue:
                            </p>
                            <p style="margin: 0 0 30px 0; font-size: 16px; line-height: 1.5; color: #666666;">
                                If you didn't request this, you can safely ignore this email. Your password will not change.
                            </p>
                            <!-- Reset Button -->
                            <p style="margin: 0 0 30px 0;">
                                <a href="{{ url('/reset-password?token='.$token.'&email='.urlencode($user->email)) }}"
                                   style="display: inline-block; padding: 14px 32px; background-color: #000000; color: #ffffff; text-decoration: none; border-radius: 8px; font-size: 16px; font-weight: 500;">
                                    Reset Password
                                </a>
                            </p>
                        </td>
                    </tr>
                    <!-- Footer -->
                    <tr>
                        <td style="padding: 0 40px 40px 40px; border-top: 1px solid #e0e0e0;">
                            <p style="margin: 0 0 10px 0; font-size: 12px; line-height: 1.5; color: #999999;">
                                If you've forgotten your password, it may have been reset by someone else who had access to your email.
                            </p>
                            <p style="margin: 0 0 10px 0; font-size: 12px; line-height: 1.5; color: #999999;">
                                <strong>Tip:</strong> Choose a strong password with a mix of uppercase letters, lowercase letters, numbers, and symbols.
                            </p>
                        </td>
                    </tr>
                    <!-- Thank You -->
                    <tr>
                        <td style="padding: 20px 40px 40px 40px; text-align: center; border-top: 1px solid #e0e0e0;">
                            <p style="margin: 0; font-size: 16px; line-height: 1.5; color: #666666;">
                                Thank you,<br>
                                <strong>The Patinvo Team</strong>
                            </p>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>