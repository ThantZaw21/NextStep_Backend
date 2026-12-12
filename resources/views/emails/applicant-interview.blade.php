<x-mail::message>
# @if ($change === 'cancelled') Interview cancelled @elseif ($change === 'rescheduled') Interview rescheduled @else Interview scheduled @endif

Hello {{ $candidateName }},

@if ($change === 'cancelled')
Your interview for **{{ $jobTitle }}** at **{{ $companyName }}** has been cancelled.
@elseif ($change === 'rescheduled')
Your interview for **{{ $jobTitle }}** at **{{ $companyName }}** has been rescheduled.
@else
You have been invited to interview for **{{ $jobTitle }}** at **{{ $companyName }}**.
@endif

**Date and time:** {{ $scheduledAt }}  
**Interview type:** {{ $interviewType }}

@if ($meetingLink)
**Meeting link:** [Join the interview]({{ $meetingLink }})
@endif

@if ($location)
**Location:** {{ $location }}
@endif

@if ($notes)
**Additional details:**  
{{ $notes }}
@endif

Please reply to this email if you have questions or need to discuss the schedule.

Best regards,  
{{ $recruiterName }}  
Recruitment team, {{ $companyName }}
</x-mail::message>
