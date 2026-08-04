<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Privacy Notice — Nepal Insurance Authority</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-50 text-slate-900">
    <main class="mx-auto max-w-3xl px-4 py-10 sm:px-6">
        <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:p-10">
            <p class="text-sm font-semibold uppercase tracking-wide text-blue-700">Nepal Insurance Authority</p>
            <h1 class="mt-2 text-3xl font-bold">Appointment privacy notice</h1>
            <p class="mt-4 text-slate-600">This notice explains how information submitted through the appointment system is used.</p>

            <div class="mt-8 space-y-6 text-sm leading-6 text-slate-700">
                <section>
                    <h2 class="text-base font-semibold text-slate-900">Information collected</h2>
                    <p class="mt-1">The system records contact details, appointment purpose, selected office or officer, schedule, and any optional identity or organization details you provide.</p>
                </section>
                <section>
                    <h2 class="text-base font-semibold text-slate-900">Why it is used</h2>
                    <p class="mt-1">NIA uses the information to schedule and coordinate the visit, verify the visitor, communicate decisions or instructions, prevent duplicate or abusive bookings, and maintain an official appointment record.</p>
                </section>
                <section>
                    <h2 class="text-base font-semibold text-slate-900">Access and disclosure</h2>
                    <p class="mt-1">Access is limited by employee role, department, assigned meeting officer, and authorized secretary coverage. Information should not be used for unrelated purposes or shared outside NIA unless required by law or approved official procedure.</p>
                </section>
                <section>
                    <h2 class="text-base font-semibold text-slate-900">Retention and correction</h2>
                    <p class="mt-1">Records are retained according to NIA’s approved records-retention schedule. To request a correction or ask about use of your information, contact NIA through its official contact channels.</p>
                </section>
            </div>

            <div class="mt-8 rounded-xl bg-blue-50 p-4 text-sm text-blue-900">
                <p><strong>Official contact:</strong> info@nia.gov.np · +977-1-5421079 / 5428604</p>
                <p class="mt-1">Lalitpur-10, Kupondole, Nepal</p>
            </div>

            <a href="{{ route('appointments.book') }}" class="mt-8 inline-flex rounded-lg bg-blue-700 px-5 py-2.5 text-sm font-semibold text-white hover:bg-blue-800">Return to appointment booking</a>
        </div>
    </main>
</body>
</html>
