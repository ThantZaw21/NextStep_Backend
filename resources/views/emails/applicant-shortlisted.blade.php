<x-mail::message>
# Congratulations, {{ $applicant->name }}!

Your application for **{{ $job->title }}** at **{{ $company->name }}** has been shortlisted.

The recruitment team selected your application for further consideration and may contact you about the next step, such as an interview.

Being shortlisted does not mean you have been offered the position.

Thank you for your interest in {{ $company->name }}.

Best regards,  
**{{ $company->name }} Recruitment Team**
</x-mail::message>
