<!DOCTYPE html>
<html lang="en">
<head><meta charset="UTF-8"><title>Reset Password</title></head>
<body>
    <h1>Reset Password</h1>
    <p>We received a request to reset the password of your ASIC account.</p>
    <p><a href="{{ $resetUrl }}">Reset my password</a></p>
    <p>This link is valid for {{ $expiresInMinutes }} minutes. If you did not request a password reset, please ignore this email.</p>
</body>
</html>
