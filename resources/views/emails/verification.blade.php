
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Email Verification - NextStep</title>
</head>

<body style="margin:0; padding:0; background-color:#F4F4F5; font-family:Arial, Helvetica, sans-serif;">

    <table width="100%" cellpadding="0" cellspacing="0" border="0"
        style="background-color:#F4F4F5; padding:40px 15px;">
        <tr>
            <td align="center">

                <!-- Main Card -->
                <table width="100%" cellpadding="0" cellspacing="0" border="0"
                    style="max-width:560px; background-color:#FFFFFF; border-radius:12px; overflow:hidden;">

                    <!-- Header -->
                    <tr>
                        <td style="background-color:#18181B; padding:30px 35px; text-align:center;">

                            <h1 style="margin:0; font-size:26px; font-weight:700; letter-spacing:-0.5px; color:#FFFFFF;">
                                Next<span style="color:#F59E42;">Step</span>
                            </h1>

                            <p style="margin:8px 0 0; font-size:13px; color:#A1A1AA; letter-spacing:1px;">
                                YOUR CAREER JOURNEY STARTS HERE
                            </p>

                        </td>
                    </tr>

                    <!-- Orange Accent -->
                    <tr>
                        <td style="height:4px; background-color:#F59E42; font-size:0; line-height:0;">
                            &nbsp;
                        </td>
                    </tr>

                    <!-- Main Content -->
                    <tr>
                        <td style="padding:40px 35px 35px; color:#18181B;">

                            <!-- Heading -->
                            <h2 style="margin:0 0 15px; font-size:24px; font-weight:700; color:#18181B;">
                                Verify your email
                            </h2>

                            <p style="margin:0 0 20px; font-size:15px; line-height:1.7; color:#52525B;">
                                Welcome to <strong style="color:#18181B;">NextStep</strong>! 
                                We're glad you're here. Verify your email address to get started 
                                on your career journey.
                            </p>

                            <p style="margin:0 0 12px; font-size:14px; font-weight:600; color:#18181B;">
                                Your verification code
                            </p>

                            <!-- OTP Box -->
                            <table width="100%" cellpadding="0" cellspacing="0" border="0"
                                style="margin:0 0 25px;">
                                <tr>
                                    <td align="center"
                                        style="background-color:#FFF7ED; border:1px solid #FED7AA; border-radius:10px; padding:25px 15px;">

                                        <span style="font-size:32px; font-weight:700; letter-spacing:8px; color:#18181B;">
                                            {{ $verificationCode }}
                                        </span>

                                    </td>
                                </tr>
                            </table>

                            <!-- Instructions -->
                            <p style="margin:0 0 15px; font-size:14px; line-height:1.7; color:#52525B;">
                                Enter this code on the email verification page to activate your account.
                                This code expires in <strong style="color:#18181B;">5 minutes</strong>.
                            </p>

                            <!-- Security Note -->
                            <table width="100%" cellpadding="0" cellspacing="0" border="0"
                                style="margin-top:25px;">
                                <tr>
                                    <td style="background-color:#FAFAFA; border-left:3px solid #F59E42; padding:15px 18px;">

                                        <p style="margin:0; font-size:13px; line-height:1.7; color:#71717A;">
                                            <strong style="color:#18181B;">Security notice:</strong>
                                            Never share this code with anyone. If you didn't create
                                            a NextStep account, you can safely ignore this email.
                                        </p>

                                    </td>
                                </tr>
                            </table>

                        </td>
                    </tr>

                    <!-- Footer -->
                    <tr>
                        <td style="background-color:#F4F4F5; padding:25px 30px; text-align:center;">

                            <p style="margin:0 0 8px; font-size:13px; color:#52525B;">
                                Building your future, one step at a time.
                            </p>

                            <p style="margin:0; font-size:12px; color:#A1A1AA;">
                                &copy; {{ date('Y') }} {{ config('app.name') }}. All rights reserved.
                            </p>

                        </td>
                    </tr>

                </table>
                <!-- Main Card End -->

            </td>
        </tr>
    </table>

</body>
</html>
