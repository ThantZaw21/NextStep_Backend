<x-mail::message>
    # Application Update

    Dear {{ $applicant->name }},

    Thank you for your interest in the **{{ $job->title }}** position at **{{ $company->name }}**.

    After careful consideration, we regret to inform you that your application has not been selected to proceed further
    in our recruitment process for this position.

    We appreciate the time and effort you invested in your application and encourage you to explore other opportunities
    with us in the future.

    Thank you again for considering {{ $company->name }}.

    Best regards,

    **{{ $company->name }} Recruitment Team**

</x-mail::message>
