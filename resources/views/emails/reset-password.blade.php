<x-mail::message>
# Password Reset Request

You requested to reset your password.

##  Your OTP Code:

<x-mail::panel>
{{ $otp }}
</x-mail::panel>

This OTP will expire in **10 minutes**.

If you did not request this password reset, please ignore this email.

Thanks,<br>
</x-mail::message>
