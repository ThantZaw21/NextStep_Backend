
<x-mail::message>
# You're Invited to Join {{ $company->name }}

Hello,

{{ $inviter->name }} has invited you to join **{{ $company->name }}** as a **Recruiter** on NextStep.

By accepting this invitation, you'll be able to join the company's recruitment team and help manage its hiring activities.

<x-mail::button :url="$acceptUrl" color="primary">
Accept Invitation
</x-mail::button>

**Invitation Details**

- **Company:** {{ $company->name }}
- **Invited by:** {{ $inviter->name }}
- **Position:** Recruiter
- **Expires:** {{ $expiresAt->format('F j, Y \a\t g:i A') }}

If you weren't expecting this invitation, you can safely ignore this email.

Thanks,

**NextStep Team**

<x-mail::subcopy>
This invitation expires after seven days. Please use the same email address that received this invitation when registering or signing in.
</x-mail::subcopy>
</x-mail::message>
